<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Modules</h1>

    @if (! auth()->user()->isAdmin() && ! auth()->user()->isVerifiedTeacher())
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            Your teacher account is pending admin verification. You can browse modules.
        </p>
    @endif

    <x-auth-status />

    <div class="card mt-6 overflow-x-auto">
        @if ($modules->isEmpty())
            <p class="text-sm text-muted">No modules yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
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
                            <td>{{ $module->items_count }}</td>
                            <td>{{ $module->is_published ? 'Yes' : 'No' }}</td>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('learn.modules.show', $module) }}" class="btn btn-ghost btn-sm">Show</a>
                                @can('update', $module)
                                    <a href="{{ route('teach.modules.edit', $module) }}" class="btn btn-primary btn-sm ml-2">Edit</a>
                                @endcan
                                @can('delete', $module)
                                    <button type="button" wire:click="delete({{ $module->id }})" wire:confirm="Delete this module?" class="btn btn-ghost btn-sm ml-2">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
