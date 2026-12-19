<x-layouts.app title="Reset password — BIM Constellation">
    <section class="mx-auto w-full max-w-md px-4 py-16 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Reset password</h1>

        <form method="POST" action="{{ route('password.update') }}" class="card mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', request('email')) }}" required autocomplete="username" class="input">
                @error('email') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">New password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                @error('password') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <button type="submit" class="btn btn-primary">Reset password</button>
        </form>
    </section>
</x-layouts.app>
