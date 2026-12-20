<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Sign library</h1>
    <p class="mt-1 text-sm text-muted">Search signs by code or name, filter by category and level. Every sign has an ASCII diagram; video, skeleton and variants appear when media is seeded.</p>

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

    <p class="mt-4 text-sm text-muted" role="status">{{ $signs->count() }} sign{{ $signs->count() === 1 ? '' : 's' }} shown.</p>

    @if ($signs->isEmpty())
        <p class="card mt-4 text-sm text-muted">No signs match those filters.</p>
    @else
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($signs as $sign)
                <article wire:key="library-sign-{{ $sign->id }}" class="card">
                    <x-sign-diagram :sign="$sign" />
                    <p class="mt-2 font-mono text-xs text-muted">{{ $sign->category }} · {{ $sign->level }} · model class {{ $sign->model_class }}</p>
                    @if ($sign->description)
                        <p class="mt-2 text-sm">{{ $sign->description }}</p>
                    @endif

                    @php($assets = $media->get($sign->id, []))
                    <section class="mt-3" aria-label="Media for {{ $sign->name }}">
                        <h2 class="font-mono text-xs uppercase tracking-wider text-muted">Media &amp; variants</h2>
                        @if (empty($assets))
                            <p class="mt-1 text-sm text-muted">No video or skeleton media yet.</p>
                        @else
                            <ul class="mt-1 space-y-2 text-sm">
                                @foreach ($assets as $asset)
                                    <li wire:key="asset-{{ $asset['id'] }}">
                                        <span class="font-mono text-xs">{{ $asset['kind'] }}</span>
                                        @if ($asset['variant'])
                                            <span class="font-mono text-xs text-muted">variant: {{ $asset['variant'] }}</span>
                                        @endif
                                        @if ($asset['kind'] === 'video')
                                            <video controls preload="metadata" src="{{ $asset['url'] }}" class="mt-1 w-full rounded border border-line" aria-label="Video demonstration of {{ $sign->name }}"></video>
                                            <span class="mt-1 block text-xs text-muted">Captions: {{ $sign->name }} ({{ $sign->gloss ?? $sign->code }})</span>
                                        @else
                                            <a href="{{ $asset['url'] }}" class="ml-2 underline" target="_blank" rel="noopener">open {{ $asset['kind'] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                </article>
            @endforeach
        </div>
    @endif
</div>
