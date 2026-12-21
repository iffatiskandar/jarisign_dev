@props(['nodes' => []])

@php
    $count = count($nodes);
    $width = max(420, 140 * max($count, 1) + 80);
    $height = 150;
    $points = [];
    foreach ($nodes as $i => $node) {
        $points[] = [
            'x' => 70 + $i * 140,
            'y' => $i % 2 === 0 ? 55 : 95,
        ];
    }
    $summary = collect($nodes)->map(fn ($n) => $n['title'].' ('.$n['state'].')')->implode('; ');
@endphp

<figure {{ $attributes->merge(['class' => 'card overflow-x-auto']) }}>
    <svg
        role="img"
        aria-labelledby="constellation-title constellation-desc"
        viewBox="0 0 {{ $width }} {{ $height }}"
        width="{{ $width }}"
        height="{{ $height }}"
        class="mx-auto block h-auto max-w-full"
    >
        <title id="constellation-title">Constellation progress map</title>
        <desc id="constellation-desc">{{ $summary ?: 'No modules yet.' }}</desc>

        @foreach ($points as $i => $point)
            @if ($i > 0)
                <line
                    x1="{{ $points[$i - 1]['x'] }}"
                    y1="{{ $points[$i - 1]['y'] }}"
                    x2="{{ $point['x'] }}"
                    y2="{{ $point['y'] }}"
                    style="stroke: var(--line)"
                    stroke-width="2"
                    stroke-dasharray="4 4"
                />
            @endif
        @endforeach

        @foreach ($nodes as $i => $node)
            @php
                $point = $points[$i];
                $state = $node['state'] ?? 'locked';
                $fill = match ($state) {
                    'mastered' => 'var(--accent)',
                    'available' => 'var(--nebula)',
                    default => 'var(--surface-2)',
                };
                $stroke = $state === 'locked' ? 'var(--muted)' : 'var(--accent)';
                $label = \Illuminate\Support\Str::limit($node['title'], 14);
            @endphp
            <g>
                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="{{ $state === 'mastered' ? 16 : 13 }}" style="fill: {{ $fill }}; stroke: {{ $stroke }}" stroke-width="2" />
                <text x="{{ $point['x'] }}" y="{{ $point['y'] + 34 }}" text-anchor="middle" font-size="10" style="fill: var(--ink)" class="font-mono">{{ $node['level'] }} · {{ $label }}</text>
            </g>
        @endforeach
    </svg>

    <figcaption class="mt-3">
        <p class="font-mono text-xs uppercase tracking-widest text-muted">Constellation map</p>
        @if ($count === 0)
            <p class="mt-2 text-sm text-muted">No published modules yet.</p>
        @else
            <ol class="mt-2 grid gap-2 text-sm sm:grid-cols-2">
                @foreach ($nodes as $node)
                    <li wire:key="map-node-{{ $node['id'] }}" class="flex flex-wrap items-center gap-2 rounded border border-line px-3 py-2">
                        @if ($node['state'] !== 'locked' && ! empty($node['url']))
                            <a href="{{ $node['url'] }}" class="font-medium underline">{{ $node['title'] }}</a>
                        @else
                            <span class="font-medium">{{ $node['title'] }}</span>
                        @endif
                        <span class="font-mono text-xs text-muted">{{ $node['level'] }}</span>
                        <span class="font-mono text-xs">
                            @if ($node['state'] === 'mastered')
                                mastered{{ isset($node['score']) ? ' · '.round($node['score']).'%' : '' }}
                            @elseif ($node['state'] === 'available')
                                available
                            @else
                                locked · reach {{ $node['threshold'] ?? 80 }}% on the previous module to unlock
                            @endif
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </figcaption>
</figure>
