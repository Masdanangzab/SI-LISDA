@extends('silisda.layout')
@section('title','Ruang kendali')
@section('content')
<div class="wall" id="wall" data-feed="{{ route('screen.feed') }}" data-report="{{ url('/laporan/0') }}">
<div class="head"><div><h1>Ruang kendali Satlinmas</h1><p class="muted" data-at role="status">Memuat data…</p></div><div><button type="button" class="secondary" data-fullscreen="#wall">Layar penuh</button> <a class="btn secondary" href="{{ route('gis') }}">Buka peta</a></div></div>
<div class="grid" data-metrics>@for($i=0;$i<6;$i++)<div class="card"><div class="skeleton"></div><div class="skeleton" style="height:42px;margin-top:8px"></div></div>@endfor</div>
<div class="grid two"><section><h2>Kasus terbuka</h2><div class="table"><table><thead><tr><th>Nomor</th><th>Kejadian</th><th>Wilayah</th><th>Prioritas</th><th>Penanganan</th></tr></thead><tbody data-cases><tr><td colspan="5"><div class="skeleton"></div></td></tr></tbody></table></div></section>
<section><h2>Laporan masuk</h2><div class="table"><table><thead><tr><th>Nomor</th><th>Judul</th><th>Wilayah</th><th>Status</th></tr></thead><tbody data-recent><tr><td colspan="4"><div class="skeleton"></div></td></tr></tbody></table></div></section></div>
<p class="muted">Data diperbarui otomatis setiap 30 detik. Layar ini bukan pusat panggilan 112.</p>
</div>
@endsection
