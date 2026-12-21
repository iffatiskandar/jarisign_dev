@php
    $status = $exception->getStatusCode() ?? 500;
    $messages = [
        403 => ['Not available to your account', 'This page belongs to another role or class. Continue from your dashboard instead.'],
        404 => ['Page not found', 'That link does not exist any more.'],
        419 => ['Session expired', 'Refresh the page and try again.'],
        429 => ['Slow down', 'Too many requests in a row. Wait a moment and try again.'],
        500 => ['Something went wrong', 'The error has been logged. Try again in a moment.'],
        503 => ['Down for maintenance', 'We will be back shortly.'],
    ];
    [$heading, $body] = $messages[$status] ?? ['Something went wrong', 'Try again in a moment.'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} — {{ config('app.name') }}</title>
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
    <main class="mx-auto flex w-full max-w-xl flex-1 flex-col justify-center px-4 py-16 sm:px-6">
        <p class="font-mono text-xs uppercase tracking-widest text-accent">{{ $status }}</p>
        <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $heading }}</h1>
        <p class="mt-2 text-muted">{{ $body }}</p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('home') }}" class="btn btn-primary">Back to home</a>
        </div>
    </main>
</body>
</html>
