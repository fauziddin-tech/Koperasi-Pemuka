@if ($paginator->hasPages())
<nav class="pager" aria-label="Halaman">
    @if ($paginator->onFirstPage())<span class="off">&lsaquo;</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">&lsaquo;</a>@endif
    @isset($elements)
        @foreach ($elements as $element)
            @if (is_string($element))<span class="off">{{ $element }}</span>@endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())<span class="on">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
                @endforeach
            @endif
        @endforeach
    @endisset
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">&rsaquo;</a>@else<span class="off">&rsaquo;</span>@endif
</nav>
@endif
