<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Students</h1>
    </div>

    <x-auth-status />

    @if ($editingId)
        <form wire:submit="saveEdit" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">Edit student profile</h2>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="student-edit-name" class="label">Name</label>
                    <input id="student-edit-name" type="text" wire:model="editName" class="input" required>
                    @error('editName') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="student-edit-email" class="label">Email</label>
                    <input id="student-edit-email" type="email" wire:model="editEmail" class="input" required>
                    @error('editEmail') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="student-edit-phone" class="label">Phone</label>
                    <input id="student-edit-phone" type="tel" wire:model="editPhone" class="input">
                    @error('editPhone') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="student-edit-password" class="label">New password <span class="font-normal text-muted">(leave blank to keep current)</span></label>
                    <input id="student-edit-password" type="password" wire:model="editPassword" class="input" autocomplete="new-password">
                    @error('editPassword') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="student-edit-password-confirmation" class="label">Confirm new password</label>
                    <input id="student-edit-password-confirmation" type="password" wire:model="editPassword_confirmation" class="input" autocomplete="new-password">
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <button type="button" wire:click="cancelEdit" class="btn btn-ghost">Cancel</button>
            </div>
        </form>
    @endif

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
                        <th scope="col">Classes</th>
                        <th scope="col">Attempts</th>
                        <th scope="col">Avg score</th>
                        <th scope="col">Last attempt</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students as $student)
                        <tr wire:key="student-{{ $student->id }}">
                            <td>
                                <span class="font-medium">{{ $student->name }}</span>
                                <span class="block text-xs text-muted">{{ $student->email }}</span>
                            </td>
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
                            <td class="whitespace-nowrap text-right">
                                @if (auth()->user()->canViewStudentMetrics($student))
                                    <a href="{{ route('teach.students.metrics', $student) }}" class="btn btn-ghost">Metrics</a>
                                @endif
                                @if (auth()->user()->isAdmin())
                                    <button type="button" wire:click="edit({{ $student->id }})" class="btn btn-primary">Edit</button>
                                @endif
                            </td>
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
