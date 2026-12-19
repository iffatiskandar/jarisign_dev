<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Modules</h1>
    <p class="mt-1 text-sm text-muted">Build modules from signs in the library, then assign them to classes.</p>

    @if (! auth()->user()->isAdmin() && ! auth()->user()->isVerifiedTeacher())
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            Your teacher account is pending admin verification. You can browse, but not create modules yet.
        </p>
    @endif

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    @can('create', App\Models\Module::class)
        <form wire:submit="save" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">New module</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="module-title" class="label">Title</label>
                    <input id="module-title" type="text" wire:model="title" class="input" required>
                    @error('title') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="module-level" class="label">Level</label>
                    <select id="module-level" wire:model="level" class="input">
                        @foreach (['L1', 'L2', 'L3', 'L4'] as $level)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endforeach
                    </select>
                    @error('level') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="module-description" class="label">Description</label>
                <textarea id="module-description" wire:model="description" rows="2" class="input"></textarea>
                @error('description') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="module-threshold" class="label">Unlock threshold (%)</label>
                    <input id="module-threshold" type="number" min="1" max="100" wire:model="unlock_threshold" class="input">
                    @error('unlock_threshold') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 self-end text-sm">
                    <input type="checkbox" wire:model="is_published" class="h-4 w-4">
                    Published
                </label>
            </div>

            <button type="submit" class="btn btn-primary">Create module</button>
        </form>
    @endcan

    <div class="card mt-6 overflow-x-auto">
        @if ($modules->isEmpty())
            <p class="text-sm text-muted">No modules yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Level</th>
                        <th scope="col">Signs</th>
                        <th scope="col">Published</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($modules as $module)
                        <tr wire:key="module-{{ $module->id }}">
                            <td>
                                <span class="font-medium">{{ $module->title }}</span>
                                <span class="block font-mono text-xs text-muted">{{ $module->slug }}</span>
                            </td>
                            <td>{{ $module->level }}</td>
                            <td>{{ $module->items_count }}</td>
                            <td>{{ $module->is_published ? 'Yes' : 'No' }}</td>
                            <td class="whitespace-nowrap">
                                @can('update', $module)
                                    <a href="{{ route('teach.modules.edit', $module) }}" class="text-sm underline">Edit</a>
                                @endcan
                                @can('delete', $module)
                                    <button type="button" wire:click="delete({{ $module->id }})" wire:confirm="Delete this module?" class="ml-3 text-sm underline">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
