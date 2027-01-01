<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>

    <x-auth-status />

    @if (auth()->user()->role === App\Enums\Role::Student)
        @unless ($onboarded)
            <p class="mt-4 flex flex-wrap items-center gap-2 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                <span>Finish onboarding to add optional guardian consent.</span>
                <a href="{{ route('learn.onboarding') }}" class="btn btn-primary btn-sm">Finish onboarding</a>
            </p>
        @endunless

        <x-progress-map :nodes="$nodes" class="mt-6" />

        <section class="card mt-6 overflow-x-auto">
            <h2 class="text-lg font-semibold">Assigned modules</h2>
            @if ($assignments->isEmpty())
                <p class="mt-3 text-sm text-muted">Nothing assigned yet.</p>
            @else
                <table class="table mt-3">
                    <thead>
                        <tr>
                            <th scope="col">Module</th>
                            <th scope="col">Class</th>
                            <th scope="col">Due</th>
                            <th scope="col">Threshold</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignments as $assignment)
                            <tr wire:key="assigned-{{ $assignment->id }}">
                                <td>
                                    <a href="{{ route('learn.modules.play', $assignment->module) }}" class="btn btn-ghost btn-sm">
                                        {{ $assignment->module->title }}
                                    </a>
                                </td>
                                <td>{{ $assignment->classRoom?->name ?? '—' }}</td>
                                <td>{{ $assignment->due_at?->toDateString() ?? '—' }}</td>
                                <td>{{ $assignment->unlock_threshold }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @elseif (auth()->user()->role !== App\Enums\Role::Parent)
        <div class="mt-4 flex flex-wrap gap-2">
            <a href="{{ route('teach.classes') }}" class="btn btn-ghost btn-sm">Classes</a>
            <a href="{{ route('teach.modules') }}" class="btn btn-ghost btn-sm">Modules</a>
            <a href="{{ route('teach.assignments') }}" class="btn btn-ghost btn-sm">Assignments</a>
        </div>
    @endif
</div>
