@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="pg">
        <p class="pg-info">
            {!! __('Showing') !!} <strong>{{ $paginator->firstItem() }}</strong>
            {!! __('to') !!} <strong>{{ $paginator->lastItem() }}</strong>
            {!! __('of') !!} <strong>{{ $paginator->total() }}</strong>
            {!! __('results') !!}
        </p>

        <span class="pg-nav">
            {{-- Previous --}}
            @if ($paginator->onFirstPage())
                <span class="pg-link pg-disabled" aria-disabled="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pg-link" aria-label="{{ __('pagination.previous') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
                </a>
            @endif

            {{-- Numbers --}}
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="pg-dots" aria-disabled="true">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="pg-link pg-active" aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="pg-link" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pg-link" aria-label="{{ __('pagination.next') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </a>
            @else
                <span class="pg-link pg-disabled" aria-disabled="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </span>
            @endif
        </span>
    </nav>
@endif
