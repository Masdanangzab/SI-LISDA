@extends('silisda.layout')
@section('title','Akun wilayah sekaligus')@section('crumb','Akun wilayah sekaligus')
@section('content')
<div class="head"><div><h1>Akun wilayah sekaligus</h1><p class="muted">Membuat satu akun operator untuk setiap wilayah yang belum memilikinya.</p></div></div>
<div class="grid two">@foreach(['kecamatan'=>'Kecamatan','desa'=>'Desa dan kelurahan'] as $k=>$l)<section><h2>{{ $l }}</h2><p>{{ $total[$k]-$missing[$k] }} dari {{ $total[$k] }} wilayah sudah memiliki akun.</p>
@if($missing[$k])<form method="post" action="{{ route('admin.bulk.create') }}">@csrf<input type="hidden" name="kind" value="{{ $k }}"><label for="d-{{ $k }}">Domain untuk nama masuk</label><input id="d-{{ $k }}" name="domain" value="{{ old('domain',$domain) }}" placeholder="contoh.go.id" maxlength="100" required><p class="muted">Nama masuk menjadi {{ $k }}.kodewilayah@domain. Alamat ini tidak perlu memiliki kotak surat.</p><button>Buat {{ $missing[$k] }} akun dan unduh daftarnya</button></form>@else<p class="success">Semua wilayah sudah memiliki akun.</p>@endif</section>@endforeach</div>
<section><h2>Sebelum menekan tombol</h2><ul><li>Kata sandi awal hanya ada pada berkas Excel yang diunduh dan tidak dapat ditampilkan lagi.</li><li>Kirim setiap baris hanya kepada operator wilayahnya, lalu hapus berkasnya.</li><li>Setiap operator wajib mengganti kata sandi saat pertama kali masuk.</li><li>Bila berkas hilang, atur ulang akun satu per satu di <a href="{{ route('admin') }}">Wilayah dan akun</a>.</li></ul></section>
@endsection
