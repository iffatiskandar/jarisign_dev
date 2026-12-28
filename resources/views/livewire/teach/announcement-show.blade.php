<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ route('teach.announcements') }}" class="text-sm text-muted underline">&larr; Announcements</a>

    <div class="card mt-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">{{ $announcement->title }}</h1>
                <p class="mt-1 text-sm text-muted">
                    {{ $announcement->classRoom?->name ?? 'All classes' }}
                    · {{ $announcement->author?->name ?? '—' }}
                    · {{ $announcement->published_at?->toDateTimeString() ?? 'Draft' }}
                </p>
            </div>
        <p class="mt-4 whitespace-pre-line">{{ $announcement->body }}</p>
    </div>
</div>
