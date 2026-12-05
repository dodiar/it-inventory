@if ($paginator->total() > 0)
    <div class="card-footer d-flex align-items-center justify-content-between flex-wrap gap-2">
        <p class="m-0 text-secondary">
            Menampilkan <span>{{ $paginator->firstItem() ?? 0 }}</span>–<span>{{ $paginator->lastItem() ?? 0 }}</span>
            dari <span>{{ $paginator->total() }}</span> data
        </p>

        @if ($paginator->hasPages())
            <ul class="pagination m-0">
                <li class="page-item {{ $paginator->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $paginator->previousPageUrl() ?? '#' }}">Prev</a>
                </li>

                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li class="page-item disabled"><span class="page-link">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <li class="page-item {{ $page == $paginator->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach
                    @endif
                @endforeach

                <li class="page-item {{ $paginator->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $paginator->nextPageUrl() ?? '#' }}">Next</a>
                </li>
            </ul>
        @endif
    </div>
@endif
