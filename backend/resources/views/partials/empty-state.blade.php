<div class="empty py-5">
    <div class="empty-icon">
        <svg xmlns="http://www.w3.org/2000/svg" class="icon text-secondary" width="40" height="40" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" fill="none"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M4 4m0 2a2 2 0 0 1 2 -2h12a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-12a2 2 0 0 1 -2 -2z" /><path d="M4 13h3l3 3h4l3 -3h3" /></svg>
    </div>
    <p class="empty-title">{{ $title ?? 'Belum ada data' }}</p>
    @if (!empty($subtitle))
        <p class="empty-subtitle text-secondary">{{ $subtitle }}</p>
    @endif
</div>
