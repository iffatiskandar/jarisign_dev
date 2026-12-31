<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Sign library</h1>

    <form class="card mt-6 grid gap-4 sm:grid-cols-[2fr_1fr_1fr_auto]" role="search">
        <div>
            <label for="library-q" class="label">Search</label>
            <input id="library-q" type="search" wire:model.live.debounce.300ms="q" class="input" placeholder="e.g. A or Number">
        </div>
        <div>
            <label for="library-category" class="label">Category</label>
            <select id="library-category" wire:model.live="category" class="input">
                <option value="">All categories</option>
                @foreach ($categories as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="library-level" class="label">Level</label>
            <select id="library-level" wire:model.live="level" class="input">
                <option value="">All levels</option>
                @foreach ($levels as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
        </div>
        <div class="self-end">
            <button type="button" wire:click="clearFilters" class="btn btn-ghost">Clear</button>
        </div>
    </form>

    @if ($signs->isEmpty())
        <p class="card mt-4 text-sm text-muted">No signs match those filters.</p>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($signs as $sign)
                @php($diagram = 'images/signs/'.strtolower($sign->code).'.png')
                <article wire:key="library-sign-{{ $sign->id }}" class="card flex flex-col items-center text-center">
                    @if (file_exists(public_path($diagram)))
                        <img src="{{ asset($diagram) }}" alt="{{ $sign->name }} hand sign" loading="lazy" class="sign-diagram h-40 w-auto object-contain">
                    @else
                        <span class="font-mono text-5xl font-semibold text-accent" aria-hidden="true">{{ $sign->gloss }}</span>
                    @endif
                    <h2 class="mt-3 text-lg font-semibold">{{ $sign->name }}</h2>
                </article>
            @endforeach
        </div>
    @endif
</div>
