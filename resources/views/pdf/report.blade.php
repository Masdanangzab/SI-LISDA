<!doctype html><html lang="id"><head><meta charset="utf-8">@include('pdf.style')</head><body>@include('pdf.kop',['judul'=>'LAPORAN '.mb_strtoupper($meta['name'])])
<h1>{{ $item->title }}</h1><p class="s">{{ $item->report_no }} · {{ $item->village_name }}, {{ $item->district_name }}</p>
<table><tr><th width="34%">Waktu</th><td>{{ $item->occurred_at ? substr($item->occurred_at,0,16).' WITA' : substr($item->record_date,0,10) }}</td></tr>
@if($item->personnel!==null)<tr><th>Personel</th><td>{{ $item->personnel }}</td></tr>@endif
@foreach($meta['fields'] as $k=>$f)@if(($details[$k]??null)!==null)<tr><th>{{ $f[0] }}</th><td>{{ $f[2]==='select'?ucfirst(str_replace('_',' ',$details[$k])):$details[$k] }}</td></tr>@endif
@endforeach
@if($cadres)<tr><th>Kader</th><td>{{ implode(', ',$cadres['names']) ?: 'Belum dicantumkan' }}{{ $cadres['others'] ? ', dan '.$cadres['others'].' kader dari wilayah lain' : '' }}</td></tr>@endif
<tr><th>Koordinat</th><td>{{ $item->lat!==null ? $item->lat.', '.$item->lon : '—' }}</td></tr><tr><th>Status verifikasi</th><td>{{ config('laporan.verify')[$item->verify_status] }}{{ $item->verified_at ? ' pada '.substr($item->verified_at,0,16) : '' }}</td></tr><tr><th>Bukti dukung tersimpan</th><td>{{ $evidence }} berkas</td></tr></table>
<p class="s">Dicetak {{ now()->format('Y-m-d H:i') }} WITA dari SI-LISDA. Keluaran register internal; belum ditandatangani pejabat berwenang.</p></body></html>
