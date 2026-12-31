<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name') }}</title>

    {{-- Resolve theme and collapsed sidebar before first paint. --}}
    <script>
        (() => {
            try {
                const stored = localStorage.getItem('theme');
                document.documentElement.dataset.theme = stored === 'dark' ? 'dark' : 'light';
                if (localStorage.getItem('sidebar-collapsed') === '1') {
                    document.documentElement.dataset.sidebarCollapsed = 'true';
                }
            } catch (e) {}
        })();
    </script>

    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a href="#main" class="skip-link">Skip to content</a>

    @auth
        @php($user = auth()->user())
        <div class="min-h-screen lg:flex">
            <div data-sidebar-overlay class="fixed inset-0 z-40 hidden bg-ink/50 lg:hidden"></div>

            <aside id="app-sidebar" data-sidebar class="app-sidebar fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] shrink-0 flex-col border-r-2 border-line bg-surface lg:sticky lg:top-0 lg:h-screen">
                <div class="flex items-center justify-between gap-3 border-b-2 border-line px-5 py-4">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                            JariSign
                        </a>
                        <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Hide sidebar" title="Hide sidebar" class="btn btn-ghost hidden h-9 w-9 px-0 py-0 lg:inline-flex">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                                <path d="M4 7h16M4 12h16M4 17h16" />
                            </svg>
                        </button>
                    </div>
                    <button type="button" data-sidebar-close class="btn btn-ghost px-3 py-1 text-xs lg:hidden">Close</button>
                </div>

                <x-app-nav />

                <div class="space-y-3 border-t-2 border-line p-4">
                    <div class="flex items-center gap-2">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-accent-soft text-xs font-extrabold text-ink" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                            <p class="truncate text-xs text-muted capitalize">{{ $user->role->value }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn btn-ghost flex-1 px-3 py-1.5 text-xs" data-theme-toggle aria-label="Switch to light theme">
                            <span class="theme-glyph mr-1.5" aria-hidden="true"></span>
                            <span data-theme-label>Light</span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}" class="flex-1">
                            @csrf
                            <button type="submit" class="btn btn-ghost w-full px-3 py-1.5 text-xs">Log out</button>
                        </form>
                    </div>
                </div>
            </aside>

            <div class="flex min-h-screen min-w-0 flex-1 flex-col">
                <header class="app-topbar sticky top-0 z-30 items-center justify-between gap-3 border-b-2 border-line bg-bg/90 px-4 py-3 backdrop-blur">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink lg:hidden">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                        JariSign
                    </a>
                    <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Open menu" title="Open menu" class="btn btn-ghost h-10 w-10 px-0 py-0">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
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
            </div>
        </div>
    @else
        <div class="flex min-h-screen flex-col">
            <header class="app-header sticky top-0 z-40 border-b-2 border-line bg-bg/90 backdrop-blur">
                <div class="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                        JariSign
                    </a>

                    <nav aria-label="Main" class="flex flex-wrap items-center gap-1 text-sm sm:gap-1.5">
                        <a href="{{ route('library.index') }}" class="nav-link" @if (request()->routeIs('library.index')) aria-current="page" @endif>Library</a>
                        <a href="{{ route('login') }}" class="nav-link">Log in</a>
                        <a href="{{ route('register') }}" class="btn btn-primary px-4 py-1.5 text-xs">Register</a>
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
        </div>
    @endauth
</body>
</html>
