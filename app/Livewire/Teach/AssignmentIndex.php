<?php

namespace App\Livewire\Teach;

use App\Models\ClassRoom;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\User;
use App\Notifications\AssignmentAssigned;
use Illuminate\Validation\Rule;
use Livewire\Component;

class AssignmentIndex extends Component
{
    public string $moduleId = '';

    public string $classId = '';

    public string $dueAt = '';

    public int $unlockThreshold = 80;

    public string $requiredModelVersion = '';

    public function mount(): void
    {
        $this->authorize('viewAny', ModuleAssignment::class);
    }

    public function save(): void
    {
        $this->authorize('create', ModuleAssignment::class);

        $data = $this->validate([
            'moduleId' => ['required', 'integer', Rule::exists('modules', 'id')->whereNull('deleted_at')],
            'classId' => ['required', 'integer', Rule::exists('classes', 'id')->whereNull('deleted_at')],
            'dueAt' => ['nullable', 'date'],
            'unlockThreshold' => ['required', 'integer', 'min:1', 'max:100'],
            'requiredModelVersion' => ['nullable', 'string', Rule::exists('model_registry', 'key')],
        ]);

        $class = ClassRoom::findOrFail($data['classId']);
        $this->authorize('update', $class);

        Module::findOrFail($data['moduleId']);

        $assignment = ModuleAssignment::create([
            'module_id' => $data['moduleId'],
            'class_id' => $class->id,
            'assigned_by' => auth()->id(),
            'due_at' => $data['dueAt'] ?: null,
            'unlock_threshold' => $data['unlockThreshold'],
            'required_model_version' => $data['requiredModelVersion'] ?: null,
        ]);

        $class->members()->where('status', 'active')->with('student')->get()
            ->map(fn ($member) => $member->student)
            ->filter()
            ->unique('id')
            ->each(fn (User $student) => $student->notify(new AssignmentAssigned($assignment)));

        $this->reset('moduleId', 'classId', 'dueAt', 'unlockThreshold', 'requiredModelVersion');
        session()->flash('status', 'Module assigned.');
    }

    public function delete(int $id): void
    {
        $assignment = ModuleAssignment::findOrFail($id);
        $this->authorize('delete', $assignment);
        $assignment->delete();

        session()->flash('status', 'Assignment removed.');
    }

    public function render()
    {
        $user = auth()->user();

        $assignments = ModuleAssignment::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where(
                fn ($q) => $q->where('assigned_by', $user->id)
                    ->orWhereHas('classRoom', fn ($c) => $c->where('teacher_id', $user->id))
            ))
            ->with(['module', 'classRoom'])
            ->latest('id')
            ->get();

        $classes = ClassRoom::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where('teacher_id', $user->id))
            ->orderBy('name')
            ->get();

        $modules = Module::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where(
                fn ($q) => $q->where('created_by', $user->id)->orWhere('is_published', true)
            ))
            ->orderBy('position')
            ->orderBy('title')
            ->get();

        $models = ModelRegistry::orderBy('key')->pluck('key');

        return view('livewire.teach.assignment-index', [
            'assignments' => $assignments,
            'classes' => $classes,
            'modules' => $modules,
            'models' => $models,
        ])->layout('components.layouts.app', ['title' => 'Assignments — JariSign']);
    }
}
