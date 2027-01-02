<div class="mx-auto w-full max-w-5xl px-4 py-10 sm:px-6">
    @if ($items->count() === 1)
        <a href="{{ route('dashboard') }}" class="btn btn-ghost">&larr; Dashboard</a>
    @else
        <a href="{{ route('learn.modules.show', $module) }}" class="btn btn-ghost">&larr; {{ $module->title }}</a>
    @endif

    @if ($error)
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="alert">{{ $error }}</p>
    @endif

    @if ($phase === 'intro')
        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Module intro</h2>

            @if ($items->isEmpty())
                <p class="mt-3 text-sm text-muted">This module has no signs yet.</p>
            @else
                <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($items as $item)
                        <li wire:key="intro-{{ $item->id }}" class="rounded border border-line p-3">
                            <p class="font-semibold">{{ $item->sign->name }}</p>
                        </li>
                    @endforeach
                </ul>
                <button type="button" wire:click="startDrill" class="btn btn-primary mt-5">Start reinforcement</button>
            @endif
        </section>
    @elseif ($phase === 'drill' && $current)
        @php($diagram = 'images/signs/'.strtolower($current->sign->code).'.png')
        <x-capture-widget class="mt-6" :models="$models" :pinned="$pinned" :livewire="true">
            <x-slot:actions>
                <button type="button" data-dialog-open="hint-dialog-{{ $current->id }}" class="btn btn-ghost w-full" aria-haspopup="dialog">Hint</button>
                <button type="button" wire:click="skip" class="btn btn-ghost w-full">Skip this sign</button>

                <dialog
                    id="hint-dialog-{{ $current->id }}"
                    wire:key="hint-dialog-{{ $current->id }}"
                    class="m-auto w-11/12 max-w-sm rounded-2xl border-2 border-line bg-surface p-5 shadow-2xl backdrop:bg-plum/60"
                    aria-labelledby="hint-dialog-title-{{ $current->id }}"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <h2 id="hint-dialog-title-{{ $current->id }}" class="text-lg font-extrabold">Hint: {{ $current->sign->name }}</h2>
                            <button type="button" data-dialog-close class="icon-btn h-8 w-8" aria-label="Close hint" title="Close">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                                    <path d="M6 6l12 12M18 6 6 18" />
                                </svg>
                            </button>
                        </div>
                        <div class="flex justify-center">
                            @if (file_exists(public_path($diagram)))
                                <img src="{{ asset($diagram) }}" alt="{{ $current->sign->name }} hand sign" class="sign-diagram h-56 w-auto object-contain">
                            @else
                                <span class="font-mono text-6xl font-semibold text-accent" aria-hidden="true">{{ $current->sign->gloss }}</span>
                            @endif
                        </div>
                    </div>
                </dialog>
            </x-slot:actions>

            <div
                data-capture-prompt
                data-active="1"
                data-token="{{ $token }}"
                data-sign-id="{{ $current->sign_id }}"
                data-expected="{{ $current->sign->model_class ?? $current->sign->code }}"
                wire:key="prompt-{{ $current->id }}"
            >
                <h2 class="mt-2 text-xl font-semibold">{{ $current->sign->name }}</h2>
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
        </x-capture-widget>
    @elseif ($phase === 'result')
        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Result</h2>
            <p class="mt-2 text-3xl font-semibold">{{ number_format($result['score'], 1) }}%</p>
            <p class="mt-1 text-sm">
                <strong>{{ $result['passed'] ? 'Passed' : 'Not yet' }}</strong> — {{ $result['correct_count'] }} of {{ $result['total'] }} mastered,
                threshold {{ $result['threshold'] }}%.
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
