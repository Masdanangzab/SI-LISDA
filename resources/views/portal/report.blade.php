@extends('silisda.layout')
@section('title','Kirim laporan')
@section('content')
<h1>Kirim laporan</h1><p class="notice">Keadaan darurat? <a href="tel:112">Hubungi 112</a> lebih dahulu. Laporan ini tidak dipantau setiap saat.</p>
@include('portal.queue')
<section><form method="post" enctype="multipart/form-data" action="{{ route('portal.store') }}" data-offline>@csrf<input type="hidden" name="client_uuid" value="{{ old('client_uuid',(string)\Illuminate\Support\Str::uuid()) }}">
<label for="category">Jenis laporan</label><select id="category" name="category" required><option value="">Pilih</option>@foreach($categories as $k=>$c)<option value="{{ $k }}" @selected(old('category')===$k)>{{ $c['name'] }}</option>@endforeach</select>
<label for="text">Uraian</label><textarea id="text" name="text" minlength="10" maxlength="1800" required>{{ old('text') }}</textarea><p class="muted">Jangan tulis NIK atau identitas korban.</p>
<div class="row"><div><label for="occurred_at">Waktu kejadian</label><input id="occurred_at" name="occurred_at" type="datetime-local" value="{{ old('occurred_at',now()->format('Y-m-d\TH:i')) }}" required></div><div><label for="personnel">Jumlah personel</label><input id="personnel" name="personnel" type="number" min="1" max="1000" value="{{ old('personnel',1) }}" required></div></div>
@include('partials.coords')
<label for="att">Foto bukti (JPG/PNG/PDF maks. 10 MB, MP4 maks. 16 MB, paling banyak 5)</label><input id="att" type="file" name="attachments[]" accept=".jpg,.jpeg,.png,.pdf,.mp4" multiple>
<p class="muted">Lokasi dan foto wajib, kecuali untuk gangguan ketertiban dan kejadian darurat.</p><p class="error" data-offline-error hidden>Laporan tidak dapat disimpan di perangkat ini. Periksa ruang penyimpanan.</p><button>Kirim laporan</button></form></section>
@endsection
