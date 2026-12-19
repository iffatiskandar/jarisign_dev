<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Feedback</h1>
    <p class="mt-1 text-sm text-muted">Student feedback on your modules. Mark items resolved or reopen them.</p>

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
                            <td class="max-w-md whitespace-pre-line">{{ $item->body }}</td>
                            <td>{{ $item->status }}</td>
                            <td class="whitespace-nowrap">
                                @if ($item->status === 'open')
                                    @can('update', $item)
                                        <button type="button" wire:click="resolve({{ $item->id }})" class="text-sm underline">Resolve</button>
                                    @endcan
                                @else
                                    @can('update', $item)
                                        <button type="button" wire:click="reopen({{ $item->id }})" class="text-sm underline">Reopen</button>
                                    @endcan
                                @endif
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
