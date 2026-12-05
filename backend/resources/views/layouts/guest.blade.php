<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>@yield('title', 'Login — IT Inventory')</title>
    <script>
        (function () {
            var theme = localStorage.getItem('ui_theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', theme === 'dark' ? 'dark' : 'light');
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="d-flex flex-column"
    data-flash-success="{{ session('success') }}"
    data-flash-error="{{ session('error') }}"
>
    @yield('content')

    <script src="{{ asset('vendor/tabler/tabler.min.js') }}" defer></script>
</body>
</html>
