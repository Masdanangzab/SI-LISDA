<?php

namespace App\Services;

use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use App\Support\Boundary;
use App\Support\ReportEvidence;
use App\Support\Scope;
use App\Support\UltimateRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu layanan pelaporan untuk semua kanal (web, portal/PWA, API, WhatsApp).
 * Semua laporan berakhir sebagai satu baris silisda_records berstatus "menunggu".
 */
final class ReportService
{
    /** Kolom yang boleh dilacak pada riwayat perubahan. Identitas pelapor sengaja tidak disertakan. */
    private const TRACKED = ['title', 'record_date', 'occurred_at', 'personnel', 'lat', 'lon', 'priority', 'post_id', 'posyandu_id', 'details'];

    public function __construct(private Notifier $notifier) {}

    /**
     * @param  array  $data  kolom silisda_records, "details" berupa array
     * @param  array<int,array{path:string,name:string,meta?:array}>  $files  berkas lokal yang sudah diunggah
     * @return array{id:int,report_no:string,created:bool}
     */
    public function create(string $module, array $data, array $files = [], bool $evidenceRequired = true): array
    {
        abort_unless(isset(config('silisda.modules')[$module]), 404);
        if (! empty($data['client_uuid']) && $found = $this->byUuid($data['client_uuid'], $data)) {
            return $found;
        }
        $links = $data['links'] ?? [];
        unset($data['links']);
        $data = $this->normalize($module, $data);
        $written = [];

        try {
            return DB::transaction(function () use ($module, $data, $files, $links, $evidenceRequired, &$written) {
                $year = (int) substr($data['record_date'], 0, 4);
                $no = $this->nextNumber($year);
                $id = DB::table('silisda_records')->insertGetId([
                    ...$data,
                    'details' => json_encode($data['details'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    'module' => $module,
                    'report_no' => $no,
                    'verify_status' => 'menunggu',
                    'created_by' => $data['created_by'] ?? auth()->id(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                foreach (array_unique($links) as $link) {
                    DB::table('silisda_record_links')->insert(['record_id' => $id, 'module' => $link]);
                }
                $this->attach($id, $module, $data, $files, $written);
                if ($evidenceRequired && ReportEvidence::requiredFor($module, $data['details'])) {
                    ReportEvidence::requireAvailable('record_id', $id);
                }
                $this->revision($id, 'dibuat', null, null, $data['member_id'] ?? null);
                Audit::log('created', $module, $id);
                $this->notifier->newReport($id);

                return ['id' => $id, 'report_no' => $no, 'created' => true];
            });
        } catch (UniqueConstraintViolationException $e) {
            ReportEvidence::cleanup($written);
            // Dua pengiriman bersamaan dengan kunci yang sama: kembalikan laporan yang menang.
            if (! empty($data['client_uuid']) && $found = $this->byUuid($data['client_uuid'], $data)) {
                return $found;
            }
            throw $e;
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }
    }

    public function update(int $id, array $data, array $files = []): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($id, $data, $files, &$written) {
                $old = DB::table('silisda_records')->where('id', $id)->whereNull('archived_at')->lockForUpdate()->first() ?? abort(404);
                unset($data['links'], $data['member_id'], $data['created_by'], $data['source'], $data['client_uuid']);
                $data = $this->normalize($old->module, $data);
                // Status penanganan hanya berubah melalui tindak lanjut, agar riwayatnya utuh.
                $data['handling_status'] = $old->handling_status;
                if ($old->module === 'kedaruratan') {
                    $data['details']['status'] = $old->handling_status ?? 'tercatat';
                }
                $moved = (int) $old->village_id !== (int) $data['village_id'] || substr((string) $old->record_date, 0, 4) !== substr($data['record_date'], 0, 4);
                if ($moved && ReportEvidence::query('record_id', $id)->exists()) {
                    throw ValidationException::withMessages(['village_id' => 'Wilayah/tahun tidak dapat dipindah setelah bukti ditautkan. Hubungi admin untuk prosedur koreksi dan audit.']);
                }
                if ($moved && $old->member_id && (int) $old->village_id !== (int) $data['village_id']) {
                    throw ValidationException::withMessages(['village_id' => 'Wilayah laporan anggota mengikuti identitas anggota dan tidak dapat dipindah.']);
                }
                $changes = $this->diff($old, $data);
                DB::table('silisda_records')->where('id', $id)->update([
                    ...$data,
                    'details' => json_encode($data['details'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                    // Isi berubah, jadi hasil pemeriksaan lama tidak berlaku lagi.
                    'verify_status' => 'menunggu', 'verified_by' => null, 'verified_at' => null,
                    'updated_at' => now(),
                ]);
                $this->attach($id, $old->module, $data, $files, $written);
                if (ReportEvidence::requiredFor($old->module, $data['details'])) {
                    ReportEvidence::requireAvailable('record_id', $id);
                }
                $this->revision($id, 'diubah', $changes);
                Audit::log('updated', $old->module, $id);
            });
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }
    }

    public function verify(int $id, string $status, string $note, User $user): void
    {
        DB::transaction(function () use ($id, $status, $note, $user) {
            $r = DB::table('silisda_records')->where('id', $id)->whereIn('village_id', Access::villageIds($user))
                ->whereNull('archived_at')->lockForUpdate()->first() ?? abort(404);
            abort_if($this->isOwn($r, $user), 403, 'Laporan tidak boleh diperiksa oleh pembuatnya sendiri.');
            abort_unless($r->verify_status === 'menunggu', 409, 'Laporan sudah diperiksa.');
            $details = json_decode($r->details, true, 512, JSON_THROW_ON_ERROR);
            if ($r->module === 'aduan') {
                $details['verifikasi'] = $status === 'perbaikan' ? 'menunggu' : $status;
            }
            if ($status === 'terverifikasi') {
                ReportEvidence::requireAvailable('record_id', $id);
            }
            DB::table('silisda_records')->where('id', $id)->update([
                'verify_status' => $status, 'verify_note' => $note, 'verified_by' => $user->id, 'verified_at' => now(),
                'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now(),
            ]);
            $this->revision($id, $status, null, $note);
            Audit::log('verified_'.$status, $r->module, $id);
            $this->notifier->statusChanged($id);
        });
    }

    public function followUp(int $id, string $status, string $note, ?string $agency, array $files, User $user): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($id, $status, $note, $agency, $files, $user, &$written) {
                $r = DB::table('silisda_records')->where('id', $id)->whereIn('village_id', Access::villageIds($user))
                    ->whereIn('module', ['aduan', 'kedaruratan'])->whereNull('archived_at')->lockForUpdate()->first() ?? abort(404);
                abort_if($r->handling_status === 'selesai', 409, 'Penanganan sudah ditutup.');
                $order = array_keys(config('laporan.handling'));
                abort_if(array_search($status, $order, true) < array_search($r->handling_status ?? 'tercatat', $order, true), 409, 'Status penanganan tidak dapat mundur.');
                $details = json_decode($r->details, true, 512, JSON_THROW_ON_ERROR);
                if ($r->module === 'kedaruratan') {
                    $details['status'] = $status;
                }
                $this->attach($id, $r->module, ['village_id' => $r->village_id, 'record_date' => $r->record_date, 'title' => $r->title, 'details' => $details], $files, $written);
                if ($status === 'selesai') {
                    ReportEvidence::requireAvailable('record_id', $id);
                }
                DB::table('silisda_followups')->insert(['record_id' => $id, 'user_id' => $user->id, 'status' => $status, 'note' => $note, 'agency' => $agency, 'created_at' => now()]);
                DB::table('silisda_records')->where('id', $id)->update(['handling_status' => $status, 'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
                Audit::log('followup_'.$status, $r->module, $id);
                $this->notifier->statusChanged($id);
            });
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }
    }

    /** Bukti yang menyusul, misalnya foto WhatsApp yang selesai diunduh setelah laporan dikonfirmasi. */
    public function addEvidence(int $id, array $files): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($id, $files, &$written) {
                $r = DB::table('silisda_records')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
                $this->attach($id, $r->module, ['village_id' => $r->village_id, 'record_date' => (string) $r->record_date, 'title' => $r->title, 'details' => json_decode($r->details, true)], $files, $written);
                $this->revision($id, 'bukti_ditambah', null, null, $r->member_id);
            });
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }
    }

