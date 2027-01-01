@extends('silisda.layout')
@section('content')
<h1>Identitas Poskamling</h1><p>QR internal — akses profil memerlukan login dan kewenangan wilayah.</p><article class="card"><h3>{{ $a->title }}</h3><p>Kondisi: {{ $d['kondisi']??'Belum tersedia' }}</p><p>Status: {{ $d['aktif']??'Belum tersedia' }}</p><div style="max-width:160px;background:#fff;padding:6px">{!! $qr !!}</div><p>Registrasi pos #{{ $a->id }}</p></article><button class="no-print" type="button" data-print>Cetak identitas</button>
@endsection
