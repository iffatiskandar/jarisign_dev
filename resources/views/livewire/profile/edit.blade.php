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
            @if (auth()->user()->role === App\Enums\Role::Student)
                <a href="{{ route('learn.onboarding') }}" class="btn btn-ghost">Guardian details</a>
            @endif
        </div>
    </form>
</div>
