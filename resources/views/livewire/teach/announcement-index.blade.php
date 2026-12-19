<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Announcements</h1>
    <p class="mt-1 text-sm text-muted">Post updates to one of your classes. Unpublished announcements stay hidden from students.</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    @can('create', App\Models\Announcement::class)
        <form wire:submit="save" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">{{ $editingId ? 'Edit announcement' : 'New announcement' }}</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ann-class" class="label">Class</label>
                    <select id="ann-class" wire:model="classId" class="input">
                        <option value="">Choose a class…</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                    @error('classId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="ann-title" class="label">Title</label>
                    <input id="ann-title" type="text" wire:model="title" class="input" required>
                    @error('title') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="ann-body" class="label">Message</label>
                <textarea id="ann-body" wire:model="body" rows="3" class="input" required></textarea>
                @error('body') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="publish" class="h-4 w-4">
                Published
            </label>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primary">{{ $editingId ? 'Save changes' : 'Post announcement' }}</button>
                @if ($editingId)
                    <button type="button" wire:click="cancel" class="btn btn-ghost">Cancel</button>
                @endif
            </div>
        </form>
    @endcan

    <div class="card mt-6 overflow-x-auto">
        @if ($announcements->isEmpty())
            <p class="text-sm text-muted">No announcements yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Class</th>
                        <th scope="col">Published</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($announcements as $announcement)
                        <tr wire:key="announcement-{{ $announcement->id }}">
                            <td>{{ $announcement->title }}</td>
                            <td>{{ $announcement->classRoom?->name }}</td>
                            <td>{{ $announcement->published_at?->toDateTimeString() ?? 'Draft' }}</td>
                            <td class="whitespace-nowrap">
                                @can('update', $announcement)
                                    <button type="button" wire:click="edit({{ $announcement->id }})" class="text-sm underline">Edit</button>
                                @endcan
                                @can('delete', $announcement)
                                    <button type="button" wire:click="delete({{ $announcement->id }})" wire:confirm="Delete this announcement?" class="ml-3 text-sm underline">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
