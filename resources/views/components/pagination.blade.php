{{-- Pagination links in the Delivor design system (used by ->links()). --}}
@if ($paginator->hasPages())
    <nav class="dv-pagination" role="navigation" aria-label="Pagination">
        <div class="dv-pagination__info">
            @if (method_exists($paginator, 'total'))
                Showing <strong>{{ $paginator->firstItem() }}</strong>–<strong>{{ $paginator->lastItem() }}</strong>
                of <strong>{{ $paginator->total() }}</strong>
            @else
                Page {{ $paginator->currentPage() }}
            @endif
        </div>
        <ul class="dv-pagination__pages">
            @if ($paginator->onFirstPage())
                <li class="is-disabled" aria-disabled="true"><span aria-label="Previous"><i class="fe-chevron-left"></i></span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous"><i class="fe-chevron-left"></i></a></li>
            @endif

            @if (isset($elements))
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="is-disabled" aria-disabled="true"><span>{{ $element }}</span></li>
                    @endif
                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="is-active" aria-current="page"><span>{{ $page }}</span></li>
                            @else
                                <li><a href="{{ $url }}">{{ $page }}</a></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            @endif

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next"><i class="fe-chevron-right"></i></a></li>
            @else
                <li class="is-disabled" aria-disabled="true"><span aria-label="Next"><i class="fe-chevron-right"></i></span></li>
            @endif
        </ul>
    </nav>
@endif
