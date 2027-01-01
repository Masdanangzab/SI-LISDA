@extends('silisda.layout')
@section('title',$a ? 'Ubah materi' : 'Tulis materi')@section('crumb',$a ? 'Ubah' : 'Tulis')
@section('content')
<div class="head"><h1>{{ $a ? 'Ubah materi' : 'Tulis materi' }}</h1>@if($a && $a->published_at)<a class="btn secondary" href="{{ route('education.read',$a->slug) }}">Lihat</a>@endif</div>
<section><form method="post" action="{{ route('articles.save',$a->id ?? null) }}">@csrf<label for="title">Judul</label><input id="title" name="title" minlength="5" maxlength="150" value="{{ old('title',$a->title ?? '') }}" required>
<label for="category">Topik</label><select id="category" name="category" required>@foreach(config('trantib.topics') as $k=>$l)<option value="{{ $k }}" @selected(old('category',$a->category ?? '')===$k)>{{ $l }}</option>@endforeach</select>
<label for="summary">Ringkasan</label><textarea id="summary" name="summary" minlength="10" maxlength="250" required>{{ old('summary',$a->summary ?? '') }}</textarea>
<label for="body">Isi</label><textarea id="body" name="body" rows="16" minlength="30" maxlength="20000" required>{{ old('body',$a->body ?? '') }}</textarea><p class="muted">Pisahkan paragraf dengan satu baris kosong. Awali tiap baris dengan tanda hubung dan spasi untuk membuat daftar.</p>
<fieldset><legend>Status</legend><label><input type="radio" name="publish" value="0" @checked(!old('publish',$a && $a->published_at ? 1 : 0))> Draf, hanya terlihat petugas kabupaten</label><label><input type="radio" name="publish" value="1" @checked(old('publish',$a && $a->published_at ? 1 : 0))> Terbitkan untuk masyarakat</label></fieldset><button>Simpan</button></form></section>
@endsection
