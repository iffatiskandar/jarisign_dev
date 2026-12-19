<?php

namespace App\Livewire\Teach;

use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Invite;
use App\Models\User;
use Illuminate\Support\Str;
use Livewire\Component;

class ClassShow extends Component
{
    public ClassRoom $class;

    public string $memberEmail = '';

    public function mount(ClassRoom $class): void
    {
        $this->authorize('view', $class);
        $this->class = $class;
    }

    public function addMember(): void
    {
        $this->authorize('update', $this->class);

        $email = trim($this->memberEmail);
        $student = User::where('email', $email)->first();

        if (! $student) {
            $this->addError('memberEmail', 'No account uses that email.');

            return;
        }

        ClassMember::firstOrCreate(
            ['class_id' => $this->class->id, 'student_id' => $student->id],
            ['status' => 'active', 'joined_at' => now()],
        );

        $this->memberEmail = '';
        session()->flash('status', 'Member added.');
    }

    public function removeMember(int $memberId): void
    {
        $this->authorize('update', $this->class);

        $this->class->members()->whereKey($memberId)->delete();
        session()->flash('status', 'Member removed.');
    }

    public function createInvite(): void
    {
        $this->authorize('update', $this->class);

        Invite::create([
            'class_id' => $this->class->id,
            'code' => strtoupper(Str::random(8)),
            'created_by' => auth()->id(),
            'expires_at' => now()->addDays(7),
        ]);

        session()->flash('status', 'Invite code created.');
    }

    public function revokeInvite(int $inviteId): void
    {
        $this->authorize('update', $this->class);

        $this->class->invites()->whereKey($inviteId)->delete();
        session()->flash('status', 'Invite revoked.');
    }

    public function render()
    {
        return view('livewire.teach.class-show', [
            'members' => $this->class->members()->with('student')->latest('joined_at')->get(),
            'invites' => $this->class->invites()->orderByDesc('id')->get(),
        ])->layout('components.layouts.app', ['title' => $this->class->name.' — BIM Constellation']);
    }
}
