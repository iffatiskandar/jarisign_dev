<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
    <a href="{{ route('dashboard') }}" class="btn btn-ghost">&larr; Dashboard</a>
    <h1 class="text-2xl font-semibold tracking-tight">My metrics</h1>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Attempts</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['count'] }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Average</dt><dd class="mt-1 text-2xl font-semibold">{{ number_format((float) $stats['average'], 1) }}%</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Best</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['best'] !== null ? number_format((float) $stats['best'], 1).'%' : '—' }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Passed</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['passed'] }}</dd></div>
    </dl>
</div>
