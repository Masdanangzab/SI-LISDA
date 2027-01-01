@extends('silisda.layout')
@section('title','Notifikasi')
@section('content')
<div class="head"><h1>Notifikasi</h1>@if($items->isNotEmpty())<form method="post" action="{{ route('notifications.read') }}">@csrf<button class="secondary">Tandai semua sudah dibaca</button></form>@endif</div>
<section>@forelse($items as $n)<p><a href="{{ route('notifications.open',$n->id) }}">@unless($n->read_at)<strong>{{ $n->title }}</strong>@else{{ $n->title }}@endunless</a> @if($n->level!=='info')<span class="tag bad">Penting</span>@endif<br><small>{{ \App\Support\Tgl::dt($n->created_at) }}</small></p>@empty @include('partials.empty',['icon'=>'bell','title'=>'Belum ada notifikasi'])@endforelse{{ $items->links() }}</section>
@endsection
