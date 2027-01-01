@extends('silisda.layout')
@section('title','Daftar Posyandu')
@section('content')
<div class="head"><div><h1>Daftar Posyandu</h1><p class="muted">Data dasar Posyandu dan jumlah dukungan Satlinmas yang sudah terverifikasi.</p></div><a class="btn secondary" href="{{ route('records','posyandu') }}">Lihat dukungan</a></div>
@can('edit-silisda')<section><details @if($errors->any()) open @endif><summary>Tambah Posyandu</summary>@include('ops.posyandu-form',['p'=>null])</details></section>@endcan
<section>@if($items->isEmpty())@include('partials.empty',['icon'=>'heart','title'=>'Belum ada Posyandu terdaftar'])@else<div class="table"><table><thead><tr><th>Nama</th><th>Wilayah</th><th>Alamat</th><th>Koordinat</th><th class="num">Dukungan</th><th>Status</th><th></th></tr></thead><tbody>@foreach($items as $p)<tr><td>{{ $p->name }}</td><td>{{ $p->village_name }}</td><td>{{ $p->address ?? '—' }}</td><td>{{ $p->lat!==null ? $p->lat.', '.$p->lon : 'Belum ada' }}</td><td class="num">{{ $p->supports }}</td><td>{{ $p->active?'Aktif':'Nonaktif' }}</td><td>@can('edit-silisda')<details><summary>Ubah</summary>@include('ops.posyandu-form',['p'=>$p])</details>@endcan</td></tr>@endforeach</tbody></table></div>{{ $items->links() }}@endif</section>
@endsection
