@if ($paginator->hasPages())
    <nav aria-label="Halaman" class="mt-5 flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())
            <span class="min-w-28"></span>
        @else
            <x-button variant="secondary" size="sm" icon="chevron-left" :href="$paginator->previousPageUrl()" rel="prev">Sebelumnya</x-button>
        @endif

        <p class="text-sm text-ink-soft">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</p>

        @if ($paginator->hasMorePages())
            <x-button variant="secondary" size="sm" :href="$paginator->nextPageUrl()" rel="next">Berikutnya</x-button>
        @else
            <span class="min-w-28"></span>
        @endif
    </nav>
@endif
