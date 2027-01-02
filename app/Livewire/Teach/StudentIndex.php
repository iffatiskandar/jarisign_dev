<?php

namespace App\Livewire\Teach;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;
use Livewire\WithPagination;

class StudentIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $editingId = null;

    public string $editName = '';

    public string $editEmail = '';

    public string $editPhone = '';

    public string $editPassword = '';

    public string $editPassword_confirmation = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->isAdmin() || $user->isVerifiedTeacher()), 403);
    }

    public function edit(int $id): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $student = User::where('role', Role::Student)->findOrFail($id);
        $this->editingId = $student->id;
        $this->editName = $student->name;
        $this->editEmail = $student->email;
        $this->editPhone = (string) $student->phone;
        $this->reset('editPassword', 'editPassword_confirmation');
    }

    public function cancelEdit(): void
    {
        $this->reset('editingId', 'editName', 'editEmail', 'editPhone', 'editPassword', 'editPassword_confirmation');
    }

    public function saveEdit(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);

        $student = User::where('role', Role::Student)->findOrFail($this->editingId);

        $data = $this->validate([
            'editName' => ['required', 'string', 'max:255'],
            'editEmail' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($student->id)],
            'editPhone' => ['nullable', 'string', 'max:32'],
            'editPassword' => ['nullable', 'string', Password::default(), 'confirmed'],
        ]);

        $student->update([
            'name' => $data['editName'],
            'email' => $data['editEmail'],
            'phone' => $data['editPhone'] ?: null,
            ...(filled($data['editPassword'] ?? null) ? ['password' => $data['editPassword']] : []),
        ]);

        $this->cancelEdit();
        session()->flash('status', 'Student profile saved.');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $students = User::query()
            ->where('role', Role::Student)
            ->when($term !== '', function ($query) use ($term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->with(['memberships.classRoom:id,name,code'])
            ->withCount(['attempts as completed_attempts_count' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['attempts as average_score' => fn ($q) => $q->where('status', 'completed')], 'score')
            ->withMax(['attempts as last_attempt_at' => fn ($q) => $q->where('status', 'completed')], 'completed_at')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.teach.student-index', [
            'students' => $students,
            'term' => $term,
        ])->layout('components.layouts.app', ['title' => 'Students — JariSign']);
    }
}
