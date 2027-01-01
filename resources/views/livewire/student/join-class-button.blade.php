<div class="relative">
    <button
        type="button"
        wire:click="toggle"
        class="icon-btn"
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
        <span class="sr-only">Join class</span>
    </button>

    @if ($open)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <button type="button" wire:click="toggle" class="absolute inset-0 h-full w-full cursor-default bg-plum/60" aria-label="Close join class"></button>
            <form id="join-class-form" wire:submit="joinClass" role="dialog" aria-modal="true" aria-labelledby="join-class-title" class="relative z-10 w-full max-w-sm space-y-3 rounded-2xl border-2 border-line bg-surface p-5 shadow-2xl">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="join-class-title" class="text-lg font-extrabold">Join class</h2>
                    <button type="button" wire:click="toggle" class="icon-btn h-8 w-8" aria-label="Close join class" title="Close">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>
                <label for="join-class-code" class="sr-only">Class or invite code</label>
                <input id="join-class-code" type="text" wire:model="joinCode" class="input mt-0" placeholder="Class or invite code" autocomplete="off" required autofocus>
                @error('joinCode') <p class="text-xs text-accent">{{ $message }}</p> @enderror
                <button type="submit" class="btn btn-primary w-full px-3 py-1.5 text-xs">Join class</button>
            </form>
        </div>
    @endif
</div>
