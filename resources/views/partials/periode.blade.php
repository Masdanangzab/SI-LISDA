{{-- mode: rentang (bulan, tahun, dari, sampai) atau bulan (bulan dan tahun wajib) --}}
@php($mode = $mode ?? 'rentang')
@php([$pYear,$pMonth] = $mode==='bulan' ? [(int) substr($month,0,4),(int) substr($month,5,2)] : \App\Support\Periode::match($from ?? null,$to ?? null))
<div><label for="bulan">Bulan</label><select id="bulan" name="bulan">@if($mode!=='bulan')<option value="">{{ isset($blank) ? 'Pilih bulan' : 'Semua bulan' }}</option>@endif @foreach(\App\Support\Periode::BULAN as $n=>$l)<option value="{{ $n }}" @selected($pMonth===$n)>{{ $l }}</option>@endforeach</select></div>
<div><label for="tahun">Tahun</label><select id="tahun" name="tahun">@if($mode!=='bulan')<option value="">{{ $blank ?? 'Semua tahun' }}</option>@endif @foreach(\App\Support\Periode::years($pYear) as $y)<option value="{{ $y }}" @selected($pYear===$y)>{{ $y }}</option>@endforeach</select></div>
@if($mode==='rentang')<div><label for="from">Dari</label><input id="from" type="date" name="from" value="{{ $from ?? '' }}"></div><div><label for="to">Sampai</label><input id="to" type="date" name="to" value="{{ $to ?? '' }}"></div>@endif
