<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    @if (auth()->user()->role === App\Enums\Role::Student)
        <p class="mt-1 text-sm text-muted">Your assigned modules, published library and feedback.</p>

        @unless ($onboarded)
            <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">
                Finish <a href="{{ route('learn.onboarding') }}" class="font-semibold underline">onboarding</a> to set your level and optional guardian consent.
            </p>
        @endunless

        <div class="mt-4 flex flex-wrap gap-4 text-sm">
            <a href="{{ route('learn.metrics') }}" class="underline">My metrics</a>
            <a href="{{ route('messages.index') }}" class="underline">Messages</a>
            <a href="{{ route('learn.onboarding') }}" class="underline">Onboarding</a>
        </div>

        <x-constellation-map :nodes="$nodes" class="mt-8" />

        <section class="card mt-6">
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

        <section class="card mt-8 overflow-x-auto">
            <h2 class="text-lg font-semibold">Assigned modules</h2>
            @if ($assignments->isEmpty())
                <p class="mt-3 text-sm text-muted">Nothing assigned yet. Try a module from the library below.</p>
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

        <section class="card mt-6">
            <h2 class="text-lg font-semibold">Library</h2>
            @if ($modules->isEmpty())
                <p class="mt-3 text-sm text-muted">No published modules yet.</p>
            @else
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($modules as $module)
                        <li wire:key="library-{{ $module->id }}">
                            <a href="{{ route('learn.modules.show', $module) }}" class="underline">{{ $module->level }} · {{ $module->title }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card mt-6">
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
                                <span class="font-medium">{{ $item->subject ?: 'Feedback' }} · {{ $item->module?->title ?? 'General' }}</span>
                                <span class="font-mono text-xs text-muted">{{ $item->status }}</span>
                            </div>
                            <p class="mt-2 whitespace-pre-line">{{ $item->body }}</p>
                            <button type="button" wire:click="deleteFeedback({{ $item->id }})" wire:confirm="Delete this feedback?" class="mt-2 text-sm underline">Delete</button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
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