    public static function isOwn(object $record, User $user): bool
    {
        return ($record->created_by !== null && (int) $record->created_by === (int) $user->id)
            || ($record->member_id !== null && $user->member_id !== null && (int) $record->member_id === (int) $user->member_id);
    }

    /** Laporan serupa dari desa yang sama pada hari dan kategori yang sama; hanya saran untuk pemeriksa. */
    public function similar(object $r): \Illuminate\Support\Collection
    {
        return DB::table('silisda_records')->where('id', '<>', $r->id)->where('module', $r->module)
            ->where('village_id', $r->village_id)->where('record_date', $r->record_date)->whereNull('archived_at')
            ->when($r->category, fn ($q) => $q->where('category', $r->category))
            ->limit(20)->get(['id', 'report_no', 'title', 'lat', 'lon', 'details'])
            ->filter(function ($o) use ($r) {
                $near = $r->lat !== null && $o->lat !== null && abs($r->lat - $o->lat) < 0.002 && abs($r->lon - $o->lon) < 0.002;
                similar_text(mb_strtolower(self::narrative($r)), mb_strtolower(self::narrative($o)), $pct);

                return $near || $pct >= 70;
            })->values();
    }

    public static function narrative(object $r): string
    {
        $d = is_array($r->details) ? $r->details : (json_decode($r->details, true) ?? []);

        return trim((string) ($d['hasil'] ?? $d['uraian'] ?? $d['tindakan'] ?? $d['layanan'] ?? $r->title));
    }

