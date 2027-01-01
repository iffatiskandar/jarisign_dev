<x-layouts.app title="Log in — JariSign">
    <section class="mx-auto w-full max-w-md px-4 py-16 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Log in</h1>

        <x-auth-status />

        <form method="POST" action="{{ route('login.store') }}" class="card mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    autocomplete="username" class="input">
                @error('email') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                    class="input">
                @error('password') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="h-4 w-4">
                Remember me
            </label>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="btn btn-primary">Log in</button>
                <a href="{{ route('password.request') }}" class="btn btn-ghost">Forgot password?</a>
            </div>
        </form>

        <p class="mt-3 flex flex-wrap items-center justify-end gap-2 text-sm text-muted">
            New here? <a href="{{ route('register') }}" class="btn btn-ghost">Create an account</a>
        </p>
    </section>
</x-layouts.app>
