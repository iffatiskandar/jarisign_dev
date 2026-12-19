<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\ClassRoom;
use App\Models\User;

class ClassRoomPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teacher, Role::Admin], true);
    }

    public function view(User $user, ClassRoom $class): bool
    {
        if ($user->isAdmin() || $class->teacher_id === $user->id) {
            return true;
        }

        return $user->role === Role::Student
            && $class->members()->where('student_id', $user->id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isVerifiedTeacher() || $user->isAdmin();
    }

    public function update(User $user, ClassRoom $class): bool
    {
        return $user->isAdmin()
            || ($user->isVerifiedTeacher() && $class->teacher_id === $user->id);
    }

    public function delete(User $user, ClassRoom $class): bool
    {
        return $this->update($user, $class);
    }
}
