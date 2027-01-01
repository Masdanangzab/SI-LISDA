@extends('silisda.layout')
@section('title','Verifikasi KTA')
@section('content')
@php([$head,$text] = ['aktif'=>['KTA berlaku','Kartu terdaftar dan anggota tercatat aktif.'],'kedaluwarsa'=>['KTA kedaluwarsa','Masa berlaku kartu sudah habis.'],'dicabut'=>['KTA dicabut','Kartu ini sudah dicabut dan tidak berlaku.'],'nonaktif'=>['KTA tidak berlaku','Anggota sudah tidak aktif.']][$state] ?? ['KTA tidak dikenal','Kode tidak terdaftar di SI-LISDA.'])
<section><h1>{{ $head }}</h1><p class="{{ $valid?'success':'error' }}">{{ $text }}</p><p class="muted">Halaman ini tidak memuat identitas pribadi dan bukan pengesahan keaslian fisik kartu. Diperiksa {{ now()->translatedFormat('d F Y H.i') }} WITA.</p></section>
@endsection
