<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Nilai pelatihan, persediaan sarana per desa, dan survei kepuasan pengguna. */
class EvaluationController extends Controller
{
    public const QUESTIONS = ['ease' => 'Aplikasi mudah dipakai', 'speed' => 'Aplikasi cepat dibuka dan digunakan', 'clarity' => 'Petunjuk dan status laporan mudah dipahami', 'benefit' => 'Aplikasi membantu pekerjaan saya'];

    /** Jumlah responden terkecil agar jawaban perorangan tidak dapat ditebak. */
    private const MIN_ANSWERS = 5;

    public function trainingScore(Request $r, int $id, int $participant)
    {
        $item = Access::scoped('silisda_records')->where('silisda_records.id', $id)->where('module', 'kapasitas')->whereNull('archived_at')->first() ?? abort(404);
        Gate::authorize('edit-module', 'kapasitas');
        $p = DB::table('silisda_participants')->where('record_id', $item->id)->where('id', $participant)->first() ?? abort(404);
        abort_unless($p->presence === 'hadir', 409, 'Peserta tidak tercatat hadir.');
        $v = $r->validate(['score_before' => 'required|integer|between:0,100', 'score_after' => 'required|integer|between:0,100', 'evaluation_note' => 'nullable|string|max:300']);
        DB::table('silisda_participants')->where('id', $p->id)->update($v + ['updated_at' => now()]);
        Audit::log('training_scored', 'participant', $p->id);

        return back()->with('ok', 'Nilai pelatihan tersimpan.');
    }

    /** Persediaan = jumlah terverifikasi dikurangi yang keluar ditambah yang masuk dari desa lain. */
    public function stock()
    {
        $villages = Access::options()->keyBy('id');
        $assets = Access::scoped('silisda_records')->where('module', 'sarpras')->whereNull('archived_at')->where('verify_status', 'terverifikasi')->get(['silisda_records.id', 'village_id', 'details']);
        $rows = [];
        $add = function (int $village, array $d, int $own, int $out, int $in) use (&$rows, $villages) {
            if (! isset($villages[$village])) {
                return;
            }
            $kind = $d['kategori'] ?? 'lainnya';
            $row = &$rows[$village.'|'.$kind];
            $row ??= ['district' => $villages[$village]->district_name, 'village' => $villages[$village]->name, 'kind' => $kind, 'own' => 0, 'out' => 0, 'in' => 0, 'damaged' => 0];
            $row['own'] += $own;
            $row['out'] += $out;
            $row['in'] += $in;
            $row['damaged'] += $own && ($d['kondisi'] ?? 'baik') !== 'baik' ? $own : 0;
        };
        foreach ($assets as $a) {
            $d = json_decode($a->details, true) ?? [];
            $add((int) $a->village_id, $d, (int) ($d['jumlah'] ?? 0), 0, 0);
        }
        $moves = DB::table('silisda_asset_moves')->join('silisda_records', 'silisda_records.id', '=', 'record_id')->whereNull('archived_at')->where('verify_status', 'terverifikasi')->whereIn('kind', ['distribusi', 'mutasi'])
            ->where(fn ($q) => $q->whereIn('silisda_records.village_id', Access::villageIds())->orWhereIn('to_village_id', Access::villageIds()))->get(['silisda_records.village_id', 'to_village_id', 'quantity', 'details']);
        foreach ($moves as $m) {
            $d = json_decode($m->details, true) ?? [];
            $add((int) $m->village_id, $d, 0, (int) $m->quantity, 0);
            $add((int) $m->to_village_id, $d, 0, 0, (int) $m->quantity);
        }
        ksort($rows);
        usort($rows, fn ($a, $b) => [$a['district'], $a['village'], $a['kind']] <=> [$b['district'], $b['village'], $b['kind']]);

        return view('ops.stock', ['rows' => $rows]);
    }

    public static function period(?CarbonImmutable $at = null): string
    {
        $at ??= CarbonImmutable::now();

        return $at->year.'-T'.$at->quarter;
    }

    public function survey()
    {
        return view('evaluation.survey', ['questions' => self::QUESTIONS, 'period' => self::period(), 'mine' => DB::table('silisda_surveys')->where('user_id', auth()->id())->where('period', self::period())->first()]);
    }

    public function surveySave(Request $r)
    {
        $v = $r->validate(array_fill_keys(array_keys(self::QUESTIONS), 'required|integer|between:1,5') + ['comment' => 'nullable|string|max:500']);
        DB::table('silisda_surveys')->updateOrInsert(['user_id' => auth()->id(), 'period' => self::period()], $v + ['role' => auth()->user()->role, 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('ok', 'Terima kasih. Jawaban Anda tersimpan.');
    }

    /** Hasil hanya berupa agregat; nama pengisi tidak pernah ditampilkan. */
    public function surveyResult(Request $r)
    {
        $year = (int) ($r->validate(['year' => 'nullable|integer|between:2000,9999'])['year'] ?? 0) ?: null;
        $rows = DB::table('silisda_surveys')->when($year, fn ($q) => $q->where('period', 'like', $year.'-%'))->groupBy('period')->orderByDesc('period')->limit(8)->get(array_merge(['period', DB::raw('count(*) as n')], array_map(fn ($k) => DB::raw("avg($k) as $k"), array_keys(self::QUESTIONS))))
            ->map(fn ($x) => $x->n < self::MIN_ANSWERS ? (object) ['period' => $x->period, 'n' => $x->n, 'hidden' => true] : (object) ((array) $x + ['hidden' => false]));
        $latest = $rows->first(fn ($x) => ! $x->hidden);

        return view('evaluation.result', ['year' => $year, 'questions' => self::QUESTIONS, 'rows' => $rows, 'min' => self::MIN_ANSWERS,
            'comments' => $latest ? DB::table('silisda_surveys')->where('period', $latest->period)->whereNotNull('comment')->orderBy('comment')->limit(50)->pluck('comment') : collect()]);
    }
}
