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
        return $user->isAdmin() || $feedback->author_id === $user->id;
    }

    /** Parent feedback from Telegram only reaches teachers of the child it is about. */
    private function concernsTeacherClass(User $user, Feedback $feedback): bool
    {
        if ($user->role !== Role::Teacher || $feedback->author?->role !== Role::Parent || $feedback->student_id === null) {
            return false;
        }

        return ClassMember::where('student_id', $feedback->student_id)
            ->whereHas('classRoom', fn ($query) => $query->where('teacher_id', $user->id))
            ->exists();
    }
}
