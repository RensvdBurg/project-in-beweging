{{-- Vorige / Pagina x van y / Volgende. Verwacht $paginator. --}}
@if ($paginator->hasPages())
    <nav class="mt-5 flex items-center justify-between gap-3" aria-label="Paginering">
        @if ($paginator->onFirstPage())
            <span class="admin-btn admin-btn-secondary opacity-40" aria-disabled="true">Vorige</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="admin-btn admin-btn-secondary">Vorige</a>
        @endif

        <span class="admin-muted text-[12px] font-semibold">
            Pagina {{ $paginator->currentPage() }} van {{ $paginator->lastPage() }}
        </span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="admin-btn admin-btn-primary">Volgende</a>
        @else
            <span class="admin-btn admin-btn-secondary opacity-40" aria-disabled="true">Volgende</span>
        @endif
    </nav>
@endif
