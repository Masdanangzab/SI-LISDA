<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0b74b8">
<title>@yield('title') · SI-LISDA Tanah Bumbu</title><meta name="description" content="@yield('description','Layanan ketenteraman, ketertiban umum, dan pelindungan masyarakat Kabupaten Tanah Bumbu.')">
<script nonce="{{ $cspNonce ?? '' }}">try{const t=localStorage.getItem('silisda-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
<link rel="stylesheet" href="{{ asset('silisda.css') }}?v={{ config('silisda.version') }}"><link rel="manifest" href="{{ asset('silisda.webmanifest') }}"><link rel="icon" href="{{ asset('silisda-icon.svg') }}">
<script defer src="{{ asset('silisda-pwa.js') }}?v={{ config('silisda.version') }}"></script><script defer src="{{ asset('silisda-app.js') }}?v={{ config('silisda.version') }}"></script>
</head>
<body class="public">
<a class="skip" href="#isi">Langsung ke isi</a>
<header class="pub-top"><a class="pub-brand" href="{{ route('home') }}"><img src="{{ asset('silisda-icon.svg') }}" alt="" width="42" height="42"><span><strong>SI-LISDA</strong><small>Sistem Informasi Linmas Satu Data</small></span></a>
<nav aria-label="Menu utama"><a href="{{ route('education') }}">Edukasi</a>@if(config('ultimate.public_intake'))<a href="{{ route('public.intake') }}">Aduan</a>@endif<a class="btn" href="{{ auth()->check() ? route('home') : route('login') }}">{{ auth()->check() ? 'Dashboard' : 'Masuk' }}</a></nav></header>
<main id="isi">@yield('content')</main>
<footer class="pub-foot"><div><strong>Satpol PP dan Damkar Kabupaten Tanah Bumbu</strong><p>Keadaan darurat: <a href="tel:112">hubungi 112</a></p></div><p>SI-LISDA, Sistem Informasi Linmas Satu Data<br><b>{{ config('silisda.credit') }}</b></p></footer>
</body></html>
