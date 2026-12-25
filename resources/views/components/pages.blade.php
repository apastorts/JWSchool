@if($paginator->hasPages())
    <nav class="pages" aria-label="{{ __('ui.pages') }}">
        @if($paginator->onFirstPage())<span></span>@else<a class="button second" rel="prev" href="{{ $paginator->previousPageUrl() }}">{{ __('pagination.previous') }}</a>@endif
        <span>{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())<a class="button second" rel="next" href="{{ $paginator->nextPageUrl() }}">{{ __('pagination.next') }}</a>@else<span></span>@endif
    </nav>
@endif
