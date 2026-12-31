<div>
    <div class="flex items-center gap-2 px-2 py-1">
        <button
            type="button"
            wire:click="toggle"
            class="grid h-7 w-7 shrink-0 place-items-center rounded-full border-2 border-line-strong bg-surface text-base font-extrabold leading-none text-ink transition hover:bg-ink hover:text-bg {{ $open ? 'rotate-45' : '' }}"
            aria-label="{{ $open ? 'Close join class' : 'Join class' }}"
            title="{{ $open ? 'Close' : 'Join class' }}"
            aria-expanded="{{ $open ? 'true' : 'false' }}"
            aria-controls="sidebar-join-form"
        >+</button>
        <span class="text-sm font-semibold">Join class</span>
    </div>

    @if ($open)
        <form id="sidebar-join-form" wire:submit="joinClass" class="mt-1 space-y-2 px-2 pb-2">
            <label for="sidebar-join-code" class="sr-only">Class or invite code</label>
            <input id="sidebar-join-code" type="text" wire:model="joinCode" class="input mt-0" placeholder="Class or invite code" autocomplete="off" required autofocus>
            @error('joinCode') <p class="text-xs text-accent">{{ $message }}</p> @enderror
            <button type="submit" class="btn btn-primary w-full px-3 py-1.5 text-xs">Join class</button>
        </form>
    @endif
</div>
