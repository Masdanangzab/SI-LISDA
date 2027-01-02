@extends('silisda.layout')
@section('title','e-KTA '.$item->name)
@section('content')
<div class="head"><div><h1>e-KTA Satlinmas</h1><p class="muted">{{ $item->name }} · {{ $item->reg_no }}</p></div><a class="btn secondary" href="{{ route('members.show',$item->id) }}">Kembali ke anggota</a></div>
@if($c->card)<div class="notice">Kartu berlaku sampai {{ \App\Support\Tgl::d($c->card->valid_until) }}. NIK disamarkan di layar dan tertulis lengkap pada PDF.</div>@else<div class="notice">Ini pratinjau, e-KTA belum diterbitkan. @can('issue-cards')Terbitkan dari menu <a href="{{ route('cards',['village'=>$item->village_id]) }}">e-KTA Satlinmas</a>.@endcan</div>@endif
<section>@include('cards.pasangan')
@can('issue-cards')@if($c->card)<form method="post" action="{{ route('cards.pdf') }}" data-download>@csrf<input type="hidden" name="cards[]" value="{{ $c->card->id }}"><input type="hidden" name="format" value="kartu"><button>Unduh PDF e-KTA</button></form>@endif @endcan</section>
@endsection
