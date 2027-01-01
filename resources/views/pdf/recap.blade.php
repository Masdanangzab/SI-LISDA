<!doctype html><html lang="id"><head><meta charset="utf-8">@include('pdf.style')</head><body>@include('pdf.kop',['judul'=>'REKAPITULASI SATLINMAS'])
<h1>{{ $title }}</h1><p class="s">{{ $scope }} · {{ $from }} sampai {{ $to }}</p>
<table><thead><tr>@foreach($head as $h)<th>{{ $h }}</th>@endforeach</tr></thead><tbody>@forelse($rows as $r)<tr>@foreach($r as $c)<td @if(is_numeric($c)) class="n" @endif>{{ $c ?? '—' }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($head) }}">Tidak ada data.</td></tr>@endforelse</tbody></table>
<p class="s">Dicetak {{ now()->format('Y-m-d H:i') }} WITA dari SI-LISDA.</p></body></html>
