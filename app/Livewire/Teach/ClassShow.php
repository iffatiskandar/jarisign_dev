<?php

namespace App\Livewire\Teach;

use App\Enums\Role;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\GuardianLinkCode;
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
        $user = auth()->user();
        // Same manager guard as ClassMetrics: the view policy admits member students,
        // but this page renders emails, invite codes, and parent link codes.
        abort_unless($user !== null && ($user->isAdmin() || ($user->role === Role::Teacher && $class->teacher_id === $user->id)), 403);
        $this->class = $class;
    }

    public function addMember(): void
    {
        $this->authorize('update', $this->class);

        $email = trim($this->memberEmail);
        $student = User::where('email', $email)->where('role', Role::Student)->first();

        if (! $student) {
            $this->addError('memberEmail', 'No student account uses that email.');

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

        $this->class->members()->findOrFail($memberId)->delete();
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

    public function generateLinkCode(int $memberId): void
    {
        $this->authorize('update', $this->class);

        $member = $this->class->members()->findOrFail($memberId);
        GuardianLinkCode::create([
            'student_id' => $member->student_id,
            'code' => GuardianLinkCode::newCode(),
            'created_by' => auth()->id(),
            'expires_at' => now()->addDays(7),
        ]);

        session()->flash('status', 'Parent link code generated.');
    }

    public function render()
    {
        $members = $this->class->members()->with('student')->latest('joined_at')->get();

        $linkCodes = GuardianLinkCode::whereIn('student_id', $members->pluck('student_id'))
            ->whereNull('used_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('id')
            ->get()
            ->groupBy('student_id');

        return view('livewire.teach.class-show', [
            'members' => $members,
            'invites' => $this->class->invites()->orderByDesc('id')->get(),
            'linkCodes' => $linkCodes,
        ])->layout('components.layouts.app', ['title' => $this->class->name.' — JariSign']);
    }
}
