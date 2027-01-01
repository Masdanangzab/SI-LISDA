@extends('silisda.layout')
@section('content')
<h2>Status aduan publik</h2>@isset($token)<p>Aduan diterima untuk moderasi. Simpan kode rahasia ini; kode tidak ditampilkan ulang.</p><p><code>{{ $token }}</code></p>@else<p>{{ match($status){'pending'=>'Menunggu moderasi','accepted'=>'Diterima ke register internal; belum tentu terverifikasi/selesai','rejected'=>'Tidak diteruskan setelah moderasi',default=>'Kode tidak ditemukan'} }}</p>@endisset<a href="{{ route('public.intake') }}">Kembali</a>
@endsection
