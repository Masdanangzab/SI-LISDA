@extends('silisda.layout')
@section('title','Masuk')
@section('content')<section><h2>Masuk ke SI-LISDA</h2><p class="muted">Akses terbatas untuk petugas berwenang.</p><form method="post" action="{{ route('login') }}">@csrf<label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required><label for="password">Kata sandi</label><input id="password" type="password" name="password" autocomplete="current-password" required><button>Masuk</button></form></section>@endsection
