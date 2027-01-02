<!doctype html><html lang="id"><head><meta charset="utf-8"><style>{!! $css !!}
@page{margin:0}body{margin:0}.hal{position:relative;page-break-after:always}.hal:last-child{page-break-after:auto}.tempat{position:absolute}</style></head><body>
@if($format==='kartu')
@foreach($cards as $c)<div class="hal" style="height:54.9mm">@include('cards.depan')</div><div class="hal" style="height:54.9mm">@include('cards.belakang')</div>@endforeach
@else
@foreach(array_chunk($cards,5) as $page)<div class="hal" style="height:296mm">@foreach($page as $i=>$c)<div class="tempat" style="left:18mm;top:{{ 7+$i*57 }}mm">@include('cards.depan')</div><div class="tempat" style="left:107mm;top:{{ 7+$i*57 }}mm">@include('cards.belakang')</div>@endforeach</div>@endforeach
@endif</body></html>
