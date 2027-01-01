@extends('silisda.layout')
@section('title','WhatsApp')
@section('content')
<h1>Laporan WhatsApp</h1><p class="muted">{{ $registered }} anggota aktif memiliki nomor WhatsApp terdaftar. Isi pesan tidak ditampilkan di halaman ini.</p>
<div class="grid">@foreach($counts as $l=>$c)<div class="card">{{ $l }}<div class="metric">{{ $c->sum() }}</div><small>{{ $c->map(fn($n,$k)=>$n.' '.$k)->implode(', ') ?: 'Belum ada' }}</small></div>@endforeach</div>
<div class="split"><section><h2>Perlu diproses ulang</h2>@php($any = false)@foreach($failed as $kind=>$rows)@foreach($rows as $f)@php($any = true)<p><strong>{{ ucfirst($kind) }} #{{ $f->id }}</strong> · {{ $f->attempts }} percobaan · {{ $f->at }}<br><small>{{ $f->error }}</small></p><form class="compact" method="post" action="{{ route('whatsapp.retry',[$kind,$f->id]) }}">@csrf<button class="secondary">Ulangi</button></form>@endforeach @endforeach
@unless($any)@include('partials.empty',['icon'=>'check','title'=>'Tidak ada kegagalan'])@endunless</section>
<section><h2>Konfigurasi</h2><dl class="facts">@foreach($config as $l=>$ok)<dt>{{ $l }}</dt><dd><span class="tag {{ $ok?'good':'warn' }}">{{ $ok?'Terisi':'Belum' }}</span></dd>@endforeach</dl><p class="muted">Nilainya diatur pada berkas .env server. Alamat webhook: <code>{{ url('/api/whatsapp/webhook') }}</code></p></section></div>
@endsection
