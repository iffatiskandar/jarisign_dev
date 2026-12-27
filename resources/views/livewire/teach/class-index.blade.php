<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Classes</h1>
            <p class="mt-1 text-sm text-muted">Create a class, share its invite code, and manage members.</p>
        </div>
    </div>

    @if (! auth()->user()->isAdmin() && ! auth()->user()->isVerifiedTeacher())
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            Your teacher account is pending admin verification. You can browse, but not create classes yet.
        </p>
    @endif

    <x-auth-status />

    @can('create', App\Models\ClassRoom::class)
        <form wire:submit="save" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Edit class' : 'New class' }}</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="class-name" class="label">Name</label>
                    <input id="class-name" type="text" wire:model="name" class="input" required>
                    @error('name') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="class-level" class="label">Level</label>
                    <select id="class-level" wire:model="level" class="input">
                        @foreach (['L1', 'L2', 'L3', 'L4'] as $level)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endforeach
                    </select>
                    @error('level') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="class-description" class="label">Description</label>
                <textarea id="class-description" wire:model="description" rows="2" class="input"></textarea>
                @error('description') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primary">{{ $editingId ? 'Save changes' : 'Create class' }}</button>
                @if ($editingId)
                    <button type="button" wire:click="cancel" class="btn btn-ghost">Cancel</button>
                @endif
            </div>
        </form>
    @endcan

    <div class="card mt-6 overflow-x-auto">
        @if ($classes->isEmpty())
            <p class="text-sm text-muted">No classes yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Code</th>
                        <th scope="col">Level</th>
                        <th scope="col">Members</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($classes as $class)
                        <tr wire:key="class-{{ $class->id }}">
                            <td>
                                <a href="{{ route('teach.classes.show', $class) }}" class="font-medium underline">{{ $class->name }}</a>
                            </td>
                            <td class="font-mono text-xs">{{ $class->code }}</td>
                            <td>{{ $class->level }}</td>
                            <td>{{ $class->members_count }}</td>
                            <td class="whitespace-nowrap">
                                @can('update', $class)
                                    <button type="button" wire:click="edit({{ $class->id }})" class="text-sm underline">Edit</button>
                                    <button type="button" wire:click="rotateCode({{ $class->id }})" wire:confirm="Rotate the join code? Students joining with the old code will be locked out." class="ml-3 text-sm underline">Rotate code</button>
                                @endcan
                                @can('delete', $class)
                                    <button type="button" wire:click="delete({{ $class->id }})" wire:confirm="Delete this class?" class="ml-3 text-sm underline">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
