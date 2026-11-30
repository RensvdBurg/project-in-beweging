{{-- Zoekveld boven een lijst. Verwacht $action (URL), $search en $placeholder. --}}
<form method="get" action="{{ $action }}" class="mb-4 flex flex-wrap gap-2" role="search">
    <label class="relative min-w-0 flex-1">
        <span class="sr-only">Zoeken</span>
        <svg class="admin-muted pointer-events-none absolute left-3 top-1/2 -translate-y-1/2" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="m20 20-4.2-4.2M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        </svg>
        <input type="search" name="q" value="{{ $search }}" placeholder="{{ $placeholder }}" class="admin-input pl-9">
    </label>
    <button type="submit" class="admin-btn admin-btn-primary">Zoeken</button>
    @if ($search !== '')
        <a href="{{ $action }}" class="admin-btn admin-btn-secondary">Wissen</a>
    @endif
</form>
