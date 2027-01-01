<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Kader Posyandu 6 SPM bidang Trantibumlinmas pada laporan kegiatan dan pengembangan kapasitas. */
final class Cadres
{
    public const MODULES = ['posyandu', 'kapasitas_kader'];

    /** Kader dalam cakupan akun yang dapat dipilih: aktif, atau sudah tercatat pada laporan ini. */
    public static function choices(array $linked = []): Collection
    {
        return Access::scoped('silisda_cadres')->join('villages', 'villages.id', '=', 'silisda_cadres.village_id')
            ->where(fn ($q) => $q->where('silisda_cadres.active', true)->orWhereIn('silisda_cadres.id', $linked))
            ->orderBy('villages.name')->orderBy('silisda_cadres.name')->get(['silisda_cadres.id', 'silisda_cadres.name', 'silisda_cadres.village_id', 'villages.name as village_name']);
    }

    public static function linked(int $record): array
    {
        return DB::table('silisda_record_cadres')->where('record_id', $record)->pluck('cadre_id')->map(fn ($i) => (int) $i)->all();
    }

    /** Laporan kegiatan hanya memuat kader desa itu; pelatihan boleh diikuti kader dari beberapa desa. */
    public static function check(string $module, int $village, array $ids, array $linked): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ok = self::choices($linked)->when($module === 'posyandu', fn ($c) => $c->where('village_id', $village))->pluck('id')->map(fn ($i) => (int) $i)->all();
        if (array_diff($ids, $ok)) {
            throw ValidationException::withMessages(['cadres' => 'Pilih kader aktif dari desa pada laporan ini.']);
        }

        return $ids;
    }

    /** Kader di luar cakupan akun tidak pernah dilepas dari laporan. */
    public static function sync(int $record, array $ids): void
    {
        DB::table('silisda_record_cadres')->where('record_id', $record)->whereNotIn('cadre_id', $ids)
            ->whereIn('cadre_id', Access::scoped('silisda_cadres')->select('silisda_cadres.id'))->delete();
        DB::table('silisda_record_cadres')->insertOrIgnore(array_map(fn ($i) => ['record_id' => $record, 'cadre_id' => $i, 'created_at' => now()], $ids));
    }

    /** @return array{names:list<string>,others:int} */
    public static function names(int $record): array
    {
        $names = DB::table('silisda_cadres')->join('silisda_record_cadres', 'cadre_id', '=', 'silisda_cadres.id')->join('villages', 'villages.id', '=', 'silisda_cadres.village_id')
            ->where('record_id', $record)->whereIn('silisda_cadres.village_id', Access::villageIds())->orderBy('silisda_cadres.name')->get(['silisda_cadres.name', 'villages.name as village'])
            ->map(fn ($c) => $c->name.' ('.$c->village.')')->all();

        return ['names' => $names, 'others' => count(self::linked($record)) - count($names)];
    }
}
