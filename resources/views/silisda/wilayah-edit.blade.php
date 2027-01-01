@extends('silisda.layout')
@section('content')
<h1>Edit desa/kelurahan</h1><p>Kecamatan: {{ $village->district_name }} ({{ $village->district_code }}). ID {{ $village->id }} tetap.</p>
<form method="post" action="{{ route('admin.village.update',$village->id) }}">@csrf
<input type="hidden" name="previous_code" value="{{ $village->code }}"><input type="hidden" name="previous_name" value="{{ $village->name }}"><input type="hidden" name="previous_type" value="{{ $village->type }}">
<label>Kode wilayah</label><input name="code" maxlength="13" required value="{{ old('code',$village->code) }}">
<label>Nama</label><input name="name" maxlength="150" required value="{{ old('name',$village->name) }}">
<label>Jenis</label><select name="type">@foreach(['desa','kelurahan'] as $type)<option value="{{ $type }}" @selected(old('type',$village->type)===$type)>{{ ucfirst($type) }}</option>@endforeach</select>
<label>Alasan koreksi dan sumber resmi</label><textarea name="reason" required minlength="5" maxlength="500">{{ old('reason') }}</textarea><p class="notice">Perubahan kode memerlukan impor ulang batas GIS. Data anggota dan kegiatan tetap terhubung dengan ID yang sama.</p><button>Simpan koreksi</button> <a href="{{ route('admin') }}">Batal</a></form>
<section><h3>Riwayat koreksi terakhir</h3><div class="table"><table><tr><th>Waktu</th><th>Sebelum</th><th>Sesudah</th><th>Alasan</th></tr>@foreach($history as $h)<tr><td>{{ \App\Support\Tgl::dt($h->created_at) }}</td><td>{{ $h->before }}</td><td>{{ $h->after }}</td><td>{{ $h->reason }}</td></tr>@endforeach</table></div></section>
@endsection
