@extends('silisda.layout')
@section('title','Instrumen IPM '.$year)
@section('crumb','Bobot dan target '.$year)
@section('content')
@php($w = fn ($n) => number_format($n/1000,3,'.',''))
@php($keys = array_keys($instrument['kelompok']))
@php($spare = $keys ? chr(min(90, ord(max($keys)) + 1)) : 'A')
<div class="head"><div><h1>Bobot dan target IPM {{ $year }}</h1><p class="muted">Perubahan hanya berlaku untuk tahun {{ $year }}. Tahun berikutnya menyalin isi tahun terakhir.</p></div><a class="btn secondary" href="{{ route('silisda.ipm.index',$year) }}">Kembali ke IPM</a></div>
<form method="post" action="{{ route('silisda.ipm.instrument.save',$year) }}" style="background:none;border:0;padding:0;box-shadow:none">@csrf
<section><div class="row"><div><label for="versi">Nama versi instrumen</label><input id="versi" name="versi" minlength="3" maxlength="30" value="{{ old('versi',$report->instrument_version) }}" required></div><div><label for="target">Target IKP {{ $year }}</label><input id="target" type="number" step="0.01" min="0" max="100" name="target" value="{{ old('target',$target) }}"></div></div><label for="sumber">Dokumen dasar</label><input id="sumber" name="sumber" minlength="5" maxlength="250" value="{{ old('sumber',$instrument['sumber']) }}" required>
<p class="muted">Jumlah bobot subdimensi harus 1,000. Jumlah bobot indikator di tiap subdimensi juga 1,000, dengan selisih pembulatan paling banyak 0,005. Kosongkan uraian untuk menghapus baris.</p></section>
@foreach($instrument['kelompok'] + [$spare => ['nama'=>'','dimensi'=>'','bobot'=>0,'indikator'=>[]]] as $k=>$g)
@php($new = $g['nama']==='')
<section><details @unless($new) open @endunless><summary>{{ $new ? 'Tambah subdimensi '.$k : $k.'. '.$g['nama'] }}</summary>
<div class="row"><div><label for="n-{{ $k }}">Subdimensi</label><input id="n-{{ $k }}" name="g[{{ $k }}][nama]" maxlength="150" value="{{ old("g.$k.nama",$g['nama']) }}"></div><div><label for="d-{{ $k }}">Dimensi</label><input id="d-{{ $k }}" name="g[{{ $k }}][dimensi]" maxlength="150" value="{{ old("g.$k.dimensi",$g['dimensi']) }}"></div><div><label for="b-{{ $k }}">Bobot subdimensi</label><input id="b-{{ $k }}" type="number" step="0.001" min="0" max="1" name="g[{{ $k }}][bobot]" value="{{ old("g.$k.bobot",$new?'':$w($g['bobot'])) }}"></div></div>
<div class="table"><table><thead><tr><th>Kode</th><th>Uraian indikator</th><th>Bobot</th></tr></thead><tbody>
@foreach($g['indikator'] + array_fill_keys(array_map(fn ($n) => "baru$n", range(1, $new ? 5 : 2)), [0,'']) as $c=>$i)<tr><td>{{ str_starts_with($c,'baru') ? 'Baru' : $c }}</td><td style="min-width:260px"><textarea name="g[{{ $k }}][i][{{ $c }}][t]" maxlength="400" rows="2" style="min-height:62px" aria-label="Uraian {{ $c }} subdimensi {{ $k }}">{{ old("g.$k.i.$c.t",$i[1]) }}</textarea></td><td style="width:130px"><input type="number" step="0.001" min="0" max="1" name="g[{{ $k }}][i][{{ $c }}][w]" value="{{ old("g.$k.i.$c.w",$i[0]?$w($i[0]):'') }}" aria-label="Bobot {{ $c }} subdimensi {{ $k }}"></td></tr>
@endforeach</tbody></table></div></details></section>
@endforeach
<button>Simpan instrumen {{ $year }}</button></form>
@endsection
