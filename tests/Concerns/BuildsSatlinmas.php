<?php

namespace Tests\Concerns;

use App\Models\User;
use App\Support\Members;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Wilayah, akun, anggota, dan berkas sintetis untuk pengujian. */
trait BuildsSatlinmas
{
    protected int $district;

    protected int $a;

    protected int $b;

    protected int $c;

    private int $serial = 0;

    protected function region(): void
    {
        Storage::fake('local');
        $d = fn (string $c) => DB::table('districts')->insertGetId(['code' => $c, 'name' => 'Kecamatan '.$c, 'created_at' => now(), 'updated_at' => now()]);
        $v = fn (int $d, string $c) => DB::table('villages')->insertGetId(['district_id' => $d, 'code' => $c, 'name' => 'Desa '.$c, 'type' => 'desa', 'created_at' => now(), 'updated_at' => now()]);
        $this->district = $d('UJI-1');
        $other = $d('UJI-2');
        [$this->a, $this->b, $this->c] = [$v($this->district, 'UJI-1A'), $v($this->district, 'UJI-1B'), $v($other, 'UJI-2C')];
    }

    protected function user(string $role, ?int $village = null, ?int $district = null): User
    {
        return User::factory()->create(['role' => $role, 'active' => true, 'village_id' => $village, 'district_id' => $district]);
    }

    protected function member(int $village, array $extra = []): int
    {
        $n = ++$this->serial;

        return Members::save($extra + ['village_id' => $village, 'name' => 'Anggota Uji '.$n, 'nik' => '99'.str_pad((string) $n, 14, '0', STR_PAD_LEFT), 'gender' => 'L', 'phone' => '0800'.str_pad((string) $n, 7, '0', STR_PAD_LEFT), 'active' => true]);
    }

    protected function memberUser(int $member): User
    {
        $u = User::factory()->create(['role' => 'anggota', 'active' => true]);
        $u->forceFill(['member_id' => $member])->save();

        return $u;
    }

    protected function pdf(string $text = 'uji'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n".$text."\n%%EOF\n");
    }

    protected function jpeg(int $seed = 1): string
    {
        $img = imagecreatetruecolor(40, 30);
        imagefill($img, 0, 0, imagecolorallocate($img, $seed * 37 % 256, $seed * 91 % 256, $seed * 13 % 256));
        ob_start();
        imagejpeg($img);

        return (string) ob_get_clean();
    }

    protected function activity(int $village, array $extra = []): array
    {
        return $extra + ['village_id' => $village, 'title' => 'Patroli uji', 'record_date' => now()->toDateString(), 'lat' => -3.4, 'lon' => 115.6, 'details' => ['jenis' => 'patroli', 'peserta' => 5, 'hasil' => 'Aman']];
    }

    /** Simpan laporan lewat HTTP sebagai akun tertentu dan kembalikan barisnya. */
    protected function report(User $as, int $village, array $extra = [], string $module = 'kegiatan'): object
    {
        $this->actingAs($as)->post('/modul/'.$module.'/simpan', $this->activity($village, $extra) + ['attachments' => [$this->pdf('bukti '.++$this->serial)]])->assertSessionHasNoErrors()->assertRedirect();

        return DB::table('silisda_records')->orderByDesc('id')->first();
    }
}
