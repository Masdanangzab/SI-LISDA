@extends('silisda.layout')
@section('content')
<h2>Kualitas Data &amp; Peringatan Operasional</h2>
<p>Ringkasan internal berdasarkan cakupan akun. Tidak menampilkan NIK atau identitas pelapor. Peringatan bukan penetapan wilayah rawan atau penilaian IPM resmi.</p>
<form method="get" action="{{ route('quality') }}"><label for="month">Bulan laporan kegiatan</label><input id="month" name="month" type="month" value="{{ $month }}"><button>Tampilkan</button></form>
@php($labels=['members'=>'Anggota aktif terdaftar','missing_sk'=>'Anggota tanpa nomor SK','missing_appointment'=>'Anggota tanpa tanggal pengangkatan','missing_position'=>'Anggota tanpa jabatan','activities'=>'Laporan kegiatan bulan terpilih','no_activity_reports'=>'Wilayah tanpa laporan kegiatan bulan terpilih','pending_complaint'=>'Aduan menunggu verifikasi (semua periode)','damaged_post'=>'Poskamling rusak (semua catatan aktif)','missing_coordinates'=>'Poskamling koordinat tidak valid/kosong'])
<div class="grid">@foreach($labels as $k=>$label)<div class="card">{{ $label }}<div class="metric">{{ $metrics[$k] }}</div></div>@endforeach</div>
<p class="muted">Nol laporan tidak berarti tidak ada kegiatan. Satu anggota dapat memiliki beberapa kekurangan data; jumlah kekurangan tidak dijumlahkan sebagai jumlah anggota unik. Nol catatan Poskamling tidak berarti tidak ada Poskamling.</p>
<div style="overflow-x:auto"><table><thead><tr><th>Kecamatan</th><th>Desa/kelurahan</th>@foreach($labels as $k=>$label)@if($k!=='no_activity_reports')<th>{{ $label }}</th>@endif @endforeach</tr></thead><tbody>@forelse($rows as $row)<tr><td>{{ $row['district'] }}</td><td>{{ $row['name'] }}</td>@foreach($labels as $k=>$label)@if($k!=='no_activity_reports')<td>{{ $row[$k] }}</td>@endif @endforeach</tr>@empty<tr><td colspan="10">Master wilayah belum tersedia dalam cakupan akun.</td></tr>@endforelse</tbody></table></div>
<p>Perbaiki data melalui menu Anggota, Kegiatan, Aduan atau Poskamling sesuai kewenangan. Sistem ini menampilkan peringatan saat halaman dibuka, belum mengirim notifikasi otomatis.</p>
@endsection
