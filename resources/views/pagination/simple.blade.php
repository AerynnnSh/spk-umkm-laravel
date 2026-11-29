{{-- Pagination sederhana tanpa Tailwind dan tanpa SVG.
     Dipakai karena pagination default Laravel (tailwind) merender chevron
     SVG class "w-5 h-5" yang tanpa Tailwind tidak berukuran dan tampil
     raksasa (300x150). View ini hanya memakai teks dan class .pager.* --}}
@if ($paginator->hasPages())
    <nav class="pager" role="navigation" aria-label="Navigasi halaman">
        <span class="pager-info">Menampilkan {{ $paginator->firstItem() }} sampai {{ $paginator->lastItem() }} dari {{ $paginator->total() }} hasil</span>
        <span class="pager-links">
            @if ($paginator->onFirstPage())
                <span class="pager-link pager-disabled" aria-disabled="true">&lsaquo; Sebelumnya</span>
            @else
                <a class="pager-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo; Sebelumnya</a>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pager-link pager-disabled">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pager-link pager-current" aria-current="page">{{ $page }}</span>
                        @else
                            <a class="pager-link" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <a class="pager-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &rsaquo;</a>
            @else
                <span class="pager-link pager-disabled" aria-disabled="true">Berikutnya &rsaquo;</span>
            @endif
        </span>
    </nav>
@endif
