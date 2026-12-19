<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Teachers</h1>
    <p class="mt-1 text-sm text-muted">Manual verification: unverified teachers can sign in and browse, but cannot create classes until approved.</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    <div class="card mt-6 overflow-x-auto">
        @if ($profiles->isEmpty())
            <p class="text-sm text-muted">No teacher accounts yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">School</th>
                        <th scope="col">Verified</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($profiles as $profile)
                        <tr wire:key="teacher-{{ $profile->id }}">
                            <td>{{ $profile->user?->name }}</td>
                            <td>{{ $profile->user?->email }}</td>
                            <td>{{ $profile->school ?? '—' }}</td>
                            <td>{{ $profile->verified_at?->toDateTimeString() ?? 'Pending' }}</td>
                            <td>
                                @if ($profile->verified_at)
                                    <button type="button" wire:click="unverify({{ $profile->id }})" wire:confirm="Revoke this teacher's verification?" class="text-sm underline">Revoke</button>
                                @else
                                    <button type="button" wire:click="verify({{ $profile->id }})" class="text-sm underline">Verify</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
