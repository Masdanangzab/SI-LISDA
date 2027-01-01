<?php

namespace Tests\Feature;

use App\Http\Controllers\RecapController;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Membuka setiap halaman GET untuk setiap peran dengan data sintetis lengkap. */
class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_opens_for_every_role(): void
    {
        Storage::fake('local');
        $this->seed(DemoSeeder::class);
        config(['ultimate.public_intake' => true]);
        $home = (int) User::where('role', 'desa')->value('village_id');
        $member = (int) User::where('role', 'anggota')->value('member_id');
        $rec = fn (string $m) => (int) DB::table('silisda_records')->where('village_id', $home)->where('module', $m)->value('id');
        $ids = ['members.show' => $member, 'members.edit' => $member, 'members.photo' => $member, 'card' => $member, 'ultimate.assignment' => DB::table('silisda_assignments')->value('id'), 'ops.assignment.pdf' => DB::table('silisda_assignments')->where('status', 'issued')->value('id'),
            'ultimate.post' => $rec('poskamling'), 'ultimate.download' => DB::table('silisda_documents')->where('village_id', $home)->value('id'), 'admin.village.edit' => $home, 'portal.report' => DB::table('silisda_records')->where('member_id', $member)->value('id'), 'notifications.open' => 0, 'silisda.ipm.download' => 0,
            'cases.show' => $case = DB::table('silisda_cases')->where('village_id', $home)->where('stage', 'sp1')->value('id'), 'articles.edit' => DB::table('silisda_articles')->value('id')];
        // 404 yang memang diharapkan: foto belum diunggah, notifikasi dan bukti IPM tidak ada.
        $missing = ['members.photo', 'notifications.open', 'silisda.ipm.download'];
        $opened = [];
        $problems = [];
        foreach (User::orderBy('id')->get() as $user) {
            $this->actingAs($user);
            foreach (Route::getRoutes() as $route) {
                $name = $route->getName();
                if (! in_array('GET', $route->methods(), true) || ! $name || in_array($name, ['login', 'mfa', 'storage.local', 'card.verify', 'sanctum.csrf-cookie'], true) || str_starts_with($route->uri(), 'api/')) {
                    continue;
                }
                $variants = match (true) {
                    str_starts_with($name, 'silisda.ipm.') && str_contains($route->uri(), '{ipm}') => [['ipm' => DB::table('silisda_ipm_reports')->value('id')] + (str_contains($route->uri(), '{id}') ? ['id' => 0] : [])],
                    str_contains($route->uri(), '{module}') => array_map(fn ($m) => ['module' => $m] + (str_contains($route->uri(), '{id}') ? ['id' => $rec($m)] : []), array_keys(config('silisda.modules'))),
                    str_contains($route->uri(), '{layer}') => [['layer' => 'gangguan'], ['layer' => 'keaktifan'], ['layer' => 'poskamling']],
                    str_contains($route->uri(), '{format}') => [['format' => 'xlsx'], ['format' => 'pdf']],
                    str_starts_with($name, 'reports.') && str_contains($route->uri(), '{id}') => array_map(fn ($m) => ['id' => $rec($m)], $name === 'reports.show' ? array_keys(config('silisda.modules')) : ['kegiatan']),
                    $name === 'activity.pdf' => [['id' => $rec('kegiatan')]],
                    $name === 'recap' => array_map(fn ($k) => ['kind' => $k, 'period' => 'tahunan'], array_keys(RecapController::KINDS)),
                    $name === 'cases.letter' => [['id' => $case, 'step' => DB::table('silisda_case_steps')->where('case_id', $case)->where('stage', 'sp1')->value('id')]],
                    $name === 'education.read' => [['slug' => 'siaga-banjir']],
                    str_contains($route->uri(), '{id}') => [['id' => $ids[$name] ?? $this->fail('Contoh ID belum ditentukan: '.$name)]],
                    default => [[]],
                };
                foreach ($variants as $params) {
                    RateLimiter::clear('x');
                    cache()->flush();
                    $r = $this->get(route($name, $params));
                    $status = $r->getStatusCode();
                    $label = $user->role.' '.$name.' '.json_encode($params).' => '.$status;
                    if ($status === 200) {
                        $opened[$name] = true;
                        $type = (string) $r->headers->get('Content-Type');
                        if (str_contains($type, 'text/html') && preg_match('/@(if|endif|foreach|endforeach|can|endcan|include|php|csrf|selected)\b/', (string) $r->getContent(), $m)) {
                            $problems[] = $label.' direktif mentah '.$m[0];
                        }
                    } elseif (! in_array($status, [302, 403], true) && ! ($status === 404 && in_array($name, [...$missing, 'portal.report'], true)) && ! ($status === 404 && $user->role === 'posyandu' && in_array($name, ['reports.show', 'reports.pdf', 'ultimate.download'], true))) {
                        $problems[] = $label.' '.mb_substr((string) ($r->exception?->getMessage()), 0, 200);
                    }
                }
            }
        }
        $this->assertSame([], $problems);
        $never = collect(Route::getRoutes())->filter(fn ($r) => in_array('GET', $r->methods(), true) && $r->getName() && ! str_starts_with($r->uri(), 'api/'))->map(fn ($r) => $r->getName())->diff(array_keys($opened))->diff([...$missing, 'silisda.ipm.home', 'login', 'mfa', 'storage.local', 'card.verify', 'sanctum.csrf-cookie'])->values()->all();
        $this->assertSame([], $never, 'Halaman yang tidak pernah terbuka untuk peran mana pun');
    }
}
