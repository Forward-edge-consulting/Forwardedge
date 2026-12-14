@if ($paginator->hasPages())
    <nav class="d-flex justify-content-center" aria-label="{{ __('Pagination Navigation') }}">
        <ul class="d-flex gap-2">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <li><span class="page-numbers opacity-50 pe-none" aria-disabled="true" aria-label="{{ __('Previous page') }}"><i class="tji-arrow-left-long" aria-hidden="true"></i></span></li>
            @else
                <li><a class="page-numbers" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous page') }}"><i class="tji-arrow-left-long" aria-hidden="true"></i></a></li>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <li><span aria-hidden="true">{{ $element }}</span></li>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="page-numbers current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="page-numbers" href="{{ $url }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <li><a class="page-numbers" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next page') }}"><i class="tji-arrow-right-long" aria-hidden="true"></i></a></li>
            @else
                <li><span class="page-numbers opacity-50 pe-none" aria-disabled="true" aria-label="{{ __('Next page') }}"><i class="tji-arrow-right-long" aria-hidden="true"></i></span></li>
            @endif
        </ul>
    </nav>
@endif
