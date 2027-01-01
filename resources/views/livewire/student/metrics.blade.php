<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
    <a href="{{ $isOwn ? route('dashboard') : route('teach.students') }}" class="btn btn-ghost">&larr; {{ $isOwn ? 'Dashboard' : 'Students' }}</a>
    <h1 class="text-2xl font-semibold tracking-tight">{{ $isOwn ? 'My metrics' : 'Metrics for '.$studentName }}</h1>

    <dl class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Attempts</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['count'] }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Average</dt><dd class="mt-1 text-2xl font-semibold">{{ number_format((float) $stats['average'], 1) }}%</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Best</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['best'] !== null ? number_format((float) $stats['best'], 1).'%' : '—' }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Passed</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['passed'] }}</dd></div>
    </dl>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Attempts &amp; gloss transcripts</h2>
        @if ($attempts->isEmpty())
            <p class="mt-2 text-sm text-muted">No attempts yet.</p>
        @else
            <ul class="mt-3 space-y-4">
                @foreach ($attempts as $attempt)
                    <li wire:key="attempt-{{ $attempt->id }}" class="rounded border border-line p-3">
                        <details>
                            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3">
                                <span class="min-w-0 text-sm">
                                    <span class="block font-medium">{{ $attempt->module?->title ?? 'Module' }}</span>
                                    <span class="mt-1 block font-mono text-xs text-muted">
                                        {{ $attempt->score }}% · {{ $attempt->passed ? 'passed' : 'not yet' }} · {{ $attempt->model_version }}
                                        · {{ $attempt->completed_at?->toDateTimeString() }}
                                    </span>
                                </span>
                                <span class="btn btn-ghost shrink-0">Gloss transcript</span>
                            </summary>
                            <x-gloss-transcript :lines="$transcripts[$attempt->id]" class="mt-3" />
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
