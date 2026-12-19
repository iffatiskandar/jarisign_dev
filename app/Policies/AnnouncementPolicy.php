<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;

class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teacher, Role::Admin], true);
    }

    public function view(User $user, Announcement $announcement): bool
    {
        if ($user->isAdmin() || $announcement->classRoom?->teacher_id === $user->id) {
            return true;
        }

        return $announcement->classRoom?->members()->where('student_id', $user->id)->exists() ?? false;
    }

    public function create(User $user): bool
    {
        return $user->isVerifiedTeacher() || $user->isAdmin();
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin()
            || ($user->isVerifiedTeacher() && $announcement->classRoom?->teacher_id === $user->id);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
