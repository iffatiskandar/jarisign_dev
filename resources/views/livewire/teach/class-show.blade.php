<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.classes') }}" class="text-sm text-muted underline">&larr; All classes</a>

    <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $class->name }}</h1>
    <p class="mt-1 text-sm text-muted">
        Invite code <span class="font-mono text-ink">{{ $class->code }}</span> · {{ $class->level }} ·
        <a href="{{ route('teach.classes.metrics', $class) }}" class="underline">Class metrics</a>
    </p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    @can('update', $class)
        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Add a student</h2>
            <form wire:submit="addMember" class="mt-3 flex flex-wrap items-end gap-3">
                <div class="min-w-64 flex-1">
                    <label for="member-email" class="label">Student email</label>
                    <input id="member-email" type="email" wire:model="memberEmail" class="input" required>
                    @error('memberEmail') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <button type="submit" class="btn btn-primary">Add member</button>
            </form>
        </section>
    @endcan

    <section class="card mt-6 overflow-x-auto">
        <h2 class="text-lg font-semibold">Members</h2>
        @if ($members->isEmpty())
            <p class="mt-3 text-sm text-muted">No members yet.</p>
        @else
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Joined</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($members as $member)
                        <tr wire:key="member-{{ $member->id }}">
                            <td>
                                <div>{{ $member->student->name }}</div>
                                @foreach ($linkCodes->get($member->student_id, collect()) as $linkCode)
                                    <div class="mt-1 font-mono text-xs text-muted">
                                        Parent code: {{ $linkCode->code }} (valid to {{ $linkCode->expires_at?->toDateString() ?? 'never' }})
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ $member->student->email }}</td>
                            <td>{{ $member->joined_at?->toDateString() ?? '—' }}</td>
                            <td class="whitespace-nowrap">
                                @can('update', $class)
                                    <button type="button" wire:click="generateLinkCode({{ $member->id }})" class="text-sm underline">Parent link code</button>
                                    <button type="button" wire:click="removeMember({{ $member->id }})" wire:confirm="Remove this student from the class?" class="ml-3 text-sm underline">Remove</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="card mt-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold">Invites</h2>
            @can('update', $class)
                <button type="button" wire:click="createInvite" class="btn btn-ghost">Create invite code</button>
            @endcan
        </div>

        @if ($invites->isEmpty())
            <p class="mt-3 text-sm text-muted">No active invite codes.</p>
        @else
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($invites as $invite)
                    <li wire:key="invite-{{ $invite->id }}" class="flex flex-wrap items-center gap-3">
                        <span class="font-mono">{{ $invite->code }}</span>
                        <span class="text-muted">expires {{ $invite->expires_at?->toDateString() ?? 'never' }}</span>
                        @can('update', $class)
                            <button type="button" wire:click="revokeInvite({{ $invite->id }})" wire:confirm="Revoke this invite code?" class="underline">Revoke</button>
                        @endcan
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
