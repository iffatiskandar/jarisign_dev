<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Announcement;
use Livewire\Component;

class Announcements extends Component
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->role === Role::Student, 403);
    }

    public function render()
    {
        $classIds = auth()->user()->memberships()->where('status', 'active')->pluck('class_id');

        $announcements = Announcement::query()
            ->whereNotNull('published_at')
            ->whereIn('class_id', $classIds)
            ->with('classRoom:id,name')
            ->latest('published_at')
            ->get();

        return view('livewire.student.announcements', [
            'announcements' => $announcements,
        ])->layout('components.layouts.app', ['title' => 'Announcements — JariSign']);
    }
}
