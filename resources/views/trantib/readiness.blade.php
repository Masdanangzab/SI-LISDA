@extends('silisda.layout')
@section('title','Kesiapan peluncuran')
@section('content')
@php($must = count(array_filter($checks, fn ($c) => $c['state']==='wajib')))
<div class="head"><div><h1>Kesiapan peluncuran</h1><p class="muted">Diperiksa langsung pada server ini setiap kali halaman dibuka.</p></div></div>
<p class="{{ $must ? 'error' : 'success' }}" role="status">{{ $must ? $must.' hal wajib diselesaikan sebelum aplikasi dibuka untuk umum.' : 'Semua hal wajib yang dapat diperiksa otomatis sudah terpenuhi.' }}</p>
<section><ul class="checks">@foreach(collect($checks)->sortBy(fn ($c) => ['wajib'=>0,'perlu'=>1,'baik'=>2][$c['state']]) as $c)<li><span class="tag {{ ['baik'=>'good','perlu'=>'warn','wajib'=>'bad'][$c['state']] }}">{{ ['baik'=>'Siap','perlu'=>'Disarankan','wajib'=>'Wajib'][$c['state']] }}</span><div><strong>{{ $c['name'] }}</strong><p>{{ $c['detail'] }}</p></div></li>@endforeach</ul></section>
<section><h2>Yang harus diperiksa sendiri</h2><ul><li>Cadangan basis data dan berkas sudah dibuat, disimpan di luar server, dan pernah dicoba dipulihkan.</li><li>Salinan APP_KEY dan SILISDA_NIK_INDEX_KEY tersimpan di tempat aman yang terpisah dari cadangan.</li><li>Satu operator desa dan satu verifikator sudah mencoba alur laporan dari awal sampai selesai di ponsel.</li><li>Pemeriksaan keamanan dan persetujuan instansi sudah selesai sebelum data anggota sungguhan dimasukkan.</li></ul></section>
@endsection
