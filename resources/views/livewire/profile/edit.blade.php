<div class="mx-auto w-full max-w-2xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Edit profile</h1>

    <x-auth-status />

    <form wire:submit="save" class="card mt-6 space-y-4">
        <div>
            <label for="profile-name" class="label">Name</label>
            <input id="profile-name" type="text" wire:model="name" class="input" required autocomplete="name">
            @error('name') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="profile-email" class="label">Email</label>
            <input id="profile-email" type="email" wire:model="email" class="input" required autocomplete="username">
            @error('email') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="profile-phone" class="label">Phone</label>
            <input id="profile-phone" type="tel" wire:model="phone" class="input" autocomplete="tel">
            @error('phone') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
        </div>

        @if (auth()->user()->role === App\Enums\Role::Teacher)
            <div>
                <label for="profile-school" class="label">School</label>
                <input id="profile-school" type="text" wire:model="school" class="input">
                @error('school') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn btn-primary">Save profile</button>
            <button type="button" wire:click="openPasswordForm" class="btn btn-ghost">Change password</button>
            @if (auth()->user()->role === App\Enums\Role::Student)
                <a href="{{ route('learn.onboarding') }}" class="btn btn-ghost">Guardian details</a>
            @endif
        </div>
    </form>

    @if ($showPasswordForm)
        <div class="fixed inset-0 z-[60] flex items-center justify-center p-4">
            <button type="button" wire:click="closePasswordForm" class="absolute inset-0 h-full w-full cursor-default bg-plum/60" aria-label="Close change password"></button>
            <form wire:submit="updatePassword" role="dialog" aria-modal="true" aria-labelledby="change-password-title" class="relative z-10 w-full max-w-sm space-y-3 rounded-2xl border-2 border-line bg-surface p-5 shadow-2xl">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="change-password-title" class="text-lg font-extrabold">Change password</h2>
                    <button type="button" wire:click="closePasswordForm" class="icon-btn h-8 w-8" aria-label="Close change password" title="Close">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                            <path d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </div>

                <div>
                    <label for="profile-current-password" class="label">Current password</label>
                    <input id="profile-current-password" type="password" wire:model="current_password" class="input" required autocomplete="current-password">
                    @error('current_password') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-password" class="label">New password</label>
                    <input id="profile-password" type="password" wire:model="password" class="input" required autocomplete="new-password">
                    @error('password') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="profile-password-confirmation" class="label">Confirm new password</label>
                    <input id="profile-password-confirmation" type="password" wire:model="password_confirmation" class="input" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn-primary w-full">Update password</button>
            </form>
        </div>
    @endif
</div>
