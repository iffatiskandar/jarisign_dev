<div class="mx-auto w-full max-w-3xl px-4 py-10 sm:px-6">
    <a href="{{ route('dashboard') }}" class="text-sm text-muted underline">&larr; Dashboard</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight">Onboarding</h1>
    <p class="mt-1 text-sm text-muted">Set your starting level and, optionally, a guardian contact with consent.</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="save" class="card mt-6 space-y-5">
        <div>
            <label for="onboarding-level" class="label">Starting level</label>
            <select id="onboarding-level" wire:model="level" class="input">
                @foreach (['L1', 'L2', 'L3', 'L4'] as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach
            </select>
            @error('level') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
        </div>

        <fieldset class="space-y-4">
            <legend class="text-sm font-semibold">Guardian details (optional)</legend>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="guardian-name" class="label">Guardian name</label>
                    <input id="guardian-name" type="text" wire:model="guardianName" class="input" autocomplete="off">
                    @error('guardianName') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="guardian-phone" class="label">Guardian phone</label>
                    <input id="guardian-phone" type="tel" wire:model="guardianPhone" class="input" autocomplete="off">
                    @error('guardianPhone') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="guardian-relation" class="label">Relation</label>
                <input id="guardian-relation" type="text" wire:model="guardianRelation" class="input" placeholder="Mother, father, guardian…">
                @error('guardianRelation') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" wire:model="consent" class="mt-1 h-4 w-4">
                <span>Guardian consents to the student using this learning platform and to progress reports being shared (PDPA 2010).</span>
            </label>
            @error('consent') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
        </fieldset>

        <button type="submit" class="btn btn-primary">Save onboarding</button>
    </form>
</div>
