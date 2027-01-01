<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use App\Support\ExportTemp;
use App\Support\Readiness;
use App\Support\Reporting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Persiapan peluncuran: akun wilayah sekaligus dan pemeriksaan server. */
class LaunchController extends Controller
{
    public function accounts(Request $r)
    {
        return view('trantib.accounts', ['missing' => ['desa' => $this->villages('desa')->count(), 'posyandu' => $this->villages('posyandu')->count(), 'kecamatan' => $this->districts()->count()],
            'total' => ['desa' => $n = DB::table('villages')->where('active', true)->count(), 'posyandu' => $n, 'kecamatan' => DB::table('districts')->count()], 'domain' => self::domain((string) config('app.url'))]);
    }

    /** Kata sandi awal acak hanya ada pada berkas ini; setiap pemilik wajib menggantinya saat pertama masuk. */
    public function createAccounts(Request $r)
    {
        $v = $r->validate(['kind' => 'required|in:desa,posyandu,kecamatan', 'domain' => ['required', 'string', 'max:100', 'regex:/^(?=.{3,100}$)([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/D']]);
        $desa = $v['kind'] !== 'kecamatan';
        $path = ExportTemp::create(storage_path('app/silisda-exports'));
        try {
            $rows = DB::transaction(function () use ($v, $desa) {
                $rows = [];
                foreach (($desa ? $this->villages($v['kind']) : $this->districts())->get() as $a) {
                    $email = $v['kind'].'.'.preg_replace('/\D/', '', $a->code).'@'.$v['domain'];
                    if (DB::table('users')->where('email', $email)->exists()) {
                        continue;
                    }
                    $password = self::password();
                    $name = ($desa ? ($a->type === 'kelurahan' ? 'Kelurahan ' : 'Desa ') : 'Kecamatan ').$a->name;
                    // Kata sandi acak 14 karakter sudah kuat; biaya hash rendah menjaga 157 akun selesai dalam satu permintaan.
                    DB::table('users')->insert(['name' => ($v['kind'] === 'posyandu' ? 'Posyandu ' : 'Operator ').$name, 'email' => $email, 'password' => Hash::make($password, ['rounds' => min(8, (int) config('hashing.bcrypt.rounds', 12))]), 'role' => $v['kind'], 'active' => true, 'must_change_password' => true,
                        'village_id' => $desa ? $a->id : null, 'district_id' => $desa ? null : $a->id, 'created_at' => now(), 'updated_at' => now()]);
                    $rows[] = [$desa ? $a->district_name : $a->name, $desa ? $a->name : '', $email, $password];
                }
                abort_if(! $rows, 409, 'Semua wilayah sudah memiliki akun.');
                Audit::log('bulk_created', 'user_'.$v['kind'], count($rows));

                return $rows;
            });
            Reporting::writeSheet(['Kecamatan', 'Desa/kelurahan', 'Email untuk masuk', 'Kata sandi awal'], $rows, $path, 'Akun', 'RAHASIA. Bagikan tiap baris hanya kepada operatornya, lalu hapus berkas ini.');
        } catch (\Throwable $e) {
            @unlink($path);
            throw $e;
        }

        return response()->download($path, 'akun-'.$v['kind'].'-si-lisda.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
    }

    public function readiness(Request $r)
    {
        return view('trantib.readiness', ['checks' => Readiness::checks($r)]);
    }

    public static function domain(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return preg_match('/\.[a-z]{2,}$/', $host) ? preg_replace('/^www\./', '', $host) : '';
    }

    private static function password(): string
    {
        $set = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789'; // tanpa huruf dan angka yang mirip

        return implode('', array_map(fn () => $set[random_int(0, strlen($set) - 1)], range(1, 14)));
    }

    private function villages(string $role)
    {
        return DB::table('villages')->join('districts', 'districts.id', '=', 'villages.district_id')->where('villages.active', true)
            ->whereNotIn('villages.id', DB::table('users')->where('role', $role)->whereNotNull('village_id')->select('village_id'))
            ->orderBy('districts.name')->orderBy('villages.name')->select('villages.*', 'districts.name as district_name');
    }

    private function districts()
    {
        return DB::table('districts')->whereNotIn('id', DB::table('users')->where('role', 'kecamatan')->whereNotNull('district_id')->select('district_id'))->orderBy('name');
    }
}
