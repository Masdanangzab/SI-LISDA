@extends('silisda.layout')
@section('content')
<h1>Calon bukti IPM 2026</h1><p>Pemetaan berdasarkan jenis register. Bukan bukti sah dan bukan skor. Maksimal 200 calon terbaru dalam cakupan akun; periksa sumber dan relevansi, kemudian unggah dokumen ke Evidence Center. Indikator tanpa kandidat tetap diisi manual pada menu IPM.</p><div class="table"><table><tr><th>ID register</th><th>Judul</th><th>Tanggal</th><th>Calon indikator</th></tr>@forelse($items as $a)<tr><td>{{ $a['id'] }}</td><td><a href="{{ route('reports.show',$a['id']) }}">{{ $a['title'] }}</a></td><td>{{ $a['date'] }}</td><td>{{ implode(', ',$a['codes']) }}</td></tr>@empty<tr><td colspan="4">Belum ada kandidat.</td></tr>@endforelse</table></div><a href="{{ route('ultimate.documents') }}">Buka Evidence Center</a>
@endsection
