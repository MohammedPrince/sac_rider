@if ($paginator->hasPages())
    <div class="pagination-bar">
        <span>{{ __('admin.common.showing', ['from' => $paginator->firstItem(), 'to' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</span>
        <div style="display:flex;gap:8px">
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary btn-sm" aria-disabled="true" style="opacity:.5">{{ __('admin.common.previous') }}</span>
            @else
                <a class="btn btn-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('admin.common.previous') }}</a>
            @endif
            @if ($paginator->hasMorePages())
                <a class="btn btn-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('admin.common.next') }}</a>
            @else
                <span class="btn btn-secondary btn-sm" aria-disabled="true" style="opacity:.5">{{ __('admin.common.next') }}</span>
            @endif
        </div>
    </div>
@endif
