@extends('silisda.layout')
@section('title',$meta['name'])@section('crumb',$item?'Ubah':'Tambah')
@section('content')
@php($intake = in_array($module,['aduan','kedaruratan']))
<h1>{{ $item?'Ubah':'Tambah' }} {{ lcfirst($meta['name']) }}</h1>
<section><p class="muted">Jangan tulis NIK, identitas penerima layanan, informasi kesehatan, atau detail korban pada kolom bebas.@if($item) Setelah diubah, laporan harus diverifikasi ulang.@endif</p>
<form method="post" enctype="multipart/form-data" action="{{ route('records.save',[$module,$item?->id]) }}">@csrf
@include('partials.village-select',['value'=>$item?->village_id,'filter'=>true])
<label for="title">Judul atau nama</label><input id="title" name="title" maxlength="200" value="{{ old('title',$item?->title) }}" required>
<div class="row"><div><label for="record_date">Tanggal</label><input id="record_date" type="date" name="record_date" value="{{ old('record_date',substr((string)($item?->record_date??now()->format('Y-m-d')),0,10)) }}" required></div><div><label for="record_time">Waktu (opsional)</label><input id="record_time" type="time" name="record_time" value="{{ old('record_time',$item?->occurred_at?substr($item->occurred_at,11,5):'') }}"></div>
@if($intake)<div><label for="priority">Prioritas</label><select id="priority" name="priority">@foreach(config('laporan.priorities') as $p)<option value="{{ $p }}" @selected(old('priority',$item?->priority??'sedang')===$p)>{{ ucfirst($p) }}</option>@endforeach</select></div>@endif</div>
@foreach($meta['fields'] as $key=>$f)
@continue($f[2]==='decimal' || ($module==='kedaruratan' && $key==='status') || ($module==='posyandu' && $key==='bidang' && in_array($details['bidang'] ?? null,[null,'trantibumlinmas'])))
@php($val=old('details.'.$key,$details[$key]??''))<label for="f-{{ $key }}">{{ $f[0] }}</label>
@if($f[2]==='select')<select id="f-{{ $key }}" name="details[{{ $key }}]" @required(str_contains($f[1],'required'))><option value="">Pilih</option>@foreach($f[3] as $option)<option value="{{ $option }}" @selected($val===$option)>{{ ucfirst(str_replace('_',' ',$option)) }}</option>@endforeach</select>
@elseif($f[2]==='textarea')<textarea id="f-{{ $key }}" name="details[{{ $key }}]" @required(str_contains($f[1],'required'))>{{ $val }}</textarea>
@else<input id="f-{{ $key }}" name="details[{{ $key }}]" type="{{ $f[2]==='number'?'number':'text' }}" value="{{ $val }}" @required(str_contains($f[1],'required'))>@endif
@endforeach
@if($module==='kedaruratan')<input type="hidden" name="details[status]" value="{{ $item?->handling_status ?? 'tercatat' }}">@endif
@if($module==='posyandu' && in_array($details['bidang'] ?? null,[null,'trantibumlinmas']))<input type="hidden" name="details[bidang]" value="trantibumlinmas">@endif
@isset($cadres)@include('posyandu.picker')@endisset
@if($module==='posyandu' && $posyandu->isNotEmpty())<label for="posyandu_id">Posyandu</label><select id="posyandu_id" name="posyandu_id"><option value="">Tidak dipilih</option>@foreach($posyandu as $p)<option value="{{ $p->id }}" data-village="{{ $p->village_id }}" @selected(old('posyandu_id',$item?->posyandu_id)==$p->id)>{{ $p->name }}</option>@endforeach</select>@endif
@if($posts->isNotEmpty())<label for="post_id">Poskamling terkait (opsional)</label><select id="post_id" name="post_id"><option value="">Tidak terkait</option>@foreach($posts as $p)<option value="{{ $p->id }}" data-village="{{ $p->village_id }}" @selected(old('post_id',$item?->post_id)==$p->id)>{{ $p->title }}</option>@endforeach</select>@endif
@if(!in_array($module,['kebijakan','anggaran']))@include('partials.coords',['lat'=>$item?->lat,'lon'=>$item?->lon,'required'=>in_array($module,['kegiatan','poskamling'])])@endif
@if($intake)<label for="reporter">Identitas dan kontak pelapor (opsional)</label><input id="reporter" name="reporter" maxlength="300" autocomplete="off"><p class="muted">Disimpan terenkripsi dan hanya dapat dibuka petugas kabupaten.{{ $item?->reporter ? ' Sudah terisi; isi hanya bila ingin mengganti.' : '' }}</p>@endif
@include('ultimate.attachment-list',['files'=>$attachments])
<p class="muted">{{ $intake?'Boleh dicatat tanpa lampiran. Bukti wajib sebelum laporan diverifikasi atau ditutup.':'Minimal satu bukti dukung wajib.' }}</p>
@include('ultimate.attachment-input',['mandatory'=>!$intake&&!($item&&\App\Support\ReportEvidence::available('record_id',$item->id))])
<button>Simpan</button> <a class="btn secondary" href="{{ $item?route('reports.show',$item->id):route('records',$module) }}">Batal</a></form></section>
@endsection
