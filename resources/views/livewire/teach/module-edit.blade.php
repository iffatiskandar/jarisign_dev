<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.modules') }}" class="text-sm text-muted underline">&larr; All modules</a>

    <h1 class="mt-2 text-2xl font-semibold tracking-tight">{{ $module->title }}</h1>
    <p class="mt-1 font-mono text-xs text-muted">{{ $module->slug }}</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="save" class="card mt-6 space-y-4">
        <h2 class="text-lg font-semibold">Details</h2>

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

        <button type="submit" class="btn btn-primary">Save details</button>
    </form>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Signs in this module</h2>

        @if ($items->isEmpty())
            <p class="mt-3 text-sm text-muted">No signs yet. Add some from the library below.</p>
        @else
            <table class="table mt-3">
                <thead>
                    <tr>
                        <th scope="col">#</th>
                        <th scope="col">Code</th>
                        <th scope="col">Name</th>
                        <th scope="col">Category</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr wire:key="item-{{ $item->id }}">
                            <td>{{ $item->position }}</td>
                            <td class="font-mono">{{ $item->sign->code }}</td>
                            <td>{{ $item->sign->name }}</td>
                            <td>{{ $item->sign->category }}</td>
                            <td>
                                <button type="button" wire:click="removeItem({{ $item->id }})" wire:confirm="Remove this sign from the module?" class="text-sm underline">Remove</button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <form wire:submit="addSign" class="mt-4 flex flex-wrap items-end gap-3">
            <div class="min-w-64 flex-1">
                <label for="module-sign" class="label">Add sign from library</label>
                <select id="module-sign" wire:model="signId" class="input">
                    <option value="">Choose a sign…</option>
                    @foreach ($available as $sign)
                        <option value="{{ $sign->id }}">{{ $sign->code }} — {{ $sign->name }} ({{ $sign->category }})</option>
                    @endforeach
                </select>
                @error('signId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn btn-primary">Add sign</button>
        </form>
    </section>
</div>
