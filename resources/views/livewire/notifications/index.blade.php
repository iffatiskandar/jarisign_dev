<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">Notifications</h1>
        @if ($notifications->whereNull('read_at')->isNotEmpty())
            <button type="button" wire:click="markAllRead" class="btn btn-ghost">Mark all read</button>
        @endif
    </div>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    <div class="card mt-6">
        @if ($notifications->isEmpty())
            <p class="text-sm text-muted">No notifications yet.</p>
        @else
            <ul class="space-y-3">
                @foreach ($notifications as $notification)
                    <li wire:key="notification-{{ $notification->id }}" class="rounded border border-line p-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold">
                                    @if ($notification->read_at === null)
                                        <span class="text-accent" aria-label="Unread">●</span>
                                    @endif
                                    Teacher replied about {{ $notification->data['subject'] ?? 'your feedback' }}
                                </p>
                                <p class="mt-1 whitespace-pre-line text-sm">{{ $notification->data['reply'] ?? '' }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $notification->created_at?->diffForHumans() }}</p>
                            </div>
                            @if ($notification->read_at === null)
                                <button type="button" wire:click="markRead('{{ $notification->id }}')" class="text-sm underline">Mark read</button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
