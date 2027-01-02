@extends('silisda.layout')
@section('title','Buat laporan')
@section('content')
<div class="head"><div><h1>Apa yang ingin dilaporkan?</h1><p class="muted">Pilih satu. Isian wajibnya sedikit, sisanya boleh dilengkapi nanti.</p></div></div>
@foreach($groups as $title => $items)<h2>{{ $title }}</h2><div class="pick">@foreach($items as $module => [$icon,$label,$text])<a href="{{ route('records.new',$module) }}"><span class="pic">@include('partials.icon',['name'=>$icon])</span><span><strong>{{ $label }}</strong><small>{{ $text }}</small></span></a>@endforeach</div>@endforeach
@endsection
