@if ($paginator->hasPages())
    <nav class="pagination-bar" role="navigation" aria-label="Navigasi Halaman">
        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &rsaquo;</a>
            @else
                <span class="page-link is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
