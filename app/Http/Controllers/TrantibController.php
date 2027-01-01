<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\Pdf;
use App\Support\ReportEvidence;
use App\Support\Stats;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Penertiban Perda/Perkada dan capaian layanan Trantibum. */
class TrantibController extends Controller
{
    public function index(Request $r)
    {
        $v = $r->validate(['q' => 'nullable|string|max:100', 'village' => 'nullable|integer', 'stage' => ['nullable', Rule::in(array_keys(config('trantib.stages')))], 'state' => 'nullable|in:berjalan,lewat,selesai', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $today = now()->toDateString();
        $base = fn () => Access::scoped('silisda_cases');
        $items = $base()->join('villages', 'villages.id', '=', 'silisda_cases.village_id')
            ->when($v['q'] ?? null, fn ($q, $t) => $q->where(fn ($q) => $q->where('case_no', $t)->orWhere('location', 'like', '%'.addcslashes($t, '%_\\').'%')->orWhere('regulation', 'like', '%'.addcslashes($t, '%_\\').'%')))
            ->when($v['village'] ?? null, fn ($q, $t) => $q->where('village_id', $t))
            ->when($v['stage'] ?? null, fn ($q, $t) => $q->where('stage', $t))
            ->when($v['from'] ?? null, fn ($q, $d) => $q->where('found_on', '>=', $d))->when($v['to'] ?? null, fn ($q, $d) => $q->where('found_on', '<=', $d))
            ->when(($v['state'] ?? null) === 'berjalan', fn ($q) => $q->whereNull('outcome'))
            ->when(($v['state'] ?? null) === 'lewat', fn ($q) => $q->whereNull('outcome')->where('due_on', '<', $today))
            ->when(($v['state'] ?? null) === 'selesai', fn ($q) => $q->whereNotNull('outcome'))
            ->orderByRaw('case when outcome is null then 0 else 1 end')->orderByRaw('case when due_on is null then 1 else 0 end')->orderBy('due_on')->orderByDesc('silisda_cases.id')
            ->select('silisda_cases.*', 'villages.name as village_name')->paginate(30)->withQueryString();
        $count = ['berjalan' => $base()->whereNull('outcome')->count(), 'lewat' => $base()->whereNull('outcome')->where('due_on', '<', $today)->count(), 'selesai' => $base()->whereNotNull('outcome')->count()];

        return view('trantib.index', ['items' => $items, 'count' => $count, 'villages' => Access::options(), 'today' => $today]);
    }

    public function form(Request $r)
    {
        $record = $r->filled('laporan') ? Access::scoped('silisda_records')->where('module', 'aduan')->whereNull('archived_at')->where('id', $r->integer('laporan'))->first() ?? abort(404) : null;

        return view('trantib.form', ['villages' => Access::options(), 'record' => $record]);
    }

    public function store(Request $r)
    {
        $v = $r->validate(['village_id' => 'required|integer', 'record_id' => 'nullable|integer', 'category' => ['required', Rule::in(array_keys(config('trantib.categories')))], 'regulation' => 'required|string|min:5|max:250',
            'subject_type' => ['required', Rule::in(array_keys(config('trantib.subjects')))], 'subject' => 'nullable|string|max:300', 'location' => 'required|string|max:250',
            'lat' => 'nullable|required_with:lon|numeric|between:-90,90', 'lon' => 'nullable|required_with:lat|numeric|between:-180,180', 'description' => 'required|string|min:10|max:2000', 'found_on' => 'required|date_format:Y-m-d|before_or_equal:today'] + ReportEvidence::rules(true));
        Access::village((int) $v['village_id']);
        if ($v['record_id'] ?? null) {
            abort_unless(Access::scoped('silisda_records')->where('module', 'aduan')->where('village_id', $v['village_id'])->where('id', $v['record_id'])->exists(), 404);
        }
        unset($v['attachments']);
        $v['subject'] = isset($v['subject']) ? Crypt::encryptString($v['subject']) : null;
        $written = [];
        try {
            $id = DB::transaction(function () use ($r, $v, &$written) {
                $id = DB::table('silisda_cases')->insertGetId($v + ['stage' => 'temuan', 'created_by' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
                $no = sprintf('TTB-%s-%06d', substr($v['found_on'], 0, 4), $id);
                DB::table('silisda_cases')->where('id', $id)->update(['case_no' => $no]);
                $this->step($id, 'temuan', $v['found_on'], null, null, 'Temuan dicatat.');
                ReportEvidence::add($r, 'case_id', $id, (int) $v['village_id'], (int) substr($v['found_on'], 0, 4), $no, 'lainnya', $written);
                Audit::log('created', 'case', $id);

                return $id;
            });
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }

        return redirect()->route('cases.show', $id)->with('ok', 'Temuan tersimpan.');
    }

    public function show(int $id)
    {
        $c = $this->find($id);
        $steps = DB::table('silisda_case_steps')->join('users', 'users.id', '=', 'user_id')->where('case_id', $id)->orderBy('silisda_case_steps.id')->get(['silisda_case_steps.*', 'users.name as user_name']);

        return view('trantib.show', ['c' => $c, 'steps' => $steps, 'next' => self::next($c->stage), 'suggest' => ($n = self::next($c->stage)) ? self::due($n, now()->toDateString()) : null,
            'attachments' => Gate::allows('view-evidence') ? ReportEvidence::query('case_id', $id)->get() : collect(), 'subject' => Gate::allows('edit-cases') && $c->subject ? Crypt::decryptString($c->subject) : null]);
    }

    /** Satu tahap sekali jalan dan berurutan; tahap tidak dapat dilompati atau mundur. */
    public function advance(Request $r, int $id)
    {
        $v = $r->validate(['stage' => ['required', Rule::in(array_keys(config('trantib.stages')))], 'step_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'due_on' => 'nullable|date_format:Y-m-d|after_or_equal:step_on', 'letter_no' => 'nullable|string|max:120', 'note' => 'required|string|min:5|max:1000'] + ReportEvidence::rules());
        $this->change($r, $id, function (object $c) use ($v) {
            abort_unless($v['stage'] === self::next($c->stage), 409, 'Tahap harus berurutan.');
            if ($v['step_on'] < DB::table('silisda_case_steps')->where('case_id', $c->id)->max('step_on')) {
                throw ValidationException::withMessages(['step_on' => 'Tanggal tidak boleh sebelum tahap sebelumnya.']);
            }
            $due = self::due($v['stage'], $v['step_on']) === null ? null : ($v['due_on'] ?? self::due($v['stage'], $v['step_on']));
            $this->step($c->id, $v['stage'], $v['step_on'], $due, $v['letter_no'] ?? null, $v['note']);
            DB::table('silisda_cases')->where('id', $c->id)->update(['stage' => $v['stage'], 'due_on' => $due, 'updated_at' => now()]);
            Audit::log('stage_'.$v['stage'], 'case', $c->id);
        });

        return back()->with('ok', 'Tahap '.config('trantib.stages')[$v['stage']]['name'].' tercatat.');
    }

    public function close(Request $r, int $id)
    {
        $v = $r->validate(['outcome' => ['required', Rule::in(array_keys(config('trantib.outcomes')))], 'closed_on' => 'required|date_format:Y-m-d|before_or_equal:today', 'served' => 'required|integer|min:0|max:1000000', 'note' => 'required|string|min:5|max:1000'] + ReportEvidence::rules());
        $this->change($r, $id, function (object $c) use ($v) {
            if (($v['outcome'] === 'ditertibkan') !== ($c->stage === 'penertiban') && $v['outcome'] === 'ditertibkan') {
                throw ValidationException::withMessages(['outcome' => 'Hasil Ditertibkan hanya untuk kasus yang sudah sampai tahap penertiban.']);
            }
            if ($v['closed_on'] < DB::table('silisda_case_steps')->where('case_id', $c->id)->max('step_on')) {
                throw ValidationException::withMessages(['closed_on' => 'Tanggal tidak boleh sebelum tahap terakhir.']);
            }
            $this->step($c->id, 'selesai', $v['closed_on'], null, null, $v['note']);
            DB::table('silisda_cases')->where('id', $c->id)->update(['outcome' => $v['outcome'], 'closed_on' => $v['closed_on'], 'served' => $v['served'], 'due_on' => null, 'updated_at' => now()]);
            Audit::log('closed_'.$v['outcome'], 'case', $c->id);
        });

        return back()->with('ok', 'Kasus ditutup.');
    }

    /** Draf surat untuk ditandatangani pejabat; bukan surat resmi sebelum bernomor dan ditandatangani. */
    public function letter(int $id, int $step)
    {
        $c = $this->find($id);
        $s = DB::table('silisda_case_steps')->where('case_id', $id)->where('id', $step)->whereIn('stage', ['pernyataan', 'sp1', 'sp2', 'sp3'])->first() ?? abort(404);
        Audit::log('export_pdf', 'case', $id);

        return Pdf::response('pdf.case-letter', ['c' => $c, 's' => $s, 'subject' => $c->subject ? Crypt::decryptString($c->subject) : null], 'surat-'.$s->stage.'-'.$c->case_no);
    }

    public function service(Request $r)
    {
        $v = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        [$from, $to] = Stats::period($v['from'] ?? null, $v['to'] ?? null);
        $villages = Access::options()->keyBy('id');
        $rows = Access::scoped('silisda_records')->whereIn('module', ['aduan', 'kedaruratan'])->whereNull('archived_at')->where('verify_status', '<>', 'ditolak')->whereBetween('record_date', [$from, $to])->get(['id', 'village_id', 'module', 'details', 'handling_status', 'created_at']);
        $steps = DB::table('silisda_followups')->join('silisda_records', 'silisda_records.id', '=', 'record_id')->whereIn('silisda_records.village_id', Access::villageIds())->whereBetween('record_date', [$from, $to])
            ->groupBy('record_id')->get(['record_id', DB::raw('min(silisda_followups.created_at) as first'), DB::raw("max(case when status = 'selesai' then silisda_followups.created_at end) as done")])->keyBy('record_id');
        $blank = ['masuk' => 0, 'ditangani' => 0, 'selesai' => 0, 'kasus' => 0, 'layanan' => 0];
        $total = $blank;
        $district = $kinds = $respond = $finish = [];
        foreach ($rows as $a) {
            $d = $villages[$a->village_id]->district_name;
            $district[$d] ??= $blank;
            $add = ['masuk' => 1, 'ditangani' => (int) ($a->handling_status !== 'tercatat' && $a->handling_status !== null), 'selesai' => (int) ($a->handling_status === 'selesai')];
            foreach ($add as $k => $n) {
                $district[$d][$k] += $n;
                $total[$k] += $n;
            }
            $kind = $a->module === 'kedaruratan' ? 'darurat' : (json_decode($a->details, true)['jenis'] ?? 'lainnya');
            $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
            if ($s = $steps[$a->id] ?? null) {
                $respond[] = max(0, strtotime($s->first) - strtotime($a->created_at));
                $s->done && $finish[] = max(0, strtotime($s->done) - strtotime($a->created_at));
            }
        }
        $outcomes = [];
        foreach (Access::scoped('silisda_cases')->whereBetween('found_on', [$from, $to])->get(['village_id', 'outcome', 'served']) as $c) {
            $d = $villages[$c->village_id]->district_name;
            $district[$d] ??= $blank;
            foreach (['kasus' => 1, 'layanan' => (int) $c->served] as $k => $n) {
                $district[$d][$k] += $n;
                $total[$k] += $n;
            }
            $outcomes[$c->outcome ?? 'berjalan'] = ($outcomes[$c->outcome ?? 'berjalan'] ?? 0) + 1;
        }
        ksort($district);
        arsort($kinds);

        return view('trantib.service', compact('total', 'district', 'kinds', 'outcomes', 'from', 'to') + ['respond' => self::duration($respond), 'finish' => self::duration($finish)]);
    }

    public static function next(string $stage): ?string
    {
        $keys = array_keys(config('trantib.stages'));

        return $keys[array_search($stage, $keys, true) + 1] ?? null;
    }

    public static function due(string $stage, string $from): ?string
    {
        $s = config('trantib.stages')[$stage];
        if (! $s['days']) {
            return null;
        }
        $d = CarbonImmutable::parse($from);

        return ($s['work'] ?? false ? $d->addWeekdays($s['days']) : $d->addDays($s['days']))->toDateString();
    }

    /** Nilai tengah, agar satu laporan yang lama tertunda tidak menyesatkan. */
    private static function duration(array $seconds): ?string
    {
        if (! $seconds) {
            return null;
        }
        sort($seconds);
        $n = count($seconds);
        $m = intdiv((int) ($n % 2 ? $seconds[intdiv($n, 2)] : ($seconds[$n / 2 - 1] + $seconds[$n / 2]) / 2), 60);

        return match (true) {
            $m < 60 => $m.' menit',
            $m < 2880 => number_format($m / 60, 1, ',', '.').' jam',
            default => number_format($m / 1440, 1, ',', '.').' hari',
        };
    }

    private function find(int $id): object
    {
        return Access::scoped('silisda_cases')->join('villages', 'villages.id', '=', 'silisda_cases.village_id')->join('districts', 'districts.id', '=', 'villages.district_id')
            ->where('silisda_cases.id', $id)->first(['silisda_cases.*', 'villages.name as village_name', 'districts.name as district_name']) ?? abort(404);
    }

    private function change(Request $r, int $id, \Closure $work): void
    {
        $written = [];
        try {
            DB::transaction(function () use ($r, $id, $work, &$written) {
                $c = Access::scoped('silisda_cases')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
                abort_if($c->outcome !== null, 409, 'Kasus sudah ditutup.');
                $work($c);
                ReportEvidence::add($r, 'case_id', $c->id, (int) $c->village_id, (int) substr($c->found_on, 0, 4), $c->case_no, 'lainnya', $written);
            });
        } catch (\Throwable $e) {
            ReportEvidence::cleanup($written);
            throw $e;
        }
    }

    private function step(int $id, string $stage, string $on, ?string $due, ?string $letter, string $note): void
    {
        DB::table('silisda_case_steps')->insert(['case_id' => $id, 'stage' => $stage, 'step_on' => $on, 'due_on' => $due, 'letter_no' => $letter, 'note' => $note, 'user_id' => auth()->id(), 'created_at' => now()]);
    }
}
