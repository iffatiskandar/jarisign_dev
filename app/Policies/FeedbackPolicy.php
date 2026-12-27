<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClassMember;
use App\Models\Feedback;
use App\Models\User;

class FeedbackPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teacher, Role::Admin], true);
    }

    public function view(User $user, Feedback $feedback): bool
    {
        return $user->isAdmin()
            || $feedback->author_id === $user->id
            || ($user->role === Role::Teacher && $feedback->module?->created_by === $user->id)
            || $this->concernsTeacherClass($user, $feedback);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Student, Role::Teacher, Role::Parent], true);
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return $user->isAdmin()
            || ($feedback->module?->created_by === $user->id && $feedback->module_id !== null)
            || $this->concernsTeacherClass($user, $feedback);
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        // An author may withdraw feedback only before a teacher has replied,
        // so the reply thread cannot be destroyed after the fact.
        return $user->isAdmin()
            || ($feedback->author_id === $user->id && $feedback->replied_at === null);
    }

    /**
     * Feedback about a student (author or subject) reaches teachers of the classes
     * that student is in — this is how module-less student and parent feedback gets routed.
     */
    private function concernsTeacherClass(User $user, Feedback $feedback): bool
    {
        if ($user->role !== Role::Teacher) {
            return false;
        }

        $studentId = $feedback->student_id
            ?? ($feedback->author?->role === Role::Student ? $feedback->author_id : null);

        if ($studentId === null) {
            return false;
        }

        return ClassMember::where('student_id', $studentId)
            ->whereHas('classRoom', fn ($query) => $query->where('teacher_id', $user->id))
            ->exists();
    }
}
