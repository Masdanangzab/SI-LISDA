@php($nav = auth()->check() ? \App\Support\Navigation::groups() : [])
@php($current = collect($nav)->map(fn ($g) => ($i = collect($g['items'])->firstWhere('active', true)) ? ['group' => $g['title']] + $i : null)->filter()->first())
@php($tab = $current ? collect($current['tabs'])->firstWhere('active', true) : null)
@php($unread = auth()->check() ? \Illuminate\Support\Facades\DB::table('silisda_notifications')->where('user_id', auth()->id())->whereNull('read_at')->count() : 0)
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="@yield('robots','noindex,nofollow')">
<meta name="theme-color" content="#0b74b8">
<title>@yield('title', $tab['label'] ?? 'SI-LISDA') · SI-LISDA Tanah Bumbu</title>
<script nonce="{{ $cspNonce ?? '' }}">try{const t=localStorage.getItem('silisda-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
<link rel="stylesheet" href="{{ asset('silisda.css') }}?v={{ config('silisda.version') }}"><link rel="stylesheet" href="{{ asset('kta.css') }}?v={{ config('silisda.version') }}"><link rel="manifest" href="{{ asset('silisda.webmanifest') }}"><link rel="icon" href="{{ asset('silisda-icon.svg') }}">
<script defer src="{{ asset('silisda-pwa.js') }}?v={{ config('silisda.version') }}"></script><script defer src="{{ asset('silisda-app.js') }}?v={{ config('silisda.version') }}"></script>
@stack('head')
</head>
<body class="{{ auth()->check() ? 'app' : 'guest' }}">
<a class="skip" href="#isi">Langsung ke isi</a>
@auth
<aside class="side" id="menu" aria-label="Menu utama">
<a class="brand" href="{{ route('home') }}"><img src="{{ asset('silisda-icon.svg') }}" alt="" width="44" height="44"><span><strong>SI-LISDA</strong><small>Sistem Informasi Linmas<br>Satu Data</small></span></a>
<label class="find"><span>Cari menu</span><input type="search" data-menu-find placeholder="Cari menu, misalnya patroli" autocomplete="off"></label>
<nav data-menu-main>@foreach($nav as $g)<p class="sec">{{ $g['title'] }}</p>
@foreach($g['items'] as $i)<a href="{{ $i['url'] }}" @if($i['active']) class="active" @if(count($i['tabs']) === 1) aria-current="page" @endif @endif>@include('partials.icon',['name'=>$i['icon']])<span>{{ $i['label'] }}</span></a>
@endforeach @endforeach
<a href="{{ route('menu') }}" @if(request()->routeIs('menu')) class="active" aria-current="page" @endif>@include('partials.icon',['name'=>'menu'])<span>Semua menu</span></a></nav>
<nav data-menu-all hidden aria-label="Hasil pencarian menu">@foreach($nav as $g)@foreach($g['items'] as $i)@foreach($i['tabs'] as $t)<a href="{{ $t['url'] }}" data-words="{{ mb_strtolower($t['label'].' '.$i['label'].' '.$g['title'].' '.(\App\Http\Controllers\MenuController::WORDS[$t['label']] ?? '')) }}">@include('partials.icon',['name'=>$t['icon']])<span>{{ $t['label'] }}</span></a>
@endforeach @endforeach @endforeach<p class="sec" data-menu-none hidden>Menu tidak ditemukan.</p></nav>
</aside>
<div class="veil" data-menu-close></div>
<div class="page-wrap">
<header class="top">
<button class="ghost menu-btn" type="button" data-menu aria-controls="menu" aria-expanded="false" aria-label="Buka menu">@include('partials.icon',['name'=>'menu'])</button>
<nav class="crumb" aria-label="Jejak navigasi"><a href="{{ route('home') }}">Beranda</a>@if($current)@if(count($current['tabs']) > 1 && ! in_array($current['label'], ['Beranda', $tab['label']], true))<span>{{ $current['label'] }}</span>@endif<a href="{{ $tab['url'] }}">{{ $tab['label'] }}</a>@endif
@hasSection('crumb')<span aria-current="page">@yield('crumb')</span>@endif</nav>
<span class="net" data-net role="status" hidden></span>
<button class="ghost" type="button" data-theme-toggle aria-label="Ganti mode gelap atau terang">@include('partials.icon',['name'=>'moon'])</button>
<a class="ghost bell" href="{{ route('notifications') }}" aria-label="Notifikasi, {{ $unread }} belum dibaca">@include('partials.icon',['name'=>'bell'])@if($unread)<b>{{ $unread > 99 ? '99+' : $unread }}</b>@endif</a>
<a class="who" href="{{ route('account') }}"><i aria-hidden="true">{{ mb_strtoupper(collect(explode(' ', auth()->user()->name))->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) }}</i><span><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\Scope::LABELS[auth()->user()->role] ?? auth()->user()->role }}</small></span></a>
<form method="post" action="{{ route('logout') }}" data-logout>@csrf<button class="ghost" aria-label="Keluar">@include('partials.icon',['name'=>'out'])</button></form>
</header>
<main id="isi">
@if($current && count($current['tabs']) > 1)<nav class="subtabs no-print" aria-label="{{ $current['label'] }}">@foreach($current['tabs'] as $t)<a href="{{ $t['url'] }}" @if($t['active']) aria-current="page" @endif>{{ $t['label'] }}</a>@endforeach</nav>@endif
@else
<div class="hero"><h2>Layanan Trantibum dan Linmas Tanah Bumbu</h2><p>Laporan, anggota, dan kegiatan Linmas dalam satu data.</p>@include('partials.hero-image')</div>
<main id="isi" class="login">
<div class="guest-brand"><a href="{{ route('home') }}"><img src="{{ asset('silisda-logo.svg') }}" alt="SI-LISDA, Sistem Informasi Linmas Satu Data" width="290" height="68"></a></div>
@endauth
@if(session('ok'))<p class="success" role="status">{{ session('ok') }}</p>@endif
@if(session('reveal'))<p class="notice" role="status">{{ session('reveal') }}</p>@endif
@if($errors->any())<div class="error" role="alert"><strong>Periksa kembali:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
@guest<p class="credit">Satpol PP dan Damkar Kabupaten Tanah Bumbu<br><b>{{ config('silisda.credit') }}</b></p>@endguest
</main>
@auth
<footer class="foot"><span>SI-LISDA, Sistem Informasi Linmas Satu Data. Versi {{ config('silisda.version') }}</span><span><b>{{ config('silisda.credit') }}</b></span></footer>
</div>
<nav class="tabs no-print" aria-label="Menu cepat">@foreach(\App\Support\Navigation::tabs() as $t)<a href="{{ $t['url'] }}" @if($t['active']) aria-current="page" @endif>@include('partials.icon',['name'=>$t['icon']])<span>{{ $t['label'] }}</span></a>@endforeach<button type="button" data-menu aria-controls="menu">@include('partials.icon',['name'=>'menu'])<span>Menu</span></button></nav>
@endauth
<dialog id="confirm"><p></p><form method="dialog"><button value="yes">Ya, lanjutkan</button> <button value="no" class="secondary">Batal</button></form></dialog>
@stack('scripts')
</body></html>
