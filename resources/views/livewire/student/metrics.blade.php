<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
    <a href="{{ route('dashboard') }}" class="btn btn-ghost btn-sm">&larr; Dashboard</a>
    <h1 class="text-2xl font-semibold tracking-tight">My metrics</h1>

    <dl class="mt-6 grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Attempts</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['count'] }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Average</dt><dd class="mt-1 text-2xl font-semibold">{{ number_format((float) $stats['average'], 1) }}%</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Best</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['best'] !== null ? number_format((float) $stats['best'], 1).'%' : '—' }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Passed</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['passed'] }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">SRS cards</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['srs_cards'] }}</dd></div>
        <div class="card"><dt class="font-mono text-xs uppercase text-muted">Due now</dt><dd class="mt-1 text-2xl font-semibold">{{ $stats['srs_due'] }}</dd></div>
    </dl>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Due reviews</h2>
        @if ($dueCards->isEmpty())
            <p class="mt-2 text-sm text-muted">Nothing due right now.</p>
        @else
            <ul class="mt-3 flex flex-wrap gap-2 text-sm">
                @foreach ($dueCards as $card)
                    <li wire:key="due-{{ $card->id }}" class="rounded border border-line px-3 py-1 font-mono">
                        {{ $card->sign?->gloss ?? $card->sign?->code }}
                        <span class="text-muted">due {{ $card->due_at?->toDateTimeString() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Attempts &amp; gloss transcripts</h2>
        @if ($attempts->isEmpty())
            <p class="mt-2 text-sm text-muted">No attempts yet.</p>
        @else
            <ul class="mt-3 space-y-4">
                @foreach ($attempts as $attempt)
                    <li wire:key="attempt-{{ $attempt->id }}" class="rounded border border-line p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                            <span class="font-medium">{{ $attempt->module?->title ?? 'Module' }}</span>
                            <span class="font-mono text-xs text-muted">
                                {{ $attempt->score }}% · {{ $attempt->passed ? 'passed' : 'not yet' }} · {{ $attempt->model_version }}
                                · {{ $attempt->completed_at?->toDateTimeString() }}
                            </span>
                        </div>
                        <details class="mt-2">
                            <summary class="btn btn-ghost btn-sm cursor-pointer list-none">Gloss transcript</summary>
                            <x-gloss-transcript :lines="$transcripts[$attempt->id]" class="mt-2" />
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
