@extends('silisda.layout')
@section('title','Verifikasi dua langkah')
@section('content')
<section><h1>Verifikasi dua langkah</h1><p>Masukkan kode 6 angka dari aplikasi autentikator Anda.</p><form method="post" action="{{ route('mfa.check') }}">@csrf<label for="code">Kode</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required autofocus><button>Verifikasi</button></form><p class="muted">Kehilangan perangkat? Hubungi administrator.</p></section>
@endsection
