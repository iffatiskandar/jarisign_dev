<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Students</h1>
        <p class="mt-1 text-sm text-muted">All student accounts across the platform. Search by name or email.</p>
    </div>

    <div class="card mt-6">
        <label for="student-search" class="label">Search students</label>
        <input id="student-search" type="search" wire:model.live.debounce.300ms="search" class="input"
               placeholder="Name or email" autocomplete="off">
        @if ($term !== '')
            <p class="mt-2 text-sm text-muted">{{ $students->total() }} match{{ $students->total() === 1 ? '' : 'es' }} for “{{ $term }}”.</p>
        @endif
    </div>

    <div class="card mt-6 overflow-x-auto">
        @if ($students->isEmpty())
            <p class="text-sm text-muted">No students match this search.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Student</th>
                        <th scope="col">Level</th>
                        <th scope="col">Classes</th>
                        <th scope="col">Attempts</th>
                        <th scope="col">Avg score</th>
                        <th scope="col">Last attempt</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr wire:key="student-{{ $student->id }}">
                            <td>
                                <span class="font-medium">{{ $student->name }}</span>
                                <span class="block text-xs text-muted">{{ $student->email }}</span>
                            </td>
                            <td>{{ $student->studentProfile?->level ?? '—' }}</td>
                            <td>
                                @forelse ($student->memberships as $membership)
                                    <span class="block text-xs">{{ $membership->classRoom?->name ?? '—' }}</span>
                                @empty
                                    <span class="text-muted">—</span>
                                @endforelse
                            </td>
                            <td>{{ $student->completed_attempts_count }}</td>
                            <td>{{ $student->average_score === null ? '—' : number_format((float) $student->average_score, 1) }}</td>
                            <td>{{ $student->last_attempt_at ? \Illuminate\Support\Carbon::parse($student->last_attempt_at)->diffForHumans() : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-4">
                {{ $students->links() }}
            </div>
        @endif
    </div>
</div>
