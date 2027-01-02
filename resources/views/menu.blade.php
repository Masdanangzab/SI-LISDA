@extends('silisda.layout')
@section('title','Semua menu')
@section('content')
<div class="head"><div><h1>Semua menu</h1><p class="muted">Semua halaman yang dapat dibuka akun Anda.</p></div></div>
@foreach($groups as $g)<h2>{{ $g['title'] }}</h2><div class="pick">@foreach($g['items'] as $i)@foreach($i['tabs'] as $t)<a href="{{ $t['url'] }}"><span class="pic">@include('partials.icon',['name'=>$t['icon']])</span><span><strong>{{ $t['label'] }}</strong>@if(count($i['tabs']) > 1)<small>{{ $i['label'] }}</small>@endif</span></a>@endforeach @endforeach</div>@endforeach
@endsection
