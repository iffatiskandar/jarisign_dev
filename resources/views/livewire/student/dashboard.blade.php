<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>

    <x-auth-status />

    @if (auth()->user()->role === App\Enums\Role::Student)
        <p class="mt-1 text-sm text-muted">Your progress map, classes and next steps.</p>

        @unless ($onboarded)
            <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                Finish <a href="{{ route('learn.onboarding') }}" class="font-semibold underline">onboarding</a> to set your level and optional guardian consent.
            </p>
        @endunless

        <x-progress-map :nodes="$nodes" class="mt-6" />

        <section class="card mt-6 overflow-x-auto">
            <h2 class="text-lg font-semibold">Assigned modules</h2>
            @if ($assignments->isEmpty())
                <p class="mt-3 text-sm text-muted">Nothing assigned yet. Pick an unlocked block on the map above.</p>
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
                                    <a href="{{ route('learn.modules.play', $assignment->module) }}" class="font-medium underline">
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
    @elseif (auth()->user()->role === App\Enums\Role::Parent)
        <p class="mt-1 text-sm text-muted">
            Parent accounts work through the Telegram bot: progress, attendance, schedule, reports and feedback.
        </p>
    @else
        <p class="mt-1 text-sm text-muted">
            Signed in as {{ auth()->user()->role->value }}.
            @if (auth()->user()->isAdmin())
                Manage <a href="{{ route('admin.teachers') }}" class="underline">teachers</a>,
            @endif
            <a href="{{ route('teach.classes') }}" class="underline">classes</a>,
            <a href="{{ route('teach.modules') }}" class="underline">modules</a> and
            <a href="{{ route('teach.assignments') }}" class="underline">assignments</a>.
        </p>
    @endif
</div>
