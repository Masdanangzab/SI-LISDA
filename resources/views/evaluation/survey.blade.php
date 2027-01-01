@extends('silisda.layout')
@section('title','Survei kepuasan')
@section('content')
<div class="head"><div><h1>Survei kepuasan pengguna</h1><p class="muted">Triwulan {{ substr($period,6) }} tahun {{ substr($period,0,4) }}. Hasil ditampilkan sebagai rata-rata tanpa nama.</p></div></div>
@if($mine)<p class="success">Anda sudah mengisi triwulan ini. Mengirim lagi akan mengganti jawaban sebelumnya.</p>@endif
<section><form method="post" action="{{ route('survey.save') }}">@csrf
@foreach($questions as $k=>$q)<fieldset><legend>{{ $q }}</legend>@foreach([1=>'Sangat tidak setuju',2=>'Tidak setuju',3=>'Cukup',4=>'Setuju',5=>'Sangat setuju'] as $n=>$l)<label style="display:inline-block;margin-right:16px;font-weight:400"><input type="radio" name="{{ $k }}" value="{{ $n }}" required @checked((int) old($k,$mine->$k ?? 0)===$n)>{{ $l }}</label>@endforeach</fieldset>@endforeach
<label for="comment">Saran (opsional, tanpa nama atau NIK)</label><textarea id="comment" name="comment" maxlength="500" rows="3">{{ old('comment',$mine->comment ?? '') }}</textarea><button>Kirim jawaban</button></form></section>
@endsection
