<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Invite;
use Livewire\Component;

class JoinClassButton extends Component
{
    public bool $open = false;

    public string $joinCode = '';

    public function toggle(): void
    {
        $this->open = ! $this->open;
        $this->resetErrorBag('joinCode');
    }

    public function joinClass(): void
    {
        $user = auth()->user();
        abort_unless($user?->role === Role::Student, 403);

        $code = strtoupper(trim($this->joinCode));
        if ($code === '') {
            $this->addError('joinCode', 'Enter a class or invite code.');

            return;
        }

        $invite = Invite::where('code', $code)
            ->whereNull('used_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with('classRoom')
            ->first();
        $class = $invite?->classRoom ?? ClassRoom::where('code', $code)->first();

        if (! $class) {
            $this->addError('joinCode', 'No class matches that code.');

            return;
        }

        ClassMember::firstOrCreate(
            ['class_id' => $class->id, 'student_id' => $user->id],
            ['status' => 'active', 'joined_at' => now()],
        );
        $invite?->update(['used_at' => now()]);

        $this->reset('joinCode', 'open');
        session()->flash('status', 'Joined '.$class->name.'.');

        $this->redirectRoute('dashboard');
    }

    public function render()
    {
        return view('livewire.student.join-class-button');
    }
}
