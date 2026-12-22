@if ($paginator->hasPages())
<nav class="pagination">
    @if ($paginator->onFirstPage())
        <span class="page-link" style="opacity:.4">← Prev</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="page-link">← Prev</a>
    @endif
    <span style="font-family:'IBM Plex Mono',monospace;font-size:.75rem;font-weight:700;color:#0a0a0a;padding:7px 6px">HAL. {{ $paginator->currentPage() }}</span>
    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="page-link">Next →</a>
    @else
        <span class="page-link" style="opacity:.4">Next →</span>
    @endif
</nav>
@endif
