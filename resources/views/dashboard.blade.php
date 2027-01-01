@extends('silisda.layout')
@section('title','Dashboard')
@section('content')
@php($fmt = fn ($n) => number_format($n, 0, ',', '.'))
<div class="head"><div><h1>Dashboard Satlinmas</h1><p class="muted">{{ \Carbon\Carbon::parse($filter['from'])->translatedFormat('d F Y') }} sampai {{ \Carbon\Carbon::parse($filter['to'])->translatedFormat('d F Y') }}. Angka kegiatan hanya menghitung laporan terverifikasi.</p></div>
@can('edit-silisda')<a class="btn" href="{{ route('records.new','kegiatan') }}">Catat kegiatan</a>@endcan</div>
<section><form class="filters" method="get"><div><label for="from">Dari</label><input id="from" type="date" name="from" value="{{ $filter['from'] }}"></div><div><label for="to">Sampai</label><input id="to" type="date" name="to" value="{{ $filter['to'] }}"></div>@include('partials.region-filter')<button>Terapkan</button></form></section>
<div class="grid">
@foreach(array_filter([
 ['Anggota aktif',$s['active'],$fmt($s['inactive']).' nonaktif', auth()->user()->can('view-members') ? route('members',['status'=>'aktif']) : null],
 ['Kegiatan',$s['activities'],$fmt($s['patrols']).' patroli/ronda, '.$fmt($s['guards']).' pengamanan',route('records','kegiatan')],
 ['Peningkatan kapasitas',$s['training'],'Pelatihan dan pembinaan',route('records','kapasitas')],
 ['Poskamling aktif',$s['posts_active'],'dari '.$fmt($s['posts']).' terdaftar',route('records','poskamling')],
 ['Menunggu verifikasi',$s['pending'],'Semua periode',route('reports.index',['status'=>'menunggu'])],
 ['Kasus terbuka',$s['open_cases'],$fmt($s['emergencies']).' kejadian darurat pada periode ini',route('records','aduan')],
]) as [$l,$n,$t,$u])<{{ $u?'a':'div' }} class="card" @if($u) href="{{ $u }}" @endif>{{ $l }}<div class="metric">{{ $fmt($n) }}</div><small>{{ $t }}</small></{{ $u?'a':'div' }}>
@endforeach
@if($iks)<a class="card" href="{{ route('v3.iks',['month'=>$iks['period']]) }}">Indeks keaktifan (pilot)<div class="metric">{{ number_format($iks['avg'],1,',','.') }}</div><small>Rata-rata {{ $iks['n'] }} desa, {{ $iks['period'] }}. Belum resmi.</small></a>@endif
@if($ipm)<a class="card" href="{{ route('silisda.ipm.index') }}">IPM 2026<div class="metric">28</div><small>indikator · status {{ $ipm->status }}</small></a>@endif
</div>
<div class="split">
<section><h2>Kegiatan per bulan</h2>@include('partials.chart-monthly')</section>
<section><h2>Kegiatan menurut jenis</h2>@php(arsort($s['kinds']))@php($top = array_slice($s['kinds'],0,8,true))@php($rest = array_sum($s['kinds']) - array_sum($top))
@if($top)@php($mx = max($top))@foreach($top + ($rest ? ['jenis lain'=>$rest] : []) as $k=>$n)<div class="hbar"><span>{{ ucfirst(str_replace('_',' ',$k)) }}</span><span class="t"><i style="width:{{ min(100,round($n/$mx*100)) }}%"></i></span><b>{{ $fmt($n) }}</b></div>@endforeach
@else @include('partials.empty',['icon'=>'activity','title'=>'Belum ada kegiatan terverifikasi','text'=>'Periksa laporan yang masih menunggu verifikasi.'])@endif</section>
</div>
<div class="split">
<section><h2>Rekap per {{ $byDistrict==='district'?'kecamatan':'desa/kelurahan' }}</h2><div class="table"><table><thead><tr><th>Wilayah</th><th class="num">Anggota aktif</th><th class="num">Kegiatan</th><th class="num">Pelatihan</th><th class="num">Poskamling</th><th class="num">Menunggu</th></tr></thead><tbody>@forelse($regions as $a)<tr><td>{{ $a['name'] }}</td>@foreach(['members','activities','training','posts','pending'] as $k)<td class="num">{{ $fmt($a[$k]) }}</td>@endforeach</tr>@empty<tr><td colspan="6">Data wilayah belum tersedia.</td></tr>@endforelse</tbody></table></div></section>
<section><h2>Laporan terbaru</h2>@forelse($recent as $a)<p><a href="{{ route('reports.show',$a->id) }}">{{ $a->title }}</a><br><small>{{ $a->village_name }} · {{ config('laporan.sources')[$a->source] ?? $a->source }}</small> @include('partials.status',['status'=>$a->verify_status])</p>@empty @include('partials.empty',['title'=>'Belum ada laporan','text'=>'Laporan dari web, portal, dan WhatsApp akan tampil di sini.'])@endforelse
<h3>Kondisi sarana</h3><p class="muted">@forelse($s['assets'] as $k=>$n){{ ucfirst(str_replace('_',' ',$k)) }}: {{ $n }}{{ $loop->last?'':' · ' }}@empty Belum ada data sarana prasarana.@endforelse</p></section>
</div>
@endsection
