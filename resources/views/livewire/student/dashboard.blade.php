<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>

    <x-auth-status />

    @if (auth()->user()->role === App\Enums\Role::Student)
        <p class="mt-1 text-sm text-muted">Your next step, constellation progress, classes and feedback.</p>

        @unless ($onboarded)
            <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                Finish <a href="{{ route('learn.onboarding') }}" class="font-semibold underline">onboarding</a> to set your level and optional guardian consent.
            </p>
        @endunless

        @php
            $nextAssignment = $assignments->first();
            $firstNode = collect($nodes)->firstWhere('state', 'available');
        @endphp

        <section class="card mt-6">
            <p class="font-mono text-xs uppercase tracking-widest text-accent">Next up</p>
            @if ($dueCount > 0)
                <h2 class="mt-2 text-lg font-semibold">{{ $dueCount }} sign{{ $dueCount === 1 ? '' : 's' }} due for review</h2>
                <p class="mt-1 text-sm text-muted">Spaced-repetition reviews keep mastered signs fresh.</p>
                <a href="{{ route('learn.metrics') }}" class="btn btn-primary mt-4">Open reviews</a>
            @elseif ($nextAssignment)
                <h2 class="mt-2 text-lg font-semibold">{{ $nextAssignment->module->title }}</h2>
                <p class="mt-1 text-sm text-muted">
                    {{ $nextAssignment->classRoom?->name ?? 'Assigned' }}
                    &middot; due {{ $nextAssignment->due_at?->toDateString() ?? 'any time' }}
                    &middot; pass {{ $nextAssignment->unlock_threshold }}%
                </p>
                <a href="{{ route('learn.modules.play', $nextAssignment->module) }}" class="btn btn-primary mt-4">Continue reinforcement</a>
            @elseif ($firstNode)
                <h2 class="mt-2 text-lg font-semibold">{{ $firstNode['title'] }}</h2>
                <p class="mt-1 text-sm text-muted">No reviews due and nothing assigned &mdash; start the next star on your map.</p>
                <a href="{{ route('learn.modules.play', $firstNode['id']) }}" class="btn btn-primary mt-4">Start reinforcement</a>
            @else
                <h2 class="mt-2 text-lg font-semibold">Nothing to do yet</h2>
                <p class="mt-1 text-sm text-muted">Join a class below or wait for your teacher to publish a module.</p>
            @endif
        </section>

        <x-constellation-map :nodes="$nodes" class="mt-6" />

        <div class="mt-6 grid gap-6 lg:grid-cols-[1.4fr_1fr]">
            <div class="space-y-6">
                <section class="card overflow-x-auto">
                    <h2 class="text-lg font-semibold">Assigned modules</h2>
                    @if ($assignments->isEmpty())
                        <p class="mt-3 text-sm text-muted">Nothing assigned yet. Pick an available star on the map above.</p>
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
                                            <a href="{{ route('learn.modules.show', $assignment->module) }}" class="font-medium underline">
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

                @if ($announcements->isNotEmpty())
                    <section class="card">
                        <h2 class="text-lg font-semibold">Announcements</h2>
                        <ul class="mt-3 space-y-3 text-sm">
                            @foreach ($announcements as $announcement)
                                <li wire:key="announcement-{{ $announcement->id }}" class="rounded border border-line p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium">{{ $announcement->title }}</span>
                                        <span class="font-mono text-xs text-muted">{{ $announcement->classRoom?->name }} &middot; {{ $announcement->published_at?->toDateString() }}</span>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line text-muted">{{ $announcement->body }}</p>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <div class="space-y-6">
                <section class="card">
                    <h2 class="text-lg font-semibold">Join a class</h2>
                    <form wire:submit="joinClass" class="mt-3 flex flex-wrap items-end gap-3">
                        <div class="min-w-56 flex-1">
                            <label for="join-code" class="label">Class or invite code</label>
                            <input id="join-code" type="text" wire:model="joinCode" class="input" autocomplete="off" required>
                            @error('joinCode') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Join class</button>
                    </form>
                </section>

                <section class="card">
                    <h2 class="text-lg font-semibold">Send feedback</h2>
                    <form wire:submit="submitFeedback" class="mt-4 space-y-4">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="feedback-module" class="label">Module (optional)</label>
                                <select id="feedback-module" wire:model="moduleId" class="input">
                                    <option value="">General</option>
                                    @foreach ($modules as $module)
                                        <option value="{{ $module->id }}">{{ $module->title }}</option>
                                    @endforeach
                                </select>
                                @error('moduleId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="feedback-subject" class="label">Subject (optional)</label>
                                <input id="feedback-subject" type="text" wire:model="subject" class="input">
                                @error('subject') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <label for="feedback-body" class="label">Message</label>
                            <textarea id="feedback-body" wire:model="body" rows="3" class="input" required></textarea>
                            @error('body') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Submit feedback</button>
                    </form>

                    @if ($myFeedback->isNotEmpty())
                        <ul class="mt-6 space-y-3 text-sm">
                            @foreach ($myFeedback as $item)
                                <li wire:key="my-feedback-{{ $item->id }}" class="rounded border border-line p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-medium">{{ $item->subject ?: 'Feedback' }} &middot; {{ $item->module?->title ?? 'General' }}</span>
                                        <span class="font-mono text-xs text-muted">{{ $item->status }}</span>
                                    </div>
                                    <p class="mt-2 whitespace-pre-line">{{ $item->body }}</p>
                                    @if ($item->reply)
                                        <div class="mt-3 rounded border border-line bg-surface-2 p-3">
                                            <p class="font-mono text-xs uppercase tracking-wider text-muted">Teacher reply</p>
                                            <p class="mt-1 whitespace-pre-line">{{ $item->reply }}</p>
                                        </div>
                                    @endif
                                    <button type="button" wire:click="deleteFeedback({{ $item->id }})" wire:confirm="Delete this feedback?" class="mt-2 text-sm underline">Delete</button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>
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
