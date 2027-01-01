@extends('publik.layout')
@section('title','Layanan Trantibum dan Linmas')
@section('content')
@php($intake = (bool) config('ultimate.public_intake'))
<div class="pub-hero"><div class="copy"><h1>Lingkungan tertib, warga terlindungi</h1><p>SI-LISDA menghubungkan warga, Satlinmas, dan Satpol PP di {{ $districts }} kecamatan serta {{ $villages }} desa dan kelurahan di Kabupaten Tanah Bumbu.</p>
<div class="acts">@if($intake)<a class="btn" href="{{ route('public.intake') }}">Sampaikan aduan</a><a class="btn secondary" href="{{ route('login') }}">Masuk petugas</a>@else<a class="btn" href="{{ route('login') }}">Masuk</a><a class="btn secondary" href="{{ route('education') }}">Baca materi edukasi</a>@endif</div></div>
@include('partials.hero-image',['sizes'=>'(max-width:900px) 100vw, 760px'])</div>
<div class="pub-services">
<a class="card" href="tel:112"><span class="pic">@include('partials.icon',['name'=>'phone'])</span><div><h2>Keadaan darurat</h2><p>Kebakaran, bencana, atau ancaman keselamatan. Hubungi 112.</p></div></a>
@if($intake)<a class="card" href="{{ route('public.intake') }}"><span class="pic">@include('partials.icon',['name'=>'alert'])</span><div><h2>Aduan ketertiban</h2><p>Laporkan gangguan di lingkungan Anda dan pantau penanganannya dengan kode pelacakan.</p></div></a>
@else<div class="card"><span class="pic">@include('partials.icon',['name'=>'alert'])</span><div><h2>Aduan ketertiban</h2><p>Sampaikan kepada anggota Satlinmas atau kantor desa dan kelurahan setempat.</p></div></div>@endif
<a class="card" href="{{ route('login') }}"><span class="pic">@include('partials.icon',['name'=>'users'])</span><div><h2>Anggota Satlinmas</h2><p>Masuk untuk mengirim laporan, melihat jadwal, dan membuka KTA digital.</p></div></a>
</div>
@if($articles->isNotEmpty())<section class="pub-edu"><div class="head"><h2>Edukasi Trantibumlinmas</h2><a href="{{ route('education') }}">Semua materi</a></div>@include('publik.cards',['items'=>$articles])</section>@endif
<section class="pub-fields"><h2>Yang dikerjakan bersama</h2><dl>
@foreach([['shield','Ketenteraman dan ketertiban umum','Patroli, pengamanan, dan penertiban Perda serta Perkada.'],['post','Keamanan lingkungan','Poskamling, ronda malam, dan jadwal piket desa.'],['heart','Posyandu 6 SPM Bidang Trantibumlinmas','Dukungan Linmas pada layanan Posyandu.'],['alert','Siaga bencana dan kebakaran','Peringatan dini, pencatatan kejadian, dan koordinasi.']] as [$ic,$t,$d])<div><dt>@include('partials.icon',['name'=>$ic]){{ $t }}</dt><dd>{{ $d }}</dd></div>
@endforeach</dl></section>
@endsection
