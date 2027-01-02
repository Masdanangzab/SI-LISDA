@php($src = fn ($f) => asset('gambar-kta/'.$f).'?v='.config('silisda.version'))
<div class="kta-pasangan">@include('cards.depan')@include('cards.belakang')</div>
