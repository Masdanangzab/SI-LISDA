@extends('silisda.layout')
@section('content')
<h2>Identitas Poskamling</h2><p>QR internal — akses profil memerlukan login dan kewenangan wilayah.</p><article class="card"><h3>{{ $a->title }}</h3><p>Kondisi: {{ $d['kondisi']??'Belum tersedia' }}</p><p>Status: {{ $d['aktif']??'Belum tersedia' }}</p><div style="max-width:160px">{!! $qr !!}</div><p>Registrasi pos #{{ $a->id }}</p></article><button class="no-print" type="button" onclick="window.print()">Cetak identitas</button>
@endsection
