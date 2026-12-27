@props(['lines' => []])

<div {{ $attributes->merge(['class' => 'overflow-x-auto']) }}>
    @if (empty($lines))
        <p class="text-sm text-muted">No transcript lines recorded.</p>
    @else
        <table class="table">
            <caption class="sr-only">Gloss transcript with timestamps</caption>
            <thead>
                <tr>
                    <th scope="col">Time</th>
                    <th scope="col">Gloss</th>
                    <th scope="col">Read as</th>
                    <th scope="col">Confidence</th>
                    <th scope="col">Result</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr wire:key="transcript-line-{{ $line['index'] ?? $loop->index }}">
                        <td class="font-mono">{{ $line['timestamp'] }}</td>
                        <td class="font-mono font-semibold">{{ $line['gloss'] }}</td>
                        <td class="font-mono">
                            {{ $line['predicted'] ?: '—' }}
                            @if (! empty($line['first_predicted']) && $line['first_predicted'] !== $line['predicted'])
                                <span class="block text-xs text-muted">first: {{ $line['first_predicted'] }}</span>
                            @endif
                        </td>
                        <td class="font-mono">{{ isset($line['confidence']) ? round($line['confidence'] * 100).'%' : '—' }}</td>
                        <td>
                            @if ($line['correct'] === true)
                                ✓ correct{{ ($line['attempts'] ?? 1) > 1 ? ' (try '.$line['attempts'].')' : '' }}
                            @elseif ($line['correct'] === false)
                                ✗ miss
                            @else
                                —
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
