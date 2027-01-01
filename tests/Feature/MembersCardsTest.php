<?php

namespace Tests\Feature;

use App\Support\MemberImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

class MembersCardsTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_profile_masks_nik_and_reveal_is_audited(): void
    {
        $this->region();
        $m = $this->member($this->a, ['nik' => '9900000000001234', 'address' => 'Alamat Rahasia']);
        $this->actingAs($this->user('auditor'))->get("/anggota/$m")->assertOk()->assertSee('1234')->assertDontSee('9900000000001234')->assertDontSee('Alamat Rahasia');
        $this->actingAs($this->user('kabupaten'))->post("/anggota/$m/nik")->assertForbidden();
        $this->get('/anggota')->assertDontSee('9900000000001234');
        $this->actingAs($this->user('admin'))->post("/anggota/$m/nik")->assertSessionHas('reveal');
        $this->assertDatabaseHas('silisda_audit', ['action' => 'nik_viewed', 'resource_id' => $m]);
    }

    public function test_duplicate_phone_rejected_and_transfer_recorded(): void
    {
        $this->region();
        $m = $this->member($this->a, ['phone' => '0812-3456-7890']);
        $data = ['village_id' => $this->b, 'name' => 'Lain', 'nik' => '9900000000009999', 'gender' => 'P', 'active' => 1, 'phone' => '+62 812 3456 7890'];
        $this->actingAs($this->user('kabupaten'))->post('/anggota/simpan', $data)->assertSessionHasErrors('phone');
        $this->post("/anggota/simpan/$m", ['village_id' => $this->b, 'name' => 'Pindah', 'gender' => 'L', 'active' => 1, 'phone' => '081234567890'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('silisda_member_events', ['member_id' => $m, 'kind' => 'penempatan']);
    }

    public function test_photo_is_reencoded_and_private(): void
    {
        $this->region();
        $photo = UploadedFile::fake()->createWithContent('foto.jpg', $this->jpeg().'MUATAN-TERSEMBUNYI');
        $this->actingAs($this->user('desa', $this->a))->post('/anggota/simpan', ['village_id' => $this->a, 'name' => 'Berfoto', 'nik' => '9900000000007777', 'gender' => 'L', 'active' => 1, 'photo' => $photo])->assertSessionHasNoErrors();
        $m = DB::table('members')->sole();
        $this->assertStringNotContainsString('MUATAN', Storage::disk('local')->get($m->photo_path));
        $this->get("/anggota/$m->id/foto")->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->user('desa', $this->b))->get("/anggota/$m->id/foto")->assertNotFound();
    }

    public function test_card_lifecycle_and_public_verification(): void
    {
        $this->region();
        $m = $this->member($this->a, ['name' => 'NAMA-RAHASIA']);
        $until = now()->addYear()->toDateString();
        $this->actingAs($this->user('desa', $this->a))->post('/kta/terbitkan', ['members' => [$m], 'valid_until' => $until])->assertForbidden();
        $county = $this->user('kabupaten');
        $this->actingAs($county)->post('/kta/terbitkan', ['members' => [$m], 'valid_until' => $until])->assertSessionHasNoErrors();
        $first = DB::table('silisda_cards')->sole();
        $see = fn ($token, $text) => $this->get('/kta/verifikasi/'.$token)->assertOk()->assertSee($text)->assertDontSee('NAMA-RAHASIA');
        $see($first->token, 'KTA berlaku');
        $pdf = $this->post('/kta/pdf', ['cards' => [$first->id]])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        // Menerbitkan ulang mencabut kartu lama.
        $this->post('/kta/terbitkan', ['members' => [$m], 'valid_until' => $until]);
        $see($first->token, 'KTA dicabut');
        $second = DB::table('silisda_cards')->where('status', 'aktif')->sole();
        $this->assertNotSame($first->card_no, $second->card_no);
        DB::table('silisda_cards')->where('id', $second->id)->update(['valid_until' => now()->subDay()->toDateString()]);
        $see($second->token, 'KTA kedaluwarsa');
        // Token draf lama tidak boleh tetap berlaku setelah kartu bernomor terbit.
        $see(DB::table('members')->value('card_token'), 'KTA tidak dikenal');
        $this->post("/kta/$second->id/cabut", ['reason' => 'Hilang saat bertugas'])->assertSessionHasNoErrors();
        $this->post('/kta/pdf', ['cards' => [$second->id]])->assertNotFound();
    }

    private function sheet(array $rows): UploadedFile
    {
        $book = new Spreadsheet;
        foreach ([array_values(MemberImport::COLUMNS), ...$rows] as $y => $row) {
            foreach ($row as $x => $v) {
                $book->getActiveSheet()->setCellValueExplicit([$x + 1, $y + 1], (string) $v, DataType::TYPE_STRING);
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, 'anggota.xlsx', null, null, true);
    }

    public function test_import_is_all_or_nothing_and_does_not_leak_nik(): void
    {
        $this->region();
        $row = fn ($code, $nik, $name = 'Impor') => [$code, $name, $nik, 'L', 'Kota', '1990-01-02', 'SMA/SMK', 'Tani', '', 'Alamat', 'Anggota', '2020-01-01', 'SK/1'];
        $this->actingAs($this->user('desa', $this->a));
        $bad = $this->sheet([$row('UJI-1A', '9900000000000101'), $row('UJI-1B', '9900000000000102'), $row('UJI-1A', '9900000000000101'), $row('UJI-1A', '12')]);
        $this->post('/anggota/impor', ['file' => $bad, 'apply' => 1])->assertRedirect('/anggota/impor');
        $result = session('import');
        $this->assertSame(0, $result['saved']);
        $this->assertSame([3, 4, 5], array_values(array_unique(array_column($result['errors'], 'row'))));
        $this->assertStringNotContainsString('9900000000000101', json_encode($result));
        $this->assertDatabaseCount('members', 0);
        $good = fn () => $this->sheet([$row('UJI-1A', '9900000000000101'), $row('UJI-1A', '9900000000000103')]);
        $this->post('/anggota/impor', ['file' => $good()]);
        $this->assertDatabaseCount('members', 0);
        $this->post('/anggota/impor', ['file' => $good(), 'apply' => 1]);
        $this->assertDatabaseCount('members', 2);
        $this->assertNotNull(DB::table('members')->value('reg_no'));
    }

    public function test_member_account_must_change_initial_password(): void
    {
        $this->region();
        $m = $this->member($this->a);
        $this->actingAs($this->user('desa', $this->a))->post("/anggota/$m/akun", ['email' => 'Baru@contoh.test', 'password' => 'sandi-awal-1'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['email' => 'baru@contoh.test', 'password' => 'sandi-awal-1'])->assertRedirect();
        $this->get('/portal')->assertRedirect('/akun');
        $this->post('/akun/kata-sandi', ['current_password' => 'sandi-awal-1', 'password' => 'sandi-baru-22', 'password_confirmation' => 'sandi-baru-22'])->assertSessionHasNoErrors();
        $this->get('/portal')->assertOk();
    }

    public function test_recap_numbers_agree_across_screen_and_excel(): void
    {
        $this->region();
        $u = $this->user('desa', $this->a);
        $r1 = $this->report($u, $this->a);
        $this->report($u, $this->a);
        $county = $this->user('kabupaten');
        $this->actingAs($county)->post("/laporan/$r1->id/verifikasi", ['status' => 'terverifikasi', 'note' => 'Sesuai']);
        $this->get('/rekap?kind=desa&period=bulanan')->assertOk()->assertSee('Desa UJI-1A');
        $file = $this->get('/rekap/unduh/xlsx?kind=desa&period=bulanan')->assertOk()->baseResponse->getFile()->getPathname();
        $rows = IOFactory::load($file)->getActiveSheet()->toArray();
        $row = collect($rows)->first(fn ($x) => in_array('Desa UJI-1A', $x, true));
        $this->assertSame([1, 1], [(int) $row[3], (int) $row[8]], 'satu terverifikasi, satu menunggu');
        $this->actingAs($this->user('desa', $this->b))->get('/rekap?kind=desa&village='.$this->a)->assertDontSee('<td>Desa UJI-1A', false);
    }
}
