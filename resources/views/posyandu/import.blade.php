@extends('silisda.layout')
@section('crumb','Impor Excel')
@section('content')
<h1>Impor kader dari Excel</h1>
<section><ol><li><a href="{{ route('cadres.template') }}">Unduh templat</a> dan isi sesuai kolomnya. Maksimal {{ \App\Support\MemberImport::MAX_ROWS }} kader per berkas.</li><li>Kolom Nama Posyandu boleh kosong. Bila diisi, namanya harus sudah ada pada <a href="{{ route('ops.posyandu') }}">Daftar Posyandu</a>. NIK tidak diperlukan.</li><li>Unggah untuk diperiksa. Belum ada data yang disimpan.</li><li>Perbaiki baris yang ditolak, lalu unggah lagi dengan pilihan simpan.</li></ol>
<form method="post" enctype="multipart/form-data" action="{{ route('cadres.import.run') }}">@csrf<label for="file">Berkas Excel (.xlsx, maks. 5 MB)</label><input id="file" type="file" name="file" accept=".xlsx" required><label><input type="checkbox" name="apply" value="1"> Simpan bila semua baris sah</label><button>Periksa berkas</button></form></section>
@if($result)<section><h2>Hasil pemeriksaan</h2><p class="{{ $result['errors']?'error':'success' }}">{{ $result['total'] }} baris dibaca. {{ $result['errors'] ? count($result['errors']).' kesalahan ditemukan; tidak ada data yang disimpan.' : ($result['saved'] ? $result['saved'].' kader disimpan.' : 'Semua baris sah dan siap disimpan.') }}</p>@if($result['errors'])<div class="table"><table><thead><tr><th>Baris</th><th>Masalah</th></tr></thead><tbody>@foreach(array_slice($result['errors'],0,200) as $e)<tr><td>{{ $e['row'] }}</td><td>{{ $e['message'] }}</td></tr>@endforeach</tbody></table></div>@endif</section>@endif
@endsection
