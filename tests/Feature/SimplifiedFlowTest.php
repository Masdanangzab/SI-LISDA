<?php

namespace Tests\Feature;

use App\Support\Navigation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** Menu ringkas, pekerjaan tertunda, formulir pendek, dan pemeriksaan berurutan. */
class SimplifiedFlowTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_short_sidebar_still_reaches_every_page(): void
    {
        $this->region();
        foreach (['admin' => 49, 'desa' => 35] as $role => $pages) {
            $this->actingAs($this->user($role, $role === 'desa' ? $this->a : null))->get('/menu')->assertOk();
            $hubs = collect(Navigation::groups())->flatMap(fn ($g) => $g['items']);
            $tabs = $hubs->flatMap(fn ($h) => $h['tabs']);
            $this->assertLessThanOrEqual(20, $hubs->count());
            $this->assertGreaterThanOrEqual($pages, $tabs->count(), $role);
            $this->assertSame($tabs->count(), $tabs->unique('url')->count());
        }
        $this->get('/modul/lapangan')->assertOk()->assertSee('class="subtabs', false)->assertSeeInOrder(['class="subtabs', 'aria-current="page"', 'Laporan lapangan</a>'], false);
    }

    public function test_report_chooser_only_offers_what_the_account_may_write(): void
    {
        $this->region();
        $this->actingAs($this->user('kepala_pelaksana', $this->a))->get('/buat-laporan')->assertOk()->assertSee('/modul/kegiatan/tambah')->assertDontSee('/modul/anggaran/tambah');
        $this->actingAs($this->user('posyandu', $this->a))->get('/buat-laporan')->assertOk()->assertSee('/modul/posyandu/tambah')->assertDontSee('/modul/kegiatan/tambah');
        $this->actingAs($this->user('pimpinan'))->get('/buat-laporan')->assertForbidden();
    }

    public function test_title_is_written_automatically_and_reports_can_be_copied(): void
    {
        $this->region();
        $u = $this->user('desa', $this->a);
        $r = $this->report($u, $this->a, ['title' => '', 'record_date' => '2026-12-05']);
        $this->assertSame('Patroli Desa UJI-1A, 05 Desember 2026', $r->title);
        $this->get('/modul/kegiatan/tambah?salin='.$r->id)->assertOk()->assertSee('disalin dari laporan '.$r->report_no)->assertSee('Aman')->assertDontSee('2026-12-05');
        $this->actingAs($this->user('desa', $this->b))->get('/modul/kegiatan/tambah?salin='.$r->id)->assertOk()->assertDontSee($r->report_no);
        // Nama barang, pos, dan dokumen tetap wajib.
        $this->actingAs($u)->post('/modul/sarpras/simpan', ['village_id' => $this->a, 'title' => '', 'record_date' => now()->toDateString(), 'details' => ['jenis' => 'Senter', 'jumlah' => 1, 'kondisi' => 'baik', 'sumber' => 'hibah']])->assertSessionHasErrors('title');
    }

    public function test_checking_moves_to_the_next_waiting_report(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        [$r1, $r2] = [$this->report($desa, $this->a), $this->report($desa, $this->a)];
        $county = $this->user('kabupaten');
        $this->actingAs($county)->post("/laporan/$r1->id/verifikasi", ['status' => 'perbaikan', 'lanjut' => 1])->assertSessionHasErrors('note');
        $this->post("/laporan/$r1->id/verifikasi", ['status' => 'terverifikasi', 'lanjut' => 1])->assertRedirect("/laporan/$r2->id");
        $this->assertDatabaseHas('silisda_records', ['id' => $r1->id, 'verify_status' => 'terverifikasi', 'verify_note' => 'Diperiksa dan disetujui.']);
        $this->post("/laporan/$r2->id/verifikasi", ['status' => 'perbaikan', 'note' => 'Foto kurang jelas', 'lanjut' => 1])->assertRedirect('/laporan');
        $this->actingAs($desa)->get('/')->assertOk()->assertSee('Yang perlu dikerjakan')->assertSee('laporan perlu diperbaiki')->assertDontSee('laporan menunggu Anda periksa');
    }

    public function test_members_without_photo_can_be_listed(): void
    {
        $this->region();
        [$a, $b] = [$this->member($this->a, ['name' => 'Tanpa Foto']), $this->member($this->a, ['name' => 'Punya Foto'])];
        DB::table('members')->where('id', $b)->update(['photo_path' => 'member-photos/x.jpg']);
        $this->actingAs($this->user('desa', $this->a))->get('/anggota?foto=belum')->assertOk()->assertSee('Tanpa Foto')->assertDontSee('Punya Foto');
    }
}
