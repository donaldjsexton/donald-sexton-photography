<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#f9f7f4">
    @stack('meta')
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('icon-192.png') }}">
    <link rel="preload" href="{{ asset('fonts/cormorant-garamond-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/cormorant-garamond-latin-500-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/css/gallery.css', 'resources/js/app.js'])
    @endif
</head>
<body class="gallery-page @yield('body_class')">
    <a class="skip-link" href="#main-content">Skip to main content</a>
    @include('partials.gallery-header')

    <main class="site-main" id="main-content" tabindex="-1">
        @yield('content')
    </main>

    @include('partials.site-footer')
    <script>
        // Keep the action bar pinned directly under the sticky gallery header.
        (function () {
            var header = document.querySelector('.gallery-header');
            if (!header) { return; }
            function sync() { document.documentElement.style.setProperty('--gallery-header-h', header.offsetHeight + 'px'); }
            sync();
            if (window.ResizeObserver) { new ResizeObserver(sync).observe(header); } else { window.addEventListener('resize', sync); }
        })();
    </script>
    @stack('scripts')
</body>
</html>
