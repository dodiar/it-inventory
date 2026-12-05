<div class="page-header d-print-none">
    <div class="container-xl">
        <div class="row g-2 align-items-center">
            <div class="col">
                @if (!empty($pretitle))
                    <div class="page-pretitle">{{ $pretitle }}</div>
                @endif
                <h2 class="page-title">{{ $title }}</h2>
            </div>
            @if (!empty($actions))
                <div class="col-auto ms-auto d-print-none">
                    {!! $actions !!}
                </div>
            @elseif (View::hasSection('page-actions'))
                <div class="col-auto ms-auto d-print-none">
                    @yield('page-actions')
                </div>
            @endif
        </div>
    </div>
</div>
