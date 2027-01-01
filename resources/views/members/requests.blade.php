@extends('silisda.layout')
@section('title','Usulan perubahan data')
@section('content')
@php($F = \App\Http\Controllers\ProfileRequestController::FIELDS)
<div class="head"><div><h1>Usulan perubahan data</h1><p class="muted">Dikirim anggota dari portalnya. Pastikan nomor WhatsApp memang milik anggota sebelum menyetujui.</p></div></div>
@forelse($items as $i)<section><h2>{{ $i->name }}</h2><p class="muted">{{ $i->village }} · {{ \App\Support\Tgl::dt($i->created_at) }}</p><div class="table"><table><thead><tr><th>Data</th><th>Sekarang</th><th>Usulan</th></tr></thead><tbody>@foreach($i->asked as $k=>$v)<tr><td>{{ $F[$k] }}</td><td>{{ $i->now[$k] ?? '—' }}</td><td><strong>{{ $v }}</strong></td></tr>@endforeach</tbody></table></div>
<form method="post" action="{{ route('members.requests.decide',$i->id) }}">@csrf<label for="n{{ $i->id }}">Catatan (wajib bila ditolak)</label><input id="n{{ $i->id }}" name="note" maxlength="300"><button name="status" value="disetujui">Setujui</button> <button class="secondary" name="status" value="ditolak">Tolak</button></form></section>@empty<section>@include('partials.empty',['icon'=>'users','title'=>'Tidak ada usulan yang menunggu'])</section>@endforelse{{ $items->links() }}
@endsection
