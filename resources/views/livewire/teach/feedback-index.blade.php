<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Feedback</h1>
    <p class="mt-1 text-sm text-muted">Student and parent feedback on your modules and classes. Reply, resolve or reopen.</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    <div class="card mt-6 overflow-x-auto">
        @if ($feedback->isEmpty())
            <p class="text-sm text-muted">No feedback yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">From</th>
                        <th scope="col">Module</th>
                        <th scope="col">Subject</th>
                        <th scope="col">Message</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($feedback as $item)
                        <tr wire:key="feedback-{{ $item->id }}">
                            <td>{{ $item->author?->name }}</td>
                            <td>{{ $item->module?->title ?? '—' }}</td>
                            <td>{{ $item->subject ?: '—' }}</td>
                            <td class="max-w-md whitespace-pre-line">
                                {{ $item->body }}
                                @if ($item->reply)
                                    <p class="mt-2 rounded border border-line bg-surface-2 p-2 text-sm">
                                        <span class="font-semibold">Reply:</span> {{ $item->reply }}
                                    </p>
                                @endif
                            </td>
                            <td>{{ $item->status }}</td>
                            <td class="whitespace-nowrap align-top">
                                @can('update', $item)
                                    @if ($item->status === 'open')
                                        <button type="button" wire:click="resolve({{ $item->id }})" class="text-sm underline">Resolve</button>
                                    @else
                                        <button type="button" wire:click="reopen({{ $item->id }})" class="text-sm underline">Reopen</button>
                                    @endif
                                    <form wire:submit="reply({{ $item->id }})" class="mt-2 flex flex-col gap-1">
                                        <label for="reply-{{ $item->id }}" class="sr-only">Reply to {{ $item->author?->name }}</label>
                                        <textarea id="reply-{{ $item->id }}" wire:model="replies.{{ $item->id }}" class="input" rows="2" maxlength="2000" placeholder="Reply…"></textarea>
                                        @error('replies.'.$item->id) <p class="text-sm text-accent">{{ $message }}</p> @enderror
                                        <button type="submit" class="btn btn-primary self-start">Send reply</button>
                                    </form>
                                @endcan
                                @can('delete', $item)
                                    <button type="button" wire:click="delete({{ $item->id }})" wire:confirm="Delete this feedback?" class="ml-3 text-sm underline">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
