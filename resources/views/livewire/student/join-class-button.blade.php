<div class="relative">
    <button
        type="button"
        wire:click="toggle"
        class="icon-btn sm:w-auto sm:gap-1.5 sm:px-3"
        aria-label="{{ $open ? 'Close join class' : 'Join class' }}"
        title="{{ $open ? 'Close' : 'Join class' }}"
        aria-expanded="{{ $open ? 'true' : 'false' }}"
        aria-controls="join-class-form"
    >
        <span class="transition-transform {{ $open ? 'rotate-45' : '' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 5v14M5 12h14" />
            </svg>
        </span>
        <span class="sr-only text-sm font-semibold sm:not-sr-only">Join class</span>
    </button>

    @if ($open)
        <form id="join-class-form" wire:submit="joinClass" class="fixed right-3 top-[4.25rem] z-50 w-[min(20rem,calc(100vw-1.5rem))] space-y-2 rounded-2xl border-2 border-line bg-surface p-4 shadow-xl">
            <label for="join-class-code" class="sr-only">Class or invite code</label>
            <input id="join-class-code" type="text" wire:model="joinCode" class="input mt-0" placeholder="Class or invite code" autocomplete="off" required autofocus>
            @error('joinCode') <p class="text-xs text-accent">{{ $message }}</p> @enderror
            <button type="submit" class="btn btn-primary w-full px-3 py-1.5 text-xs">Join class</button>
        </form>
    @endif
</div>
