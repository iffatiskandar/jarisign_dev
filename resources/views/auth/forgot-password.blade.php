<x-layouts.app title="Forgot password — BIM Constellation">
    <section class="mx-auto w-full max-w-md px-4 py-16 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Forgot password</h1>
        <x-auth-status />

        <form method="POST" action="{{ route('password.email') }}" class="card mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
                @error('email') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="btn btn-primary">Email reset link</button>
        </form>
    </section>
</x-layouts.app>
