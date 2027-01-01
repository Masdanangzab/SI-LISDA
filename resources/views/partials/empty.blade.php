<div class="empty">@include('partials.icon',['name'=>$icon ?? 'inbox'])<p><strong>{{ $title ?? 'Belum ada data' }}</strong></p>@isset($text)<p class="muted">{{ $text }}</p>@endisset</div>
