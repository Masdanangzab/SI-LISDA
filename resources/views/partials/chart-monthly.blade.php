@php($mx = max(1, ...array_map(fn ($m) => max($m['verified'], $m['pending']), $monthly ?: [['verified'=>0,'pending'=>0]])))
@php($step = max(1, (int) ceil($mx / 4)))@php($top = $step * 4)
@if(array_sum(array_column($monthly,'verified')) + array_sum(array_column($monthly,'pending')) === 0)
@include('partials.empty',['icon'=>'chart','title'=>'Belum ada kegiatan pada periode ini','text'=>'Ubah rentang tanggal atau wilayah.'])
@else
<ul class="legend"><li><i style="background:var(--s1)"></i>Terverifikasi</li><li><i style="background:var(--s2)"></i>Menunggu verifikasi</li></ul>
@php($n = count($monthly))@php($w = 640 / $n)@php($bw = min(22, $w / 2 - 5))@php($y = fn ($v) => 170 - $v / $top * 150)
<div class="chart"><svg viewBox="0 0 690 200" role="img" aria-label="Grafik batang kegiatan per bulan; angka lengkap ada pada tabel di bawahnya">
@for($i=0;$i<=4;$i++)<line class="gridline" x1="40" x2="685" y1="{{ $y($i*$step) }}" y2="{{ $y($i*$step) }}"/><text x="34" y="{{ $y($i*$step)+4 }}" text-anchor="end">{{ $i*$step }}</text>@endfor
@foreach($monthly as $i=>$m)@php($x = 42 + $i*$w)<g class="col" tabindex="0" data-tip="{{ $m['label']."\nTerverifikasi: ".$m['verified']."\nMenunggu: ".$m['pending'] }}"><rect class="hit" x="{{ $x }}" y="15" width="{{ $w }}" height="157"/>
@foreach([['verified','--s1',-$bw-1],['pending','--s2',1]] as [$k,$c,$dx])@if($m[$k])@php($h = 170-$y($m[$k]))@php($bx = $x+$w/2+$dx)@php($r = min(4,$h))<path fill="var({{ $c }})" d="M{{ $bx }} 170v{{ -($h-$r) }}q0 {{ -$r }} {{ $r }} {{ -$r }}h{{ $bw-2*$r }}q{{ $r }} 0 {{ $r }} {{ $r }}v{{ $h-$r }}z"/>@endif
@endforeach<text x="{{ $x+$w/2 }}" y="188" text-anchor="middle">{{ $m['label'] }}</text></g>
@endforeach</svg></div>
<details><summary class="muted">Lihat sebagai tabel</summary><table><thead><tr><th>Bulan</th><th class="num">Terverifikasi</th><th class="num">Menunggu</th></tr></thead><tbody>@foreach($monthly as $m)<tr><td>{{ $m['label'] }}</td><td class="num">{{ $m['verified'] }}</td><td class="num">{{ $m['pending'] }}</td></tr>@endforeach</tbody></table></details>
@endif
