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

    <div class="grid gap-4 sm:grid-cols-[minmax(0,36rem)_auto] sm:justify-between">
        <div wire:ignore class="capture-stage min-w-0 overflow-hidden rounded border border-line">
            <video data-capture-video playsinline muted class="block h-full w-full object-cover"></video>
            <canvas data-capture-overlay class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
        </div>

        <div class="flex flex-col gap-2 {{ $debug ? 'sm:w-56' : 'sm:w-48' }}">
            <div wire:ignore class="flex flex-col gap-2">
                <button type="button" data-capture-toggle class="btn btn-primary w-full" aria-pressed="false">
                    <span data-capture-label>Start camera</span>
                    <span data-capture-loading class="font-mono tracking-[0.15em]" aria-hidden="true" hidden>⠢⠔⠑⠊⠡⠌⠒⠤⠕⠪</span>
                </button>
            </div>
            @isset($actions)
                <div class="flex flex-col gap-2">{{ $actions }}</div>
            @endisset

            @if ($debug)
                <div wire:ignore class="rounded-2xl border-2 border-line bg-surface p-3">
                    <p class="label">Debug panel</p>
                    <dl class="mt-2 space-y-1.5 text-sm">
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-muted">fps</dt>
                            <dd data-debug-fps>—</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-muted">latency</dt>
                            <dd data-debug-latency>—</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-muted">model version</dt>
                            <dd data-debug-model class="text-right break-all">—</dd>
                        </div>
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-muted">source</dt>
                            <dd data-debug-source>—</dd>
                        </div>
                    </dl>
                </div>
            @endif

            <div wire:ignore class="mt-auto">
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
        </div>
    </div>

    <div wire:ignore>
        <p data-capture-error class="mt-3 text-sm text-accent empty:hidden" role="alert"></p>
    </div>

    @if ($debug)
        <div wire:ignore class="mt-4">
            <h3 class="font-mono text-xs uppercase tracking-wider text-muted">Top-k predictions</h3>
            <ol data-capture-topk class="mt-1 space-y-1 font-mono text-sm"></ol>
        </div>
    @endif
</div>
