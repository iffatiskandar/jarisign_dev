@props(['nodes' => []])

@php
    $letters = collect($nodes)->where('kind', 'alphabet')->values();
    $numbers = collect($nodes)->where('kind', 'number')->values();
    $others = collect($nodes)->reject(fn ($node) => in_array($node['kind'] ?? null, ['alphabet', 'number'], true))->values();

    $stateMeta = function (array $node): array {
        $state = $node['state'] ?? 'locked';
        $score = $node['score'] ?? null;
        $percent = $score !== null ? (int) round(max(0, min(100, (float) $score))) : 0;

        return match ($state) {
            'mastered' => [
                'label' => '',
                'status' => 'mastered · '.$percent.'%',
                'tone' => 'border-plum bg-aqua text-plum',
            ],
            'available' => [
                'label' => '',
                'status' => ($score !== null ? 'in progress · ' : 'unlocked · ').$percent.'%',
                'tone' => $score !== null
                    ? 'border-plum bg-sun text-plum hover:bg-peach'
                    : 'border-plum bg-lavender text-plum hover:bg-sun',
            ],
            default => [
                'label' => '',
                'status' => 'locked · master or skip the previous module to unlock',
                'tone' => 'border-line bg-surface-2/50 text-muted',
            ],
        };
    };

    $summary = collect($nodes)->map(fn ($node) => $node['title'].' ('.$stateMeta($node)['status'].')')->implode('; ');
    $tile = 'flex min-h-20 flex-col items-center justify-center gap-0.5 rounded-2xl border-2 px-1 py-2 text-center transition';
@endphp

<figure {{ $attributes->merge(['class' => 'card']) }}>
    <figcaption>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold">Progress map</h2>
            </div>
            <ul class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-semibold text-muted" aria-label="Progress colour key">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-plum bg-aqua" aria-hidden="true"></span>Mastered</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-plum bg-sun" aria-hidden="true"></span>In Progress</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-plum bg-lavender" aria-hidden="true"></span>Unlocked</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border-2 border-line bg-surface-2/50" aria-hidden="true"></span>Locked</li>
            </ul>
        </div>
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
                        $meta = $stateMeta($node);
                        $linked = ($node['state'] ?? 'locked') !== 'locked' && ! empty($node['url']);
                    @endphp
                    <li wire:key="map-node-{{ $node['id'] }}">
                        @if ($linked)
                            <a href="{{ $node['url'] }}" class="{{ $tile }} {{ $meta['tone'] }}" title="{{ $node['title'] }} — {{ $meta['status'] }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                @if ($meta['label'] !== '')
                                    <span class="font-mono text-[10px] leading-tight opacity-80">{{ $meta['label'] }}</span>
                                @endif
                            </a>
                        @else
                            <span class="{{ $tile }} {{ $meta['tone'] }}" title="{{ $node['title'] }} — {{ $meta['status'] }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                @if ($meta['label'] !== '')
                                    <span class="font-mono text-[10px] leading-tight opacity-80">{{ $meta['label'] }}</span>
                                @endif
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
                        $meta = $stateMeta($node);
                        $linked = ($node['state'] ?? 'locked') !== 'locked' && ! empty($node['url']);
                    @endphp
                    <li wire:key="map-node-{{ $node['id'] }}">
                        @if ($linked)
                            <a href="{{ $node['url'] }}" class="{{ $tile }} {{ $meta['tone'] }}" title="{{ $node['title'] }} — {{ $meta['status'] }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                @if ($meta['label'] !== '')
                                    <span class="font-mono text-[10px] leading-tight opacity-80">{{ $meta['label'] }}</span>
                                @endif
                            </a>
                        @else
                            <span class="{{ $tile }} {{ $meta['tone'] }}" title="{{ $node['title'] }} — {{ $meta['status'] }}">
                                <span class="text-2xl font-extrabold leading-none" aria-hidden="true">{{ $node['gloss'] }}</span>
                                <span class="sr-only">{{ $node['title'] }}</span>
                                @if ($meta['label'] !== '')
                                    <span class="font-mono text-[10px] leading-tight opacity-80">{{ $meta['label'] }}</span>
                                @endif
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
                    @php
                        $meta = $stateMeta($node);
                        $linked = ($node['state'] ?? 'locked') !== 'locked' && ! empty($node['url']);
                    @endphp
                    <li wire:key="map-node-{{ $node['id'] }}" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 px-3 py-2 {{ $meta['tone'] }}">
                        @if ($linked)
                            <a href="{{ $node['url'] }}" class="btn btn-ghost">{{ $node['title'] }}</a>
                        @else
                            <span class="font-semibold">{{ $node['title'] }}</span>
                        @endif
                        <span class="font-mono text-xs opacity-80">{{ $meta['status'] }}</span>
                    </li>
                @endforeach
            </ol>
        @endif
    @else
        <p class="mt-3 text-sm text-muted">No published modules yet.</p>
    @endif
</figure>
