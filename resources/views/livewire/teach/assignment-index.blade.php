<div class="mx-auto w-full max-w-6xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Assignments</h1>
    <p class="mt-1 text-sm text-muted">Assign a module to a class with a deadline, threshold and required model version.</p>

    @if (session('status'))
        <p class="mt-4 rounded border border-line bg-surface-2 px-3 py-2 text-sm" role="status">{{ session('status') }}</p>
    @endif

    @can('create', App\Models\ModuleAssignment::class)
        <form wire:submit="save" class="card mt-6 space-y-4">
            <h2 class="text-lg font-semibold">New assignment</h2>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="assign-module" class="label">Module</label>
                    <select id="assign-module" wire:model="moduleId" class="input">
                        <option value="">Choose a module…</option>
                        @foreach ($modules as $module)
                            <option value="{{ $module->id }}">{{ $module->level }} · {{ $module->title }}</option>
                        @endforeach
                    </select>
                    @error('moduleId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="assign-class" class="label">Class</label>
                    <select id="assign-class" wire:model="classId" class="input">
                        <option value="">Choose a class…</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}">{{ $class->name }}</option>
                        @endforeach
                    </select>
                    @error('classId') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="assign-due" class="label">Due date</label>
                    <input id="assign-due" type="date" wire:model="dueAt" class="input">
                    @error('dueAt') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="assign-threshold" class="label">Unlock threshold (%)</label>
                    <input id="assign-threshold" type="number" min="1" max="100" wire:model="unlockThreshold" class="input">
                    @error('unlockThreshold') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="assign-model" class="label">Required model version</label>
                    <select id="assign-model" wire:model="requiredModelVersion" class="input">
                        <option value="">Any</option>
                        @foreach ($models as $model)
                            <option value="{{ $model }}">{{ $model }}</option>
                        @endforeach
                    </select>
                    @error('requiredModelVersion') <p class="mt-1 text-sm text-accent">{{ $message }}</p> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary">Assign module</button>
        </form>
    @endcan

    <div class="card mt-6 overflow-x-auto">
        @if ($assignments->isEmpty())
            <p class="text-sm text-muted">No assignments yet.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Module</th>
                        <th scope="col">Class</th>
                        <th scope="col">Due</th>
                        <th scope="col">Threshold</th>
                        <th scope="col">Model</th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($assignments as $assignment)
                        <tr wire:key="assignment-{{ $assignment->id }}">
                            <td>{{ $assignment->module?->title ?? '—' }}</td>
                            <td>{{ $assignment->classRoom?->name ?? '—' }}</td>
                            <td>{{ $assignment->due_at?->toDateString() ?? '—' }}</td>
                            <td>{{ $assignment->unlock_threshold }}%</td>
                            <td class="font-mono text-xs">{{ $assignment->required_model_version ?? 'any' }}</td>
                            <td>
                                @can('delete', $assignment)
                                    <button type="button" wire:click="delete({{ $assignment->id }})" wire:confirm="Remove this assignment?" class="text-sm underline">Delete</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
