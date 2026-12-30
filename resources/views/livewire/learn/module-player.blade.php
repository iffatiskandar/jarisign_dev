<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
    @if ($items->count() === 1)
        <a href="{{ route('dashboard') }}" class="text-sm text-muted underline">&larr; Dashboard</a>
    @else
        <a href="{{ route('learn.modules.show', $module) }}" class="text-sm text-muted underline">&larr; {{ $module->title }}</a>
    @endif

    <p class="mt-4 font-mono text-xs uppercase tracking-widest text-accent">{{ $module->level }} · reinforcement</p>
    <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ $module->title }}</h1>
    <p class="mt-1 text-sm text-muted">Watch the ASCII guide, then sign back to the camera. A misread just asks you to try the same sign again; the attempt is scored server-side and feeds your SRS schedule.</p>

    @if ($error)
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="alert">{{ $error }}</p>
    @endif

    @if ($phase === 'intro')
        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Module intro</h2>
            <p class="mt-1 text-sm text-muted">
                {{ $items->count() }} sign{{ $items->count() === 1 ? '' : 's' }} · passes at {{ $module->unlock_threshold ?? 80 }}% (or the assignment threshold)
                @if ($pinned !== '')
                    · pinned model <span class="font-mono">{{ $pinned }}</span>
                @endif
            </p>

            @if ($items->isEmpty())
                <p class="mt-3 text-sm text-muted">This module has no signs yet.</p>
            @else
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <li wire:key="intro-{{ $item->id }}" class="rounded border border-line p-3">
                            <x-sign-diagram :sign="$item->sign" />
                            @if ($item->sign->description)
                                <p class="mt-2 text-sm text-muted">{{ $item->sign->description }}</p>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <button type="button" wire:click="startDrill" class="btn btn-primary mt-5">Start reinforcement</button>
            @endif
        </section>
    @elseif ($phase === 'drill' && $current)
        <section class="mt-6 grid gap-6 lg:grid-cols-2">
            <div class="card">
                <p class="font-mono text-xs uppercase tracking-widest text-muted">
                    Sign {{ $index + 1 }} of {{ $items->count() }}
                </p>
                <div
                    data-capture-prompt
                    data-active="1"
                    data-token="{{ $token }}"
                    data-sign-id="{{ $current->sign_id }}"
                    data-expected="{{ $current->sign->model_class ?? $current->sign->code }}"
                    wire:key="prompt-{{ $current->id }}"
                >
                    <h2 class="mt-2 text-xl font-semibold">Show: {{ $current->sign->name }}</h2>
                    <x-sign-diagram :sign="$current->sign" class="mt-4" />
                    <p class="mt-3 text-sm text-muted">Hold the sign steady in front of the camera — it advances automatically once the model recognizes {{ $current->sign->gloss }}.</p>
                </div>

                @if ($feedback)
                    <p class="mt-3 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                        Read as <span class="font-mono">{{ $feedback['predicted'] }}</span>
                        @if ($feedback['confidence'] !== null)
                            ({{ round($feedback['confidence'] * 100) }}% confidence)
                        @endif
                        — not yet. Keep trying {{ $current->sign->gloss }}.
                    </p>
                @endif

                @if ($lastResponse)
                    <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                        Last recorded: <span class="font-mono">{{ $lastResponse['predicted'] }}</span>
                        @if ($lastResponse['confidence'] !== null)
                            ({{ round($lastResponse['confidence'] * 100) }}% confidence)
                        @endif
                    </p>
                @endif

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <button type="button" wire:click="skip" class="btn btn-ghost">Skip this sign</button>
                    <span class="text-sm text-muted">{{ count($responses) }} / {{ $items->count() }} recorded</span>
                </div>
            </div>

            <div wire:ignore>
                <x-capture-widget :models="$models" :pinned="$pinned" :livewire="true" />
            </div>
        </section>
    @elseif ($phase === 'result')
        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Result</h2>
            <p class="mt-2 text-3xl font-semibold">{{ number_format($result['score'], 1) }}%</p>
            <p class="mt-1 text-sm">
                <strong>{{ $result['passed'] ? 'Passed' : 'Not yet' }}</strong> — {{ $result['correct_count'] }} of {{ $result['total'] }} mastered,
                threshold {{ $result['threshold'] }}%.
            </p>
            <p class="mt-1 text-sm text-muted">
                First try: {{ $result['first_try_correct'] ?? $result['correct_count'] }} of {{ $result['total'] }} correct
                · {{ $result['reinforced'] ?? 0 }} reinforced with retries.
            </p>

            <h3 class="mt-6 font-mono text-xs uppercase tracking-widest text-muted">Gloss transcript</h3>
            <x-gloss-transcript :lines="$transcript" class="mt-2" />

            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" wire:click="startDrill" class="btn btn-primary">Reinforce again</button>
                <a href="{{ route('learn.metrics') }}" class="btn btn-ghost">My metrics</a>
                <a href="{{ route('dashboard') }}" class="btn btn-ghost">Dashboard</a>
            </div>
        </section>
    @endif
</div>
