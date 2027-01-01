<?php

namespace App\Services;

use App\Services\WhatsApp\Outbox;
use Illuminate\Support\Facades\DB;

/** Pemberitahuan dalam aplikasi, dan balasan WhatsApp untuk laporan yang datang dari WhatsApp. */
final class Notifier
{
    public function __construct(private Outbox $outbox) {}

    public function newReport(int $id): void
    {
        $r = DB::table('silisda_records')->where('id', $id)->first();
        $urgent = in_array($r->priority, ['tinggi', 'kritis'], true);
        // Petugas kabupaten hanya diberi tahu tentang laporan mendesak; selebihnya tampil di antrean.
        $roles = $urgent ? ['desa', 'kecamatan', 'kabupaten', 'admin'] : ['desa'];
        $district = DB::table('villages')->where('id', $r->village_id)->value('district_id');
        $users = DB::table('users')->where('active', true)->whereIn('role', $roles)->where('id', '<>', (int) $r->created_by)
            ->where(fn ($q) => $q->whereIn('role', ['kabupaten', 'admin'])
                ->orWhere(fn ($q) => $q->where('role', 'kecamatan')->where('district_id', $district))
                ->orWhere(fn ($q) => $q->where('role', 'desa')->where('village_id', $r->village_id)))
            ->pluck('id');
        $title = ($urgent ? 'Laporan prioritas '.$r->priority.' (belum terverifikasi): ' : 'Laporan baru menunggu verifikasi: ').$r->report_no;
        $this->push($users->all(), $id, $urgent ? 'penting' : 'info', $title);
    }

    public function statusChanged(int $id): void
    {
        $r = DB::table('silisda_records')->where('id', $id)->first();
        $label = config('laporan.verify')[$r->verify_status];
        $title = 'Laporan '.$r->report_no.': '.$label.($r->handling_status ? ' · '.config('laporan.handling')[$r->handling_status] : '');
        $owners = DB::table('users')->where('active', true)->where('id', '<>', (int) auth()->id())
            ->where(fn ($q) => $q->where('id', (int) $r->created_by)->orWhere('member_id', $r->member_id ?? 0))->pluck('id');
        $this->push($owners->all(), $id, 'info', $title);

        if ($r->source === 'whatsapp' && $r->member_id) {
            $text = $title.($r->verify_note && $r->verify_status !== 'menunggu' ? "\nCatatan pemeriksa: ".$r->verify_note : '');
            $this->outbox->text((int) $r->member_id, $text, 'status:'.$id.':'.DB::table('silisda_record_revisions')->where('record_id', $id)->max('id').':'.DB::table('silisda_followups')->where('record_id', $id)->max('id'), $r->report_no);
        }
    }

    private function push(array $users, int $record, string $level, string $title): void
    {
        foreach ($users as $u) {
            DB::table('silisda_notifications')->insert(['user_id' => $u, 'record_id' => $record, 'level' => $level, 'title' => mb_substr($title, 0, 200), 'created_at' => now()]);
        }
    }
}
