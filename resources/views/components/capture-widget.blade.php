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
    data-server-url="{{ route('learn.infer') }}"
    data-threshold="{{ $threshold }}"
    {{ $attributes->merge(['class' => 'card']) }}
>
    <div class="flex flex-wrap items-end gap-3">
        <div>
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
                <p class="mt-1 font-mono text-xs text-muted">Pinned to {{ $pinned }}</p>
            @endif
        </div>
        @if ($debug)
        <div>
            <label for="capture-mode-{{ $debug ? 'debug' : 'player' }}" class="label">Mode</label>
            <select id="capture-mode-{{ $debug ? 'debug' : 'player' }}" data-capture-mode class="input">
                <option value="client">Client (in browser)</option>
                <option value="server">Server (sidecar)</option>
            </select>
        </div>
        @endif
        <button type="button" data-capture-start class="btn btn-primary">Start camera</button>
        <button type="button" data-capture-stop class="btn btn-ghost" disabled>Stop</button>
    </div>

    <p data-capture-status class="mt-2 text-sm text-muted" role="status" aria-live="polite"></p>
    <p data-capture-error class="mt-2 text-sm text-accent" role="alert"></p>

    <div class="capture-stage mt-4 overflow-hidden rounded border border-line">
        <video data-capture-video playsinline muted class="block h-full w-full object-cover"></video>
        <canvas data-capture-overlay class="pointer-events-none absolute inset-0 h-full w-full"></canvas>
    </div>

    @if ($debug)
        <div class="mt-3 grid gap-4 sm:grid-cols-2">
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
