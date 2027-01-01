<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.feedback') }}" class="btn btn-ghost btn-sm">&larr; Feedback</a>

    <article class="card mt-4 p-6 sm:p-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-2xl font-semibold tracking-tight">{{ $feedback->subject ?: 'Feedback' }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $feedback->author?->name ?? '—' }}
                    · {{ $feedback->module?->title ?? 'General' }}
                    · {{ $feedback->created_at?->toDateTimeString() }}
                </p>
            </div>
            <span class="rounded-full bg-surface-2 px-2.5 py-1 text-xs font-bold capitalize text-muted">{{ $feedback->status }}</span>
        </div>

        <p class="mt-5 whitespace-pre-line">{{ $feedback->body }}</p>

        @if ($feedback->reply)
            <blockquote class="mt-6 border-t-2 border-line pt-4">
                <p class="text-xs font-semibold text-muted">Teacher reply</p>
                <p class="mt-1 whitespace-pre-line">{{ $feedback->reply }}</p>
                <p class="mt-2 text-xs text-muted">{{ $feedback->replied_at?->toDateTimeString() }}</p>
            </blockquote>
        @endif
    </article>
</div>
