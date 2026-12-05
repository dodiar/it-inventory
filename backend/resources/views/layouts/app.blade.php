<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>@yield('title', 'IT Inventory Management System')</title>
    <script>
        (function () {
            var theme = localStorage.getItem('ui_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    data-flash-success="{{ session('success') }}"
    data-flash-error="{{ session('error') }}"
    data-open-modal="{{ ($errors->any() || session('error')) ? old('_modal') : (isset($editing) ? 'modal-edit' : '') }}"
>
    <div class="page">
        @include('partials.sidebar')
        @include('partials.topbar')

        <div class="page-wrapper">
            @yield('content')
        </div>
    </div>

    <script src="{{ asset('vendor/tabler/tabler.min.js') }}" defer></script>
</body>
</html>
