<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Teachers</h1>

    <x-auth-status />

    @if ($editingId)
        <form wire:submit="saveEdit" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">Edit teacher profile</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="teacher-edit-name" class="label">Name</label>
                    <input id="teacher-edit-name" type="text" wire:model="editName" class="input" required>
                    @error('editName') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher-edit-email" class="label">Email</label>
                    <input id="teacher-edit-email" type="email" wire:model="editEmail" class="input" required>
                    @error('editEmail') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher-edit-phone" class="label">Phone</label>
                    <input id="teacher-edit-phone" type="tel" wire:model="editPhone" class="input">
                    @error('editPhone') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher-edit-school" class="label">School</label>
                    <input id="teacher-edit-school" type="text" wire:model="editSchool" class="input">
                    @error('editSchool') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher-edit-password" class="label">New password <span class="font-normal text-muted">(leave blank to keep current)</span></label>
                    <input id="teacher-edit-password" type="password" wire:model="editPassword" class="input" autocomplete="new-password">
                    @error('editPassword') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="teacher-edit-password-confirmation" class="label">Confirm new password</label>
                    <input id="teacher-edit-password-confirmation" type="password" wire:model="editPassword_confirmation" class="input" autocomplete="new-password">
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <button type="button" wire:click="cancelEdit" class="btn btn-ghost">Cancel</button>
            </div>
        </form>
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
                            <td class="whitespace-nowrap">
                                <button type="button" wire:click="edit({{ $profile->id }})" class="btn btn-primary">Edit</button>
                                @if ($profile->verified_at)
                                    <button type="button" wire:click="unverify({{ $profile->id }})" wire:confirm="Revoke this teacher's verification?" class="btn btn-ghost">Revoke</button>
                                @else
                                    <button type="button" wire:click="verify({{ $profile->id }})" class="btn btn-primary">Verify</button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
