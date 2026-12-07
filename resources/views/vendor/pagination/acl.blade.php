@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="mt-12">
        <ul class="m-0 flex list-none flex-wrap items-center justify-center gap-2 p-0">
            @if (! $paginator->onFirstPage())
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="bouton bouton-contour">Page précédente</a></li>
            @endif
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="px-2 text-gris-600">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="bouton bouton-sombre min-w-11 px-4">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" class="bouton bouton-contour min-w-11 px-4"><span class="sr-only">Page </span>{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" class="bouton bouton-contour">Page suivante</a></li>
            @endif
        </ul>
    </nav>
@endif
