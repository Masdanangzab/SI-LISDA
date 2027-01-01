@extends('silisda.layout')
@section('title','Status aduan')
@section('content')
<section>@isset($token)<h1>Aduan diterima</h1><p>Nomor aduan: <strong>{{ $ticket }}</strong></p><p>Simpan kode pelacakan ini. Kode tidak ditampilkan lagi.</p><p><code>{{ $token }}</code></p>@else<h1>Status aduan{{ $a?->ticket ? ' '.$a->ticket : '' }}</h1><p>{{ match($status){'pending'=>'Menunggu pemeriksaan petugas.','accepted'=>match(true){$a->verify_status==='ditolak'=>'Sudah diperiksa dan tidak dapat dilanjutkan.',$a->handling_status==='selesai'=>'Penanganan selesai.',$a->handling_status==='dikoordinasikan'=>'Sedang dikoordinasikan dengan pihak terkait.',default=>'Diteruskan ke petugas dan menunggu penanganan.'},'rejected'=>'Tidak diteruskan setelah pemeriksaan.',default=>'Kode tidak ditemukan.'} }}</p>@endisset<a href="{{ route('public.intake') }}">Kembali</a></section>
@endsection
