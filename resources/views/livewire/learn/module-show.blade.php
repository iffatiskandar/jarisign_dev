<div class="mx-auto w-full max-w-4xl px-4 py-10 sm:px-6">
    <a href="{{ route('dashboard') }}" class="text-sm text-muted underline">&larr; Dashboard</a>

    <p class="mt-4 font-mono text-xs uppercase tracking-widest text-accent">{{ $module->level }} · {{ $items->count() }} signs</p>
    <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ $module->title }}</h1>
    @if ($module->description)
        <p class="mt-2 text-muted">{{ $module->description }}</p>
    @endif

    @if ($items->isEmpty())
        <p class="card mt-8 text-sm text-muted">This module has no signs yet.</p>
    @else
        <div class="mt-6 flex flex-wrap items-center gap-3">
            <a href="{{ route('learn.modules.play', $module) }}" class="btn btn-primary">Start guided practice</a>
            <a href="{{ route('learn.metrics') }}" class="btn btn-ghost">My metrics</a>
        </div>

        <ol class="mt-8 grid gap-3 sm:grid-cols-2">
            @foreach ($items as $item)
                <li wire:key="sign-{{ $item->id }}" class="card flex items-center gap-4">
                    <span class="font-mono text-2xl font-semibold text-accent" aria-hidden="true">{{ $item->sign->gloss }}</span>
                    <span>
                        <span class="block font-medium">{{ $item->sign->name }}</span>
                        <span class="block font-mono text-xs text-muted">{{ $item->sign->category }} · model class {{ $item->sign->model_class }}</span>
                    </span>
                </li>
            @endforeach
        </ol>
    @endif
</div>
