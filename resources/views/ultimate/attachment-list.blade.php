<div class="report-evidence"><strong>Bukti dukung</strong>
@forelse($files as $doc)<div><a href="{{ route('ultimate.download',$doc->id) }}">{{ $doc->title }}</a> · {{ number_format($doc->bytes/1024,1,',','.') }} KB · {{ ['pending'=>'Menunggu pemeriksaan','accepted'=>'Diterima internal','rejected'=>'Ditolak'][$doc->status]??$doc->status }} @if($doc->review_note) — {{ $doc->review_note }} @endif</div>
@empty<p class="muted">Belum ada lampiran.</p>@endforelse</div>
