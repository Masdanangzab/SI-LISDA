@extends('publik.layout')
@section('title',$a->title)
@section('description',$a->summary)
@section('content')
<article class="pub-read"><p><a href="{{ route('education') }}">Semua materi</a></p><span class="tag info">{{ config('trantib.topics')[$a->category] ?? $a->category }}</span><h1>{{ $a->title }}</h1><p class="lead">{{ $a->summary }}</p>
@foreach(preg_split('/\R{2,}/', trim($a->body)) as $b)@php($lines = preg_split('/\R/', trim($b)))@php($list = array_filter($lines, fn ($l) => str_starts_with($l, '- ')))
@if(count($list)===count($lines))<ul>@foreach($lines as $l)<li>{{ substr($l,2) }}</li>@endforeach</ul>
@else<p>@foreach($lines as $l){{ $l }}@if(!$loop->last)<br>@endif @endforeach</p>@endif
@endforeach
<p class="muted">Diterbitkan {{ \App\Support\Tgl::d($a->published_at) }}</p></article>
@if($more->isNotEmpty())<section class="pub-edu"><h2>Materi lain</h2>@include('publik.cards',['items'=>$more])</section>@endif
@endsection
