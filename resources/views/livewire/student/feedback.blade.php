<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Feedback</h1>

    <x-auth-status />

    <section class="card mt-6 p-5 sm:p-7">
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

    <section class="card mt-8">
        <h2 class="text-lg font-semibold">Your feedback</h2>
        @if ($myFeedback->isEmpty())
            <p class="mt-2 text-sm text-muted">No feedback sent yet.</p>
        @else
            <ul class="mt-4 divide-y-2 divide-line text-sm">
                @foreach ($myFeedback as $item)
                    <li wire:key="my-feedback-{{ $item->id }}" class="py-4 first:pt-0 last:pb-0">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-medium">{{ $item->subject ?: 'Feedback' }} &middot; {{ $item->module?->title ?? 'General' }}</span>
                            <span class="rounded-full bg-surface-2 px-2.5 py-1 text-xs font-bold capitalize text-muted">{{ $item->status }}</span>
                        </div>
                        <p class="mt-2 whitespace-pre-line">{{ $item->body }}</p>
                        @if ($item->reply)
                            <blockquote class="mt-3 border-t-2 border-line pt-3">
                                <p class="text-xs font-semibold text-muted">Teacher reply</p>
                                <p class="mt-1 whitespace-pre-line">{{ $item->reply }}</p>
                            </blockquote>
                        @endif
                        <button type="button" wire:click="deleteFeedback({{ $item->id }})" wire:confirm="Delete this feedback?" class="btn btn-ghost btn-sm mt-3">Delete</button>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
