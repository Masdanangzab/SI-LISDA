@extends('silisda.layout')
@section('title','Beranda')
@section('content')
@php($fmt = fn ($n) => number_format($n, 0, ',', '.'))
@php($hour = now()->hour)
<div class="welcome"><h1>Selamat {{ $hour < 11 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam')) }}, {{ auth()->user()->name }}</h1><p>{{ $s['pending'] ? $fmt($s['pending']).' laporan menunggu diperiksa.' : 'Semua laporan sudah diperiksa.' }} Ringkasan {{ \Carbon\Carbon::parse($filter['from'])->translatedFormat('d F Y') }} sampai {{ \Carbon\Carbon::parse($filter['to'])->translatedFormat('d F Y') }}.</p>
<div>@can('edit-silisda')<a class="btn" href="{{ route('report.start') }}">Buat laporan</a>@endcan <a class="btn secondary" href="{{ route('recap') }}">Unduh rekap</a></div></div>
@if($todo)<section><h2>Yang perlu dikerjakan</h2><ul class="todo">@foreach($todo as [$text,$n,$url,$late])<li><a href="{{ $url }}"><b @class(['late'=>$late])>{{ $fmt($n) }}</b><span>{{ $text }}</span></a></li>@endforeach</ul></section>@endif
<section><details @if(request()->hasAny(['from','to','district','village','bulan','tahun'])) open @endif><summary>Ganti periode atau wilayah</summary><form class="filters" method="get">@include('partials.periode',['from'=>$filter['from'],'to'=>$filter['to'],'blank'=>'Pilih tahun'])@include('partials.region-filter')<button>Terapkan</button></form></details></section>
<div class="grid kpi">
@foreach(array_filter([
 ['users','Anggota aktif',$s['active'],$fmt($s['inactive']).' nonaktif', auth()->user()->can('view-members') ? route('members',['status'=>'aktif']) : null],
 ['activity','Kegiatan',$s['activities'],$fmt($s['patrols']).' patroli/ronda, '.$fmt($s['guards']).' pengamanan',route('records','kegiatan')],
 ['award','Peningkatan kapasitas',$s['training'],'Pelatihan dan pembinaan',route('records','kapasitas')],
 ['post','Poskamling aktif',$s['posts_active'],'dari '.$fmt($s['posts']).' terdaftar',route('records','poskamling')],
 ['inbox','Menunggu verifikasi',$s['pending'],'Semua periode',route('reports.index',['status'=>'menunggu'])],
 ['alert','Kasus terbuka',$s['open_cases'],$fmt($s['emergencies']).' kejadian darurat pada periode ini',route('records','aduan')],
]) as [$ic,$l,$n,$t,$u])<{{ $u?'a':'div' }} class="card stat" @if($u) href="{{ $u }}" @endif><span class="pic">@include('partials.icon',['name'=>$ic])</span><span>{{ $l }}</span><div class="metric">{{ $fmt($n) }}</div><small>{{ $t }}</small></{{ $u?'a':'div' }}>
@endforeach
<a class="card stat" href="{{ route('cases',['state'=>'berjalan']) }}"><span class="pic">@include('partials.icon',['name'=>'shield'])</span><span>Penertiban berjalan</span><div class="metric">{{ $fmt($cases[0]) }}</div><small>{{ $fmt($cases[1]) }} lewat tenggat</small></a>
@if($iks)<a class="card stat" href="{{ route('v3.iks',['month'=>$iks['period']]) }}"><span class="pic">@include('partials.icon',['name'=>'chart'])</span><span>Indeks keaktifan</span><div class="metric">{{ number_format($iks['avg'],1,',','.') }}</div><small>Uji coba, rata-rata {{ $iks['n'] }} desa</small></a>@endif
@if($ipm)<a class="card stat" href="{{ route('silisda.ipm.index',$ipm->id) }}"><span class="pic">@include('partials.icon',['name'=>'award'])</span><span>IPM Satlinmas</span><div class="metric">{{ $ipm->filled }}/{{ $ipm->total }}</div><small>indikator terisi</small></a>@endif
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
