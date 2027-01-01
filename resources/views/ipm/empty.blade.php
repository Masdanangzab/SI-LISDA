@extends('silisda.layout')
@section('title','IPM Satlinmas')
@section('content')
<div class="head"><h1>IPM Satlinmas</h1></div>
<section>@include('partials.empty',['icon'=>'award','title'=>'Belum ada penilaian','text'=>'Mulai penilaian untuk mengisi indikator dan bukti.'])@can('edit-ipm')@include('ipm.open')@endcan</section>
@endsection
