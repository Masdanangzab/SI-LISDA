@extends('silisda.layout')
@section('title','Data saya')
@section('content')
@php($F = \App\Http\Controllers\ProfileRequestController::FIELDS)
<div class="head"><div><h1>Data saya</h1><p class="muted">Usulkan perubahan di sini. Data berubah setelah disetujui operator desa.</p></div></div>
@if($last)<section><h2>Usulan terakhir</h2><p>@include('partials.status',['status'=>$last->status]) <small>{{ \App\Support\Tgl::dt($last->decided_at ?? $last->created_at) }}</small></p>@foreach($asked as $k=>$v)<p><small>{{ $F[$k] }}:</small> {{ $v }}</p>@endforeach @if($last->note)<p>Catatan operator: {{ $last->note }}</p>@endif</section>@endif
<section><form method="post" action="{{ route('portal.profile.save') }}">@csrf
<label for="phone">Nomor WhatsApp</label><input id="phone" name="phone" type="tel" maxlength="40" value="{{ old('phone',$asked['phone'] ?? $now['phone']) }}">
<label for="address">Alamat</label><textarea id="address" name="address" maxlength="1000">{{ old('address',$asked['address'] ?? $now['address']) }}</textarea>
<label for="education">Pendidikan</label><select id="education" name="education"><option value="">Belum diisi</option>@foreach(\App\Support\Members::EDUCATION as $e)<option @selected(old('education',$asked['education'] ?? $now['education'])===$e)>{{ $e }}</option>@endforeach</select>
<label for="occupation">Pekerjaan</label><input id="occupation" name="occupation" maxlength="100" value="{{ old('occupation',$asked['occupation'] ?? $now['occupation']) }}">
<p class="muted">Nama, NIK, dan jabatan hanya dapat diperbaiki oleh petugas.</p><button>Kirim usulan</button></form></section>
@endsection
