<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ModuleAssignment;
use App\Models\User;

class ModuleAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teacher, Role::Admin], true);
    }

    public function view(User $user, ModuleAssignment $assignment): bool
    {
        if ($user->isAdmin() || $assignment->assigned_by === $user->id) {
            return true;
        }

        if ($assignment->classRoom && $assignment->classRoom->teacher_id === $user->id) {
            return true;
        }

        if ($assignment->student_id !== null) {
            return $assignment->student_id === $user->id;
        }

        return $assignment->class_id !== null
            && $assignment->classRoom?->members()->where('student_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isVerifiedTeacher() || $user->isAdmin();
    }

    public function update(User $user, ModuleAssignment $assignment): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isVerifiedTeacher()
            && ($assignment->assigned_by === $user->id || $assignment->classRoom?->teacher_id === $user->id);
    }

    public function delete(User $user, ModuleAssignment $assignment): bool
    {
        return $this->update($user, $assignment);
    }
}
