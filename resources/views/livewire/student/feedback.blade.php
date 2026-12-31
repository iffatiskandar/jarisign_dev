<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Feedback</h1>
    <p class="mt-1 text-sm text-muted">Questions, bugs or ideas for your teacher.</p>

    <x-auth-status />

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
    </section>

    <section class="card mt-6">
        <h2 class="text-lg font-semibold">Your feedback</h2>
        @if ($myFeedback->isEmpty())
            <p class="mt-2 text-sm text-muted">No feedback sent yet.</p>
        @else
            <ul class="mt-4 space-y-3 text-sm">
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
