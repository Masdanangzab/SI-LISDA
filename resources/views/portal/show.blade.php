@extends('silisda.layout')
@section('title',$item->report_no)@section('crumb',$item->report_no)
@section('content')
<div class="head"><div><h1>{{ $item->title }}</h1><p class="muted">{{ $item->report_no }} · {{ substr($item->record_date,0,10) }}</p></div>@include('partials.status',['status'=>$item->verify_status])</div>
<section><p style="white-space:pre-line">{{ $text }}</p><p class="muted">{{ $attachments }} bukti terlampir.</p>@if($item->verify_note)<p class="notice">Catatan pemeriksa: {{ $item->verify_note }}</p>@endif</section>
@if($followups->isNotEmpty())<section><h2>Tindak lanjut</h2><ul class="timeline">@foreach($followups as $f)<li><strong>{{ config('laporan.handling')[$f->status] }}</strong><br>{{ $f->note }}<br><small>{{ $f->created_at }}</small></li>@endforeach</ul></section>@endif
<a href="{{ route('portal.home') }}">Kembali ke portal</a>
@endsection
