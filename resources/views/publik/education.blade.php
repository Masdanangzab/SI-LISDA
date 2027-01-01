@extends('publik.layout')
@section('title','Edukasi Trantibumlinmas')
@section('content')
<div class="head"><div><h1>Edukasi Trantibumlinmas</h1><p class="muted">Panduan singkat untuk warga Kabupaten Tanah Bumbu.</p></div></div>
@if($items->isEmpty())<section>@include('partials.empty',['icon'=>'book','title'=>'Materi sedang disiapkan','text'=>'Materi edukasi akan tampil di sini setelah diterbitkan.'])</section>@else @include('publik.cards') {{ $items->links() }}@endif
@endsection
