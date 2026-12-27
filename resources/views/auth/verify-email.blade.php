<x-layouts.app title="Verify email — JariSign">
    <section class="mx-auto w-full max-w-md px-4 py-16 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Verify your email</h1>

        <x-auth-status />

        <div class="card mt-6 space-y-4">
            <p class="text-sm text-muted">
                A verification link was sent to <strong>{{ auth()->user()->email }}</strong>.
                Open it to activate your account.
            </p>

            @if (session('status') === 'verification-link-sent')
                <p class="text-sm text-accent">A new verification link has been sent to your email address.</p>
            @endif

            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary w-full">Resend verification email</button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost w-full">Log out</button>
            </form>
        </div>
    </section>
</x-layouts.app>
