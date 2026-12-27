<?php

namespace App\Livewire\Teach;

use App\Models\ClassRoom;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ClassIndex extends Component
{
    public ?int $editingId = null;

    public string $name = '';

    public string $level = 'L1';

    public string $description = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ClassRoom::class);
    }

    public function edit(int $id): void
    {
        $class = ClassRoom::findOrFail($id);
        $this->authorize('update', $class);

        $this->editingId = $class->id;
        $this->name = $class->name;
        $this->level = $class->level;
        $this->description = (string) $class->description;
    }

    public function cancel(): void
    {
        $this->reset('editingId', 'name', 'level', 'description');
    }

    public function save(): void
    {
        $class = $this->editingId ? ClassRoom::findOrFail($this->editingId) : null;
        $this->authorize($class ? 'update' : 'create', $class ?? ClassRoom::class);

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['L1', 'L2', 'L3', 'L4'])],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($class) {
            $class->update($data);
        } else {
            auth()->user()->taughtClasses()->create($data + ['code' => ClassRoom::newCode()]);
        }

        $this->cancel();
        session()->flash('status', 'Class saved.');
    }

    public function delete(int $id): void
    {
        $class = ClassRoom::findOrFail($id);
        $this->authorize('delete', $class);
        $class->delete();

        session()->flash('status', 'Class deleted.');
    }

    /** Replace the permanent join code so a leaked code stops admitting students. */
    public function rotateCode(int $id): void
    {
        $class = ClassRoom::findOrFail($id);
        $this->authorize('update', $class);

        $class->update(['code' => ClassRoom::newCode()]);

        session()->flash('status', 'Join code rotated.');
    }

    public function render()
    {
        $user = auth()->user();

        $classes = ClassRoom::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('teacher_id', $user->id))
            ->withCount('members')
            ->orderBy('name')
            ->get();

        return view('livewire.teach.class-index', ['classes' => $classes])
            ->layout('components.layouts.app', ['title' => 'Classes — JariSign']);
    }
}
