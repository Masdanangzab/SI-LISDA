<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Satu-satunya tempat yang menentukan wilayah mana yang boleh dijangkau sebuah akun. */
final class Access
{
    public static function villages(?User $user = null): Builder
    {
        $user ??= auth()->user();
        $q = DB::table('villages')->join('districts', 'districts.id', '=', 'villages.district_id')
            ->select('villages.*', 'districts.name as district_name');

        if (! $user || ! Scope::valid((string) $user->role, self::int($user->district_id), self::int($user->village_id))) {
            return $q->whereRaw('1 = 0');
        }

        return match (true) {
            Scope::county($user->role) => $q,
            $user->role === 'kecamatan' => $q->where('villages.district_id', $user->district_id),
            in_array($user->role, ['desa', 'kepala_pelaksana', 'posyandu'], true) => $q->where('villages.id', $user->village_id),
            default => $q->whereRaw('1 = 0'),
        };
    }

    public static function villageIds(?User $user = null): Builder
    {
        return self::villages($user)->select('villages.id');
    }

    public static function village(int $id, ?User $user = null): object
    {
        return self::villages($user)->where('villages.id', $id)->first() ?? abort(404);
    }

    public static function scoped(string $table, ?User $user = null): Builder
    {
        return DB::table($table)->whereIn($table.'.village_id', self::villageIds($user));
    }

    public static function options()
    {
        return self::villages()->orderBy('district_name')->orderBy('villages.name')->get();
    }

    private static function int(mixed $v): ?int
    {
        return $v === null ? null : (int) $v;
    }
}
