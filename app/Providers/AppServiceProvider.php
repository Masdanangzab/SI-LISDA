<?php

namespace App\Providers;

use App\Models\User;
use App\Support\Scope;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $valid = fn (User $u) => $u->active
            && Scope::valid((string) $u->role, $u->district_id === null ? null : (int) $u->district_id, $u->village_id === null ? null : (int) $u->village_id)
            && (($u->role === 'anggota') === ($u->member_id !== null));

        foreach (array_keys(Scope::ABILITIES) as $ability) {
            Gate::define($ability, fn (User $u) => $valid($u) && Scope::can($u->role, $ability));
        }
        // Koreksi modul oleh kepala pelaksana dibatasi pada modul operasional.
        Gate::define('edit-module', fn (User $u, string $module) => $valid($u) && Scope::can($u->role, 'edit-records') && Scope::reaches($u->role, $module)
            && ($u->role !== 'kepala_pelaksana' || in_array($module, Scope::KEPALA_MODULES, true)));

        Paginator::defaultView('partials.pages');

        RateLimiter::for('login', fn (Request $r) => [
            Limit::perMinute(5)->by('ip:'.$r->ip().'|'.strtolower((string) $r->input('email'))),
            Limit::perMinute(100)->by('ip:'.$r->ip()), // satu kantor atau operator seluler sering berbagi satu alamat IP,
        ]);
        RateLimiter::for('whatsapp', fn (Request $r) => Limit::perMinute((int) config('whatsapp.rate_per_minute'))->by('wa:'.$r->ip()));
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(60)->by('api:'.($r->user()?->id ?? $r->ip())));
    }
}
