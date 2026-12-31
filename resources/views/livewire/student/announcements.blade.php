<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Announcements</h1>
    <p class="mt-1 text-sm text-muted">Updates from your classes.</p>

    <x-auth-status />

    <div class="mt-6 space-y-4">
        @forelse ($announcements as $announcement)
            <article wire:key="announcement-{{ $announcement->id }}" class="card">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">{{ $announcement->title }}</h2>
                    <span class="font-mono text-xs text-muted">{{ $announcement->classRoom?->name }} &middot; {{ $announcement->published_at?->toDateString() }}</span>
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-muted">{{ $announcement->body }}</p>
            </article>
        @empty
            <p class="card text-sm text-muted">No announcements yet. Join a class to see updates from your teacher.</p>
        @endforelse
    </div>
</div>
