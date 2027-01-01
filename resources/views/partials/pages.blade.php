@if($paginator->hasPages())
<nav class="links" aria-label="Halaman">
@if($paginator->onFirstPage())<span class="muted">Sebelumnya</span>@else<a rel="prev" href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
<span>Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }} · {{ number_format($paginator->total(),0,',','.') }} data</span>
@if($paginator->hasMorePages())<a rel="next" href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@else<span class="muted">Berikutnya</span>@endif
</nav>
@endif
