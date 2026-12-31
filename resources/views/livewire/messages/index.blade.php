<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Messages</h1>
    <p class="mt-1 text-sm text-muted">Direct chat threads between students and their class teacher.</p>

    <x-auth-status />

    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <div class="{{ $activeThread ? 'hidden lg:block' : '' }}">
            <section class="card">
                <h2 class="text-lg font-semibold">Start a thread</h2>
                @if ($classes->isEmpty())
                    <p class="mt-2 text-sm text-muted">
                        No classes available yet.
                        @if (auth()->user()->role === App\Enums\Role::Teacher)
                            <a href="{{ route('teach.classes') }}" class="underline">Create a class</a> first.
                        @else
                            Use the + button in the sidebar to join a class first.
                        @endif
                    </p>
                @else
                    <form wire:submit="createThread" class="mt-3 space-y-3">
                        <div>
                            <label for="thread-class" class="label">Class</label>
                            <select id="thread-class" wire:model="newClassId" class="input" required>
                                <option value="">Choose a class</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                                @endforeach
                            </select>
                            @error('newClassId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="thread-subject" class="label">Subject</label>
                            <input id="thread-subject" type="text" wire:model="newSubject" class="input" required>
                            @error('newSubject') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="thread-body" class="label">Message</label>
                            <textarea id="thread-body" wire:model="newBody" rows="3" class="input" required></textarea>
                            @error('newBody') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="btn btn-primary">Start thread</button>
                    </form>
                @endif
            </section>

            <section class="card mt-6">
                <h2 class="text-lg font-semibold">Threads</h2>
                @if ($threads->isEmpty())
                    <p class="mt-2 text-sm text-muted">No threads yet.</p>
                @else
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($threads as $thread)
                            <li wire:key="thread-{{ $thread->id }}">
                                <button
                                    type="button"
                                    wire:click="openThread({{ $thread->id }})"
                                    class="w-full rounded border px-3 py-2 text-left {{ $activeId === $thread->id ? 'border-accent' : 'border-line' }}"
                                    @if ($activeId === $thread->id) aria-pressed="true" @endif
                                >
                                    <span class="block font-medium">{{ $thread->subject }}</span>
                                    <span class="block text-xs text-muted">
                                        {{ $thread->classRoom?->name ?? 'General' }} · {{ $thread->creator?->name }} · {{ $thread->messages_count }} message{{ $thread->messages_count === 1 ? '' : 's' }}
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="card {{ $activeThread ? '' : 'hidden lg:block' }}">
            @if (! $activeThread)
                <h2 class="text-lg font-semibold">Thread</h2>
                <p class="mt-2 text-sm text-muted">Select a thread or start a new one.</p>
            @else
                <button type="button" wire:click="closeThread" class="mb-3 text-sm underline lg:hidden">&larr; All threads</button>
                <h2 class="text-lg font-semibold">{{ $activeThread->subject }}</h2>
                <p class="mt-1 text-xs text-muted">{{ $activeThread->classRoom?->name }} · started by {{ $activeThread->creator?->name }}</p>

                <ol class="mt-4 space-y-3">
                    @foreach ($activeThread->messages as $message)
                        <li wire:key="message-{{ $message->id }}" class="rounded border border-line px-3 py-2 text-sm">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                                <span class="font-medium text-ink">{{ $message->sender?->name }}</span>
                                <span class="font-mono">{{ $message->created_at?->toDateTimeString() }}</span>
                            </div>
                            <p class="mt-1 whitespace-pre-line">{{ $message->body }}</p>
                        </li>
                    @endforeach
                </ol>

                <form wire:submit="reply" class="mt-4 space-y-2">
                    <label for="thread-reply" class="label">Reply</label>
                    <textarea id="thread-reply" wire:model="replyBody" rows="2" class="input" required></textarea>
                    @error('replyBody') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                    <button type="submit" class="btn btn-primary">Send reply</button>
                </form>
            @endif
        </section>
    </div>
</div>
