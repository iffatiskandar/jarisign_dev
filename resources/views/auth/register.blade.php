<x-layouts.app title="Create account — BIM Constellation">
    <section class="mx-auto w-full max-w-md px-4 py-16 sm:px-6">
        <h1 class="text-2xl font-semibold tracking-tight">Create account</h1>
        <p class="mt-2 text-sm text-muted">Students start learning right away. Teachers are verified by an admin first.</p>

        <form method="POST" action="{{ route('register.store') }}" class="card mt-6 space-y-4">
            @csrf
            <div>
                <label for="name" class="label">Name</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name" class="input">
                @error('name') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" class="input">
                @error('email') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="role" class="label">I am a</label>
                <select id="role" name="role" class="input">
                    <option value="student" @selected(old('role') === 'student')>Student</option>
                    <option value="teacher" @selected(old('role') === 'teacher')>Teacher</option>
                </select>
                @error('role') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="input">
                @error('password') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password_confirmation" class="label">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="input">
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button type="submit" class="btn btn-primary">Register</button>
                <a href="{{ route('login') }}" class="text-sm text-muted underline">Already have an account?</a>
            </div>
        </form>
    </section>
</x-layouts.app>
