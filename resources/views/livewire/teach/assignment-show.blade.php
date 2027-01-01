<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.assignments') }}" class="btn btn-ghost btn-sm">&larr; Assignments</a>

    <div class="card mt-4">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $assignment->module?->title ?? 'Module' }}</h1>
        <p class="mt-1 text-sm text-muted">
            {{ $assignment->classRoom?->name ?? '—' }}
            · assigned by {{ $assignment->assigner?->name ?? '—' }}
        </p>

        <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="font-medium">Due</dt>
                <dd>{{ $assignment->due_at?->toDateTimeString() ?? 'No due date' }}</dd>
            </div>
            <div>
                <dt class="font-medium">Unlock threshold</dt>
                <dd>{{ $assignment->unlock_threshold }}%</dd>
            </div>
            <div>
                <dt class="font-medium">Required model version</dt>
                <dd class="font-mono">{{ $assignment->required_model_version ?? 'any' }}</dd>
            </div>
            <div>
                <dt class="font-medium">Module</dt>
                <dd>
                    @if ($assignment->module)
                        <a href="{{ route('learn.modules.show', $assignment->module) }}" class="btn btn-ghost btn-sm">{{ $assignment->module->title }}</a>
                    @else
                        —
                    @endif
                </dd>
            </div>
        </dl>
    </div>
</div>
