<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Feedback</h1>

    <x-auth-status />

    <div class="card mt-6 overflow-x-auto">
        @if ($feedback->isEmpty())
            <p class="text-sm text-muted">No feedback yet.</p>
        @else
            <table class="table min-w-[56rem]">
                <thead>
                    <tr>
                        <th scope="col">From</th>
                        <th scope="col">Module</th>
                        <th scope="col">Subject</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="pr-0 text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($feedback as $item)
                        <tr wire:key="feedback-{{ $item->id }}">
                            <td class="whitespace-nowrap font-medium">{{ $item->author?->name }}</td>
                            <td class="whitespace-nowrap">{{ $item->module?->title ?? '—' }}</td>
                            <td>{{ $item->subject ?: '—' }}</td>
                            <td class="max-w-md">
                                <p class="whitespace-pre-line">{{ $item->body }}</p>
                                @if ($item->reply)
                                    <p class="mt-2 text-sm text-muted">
                                        <span class="font-semibold text-ink">Reply:</span>
                                        <span class="whitespace-pre-line">{{ $item->reply }}</span>
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <span class="inline-flex rounded-full bg-surface-2 px-2.5 py-1 text-xs font-bold capitalize text-muted">{{ $item->status }}</span>
                            </td>
                            <td class="whitespace-nowrap pr-0 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('teach.feedback.show', $item) }}" class="btn btn-primary btn-sm">Show</a>
                                    @can('update', $item)
                                        @if ($item->status === 'open')
                                            <button type="button" wire:click="resolve({{ $item->id }})" class="btn btn-ghost btn-sm">Resolve</button>
                                        @else
                                            <button type="button" wire:click="reopen({{ $item->id }})" class="btn btn-ghost btn-sm">Reopen</button>
                                        @endif
                                        <button type="button" wire:click="openReply({{ $item->id }})" class="btn btn-ghost btn-sm">Reply</button>
                                    @endcan
                                    @can('delete', $item)
                                        <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete this feedback?" class="btn btn-ghost btn-sm">Delete</button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    @if ($replyingFeedback)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <button type="button" wire:click="closeReply" class="absolute inset-0 h-full w-full cursor-default bg-plum/60" aria-label="Close reply"></button>
            <form wire:submit="reply({{ $replyingFeedback->id }})" role="dialog" aria-modal="true" aria-labelledby="reply-title" class="relative z-10 w-full max-w-lg space-y-3 rounded-2xl border-2 border-line bg-surface p-5 shadow-2xl">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 id="reply-title" class="text-lg font-extrabold">Reply</h2>
                        <p class="mt-0.5 truncate text-xs text-muted">To {{ $replyingFeedback->author?->name ?? 'author' }}</p>
                    </div>
                    <button type="button" wire:click="closeReply" class="icon-btn h-8 w-8" aria-label="Close reply" title="Close">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
                <div>
                    <label for="reply-{{ $replyingFeedback->id }}" class="sr-only">Reply</label>
                    <textarea id="reply-{{ $replyingFeedback->id }}" wire:model="replies.{{ $replyingFeedback->id }}" class="input mt-0" rows="4" maxlength="2000" placeholder="Write a reply…" required autofocus></textarea>
                    @error('replies.'.$replyingFeedback->id) <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" wire:click="closeReply" class="btn btn-ghost btn-sm">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Reply</button>
                </div>
            </form>
        </div>
    @endif
</div>
