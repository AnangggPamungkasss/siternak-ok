@if ($paginator->hasPages())
    <nav class="pagination-bar" role="navigation" aria-label="Navigasi Halaman">
        <div>
            @if ($paginator->firstItem())
                Menampilkan <strong>{{ $paginator->firstItem() }}</strong> - <strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
            @else
                Total <strong>{{ $paginator->count() }}</strong> data
            @endif
        </div>

        <div class="pagination-links">
            @if ($paginator->onFirstPage())
                <span class="page-link is-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
            @else
                <a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-link is-disabled">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-link is-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &rsaquo;</a>
            @else
                <span class="page-link is-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
            @endif
        </div>
    </nav>
@endif
