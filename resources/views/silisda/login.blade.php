@extends('silisda.layout')
@section('title','Masuk')
@section('content')
<section><h1>Selamat datang</h1><p class="muted">Masuk sebagai petugas atau anggota Linmas.</p><form method="post" action="{{ route('login') }}">@csrf<label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus><label for="password">Kata sandi</label><input id="password" type="password" name="password" autocomplete="current-password" required><button style="width:100%">Masuk</button></form></section>
@if(config('ultimate.public_intake'))<p><a href="{{ route('public.intake') }}">Sampaikan aduan masyarakat</a></p>@endif
@endsection
