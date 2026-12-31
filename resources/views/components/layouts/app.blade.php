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
        @php
            $user = auth()->user();
            $isStudent = $user->role === \App\Enums\Role::Student;
        @endphp
        <div class="min-h-screen">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-2 border-b-2 border-line bg-bg px-3 sm:px-4">
                <div class="flex min-w-0 items-center gap-1">
                    <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar" class="icon-btn">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('home') }}" class="app-brand items-center gap-2 text-base font-extrabold tracking-tight text-ink sm:text-lg">
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                        JariSign
                    </a>
                </div>

                <div class="flex items-center gap-0.5 sm:gap-1">
                    @if ($isStudent)
                        <livewire:student.join-class-button />
                    @endif

                    <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
                        <span class="theme-glyph text-lg leading-none" aria-hidden="true"></span>
                        <span class="sr-only" data-theme-label>Dark</span>
                    </button>

                    <div class="relative" data-menu-root>
                        <button type="button" class="icon-btn" data-menu-toggle aria-expanded="false" aria-controls="settings-menu" aria-label="Settings" title="Settings">
                            <x-nav-icon name="settings" />
                        </button>
                        <div id="settings-menu" data-menu class="absolute right-0 top-full z-50 mt-2 hidden w-64 rounded-2xl border-2 border-line bg-surface p-2 shadow-xl">
                            <p class="nav-heading px-3 pb-1 pt-1.5">Settings</p>
                            <button type="button" class="menu-link flex w-full items-center gap-2 text-left" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
                                <span class="theme-glyph w-5 text-center" aria-hidden="true"></span>
                                <span>Switch theme</span>
                            </button>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-link w-full text-left">Log out</button>
                            </form>
                        </div>
                    </div>

                    <div class="relative" data-menu-root>
                        <button type="button" class="grid h-10 w-10 place-items-center rounded-full bg-accent-soft text-sm font-extrabold text-ink transition hover:ring-2 hover:ring-line-strong" data-menu-toggle aria-expanded="false" aria-controls="profile-menu" aria-label="Account menu for {{ $user->name }}" title="{{ $user->name }}">
                            {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                        </button>
                        <div id="profile-menu" data-menu class="absolute right-0 top-full z-50 mt-2 hidden w-64 rounded-2xl border-2 border-line bg-surface p-2 shadow-xl">
                            <div class="px-3 py-2">
                                <p class="truncate text-sm font-bold">{{ $user->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                                <p class="truncate text-xs capitalize text-muted">{{ $user->role->value }}</p>
                            </div>
                            <div class="my-1 border-t border-line"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="menu-link w-full text-left">Log out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <div data-sidebar-overlay class="fixed inset-0 z-40 hidden bg-ink/50 lg:hidden"></div>

            <div class="lg:flex">
                <aside id="app-sidebar" data-sidebar class="app-sidebar shrink-0 flex-col border-r-2 border-line bg-surface">
                    <div class="flex items-center justify-between gap-3 border-b-2 border-line px-4 py-3 lg:hidden">
                        <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-accent text-base text-accent-ink" aria-hidden="true">J</span>
                            JariSign
                        </a>
                        <button type="button" data-sidebar-close class="btn btn-ghost px-3 py-1 text-xs">Close</button>
                    </div>

                    <x-app-nav />
                </aside>

                <div class="flex min-h-[calc(100vh-4rem)] min-w-0 flex-1 flex-col">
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
                        <a href="{{ route('library.index') }}" class="icon-btn" aria-label="Library" title="Library" @if (request()->routeIs('library.index')) aria-current="page" @endif>
                            <x-nav-icon name="library" />
                            <span class="sr-only">Library</span>
                        </a>
                        <a href="{{ route('login') }}" class="icon-btn" aria-label="Log in" title="Log in">
                            <x-nav-icon name="login" />
                            <span class="sr-only">Log in</span>
                        </a>
                        <a href="{{ route('register') }}" class="icon-btn" aria-label="Register" title="Register">
                            <x-nav-icon name="register" />
                            <span class="sr-only">Register</span>
                        </a>
                        <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch to dark theme" title="Switch to dark theme">
                            <span class="theme-glyph text-lg leading-none" aria-hidden="true"></span>
                            <span class="sr-only" data-theme-label>Dark</span>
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
