@props(['nodes' => []])

@php
    $letters = collect($nodes)->where('kind', 'alphabet')->values();
    $numbers = collect($nodes)->where('kind', 'number')->values();
    $others = collect($nodes)->reject(fn ($node) => in_array($node['kind'] ?? null, ['alphabet', 'number'], true))->values();
    $summary = collect($nodes)->map(fn ($n) => $n['title'].' ('.$n['state'].')')->implode('; ');
    $stateLabel = fn (array $node) => match ($node['state'] ?? 'locked') {
        'mastered' => 'mastered'.(isset($node['score']) ? ' · '.round($node['score']).'%' : ''),
        'available' => 'available',
        default => 'locked · reach '.($node['threshold'] ?? 80).'% on the previous module to unlock',
    };
    $tile = 'flex min-h-20 flex-col items-center justify-center gap-1 rounded-2xl border-2 px-1 py-2 text-center transition';
@endphp

<figure {{ $attributes->merge(['class' => 'card']) }}>
    <figcaption>
        <p class="font-mono text-xs uppercase tracking-widest text-muted">Constellation progress map</p>
        <p class="mt-1 text-sm text-muted">Pick any letter or number to start solving right away.</p>
        @if ($summary)
            <p class="sr-only">{{ $summary }}</p>
        @endif
    </figcaption>

    @if ($count = count($nodes))
        @if ($letters->isNotEmpty())
            <h3 class="mt-5 font-mono text-xs uppercase tracking-widest text-muted">Letters</h3>
            <ol class="mt-3 grid grid-cols-5 gap-2 sm:grid-cols-7 md:grid-cols-9 lg:grid-cols-[repeat(13,minmax(0,1fr))]">
                @foreach ($letters as $node)
                    @php
                        $state = $node['state'] ?? 'locked';
                        $linked = $state !== 'locked' && ! empty($node['url']);
                        $tone = match ($state) {
                            'mastered' => 'border-accent bg-accent-soft',
                            'available' => 'border-line-strong bg-surface-2/60 hover:bg-sun',
                            default => 'border-line bg-surface-2/40 opacity-60',
                        };
                    @endphp
                    <li wire:key="map-node-{{ $node['id'] }}">
                        @if ($linked)
                            <a href="{{ $node['url'] }}" class="{{ $tile }} {{ $tone }}" title="{{ $node['title'] }} — {{ $stateLabel($node) }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                <span class="font-mono text-[10px] leading-tight text-muted">{{ $stateLabel($node) }}</span>
                            </a>
                        @else
                            <span class="{{ $tile }} {{ $tone }}" title="{{ $node['title'] }} — {{ $stateLabel($node) }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                <span class="font-mono text-[10px] leading-tight text-muted">{{ $stateLabel($node) }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($numbers->isNotEmpty())
            <h3 class="mt-5 font-mono text-xs uppercase tracking-widest text-muted">Numbers</h3>
            <ol class="mt-3 grid grid-cols-5 gap-2 sm:grid-cols-7 md:grid-cols-9 lg:grid-cols-[repeat(13,minmax(0,1fr))]">
                @foreach ($numbers as $node)
                    @php
                        $state = $node['state'] ?? 'locked';
                        $linked = $state !== 'locked' && ! empty($node['url']);
                        $tone = match ($state) {
                            'mastered' => 'border-accent bg-accent-soft',
                            'available' => 'border-line-strong bg-surface-2/60 hover:bg-sun',
                            default => 'border-line bg-surface-2/40 opacity-60',
                        };
                    @endphp
                    <li wire:key="map-node-{{ $node['id'] }}">
                        @if ($linked)
                            <a href="{{ $node['url'] }}" class="{{ $tile }} {{ $tone }}" title="{{ $node['title'] }} — {{ $stateLabel($node) }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                <span class="font-mono text-[10px] leading-tight text-muted">{{ $stateLabel($node) }}</span>
                            </a>
                        @else
                            <span class="{{ $tile }} {{ $tone }}" title="{{ $node['title'] }} — {{ $stateLabel($node) }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                <span class="font-mono text-[10px] leading-tight text-muted">{{ $stateLabel($node) }}</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif

        @if ($others->isNotEmpty())
            <h3 class="mt-5 font-mono text-xs uppercase tracking-widest text-muted">Modules</h3>
            <ol class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                @foreach ($others as $node)
                    <li wire:key="map-node-{{ $node['id'] }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line px-3 py-2">
                        @if (($node['state'] ?? 'locked') !== 'locked' && ! empty($node['url']))
                            <a href="{{ $node['url'] }}" class="font-semibold underline">{{ $node['title'] }}</a>
                        @else
                            <span class="font-semibold">{{ $node['title'] }}</span>
                        @endif
                        <span class="font-mono text-xs text-muted">{{ $node['level'] }} &middot; {{ $stateLabel($node) }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    @else
        <p class="mt-3 text-sm text-muted">No published modules yet.</p>
    @endif
</figure>
