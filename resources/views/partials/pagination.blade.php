{{-- Previous / next with a plain position line. Used by every paginated list. --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-4 text-sm">
        <p class="text-muted tabular">
            @if (method_exists($paginator, 'total'))
                {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
            @else
                Page {{ $paginator->currentPage() }}
            @endif
        </p>

        <div class="flex items-center gap-2">
            @if ($paginator->onFirstPage())
                <x-button variant="secondary" size="sm" disabled icon="heroicon-m-chevron-left">Previous</x-button>
            @else
                <x-button variant="secondary" size="sm" :href="$paginator->previousPageUrl()" rel="prev" icon="heroicon-m-chevron-left">Previous</x-button>
            @endif

            @if ($paginator->hasMorePages())
                <x-button variant="secondary" size="sm" :href="$paginator->nextPageUrl()" rel="next">Next <x-heroicon-m-chevron-right class="size-4" aria-hidden="true" /></x-button>
            @else
                <x-button variant="secondary" size="sm" disabled>Next <x-heroicon-m-chevron-right class="size-4" aria-hidden="true" /></x-button>
            @endif
        </div>
    </nav>
@endif
