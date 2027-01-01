@extends('silisda.layout')
@section('title','Catat temuan')@section('crumb','Catat temuan')
@section('content')
@php($d = $record ? (json_decode($record->details,true) ?? []) : [])
<div class="head"><div><h1>Catat temuan pelanggaran</h1><p class="muted">{{ $record ? 'Dari laporan '.$record->report_no.'.' : 'Catat apa yang ditemukan di lapangan. Kabupaten menentukan tahap berikutnya.' }}</p></div></div>
<section><form method="post" enctype="multipart/form-data" action="{{ route('cases.store') }}">@csrf @if($record)<input type="hidden" name="record_id" value="{{ $record->id }}">@endif
<div class="row"><div>@include('partials.village-select',['value'=>$record->village_id ?? null])</div><div><label for="found_on">Tanggal temuan</label><input id="found_on" type="date" name="found_on" max="{{ now()->toDateString() }}" value="{{ old('found_on',now()->toDateString()) }}" required></div><div><label for="category">Jenis pelanggaran</label><select id="category" name="category" required><option value="">Pilih</option>@foreach(config('trantib.categories') as $k=>$l)<option value="{{ $k }}" @selected(old('category')===$k)>{{ $l }}</option>@endforeach</select></div></div>
<label for="regulation">Perda atau Perkada yang dilanggar</label><input id="regulation" name="regulation" minlength="5" maxlength="250" value="{{ old('regulation') }}" placeholder="Nomor, tahun, dan pasal" required>
<div class="row"><div><label for="subject_type">Pihak</label><select id="subject_type" name="subject_type" required>@foreach(config('trantib.subjects') as $k=>$l)<option value="{{ $k }}" @selected(old('subject_type')===$k)>{{ $l }}</option>@endforeach</select></div><div><label for="subject">Nama pihak (opsional)</label><input id="subject" name="subject" maxlength="300" autocomplete="off" value="{{ old('subject') }}"></div></div><p class="muted">Nama disimpan terenkripsi dan tidak tampil pada daftar. Jangan menulis NIK.</p>
<label for="location">Lokasi</label><input id="location" name="location" maxlength="250" value="{{ old('location',$d['lokasi'] ?? '') }}" required>
@include('partials.coords',['lat'=>$record->lat ?? '','lon'=>$record->lon ?? ''])
<label for="description">Uraian temuan</label><textarea id="description" name="description" minlength="10" maxlength="2000" required>{{ old('description') }}</textarea>
@include('ultimate.attachment-input',['mandatory'=>true])<button>Simpan temuan</button></form></section>
@endsection
