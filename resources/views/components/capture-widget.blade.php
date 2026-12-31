@props([
    'models' => [],
    'pinned' => '',
    'debug' => false,
    'livewire' => false,
    'threshold' => 0.8,
])

<div
    data-capture
    data-debug="{{ $debug ? '1' : '0' }}"
    data-livewire="{{ $livewire ? '1' : '0' }}"
    data-models='@json($models)'
    data-pinned="{{ $pinned }}"
    data-registry-url="{{ route('learn.models') }}"
    data-threshold="{{ $threshold }}"
    {{ $attributes->merge(['class' => 'card']) }}
>
    @if (! $slot->isEmpty())
        <div class="mb-4">
            {{ $slot }}
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-[minmax(0,36rem)_auto] sm:items-start sm:justify-between">
        <div class="min-w-0 space-y-3">
            <div wire:ignore class="capture-stage overflow-hidden rounded border border-line">
                <video data-capture-video playsinline muted class="block h-full w-full object-cover"></video>
                <canvas data-capture-overlay class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
            </div>

            <div wire:ignore>
                <label for="capture-model-{{ $debug ? 'debug' : 'player' }}" class="label">Model</label>
                <select
                    id="capture-model-{{ $debug ? 'debug' : 'player' }}"
                    data-capture-model
                    class="input"
                    @disabled($pinned !== '')
                >
                    @forelse ($models as $model)
                        <option value="{{ $model['key'] }}" @selected($pinned !== '' ? $model['key'] === $pinned : ($model['is_default'] ?? false))>
                            {{ $model['key'] }}
                        </option>
                    @empty
                        <option value="">Default model</option>
                    @endforelse
                </select>
                @if ($pinned !== '')
                    <p class="mt-1 font-mono text-xs text-muted">{{ $pinned }}</p>
                @endif
            </div>

            <div wire:ignore>
                <p data-capture-status class="text-sm text-muted" role="status" aria-live="polite"></p>
                <p data-capture-error class="mt-2 text-sm text-accent" role="alert"></p>
            </div>
        </div>

        <div class="flex flex-col gap-2 sm:w-40">
            <div wire:ignore class="flex flex-col gap-2">
                <button type="button" data-capture-start class="btn btn-primary w-full">Start camera</button>
                <button type="button" data-capture-stop class="btn btn-ghost w-full" disabled>Stop</button>
            </div>
            @isset($actions)
                <div class="flex flex-col gap-2">{{ $actions }}</div>
            @endisset
        </div>
    </div>

    @if ($debug)
        <div wire:ignore class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <h3 class="font-mono text-xs uppercase tracking-wider text-muted">Top-k predictions</h3>
                <ol data-capture-topk class="mt-1 space-y-1 font-mono text-sm"></ol>
            </div>
            <div>
                <h3 class="font-mono text-xs uppercase tracking-wider text-muted">Debug panel</h3>
                <dl class="mt-1 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 font-mono text-xs">
                    <dt class="text-muted">fps</dt><dd data-debug-fps>—</dd>
                    <dt class="text-muted">latency</dt><dd data-debug-latency>—</dd>
                    <dt class="text-muted">model version</dt><dd data-debug-model>—</dd>
                    <dt class="text-muted">source</dt><dd data-debug-source>—</dd>
                </dl>
            </div>
        </div>
    @endif
</div>
