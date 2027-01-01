@extends('silisda.layout')
@section('title','Persediaan sarana')
@section('content')
<div class="head"><div><h1>Persediaan sarana per desa</h1><p class="muted">Jumlah dari catatan terverifikasi, dikurangi barang keluar dan ditambah barang masuk dari desa lain.</p></div><a class="btn secondary" href="{{ route('records','sarpras') }}">Catatan sarana</a></div>
<section>@if($rows)<div class="table"><table><thead><tr><th>Kecamatan</th><th>Desa/kelurahan</th><th>Kategori</th><th class="num">Tercatat</th><th class="num">Keluar</th><th class="num">Masuk</th><th class="num">Persediaan</th><th class="num">Rusak</th></tr></thead><tbody>@foreach($rows as $r)<tr><td>{{ $r['district'] }}</td><td>{{ $r['village'] }}</td><td>{{ ucfirst(str_replace('_',' ',$r['kind'])) }}</td><td class="num">{{ $r['own'] }}</td><td class="num">{{ $r['out'] }}</td><td class="num">{{ $r['in'] }}</td><td class="num"><strong>{{ $r['own'] - $r['out'] + $r['in'] }}</strong></td><td class="num">{{ $r['damaged'] }}</td></tr>@endforeach</tbody></table></div>
@else @include('partials.empty',['icon'=>'box','title'=>'Belum ada sarana terverifikasi','text'=>'Catat sarana, lalu minta petugas lain memeriksanya.'])@endif</section>
<p class="muted">Kolom Rusak memakai kondisi saat barang dicatat. Untuk mencatat mutasi, buka catatan sarana lalu pilih jenis mutasi dan desa tujuan.</p>
@endsection
