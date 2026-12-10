@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Phân trang">
        @if ($paginator->onFirstPage())<span>‹</span>@else<a href="{{ $paginator->previousPageUrl() }}">‹</a>@endif
        @foreach (range(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page)
            @if ($page === $paginator->currentPage())<span class="active">{{ $page }}</span>@else<a href="{{ $paginator->url($page) }}">{{ $page }}</a>@endif
        @endforeach
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">›</a>@else<span>›</span>@endif
    </nav>
@endif
