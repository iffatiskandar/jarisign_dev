<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Modules</h1>

    @if (! auth()->user()->isAdmin() && ! auth()->user()->isVerifiedTeacher())
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
            Your teacher account is pending admin verification. You can browse modules.
        </p>
    @endif

    <x-auth-status />

    @if ($modules->isEmpty())
        <div class="card mt-6">
            <p class="text-sm text-muted">No modules yet.</p>
        </div>
    @else
        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modules as $module)
                <article wire:key="module-{{ $module->id }}" class="card flex flex-col">
                    <h2 class="text-lg font-semibold">{{ $module->title }}</h2>
                    <p class="mt-1 font-mono text-xs text-muted">{{ $module->slug }}</p>
                    <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm">
                        <div class="flex items-center gap-2">
                            <dt class="text-muted">Signs</dt>
                            <dd class="font-medium">{{ $module->items_count }}</dd>
                        </div>
                        <div class="flex items-center gap-2">
                            <dt class="text-muted">Published</dt>
                            <dd class="font-medium">{{ $module->is_published ? 'Yes' : 'No' }}</dd>
                        </div>
                    </dl>
                    <div class="mt-auto flex flex-wrap gap-2 pt-5">
                        <a href="{{ route('learn.modules.show', $module) }}" class="btn btn-ghost">Show</a>
                        @can('update', $module)
                            <a href="{{ route('teach.modules.edit', $module) }}" class="btn btn-primary">Edit</a>
                        @endcan
                        @can('delete', $module)
                            <button type="button" wire:click="delete({{ $module->id }})" wire:confirm="Delete this module?" class="btn btn-ghost">Delete</button>
                        @endcan
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
