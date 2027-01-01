<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">Notifications</h1>
        @if ($notifications->whereNull('read_at')->isNotEmpty())
            <button type="button" wire:click="markAllRead" class="btn btn-ghost">Mark all read</button>
        @endif
    </div>

    <x-auth-status />

    <div class="card mt-6">
        @if ($notifications->isEmpty())
            <p class="text-sm text-muted">You're all caught up. Feedback replies, assignments and messages will appear here.</p>
        @else
            <ul class="space-y-3">
                @foreach ($notifications as $notification)
                    @php
                        $kind = $notification->data['kind'] ?? 'feedback';
                        $url = match ($kind) {
                            'assignment' => route('dashboard'),
                            'message' => route('messages.index'),
                            default => null,
                        };
                    @endphp
                    <li wire:key="notification-{{ $notification->id }}" class="rounded border border-line p-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">
                                    @if ($notification->read_at === null)
                                        <span class="text-accent" aria-label="Unread">●</span>
                                    @endif
                                    @if ($kind === 'assignment')
                                        New assignment: {{ $notification->data['module_title'] ?? 'Module' }}
                                    @elseif ($kind === 'message')
                                        {{ $notification->data['sender_name'] ?? 'Someone' }} posted in {{ $notification->data['subject'] ?? 'a thread' }}
                                    @else
                                        Teacher replied about {{ $notification->data['subject'] ?? 'your feedback' }}
                                    @endif
                                </p>
                                @if ($kind === 'assignment')
                                    <p class="mt-1 text-sm">
                                        {{ $notification->data['class_name'] ?? 'Class' }}@if (! empty($notification->data['due_date'])) · due {{ $notification->data['due_date'] }}@endif
                                    </p>
                                @elseif ($kind === 'message')
                                    <p class="mt-1 whitespace-pre-line text-sm">{{ $notification->data['body'] ?? '' }}</p>
                                @else
                                    <p class="mt-1 whitespace-pre-line text-sm">{{ $notification->data['reply'] ?? '' }}</p>
                                @endif
                                <p class="mt-1 text-xs text-muted">{{ $notification->created_at?->diffForHumans() }}</p>
                            </div>
                            @if ($url || $notification->read_at === null)
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($url)
                                        <a href="{{ $url }}" class="btn btn-ghost">Open</a>
                                    @endif
                                    @if ($notification->read_at === null)
                                        <button type="button" wire:click="markRead('{{ $notification->id }}')" class="btn btn-ghost">Mark read</button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
