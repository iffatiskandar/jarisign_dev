<?php

namespace App\Livewire\Teach;

use App\Enums\Role;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class StudentIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, [Role::Teacher, Role::Admin], true), 403);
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
            ->with(['studentProfile:id,user_id,level', 'memberships.classRoom:id,name,code'])
            ->withCount(['attempts as completed_attempts_count' => fn ($q) => $q->where('status', 'completed')])
            ->withAvg(['attempts as average_score' => fn ($q) => $q->where('status', 'completed')], 'score')
            ->withMax(['attempts as last_attempt_at' => fn ($q) => $q->where('status', 'completed')], 'completed_at')
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.teach.student-index', [
            'students' => $students,
            'term' => $term,
        ])->layout('components.layouts.app', ['title' => 'Students — BIM Constellation']);
    }
}
