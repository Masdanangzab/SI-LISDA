@extends('silisda.layout')
@section('content')
<h1>Asisten analisis internal</h1><p>Versi berbasis aturan, bukan AI generatif. Tidak mengirim data ke penyedia eksternal. Hasil hanya dari cakupan akun.</p><form method="get"><label>Topik<select name="topic">@foreach(['anggota','kegiatan','aduan','ipm'] as $t)<option value="{{ $t }}" @selected($t===$topic)>{{ $t }}</option>@endforeach</select></label><button>Analisis</button></form><p>{{ $result }}</p>
@endsection
