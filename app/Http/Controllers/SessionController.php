<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function login(Request $r)
    {
        $v = $r->validate(['email' => 'required|email|max:191', 'password' => 'required|string|max:256']);
        if (! Auth::validate(['email' => strtolower($v['email']), 'password' => $v['password'], 'active' => true])) {
            $known = User::where('email', strtolower($v['email']))->value('id');
            Audit::log('login_failed', 'user', $known, $known);

            return back()->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])->onlyInput('email');
        }
        $user = User::where('email', strtolower($v['email']))->firstOrFail();
        if ($user->totp_enabled_at) {
            $r->session()->regenerate();
            $r->session()->put('mfa', ['id' => $user->id, 'until' => now()->addMinutes(5)->timestamp]);

            return redirect()->route('mfa');
        }

        return $this->enter($r, $user);
    }

    public function mfa(Request $r)
    {
        return $this->pending($r) ? view('silisda.mfa') : redirect()->route('login');
    }

    public function mfaCheck(Request $r)
    {
        $v = $r->validate(['code' => 'required|digits:6']);
        $id = $this->pending($r);
        if (! $id) {
            return redirect()->route('login');
        }
        $ok = DB::transaction(function () use ($id, $v) {
            $u = DB::table('users')->where('id', $id)->where('active', true)->lockForUpdate()->first();
            $step = $u && $u->totp_secret ? Totp::verify(Crypt::decryptString($u->totp_secret), $v['code'], $u->totp_last_step) : null;
            if ($step === null) {
                return false;
            }
            DB::table('users')->where('id', $id)->update(['totp_last_step' => $step]);

            return true;
        });
        if (! $ok) {
            Audit::log('mfa_failed', 'user', $id, $id);
            throw ValidationException::withMessages(['code' => 'Kode tidak sesuai atau sudah dipakai.']);
        }
        $r->session()->forget('mfa');

        return $this->enter($r, User::findOrFail($id));
    }

    public function account(Request $r)
    {
        $user = $r->user();
        $secret = null;
        if (! $user->totp_enabled_at && ! $user->member_id) {
            $secret = $r->session()->get('totp_setup') ?? Totp::secret();
            $r->session()->put('totp_setup', $secret);
        }

        return view('silisda.account', ['user' => $user, 'secret' => $secret, 'qr' => $secret ? \App\Support\Cards::qr(Totp::uri($secret, $user->email), 180) : null]);
    }

    public function password(Request $r)
    {
        $v = $r->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:'.($r->user()->member_id ? 10 : 14).'|max:72|confirmed|different:current_password']);
        $user = $r->user();
        $user->forceFill(['password' => $v['password'], 'must_change_password' => false])->save();
        Auth::logoutOtherDevices($v['password']);
        DB::table('sessions')->where('user_id', $user->id)->where('id', '<>', $r->session()->getId())->delete();
        $user->tokens()->delete();
        Audit::log('password_changed', 'user', $user->id);

        return back()->with('ok', 'Kata sandi diganti. Perangkat lain telah dikeluarkan.');
    }

    public function mfaEnable(Request $r)
    {
        $v = $r->validate(['code' => 'required|digits:6', 'current_password' => 'required|current_password']);
        $secret = $r->session()->get('totp_setup') ?? abort(409);
        $step = Totp::verify($secret, $v['code']) ?? throw ValidationException::withMessages(['code' => 'Kode tidak sesuai. Periksa jam perangkat Anda.']);
        $r->user()->forceFill(['totp_secret' => Crypt::encryptString($secret), 'totp_enabled_at' => now(), 'totp_last_step' => $step])->save();
        $r->session()->forget('totp_setup');
        Audit::log('mfa_enabled', 'user', $r->user()->id);

        return back()->with('ok', 'Verifikasi dua langkah aktif.');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function pending(Request $r): ?int
    {
        $p = $r->session()->get('mfa');

        return is_array($p) && $p['until'] > now()->timestamp ? (int) $p['id'] : null;
    }

    private function enter(Request $r, User $user)
    {
        Auth::login($user);
        $r->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        Audit::log('login', 'user', $user->id);

        return redirect()->route('home');
    }
}
