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

    <header class="app-header border-b border-line">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="font-mono text-sm font-medium tracking-wider text-ink">
                BIM<span class="text-accent" aria-hidden="true">·</span>CONSTELLATION
            </a>

            <nav aria-label="Main" class="flex flex-wrap items-center gap-3 text-sm">
                <a href="{{ route('library.index') }}" class="hover:underline">Library</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
                    @if (auth()->user()->role === \App\Enums\Role::Student)
                        <a href="{{ route('learn.metrics') }}" class="hover:underline">Metrics</a>
                    @endif
                    @if (auth()->user()->role !== \App\Enums\Role::Parent)
                        <a href="{{ route('messages.index') }}" class="hover:underline">Messages</a>
                    @endif
                    <a href="{{ route('notifications.index') }}" class="hover:underline">
                        Notifications @if (($unreadCount = auth()->user()->unreadNotifications()->count()) > 0)({{ $unreadCount }})@endif
                    </a>
                    @if (auth()->user()->role === \App\Enums\Role::Teacher || auth()->user()->isAdmin())
                        <a href="{{ route('teach.classes') }}" class="hover:underline">Classes</a>
                        <a href="{{ route('teach.modules') }}" class="hover:underline">Modules</a>
                        <a href="{{ route('teach.assignments') }}" class="hover:underline">Assignments</a>
                        <a href="{{ route('teach.announcements') }}" class="hover:underline">Announcements</a>
                        <a href="{{ route('teach.feedback') }}" class="hover:underline">Feedback</a>
                        <a href="{{ route('teach.debug') }}" class="hover:underline">Debug</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.teachers') }}" class="hover:underline">Teachers</a>
                    @endif
                    <span class="text-muted">{{ auth()->user()->name }} ({{ auth()->user()->role->value }})</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="hover:underline">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Register</a>
                @endauth

                <button type="button" class="btn btn-ghost" data-theme-toggle aria-label="Switch to light theme">
                    <span class="theme-glyph mr-2" aria-hidden="true"></span>
                    <span data-theme-label>Light</span>
                </button>
            </nav>
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="app-footer border-t border-line">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p>{{ config('app.name') }} — Bahasa Isyarat Malaysia, star by star.</p>
            <p class="font-mono text-xs">L1–L4 · static signs first</p>
        </div>
    </footer>
</body>
</html>
