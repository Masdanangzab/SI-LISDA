@extends('silisda.layout')
@section('title',$meta['name'])@section('crumb',$item?'Ubah':'Tambah')
@section('content')
@php($intake = in_array($module,['aduan','kedaruratan']))
@php($plain = in_array($details['bidang'] ?? null,[null,'trantibumlinmas']))
@php($fields = array_filter($meta['fields'],fn ($f,$key) => !($f[2]==='decimal' || ($module==='kedaruratan' && $key==='status') || ($module==='posyandu' && $key==='bidang' && $plain)),ARRAY_FILTER_USE_BOTH))
@php($must = array_filter($fields,fn ($f) => str_contains($f[1],'required')))
@php($extra = array_diff_key($fields,$must))
<h1>{{ $item?'Ubah':'Tambah' }} {{ lcfirst($meta['name']) }}</h1>
@if($copy)<div class="notice">Isian disalin dari laporan {{ $copy->report_no }}. Periksa kembali, ganti tanggalnya, dan unggah bukti yang baru.</div>@endif
<section><p class="muted">Jangan tulis NIK, identitas penerima layanan, informasi kesehatan, atau detail korban pada kolom bebas.@if($item) Setelah diubah, laporan harus diverifikasi ulang.@endif</p>
<form method="post" enctype="multipart/form-data" action="{{ route('records.save',[$module,$item?->id]) }}">@csrf
@include('partials.village-select',['value'=>$item?->village_id ?? $copy?->village_id,'filter'=>true])
@unless($auto)<label for="title">Judul atau nama</label><input id="title" name="title" maxlength="200" value="{{ old('title',$item?->title ?? $copy?->title) }}" required>@endunless
<div class="row"><div><label for="record_date">Tanggal</label><input id="record_date" type="date" name="record_date" value="{{ old('record_date',substr((string)($item?->record_date??now()->format('Y-m-d')),0,10)) }}" required></div>
@if($intake)<div><label for="priority">Prioritas</label><select id="priority" name="priority">@foreach(config('laporan.priorities') as $p)<option value="{{ $p }}" @selected(old('priority',$item?->priority??'sedang')===$p)>{{ ucfirst($p) }}</option>@endforeach</select></div>@endif</div>
@foreach($must as $key=>$f)@include('partials.record-field')@endforeach
@if($module==='kedaruratan')<input type="hidden" name="details[status]" value="{{ $item?->handling_status ?? 'tercatat' }}">@endif
@if($module==='posyandu' && $plain)<input type="hidden" name="details[bidang]" value="trantibumlinmas">@endif
@isset($cadres)@include('posyandu.picker')@endisset
@if(!in_array($module,['kebijakan','anggaran']))@include('partials.coords',['lat'=>$item?->lat,'lon'=>$item?->lon,'required'=>in_array($module,['kegiatan','poskamling'])])@endif
@if($item)@include('ultimate.attachment-list',['files'=>$attachments])@endif
<p class="muted">{{ $intake?'Boleh dicatat tanpa lampiran. Bukti wajib sebelum laporan diverifikasi atau ditutup.':'Minimal satu bukti dukung wajib.' }}</p>
@include('ultimate.attachment-input',['mandatory'=>!$intake&&!($item&&\App\Support\ReportEvidence::available('record_id',$item->id))])
<details class="extra" @if($item || $copy || $errors->any()) open @endif><summary>Isian tambahan (boleh dilewati)</summary>
@if($auto)<label for="title">Judul</label><input id="title" name="title" maxlength="200" value="{{ old('title',$item?->title) }}" placeholder="Kosongkan agar dibuat otomatis">@endif
<label for="record_time">Waktu</label><input id="record_time" type="time" name="record_time" value="{{ old('record_time',$item?->occurred_at?substr($item->occurred_at,11,5):'') }}">
@foreach($extra as $key=>$f)@include('partials.record-field')@endforeach
@if($module==='posyandu' && $posyandu->isNotEmpty())<label for="posyandu_id">Posyandu</label><select id="posyandu_id" name="posyandu_id"><option value="">Tidak dipilih</option>@foreach($posyandu as $p)<option value="{{ $p->id }}" data-village="{{ $p->village_id }}" @selected(old('posyandu_id',$item?->posyandu_id ?? $copy?->posyandu_id)==$p->id)>{{ $p->name }}</option>@endforeach</select>@endif
@if($posts->isNotEmpty())<label for="post_id">Poskamling terkait</label><select id="post_id" name="post_id"><option value="">Tidak terkait</option>@foreach($posts as $p)<option value="{{ $p->id }}" data-village="{{ $p->village_id }}" @selected(old('post_id',$item?->post_id ?? $copy?->post_id)==$p->id)>{{ $p->title }}</option>@endforeach</select>@endif
@if($intake)<label for="reporter">Identitas dan kontak pelapor</label><input id="reporter" name="reporter" maxlength="300" autocomplete="off"><p class="muted">Disimpan terenkripsi dan hanya dapat dibuka petugas kabupaten.{{ $item?->reporter ? ' Sudah terisi; isi hanya bila ingin mengganti.' : '' }}</p>@endif
</details>
<button>Simpan</button> <a class="btn secondary" href="{{ $item?route('reports.show',$item->id):route('records',$module) }}">Batal</a></form></section>
@endsection
