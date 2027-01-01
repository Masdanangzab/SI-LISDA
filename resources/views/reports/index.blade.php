@extends('silisda.layout')
@section('title','Semua laporan')
@section('content')
<div class="head"><div><h1>Semua laporan</h1><p class="muted">Kiriman web, portal anggota, WhatsApp, API, dan aduan publik dalam satu daftar.</p></div></div>
<section><form class="filters" method="get">
<div><label for="q">Cari nomor atau judul</label><input id="q" name="q" value="{{ request('q') }}" maxlength="100"></div>@include('partials.region-filter')
<div><label for="status">Status</label><select id="status" name="status"><option value="">Semua</option>@foreach(config('laporan.verify') as $k=>$l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select></div>
<div><label for="source">Sumber</label><select id="source" name="source"><option value="">Semua</option>@foreach(config('laporan.sources') as $k=>$l)<option value="{{ $k }}" @selected(request('source')===$k)>{{ $l }}</option>@endforeach</select></div>
<div><label for="module">Modul</label><select id="module" name="module"><option value="">Semua</option>@foreach(config('silisda.modules') as $k=>$m)<option value="{{ $k }}" @selected(request('module')===$k)>{{ $m['name'] }}</option>@endforeach</select></div>
<div><label for="from">Dari</label><input id="from" type="date" name="from" value="{{ request('from') }}"></div><div><label for="to">Sampai</label><input id="to" type="date" name="to" value="{{ request('to') }}"></div>
<button>Terapkan</button><a class="btn secondary" href="{{ route('reports.index') }}">Hapus saringan</a></form></section>
<section>@if($items->isEmpty())@include('partials.empty',['title'=>'Tidak ada laporan yang cocok','text'=>'Longgarkan saringan atau tunggu laporan baru.'])@else
<div class="table"><table><thead><tr><th>Nomor</th><th>Judul</th><th>Wilayah</th><th>Tanggal</th><th>Sumber</th><th>Status</th></tr></thead><tbody>@foreach($items as $a)<tr><td><a href="{{ route('reports.show',$a->id) }}">{{ $a->report_no }}</a></td><td>{{ $a->title }}@if($a->member_name)<br><small>{{ $a->member_name }}</small>@endif</td><td>{{ $a->village_name }}</td><td class="nowrap">{{ \App\Support\Tgl::d($a->record_date) }}</td><td>{{ config('laporan.sources')[$a->source] ?? $a->source }}</td><td>@include('partials.status',['status'=>$a->verify_status]) @if($a->loc_flag==='di_luar')<span class="tag warn">Di luar batas</span>@endif @if(in_array($a->priority,['tinggi','kritis']))<span class="tag bad">{{ ucfirst($a->priority) }}</span>@endif</td></tr>
@endforeach</tbody></table></div>{{ $items->links() }}@endif</section>
@endsection
