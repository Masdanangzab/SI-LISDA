<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Impor kader Posyandu: semua baris sah disimpan bersama, atau tidak satu pun. */
final class CadreImport
{
    public const COLUMNS = ['kode_desa' => 'Kode desa', 'nama' => 'Nama kader', 'jk' => 'L/P', 'posyandu' => 'Nama Posyandu', 'nomor_sk' => 'Nomor SK', 'sejak' => 'Menjadi kader sejak', 'telepon' => 'Nomor telepon'];

    public static function template()
    {
        return MemberImport::sheetTemplate(self::COLUMNS, 'Kader', 'templat-impor-kader.xlsx');
    }

    /** @return array{total:int,saved:int,errors:list<array{row:int,message:string}>,checked:bool} */
    public static function run(string $path, bool $apply): array
    {
        $rows = MemberImport::rows($path, self::COLUMNS);
        $villages = Access::options()->pluck('id', 'code');
        $key = fn ($village, string $name) => $village.'|'.mb_strtolower($name);
        $posts = Access::scoped('silisda_posyandu')->get(['id', 'village_id', 'name'])->keyBy(fn ($p) => $key($p->village_id, $p->name));
        $known = Access::scoped('silisda_cadres')->get(['village_id', 'name'])->keyBy(fn ($c) => $key($c->village_id, $c->name));
        [$valid, $errors, $seen] = [[], [], []];
        foreach ($rows as $line => $row) {
            $name = preg_replace('/\s+/u', ' ', trim((string) $row['nama']));
            $village = $villages[trim((string) $row['kode_desa'])] ?? null;
            $post = MemberImport::text($row['posyandu']);
            $data = ['village_id' => $village, 'name' => $name, 'gender' => strtoupper(trim((string) $row['jk'])), 'posyandu_id' => $post ? ($posts[$key($village, $post)]->id ?? null) : null,
                'sk_number' => MemberImport::text($row['nomor_sk']), 'since' => MemberImport::date($row['sejak']), 'phone' => MemberImport::text($row['telepon'])];
            $problems = Validator::make($data, ['village_id' => 'required', 'name' => 'required|max:150', 'gender' => 'required|in:L,P', 'sk_number' => 'nullable|max:150', 'since' => 'nullable|date_format:Y-m-d|before_or_equal:today', 'phone' => ['nullable', 'max:30', 'regex:/^[0-9+ \-]+$/']],
                ['village_id.required' => 'Kode desa tidak dikenal atau di luar wilayah akun Anda'], ['name' => 'nama', 'gender' => 'L/P', 'since' => 'menjadi kader sejak', 'phone' => 'nomor telepon', 'sk_number' => 'nomor SK'])->errors()->all();
            if ($village && $post && ! $data['posyandu_id']) {
                $problems[] = 'Posyandu "'.mb_substr($post, 0, 60).'" belum ada pada Daftar Posyandu desa ini';
            }
            $k = $key($village, $name);
            if (isset($known[$k])) {
                $problems[] = 'Nama sudah terdaftar sebagai kader di desa ini';
            } elseif (isset($seen[$k])) {
                $problems[] = 'Nama sama dengan baris '.$seen[$k];
            }
            $seen[$k] ??= $line;
            $problems ? $errors[] = ['row' => $line, 'message' => implode('; ', $problems)] : $valid[] = $data;
        }
        if ($apply && ! $errors) {
            DB::transaction(function () use ($valid) {
                foreach (array_chunk($valid, 200) as $part) {
                    DB::table('silisda_cadres')->insert(array_map(fn ($d) => ['phone' => $d['phone'] ? Crypt::encryptString($d['phone']) : null, 'active' => true, 'created_at' => now(), 'updated_at' => now()] + $d, $part));
                }
            });
        }

        return ['total' => count($rows), 'saved' => $apply && ! $errors ? count($valid) : 0, 'errors' => $errors, 'checked' => ! $apply];
    }
}
