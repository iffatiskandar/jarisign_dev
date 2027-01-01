<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>

    <x-auth-status />

    @if ($isAdmin && $pendingTeacherCount > 0)
        <p class="mt-4 flex flex-wrap items-center gap-2 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            <span>{{ $pendingTeacherCount }} teacher{{ $pendingTeacherCount === 1 ? '' : 's' }} awaiting verification.</span>
            <a href="{{ route('admin.teachers') }}" class="btn btn-primary btn-sm">Review teachers</a>
        </p>
    @endif

    @if (! $isVerifiedTeacher)
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            Your teacher account is not verified yet. You can browse, but creating classes waits for admin approval.
        </p>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($stats as $stat)
            <a href="{{ $stat['url'] }}" class="card block hover:bg-surface-2">
                <p class="font-mono text-xs uppercase tracking-widest text-accent">{{ $stat['label'] }}</p>
                <p class="mt-2 text-3xl font-semibold">{{ $stat['value'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6">
        <section class="card overflow-x-auto">
            <h2 class="text-lg font-semibold">Recent attempts</h2>
            @if ($recentAttempts->isEmpty())
                <p class="mt-3 text-sm text-muted">No completed attempts yet.</p>
            @else
                <table class="table mt-3">
                    <thead>
                        <tr>
                            <th scope="col">Student</th>
                            <th scope="col">Module</th>
                            <th scope="col">Score</th>
                            <th scope="col">Result</th>
                            <th scope="col">When</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentAttempts as $attempt)
                            <tr wire:key="staff-attempt-{{ $attempt->id }}">
                                <td>{{ $attempt->user?->name ?? '—' }}</td>
                                <td>{{ $attempt->module?->title ?? '—' }}</td>
                                <td>{{ number_format((float) $attempt->score, 1) }}</td>
                                <td>{{ $attempt->passed ? 'Pass' : 'Fail' }}</td>
                                <td>{{ $attempt->completed_at?->diffForHumans() ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    </div>
</div>