    private function normalize(string $module, array $data): array
    {
        $village = DB::table('villages')->where('id', $data['village_id'])->first() ?? abort(404);
        $d = $data['details'] ?? [];
        // Poskamling menyimpan koordinat pada rinciannya; kolom utama harus selalu sama dengannya.
        foreach (['lat', 'lon'] as $k) {
            $data[$k] = $module === 'poskamling' && isset($d[$k]) ? $d[$k] : ($data[$k] ?? null);
        }
        if (($data['lat'] === null) !== ($data['lon'] === null)) {
            throw ValidationException::withMessages(['lat' => 'Latitude dan longitude harus diisi bersama.']);
        }
        if ($data['lat'] !== null) {
            if (! is_numeric($data['lat']) || ! is_numeric($data['lon']) || abs((float) $data['lat']) > 90 || abs((float) $data['lon']) > 180) {
                throw ValidationException::withMessages(['lat' => 'Koordinat di luar rentang yang sah.']);
            }
            $data['loc_source'] ??= 'input_operator';
            $data['loc_received_at'] ??= now();
            $data['loc_flag'] = Boundary::check((float) $data['lat'], (float) $data['lon'], $village->code);
        } else {
            $data['loc_source'] = $data['loc_received_at'] = $data['loc_flag'] = null;
            if (in_array($module, config('laporan.location_required'), true)) {
                throw ValidationException::withMessages(['lat' => 'Lokasi kegiatan wajib diisi.']);
            }
        }
        if ($module === 'aduan') {
            $d['verifikasi'] = 'menunggu';
        }
        if (in_array($module, ['aduan', 'kedaruratan'], true)) {
            $data['handling_status'] = 'tercatat';
            $data['priority'] ??= 'sedang';
        }
        $data['personnel'] ??= isset($d['peserta']) ? (int) $d['peserta'] : null;
        $data['details'] = $d;

        return $data;
    }

    private function nextNumber(int $year): string
    {
        $name = 'report:'.$year;
        DB::table('silisda_sequences')->insertOrIgnore(['name' => $name, 'value' => 0]);
        $value = (int) DB::table('silisda_sequences')->where('name', $name)->lockForUpdate()->value('value') + 1;
        DB::table('silisda_sequences')->where('name', $name)->update(['value' => $value]);

        return sprintf('SL-%d-%06d', $year, $value);
    }

    private function attach(int $id, string $module, array $data, array $files, array &$written): void
    {
        $codes = UltimateRules::candidates($module, $data['details']);
        foreach ($files as $f) {
            ReportEvidence::addFile($f['path'], $f['name'], 'record_id', $id, (int) $data['village_id'], (int) substr($data['record_date'], 0, 4),
                $data['title'], ReportEvidence::category($module), $written, count($codes) === 1 ? $codes[0] : null, $f['meta'] ?? []);
        }
    }

    private function byUuid(string $uuid, array $data): ?array
    {
        $r = DB::table('silisda_records')->where('client_uuid', $uuid)->first(['id', 'report_no', 'village_id', 'member_id', 'created_by']);
        if (! $r) {
            return null;
        }
        // Kunci milik pelapor lain tidak boleh membocorkan nomor laporannya.
        $same = (int) $r->village_id === (int) $data['village_id'] && (int) $r->member_id === (int) ($data['member_id'] ?? 0);
        abort_unless($same, 409, 'Kunci pengiriman sudah dipakai.');

        return ['id' => $r->id, 'report_no' => $r->report_no, 'created' => false];
    }

    private function diff(object $old, array $new): array
    {
        $changes = [];
        foreach (self::TRACKED as $k) {
            if (! array_key_exists($k, $new)) {
                continue;
            }
            $before = $k === 'details' ? json_decode($old->details, true) : $old->$k;
            $after = $new[$k];
            $same = is_numeric($before) && is_numeric($after) ? (float) $before === (float) $after : $before == $after;
            if (! $same) {
                $changes[$k] = ['sebelum' => $before, 'sesudah' => $after];
            }
        }

        return $changes;
    }

    private function revision(int $id, string $action, ?array $changes = null, ?string $note = null, ?int $member = null): void
    {
        DB::table('silisda_record_revisions')->insert([
            'record_id' => $id, 'user_id' => auth()->id(), 'member_id' => $member, 'action' => $action,
            'changes' => $changes ? json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'note' => $note, 'created_at' => now(),
        ]);
    }
}
