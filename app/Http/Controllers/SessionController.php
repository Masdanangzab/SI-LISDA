<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class SessionController extends Controller {
 public function login(Request $r){$v=$r->validate(['email'=>'required|email|max:191','password'=>'required|string|max:256']);if(!Auth::attempt(['email'=>strtolower($v['email']),'password'=>$v['password'],'active'=>true]))return back()->withErrors(['email'=>'Email atau kata sandi tidak sesuai.'])->onlyInput('email');$r->session()->regenerate();return redirect()->route('home');}
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
}
