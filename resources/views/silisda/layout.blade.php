@php($nav = auth()->check() ? \App\Support\Navigation::groups() : [])
@php($current = collect($nav)->map(fn ($g) => ($i = collect($g['items'])->firstWhere('active', true)) ? ['group' => $g['title']] + $i : null)->filter()->first())
@php($unread = auth()->check() ? \Illuminate\Support\Facades\DB::table('silisda_notifications')->where('user_id', auth()->id())->whereNull('read_at')->count() : 0)
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#0f3d33">
<title>@yield('title', $current['label'] ?? 'SI-LISDA') · SI-LISDA Tanah Bumbu</title>
<script nonce="{{ $cspNonce ?? '' }}">try{const t=localStorage.getItem('silisda-theme');if(t)document.documentElement.dataset.theme=t}catch(e){}</script>
<link rel="stylesheet" href="{{ asset('silisda.css') }}?v={{ config('silisda.version') }}"><link rel="manifest" href="{{ asset('silisda.webmanifest') }}"><link rel="icon" href="{{ asset('silisda-icon.svg') }}">
<script defer src="{{ asset('silisda-pwa.js') }}?v={{ config('silisda.version') }}"></script><script defer src="{{ asset('silisda-app.js') }}?v={{ config('silisda.version') }}"></script>
@stack('head')
</head>
<body class="{{ auth()->check() ? 'app' : 'guest' }}">
<a class="skip" href="#isi">Langsung ke isi</a>
@auth
<aside class="side" id="menu" aria-label="Menu utama">
<a class="brand" href="{{ route('home') }}"><img src="{{ asset('silisda-icon.svg') }}" alt="" width="36" height="36"><span><strong>SI-LISDA</strong><small>Satlinmas Satu Data</small></span></a>
<nav>@foreach($nav as $g)<details @if(($current['group'] ?? 'Utama') === $g['title'] || $loop->first) open @endif><summary>{{ $g['title'] }}</summary>
@foreach($g['items'] as $i)<a href="{{ $i['url'] }}" @if($i['active']) class="active" aria-current="page" @endif>@include('partials.icon',['name'=>$i['icon']])<span>{{ $i['label'] }}</span></a>
@endforeach</details>
@endforeach</nav>
</aside>
<div class="veil" data-menu-close></div>
<div class="page-wrap">
<header class="top">
<button class="ghost menu-btn" type="button" data-menu aria-controls="menu" aria-expanded="false" aria-label="Buka menu">@include('partials.icon',['name'=>'menu'])</button>
<nav class="crumb" aria-label="Jejak navigasi"><a href="{{ route('home') }}">Beranda</a>@if($current)<span>{{ $current['group'] }}</span><a href="{{ $current['url'] }}">{{ $current['label'] }}</a>@endif
@hasSection('crumb')<span aria-current="page">@yield('crumb')</span>@endif</nav>
<span class="net" data-net role="status" hidden></span>
<button class="ghost" type="button" data-theme-toggle aria-label="Ganti mode gelap atau terang">@include('partials.icon',['name'=>'moon'])</button>
<a class="ghost bell" href="{{ route('notifications') }}" aria-label="Notifikasi, {{ $unread }} belum dibaca">@include('partials.icon',['name'=>'bell'])@if($unread)<b>{{ $unread > 99 ? '99+' : $unread }}</b>@endif</a>
<a class="who" href="{{ route('account') }}"><strong>{{ auth()->user()->name }}</strong><small>{{ \App\Support\Scope::LABELS[auth()->user()->role] ?? auth()->user()->role }}</small></a>
<form method="post" action="{{ route('logout') }}" data-logout>@csrf<button class="ghost" aria-label="Keluar">@include('partials.icon',['name'=>'out'])</button></form>
</header>
<main id="isi">
@else
<main id="isi" class="login">
<div class="guest-brand"><img src="{{ asset('silisda-icon.svg') }}" alt="" width="52" height="52"><div><strong>SI-LISDA Ultimate</strong><small>Sistem Informasi Satlinmas Satu Data<br>Kabupaten Tanah Bumbu</small></div></div>
@endauth
@if(session('ok'))<p class="success" role="status">{{ session('ok') }}</p>@endif
@if(session('reveal'))<p class="notice" role="status">{{ session('reveal') }}</p>@endif
@if($errors->any())<div class="error" role="alert"><strong>Periksa kembali:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
@auth
<footer class="foot">SI-LISDA Ultimate {{ config('silisda.version') }} · Satpol PP dan Damkar Kabupaten Tanah Bumbu</footer>
</div>
@endauth
<dialog id="confirm"><p></p><form method="dialog"><button value="yes">Ya, lanjutkan</button> <button value="no" class="secondary">Batal</button></form></dialog>
@stack('scripts')
</body></html>
