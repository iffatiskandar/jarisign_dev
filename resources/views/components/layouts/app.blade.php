<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name') }}</title>

    {{-- Resolve theme before first paint: stored choice, else system preference. --}}
    <script>
        (() => {
            try {
                const stored = localStorage.getItem('theme');
                document.documentElement.dataset.theme =
                    stored === 'light' || stored === 'dark'
                        ? stored
                        : (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
            } catch (e) {}
        })();
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="skip-link">Skip to content</a>

    <header class="border-b border-line">
        <div class="mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="font-mono text-sm font-medium tracking-wider text-ink">
                BIM<span class="text-accent" aria-hidden="true">·</span>CONSTELLATION
            </a>

            <button type="button" class="btn btn-ghost" data-theme-toggle aria-label="Switch to light theme">
                <span class="theme-glyph mr-2" aria-hidden="true"></span>
                <span data-theme-label>Light</span>
            </button>
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-line">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p>{{ config('app.name') }} — Bahasa Isyarat Malaysia, star by star.</p>
            <p class="font-mono text-xs">L1–L4 · static signs first</p>
        </div>
    </footer>
</body>
</html>
