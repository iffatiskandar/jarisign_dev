<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name') }}</title>

    {{-- Resolve theme before first paint: light by default, stored choice wins. --}}
    <script>
        (() => {
            try {
                const stored = localStorage.getItem('theme');
                document.documentElement.dataset.theme = stored === 'dark' ? 'dark' : 'light';
            } catch (e) {}
        })();
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="skip-link">Skip to content</a>

    <header class="app-header sticky top-0 z-40 border-b-2 border-line bg-bg/90 backdrop-blur">
        <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink">
                <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                JariSign
            </a>

            <nav aria-label="Main" class="flex flex-wrap items-center gap-1 text-sm sm:gap-1.5">
                <a href="{{ route('library.index') }}" class="nav-link" @if (request()->routeIs('library.index')) aria-current="page" @endif>Library</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="nav-link" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                    @if (auth()->user()->role === \App\Enums\Role::Student)
                        <a href="{{ route('learn.metrics') }}" class="nav-link" @if (request()->routeIs('learn.metrics')) aria-current="page" @endif>Metrics</a>
                    @endif
                    @if (auth()->user()->role !== \App\Enums\Role::Parent)
                        <a href="{{ route('messages.index') }}" class="nav-link" @if (request()->routeIs('messages.index')) aria-current="page" @endif>Messages</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <details class="relative">
                            <summary class="nav-link cursor-pointer list-none @if (request()->routeIs('teach.*', 'admin.*')) bg-surface @endif">Admin</summary>
                            <div class="absolute right-0 z-40 mt-2 flex w-56 flex-col rounded-2xl border-2 border-line-strong bg-surface p-2 text-sm shadow-xl">
                                <a href="{{ route('admin.teachers') }}" class="menu-link" @if (request()->routeIs('admin.teachers')) aria-current="page" @endif>Teachers</a>
                                <a href="{{ route('teach.classes') }}" class="menu-link" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>Classes</a>
                                <a href="{{ route('teach.students') }}" class="menu-link" @if (request()->routeIs('teach.students')) aria-current="page" @endif>Students</a>
                                <a href="{{ route('teach.modules') }}" class="menu-link" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>Modules</a>
                                <a href="{{ route('teach.assignments') }}" class="menu-link" @if (request()->routeIs('teach.assignments')) aria-current="page" @endif>Assignments</a>
                                <a href="{{ route('teach.announcements') }}" class="menu-link" @if (request()->routeIs('teach.announcements')) aria-current="page" @endif>Announcements</a>
                                <a href="{{ route('teach.feedback') }}" class="menu-link" @if (request()->routeIs('teach.feedback')) aria-current="page" @endif>Feedback</a>
                                <a href="{{ route('teach.debug') }}" class="menu-link" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>Debug</a>
                            </div>
                        </details>
                    @elseif (auth()->user()->role === \App\Enums\Role::Teacher)
                        <details class="relative">
                            <summary class="nav-link cursor-pointer list-none @if (request()->routeIs('teach.*')) bg-surface @endif">Teach</summary>
                            <div class="absolute right-0 z-40 mt-2 flex w-56 flex-col rounded-2xl border-2 border-line-strong bg-surface p-2 text-sm shadow-xl">
                                <a href="{{ route('teach.classes') }}" class="menu-link" @if (request()->routeIs('teach.classes*')) aria-current="page" @endif>Classes</a>
                                <a href="{{ route('teach.students') }}" class="menu-link" @if (request()->routeIs('teach.students')) aria-current="page" @endif>Students</a>
                                <a href="{{ route('teach.modules') }}" class="menu-link" @if (request()->routeIs('teach.modules*')) aria-current="page" @endif>Modules</a>
                                <a href="{{ route('teach.assignments') }}" class="menu-link" @if (request()->routeIs('teach.assignments')) aria-current="page" @endif>Assignments</a>
                                <a href="{{ route('teach.announcements') }}" class="menu-link" @if (request()->routeIs('teach.announcements')) aria-current="page" @endif>Announcements</a>
                                <a href="{{ route('teach.feedback') }}" class="menu-link" @if (request()->routeIs('teach.feedback')) aria-current="page" @endif>Feedback</a>
                                <a href="{{ route('teach.debug') }}" class="menu-link" @if (request()->routeIs('teach.debug')) aria-current="page" @endif>Debug</a>
                            </div>
                        </details>
                    @endif
                    <span class="inline-flex items-center whitespace-nowrap rounded-full bg-surface px-3 py-1.5 text-xs font-bold text-ink">{{ auth()->user()->name }} <span class="ml-1 font-normal text-muted">({{ auth()->user()->role->value }})</span></span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-ghost px-4 py-1.5 text-xs">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="nav-link">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-primary px-4 py-1.5 text-xs">Register</a>
                @endauth

                <button type="button" class="btn btn-ghost px-4 py-1.5 text-xs" data-theme-toggle aria-label="Switch to light theme">
                    <span class="theme-glyph mr-1.5" aria-hidden="true"></span>
                    <span data-theme-label>Light</span>
                </button>
            </nav>
        </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="app-footer border-t-2 border-line">
        <div class="mx-auto flex w-full max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-muted sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <p class="font-extrabold text-ink">JariSign</p>
            <p class="font-hand text-base">Developed by Iffat Iskandar</p>
        </div>
    </footer>
</body>
</html>
