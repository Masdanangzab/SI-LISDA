<?php

namespace Tests\Feature;

use App\Support\Periode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsSatlinmas;
use Tests\TestCase;

/** Pilihan bulan dan tahun berlaku untuk tahun mana pun, bukan hanya tahun peluncuran. */
class PeriodeTest extends TestCase
{
    use BuildsSatlinmas, RefreshDatabase;

    public function test_year_list_follows_data_and_the_running_year(): void
    {
        $this->region();
        $this->travelTo('2041-06-01');
        $this->assertSame(range(2041, 2046), Periode::years());
        $this->assertContains(2077, Periode::years(2077));
        \Illuminate\Support\Once::flush();
        $this->record($this->a, '2029-03-04', 'Lama');
        $this->assertSame(range(2029, 2046), Periode::years());
    }

    public function test_month_and_year_filter_every_list_in_any_year(): void
    {
        $this->region();
        foreach (['2027-02-28' => 'FEB-DUATUJUH', '2032-02-29' => 'KABISAT-DUADUA', '2032-11-30' => 'NOV-DUADUA', '2058-01-01' => 'JAN-LIMADELAPAN'] as $d => $t) {
            $this->record($this->a, $d, $t);
        }
        $this->actingAs($this->user('kabupaten'));
        foreach (['/laporan', '/modul/kegiatan'] as $url) {
            $this->get("$url?tahun=2032&bulan=2")->assertOk()->assertSee('KABISAT-DUADUA')->assertDontSee('NOV-DUADUA')->assertDontSee('FEB-DUATUJUH');
            $this->get("$url?tahun=2032&bulan=")->assertOk()->assertSee('KABISAT-DUADUA')->assertSee('NOV-DUADUA')->assertDontSee('JAN-LIMADELAPAN');
            $this->get("$url?tahun=2058&bulan=")->assertOk()->assertSee('JAN-LIMADELAPAN')->assertDontSee('NOV-DUADUA');
            $this->get("$url?tahun=&bulan=")->assertOk()->assertSee('FEB-DUATUJUH')->assertSee('JAN-LIMADELAPAN');
            $this->get("$url?tahun=abc&bulan=77")->assertOk()->assertSee('FEB-DUATUJUH');
        }
        $csv = $this->get('/modul/kegiatan/ekspor?tahun=2032&bulan=11')->assertOk()->streamedContent();
        $this->assertStringContainsString('NOV-DUADUA', $csv);
        $this->assertStringNotContainsString('KABISAT-DUADUA', $csv);
    }

    public function test_map_shows_every_report_without_a_period_and_only_the_chosen_year_with_one(): void
    {
        $this->region();
        $desa = $this->user('desa', $this->a);
        $this->report($desa, $this->a, ['title' => 'Titik lama', 'record_date' => now()->subYears(3)->toDateString()]);
        $this->report($desa, $this->a, ['title' => 'Titik kini']);
        $this->assertCount(2, $this->get('/gis/data')->assertOk()->json('points'));
        $this->assertCount(2, $this->get('/gis/data?from=&to=&tahun=&bulan=')->assertOk()->json('points'));
        $this->assertSame(['Titik kini'], array_column($this->get('/gis/data?tahun='.now()->year)->assertOk()->json('points'), 'title'));
    }

    public function test_recaps_follow_the_chosen_month_and_year(): void
    {
        $this->region();
        $this->actingAs($this->user('kabupaten'));
        foreach ([['bulanan', 2, '2032-02-01', '2032-02-29'], ['triwulanan', 11, '2032-10-01', '2032-12-31'], ['semester', 5, '2032-01-01', '2032-06-30'], ['tahunan', 5, '2032-01-01', '2032-12-31']] as [$p, $m, $from, $to]) {
            $this->get("/rekap?period=$p&bulan=$m&tahun=2032")->assertOk()->assertViewHas('from', $from)->assertViewHas('to', $to);
        }
        $this->get('/rekap?period=harian&bulan=2&tahun=2032&date=2035-07-09')->assertOk()->assertViewHas('from', '2035-07-09');
        foreach (['/posyandu/rekap', '/kualitas-data', '/v3/iks'] as $url) {
            $this->get("$url?bulan=3&tahun=2044")->assertOk()->assertViewHas('month', '2044-03');
        }
        $this->get('/penertiban?bulan=3&tahun=2044')->assertOk()->assertSee('value="2044-03-31"', false);
    }

    /** MySQL dan MariaDB menolak TIMESTAMP setelah 19 Januari 2038; semua kolom waktu harus melewatinya. */
    public function test_reports_sessions_and_cache_still_work_after_2038(): void
    {
        $this->region();
        $this->travelTo('2045-08-17 09:00:00');
        $desa = $this->user('desa', $this->a);
        $item = $this->report($desa, $this->a, ['title' => 'Patroli masa depan']);
        $this->assertSame('SL-2045-000001', $item->report_no);
        $this->actingAs($this->user('kabupaten'))->get('/laporan?tahun=2045&bulan=8')->assertOk()->assertSee('Patroli masa depan');
        $this->get('/')->assertOk();
        DB::table('sessions')->insert(['id' => 'uji', 'payload' => '', 'last_activity' => now()->timestamp]);
        DB::table('cache')->insert(['key' => 'uji', 'value' => '1', 'expiration' => now()->addYear()->timestamp]);
        $this->assertSame(now()->timestamp, (int) DB::table('sessions')->where('id', 'uji')->value('last_activity'));
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (\Illuminate\Support\Facades\Schema::getTableListing(DB::getDatabaseName(), false) as $t) {
                $this->assertNotContains('timestamp', array_column(\Illuminate\Support\Facades\Schema::getColumns($t), 'type_name'), $t);
            }
        }
    }

    private function record(int $village, string $date, string $title): void
    {
        DB::table('silisda_records')->insert(['village_id' => $village, 'module' => 'kegiatan', 'title' => $title, 'record_date' => $date, 'details' => '{"jenis":"patroli"}', 'verify_status' => 'terverifikasi', 'created_at' => now(), 'updated_at' => now()]);
    }
}
