<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.classes.show', $class) }}" class="btn btn-ghost">&larr; {{ $class->name }}</a>

    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ $class->name }} - metrics</h1>
        </div>
        <div class="flex flex-wrap gap-3 text-sm">
            <a href="{{ route('teach.classes.export', [$class, 'csv']) }}" class="btn btn-ghost">Export CSV</a>
        </div>
    </div>

    <section class="card mt-6 overflow-x-auto">
        <h2 class="text-lg font-semibold">Students</h2>
        @if ($studentRows->isEmpty())
            <p class="mt-2 text-sm text-muted">No class members yet.</p>
        @else
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th scope="col">Student</th>
                        <th scope="col">Attempts</th>
                        <th scope="col">Average</th>
                        <th scope="col">Best</th>
                        <th scope="col">Passed</th>
                        <th scope="col">Last attempt</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($studentRows as $row)
                        <tr wire:key="metric-student-{{ $row['student']->id }}">
                            <td>{{ $row['student']->name }}</td>
                            <td>{{ $row['attempts'] }}</td>
                            <td>{{ $row['average'] !== null ? number_format($row['average'], 1).'%' : '—' }}</td>
                            <td>{{ $row['best'] !== null ? number_format($row['best'], 1).'%' : '—' }}</td>
                            <td>{{ $row['passed'] }}</td>
                            <td>{{ $row['last'] ? \Illuminate\Support\Carbon::parse($row['last'])->toDateTimeString() : '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                <a href="{{ route('teach.students.metrics', $row['student']) }}" class="btn btn-ghost">Metrics</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card mt-6 overflow-x-auto">
        <h2 class="text-lg font-semibold">Module mastery</h2>
        @if ($moduleRows->isEmpty())
            <p class="mt-2 text-sm text-muted">No modules assigned to this class yet.</p>
        @else
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th scope="col">Module</th>
                        <th scope="col">Threshold</th>
                        <th scope="col">Attempts</th>
                        <th scope="col">Average</th>
                        <th scope="col">Students passing</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($moduleRows as $row)
                        <tr wire:key="metric-module-{{ $loop->index }}">
                            <td>{{ $row['module'] }}</td>
                            <td>{{ $row['threshold'] }}%</td>
                            <td>{{ $row['attempts'] }}</td>
                            <td>{{ $row['average'] !== null ? number_format($row['average'], 1).'%' : '—' }}</td>
                            <td>{{ $row['passed'] }} / {{ $row['students'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Recent attempts</h2>
        @if ($recent->isEmpty())
            <p class="mt-2 text-sm text-muted">No completed attempts yet.</p>
        @else
            <ul class="mt-3 space-y-3">
                @foreach ($recent as $attempt)
                    <li wire:key="metric-attempt-{{ $attempt->id }}" class="rounded border border-line p-3">
                        <details>
                            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3">
                                <span class="min-w-0 text-sm">
                                    <span class="block font-medium">{{ $attempt->user?->name }} · {{ $attempt->module?->title ?? 'Module' }}</span>
                                    <span class="mt-1 block font-mono text-xs text-muted">
                                        {{ $attempt->score }}% · {{ $attempt->passed ? 'passed' : 'not yet' }} · {{ $attempt->model_version }}
                                        · {{ $attempt->completed_at?->toDateTimeString() }}
                                    </span>
                                </span>
                                <span class="btn btn-ghost shrink-0">Session transcript</span>
                            </summary>
                            <x-gloss-transcript :lines="$transcripts[$attempt->id]" class="mt-3" />
                        </details>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
