<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.feedback') }}" class="text-sm text-muted underline">&larr; Feedback</a>

    <div class="card mt-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ $feedback->subject ?: 'Feedback' }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $feedback->author?->name ?? '—' }}
                    · {{ $feedback->module?->title ?? 'General' }}
                    · {{ $feedback->created_at?->toDateTimeString() }}
                </p>
            </div>
            <span class="font-mono text-xs uppercase tracking-wider text-muted">{{ $feedback->status }}</span>
        </div>

        <p class="mt-4 whitespace-pre-line">{{ $feedback->body }}</p>

        @if ($feedback->reply)
            <div class="mt-4 rounded border border-line bg-surface-2 p-3">
                <p class="font-mono text-xs uppercase tracking-wider text-muted">Teacher reply</p>
                <p class="mt-1 whitespace-pre-line">{{ $feedback->reply }}</p>
                <p class="mt-2 text-xs text-muted">{{ $feedback->replied_at?->toDateTimeString() }}</p>
            </div>
        @endif
    </div>
</div>
