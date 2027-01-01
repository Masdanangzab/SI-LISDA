@extends('silisda.layout')
@section('title','Hasil survei')
@section('content')
<div class="head"><div><h1>Hasil survei kepuasan</h1><p class="muted">Rata-rata skala 1 sampai 5. Survei internal, bukan Survei Kepuasan Masyarakat resmi.</p></div><a class="btn secondary" href="{{ route('survey') }}">Isi survei</a></div>
<section><form class="filters" method="get"><div><label for="year">Tahun</label><select id="year" name="year"><option value="">8 triwulan terakhir</option>@foreach(\App\Support\Periode::years($year) as $y)<option value="{{ $y }}" @selected($year===$y)>{{ $y }}</option>@endforeach</select></div><button>Tampilkan</button></form></section>
<section>@if($rows->isEmpty())@include('partials.empty',['icon'=>'chart','title'=>'Belum ada jawaban','text'=>'Ajak petugas dan anggota mengisi survei dari menu Survei kepuasan.'])@else
<div class="table"><table><thead><tr><th>Pernyataan</th>@foreach($rows as $r)<th class="num">Triwulan {{ substr($r->period,6) }} {{ substr($r->period,0,4) }}</th>@endforeach</tr></thead><tbody><tr><td>Jumlah responden</td>@foreach($rows as $r)<td class="num">{{ $r->n }}</td>@endforeach</tr>@foreach($questions as $k=>$q)<tr><td>{{ $q }}</td>@foreach($rows as $r)<td class="num">{{ $r->hidden ? '—' : number_format($r->$k,2,',','.') }}</td>@endforeach</tr>@endforeach</tbody></table></div>@if($rows->contains('hidden',true))<p class="muted">Tanda — berarti nilai ditampilkan setelah {{ $min }} responden.</p>@endif @endif</section>
@if($comments->isNotEmpty())<section><h2>Saran</h2><ul>@foreach($comments as $c)<li>{{ $c }}</li>@endforeach</ul></section>@endif
@endsection
