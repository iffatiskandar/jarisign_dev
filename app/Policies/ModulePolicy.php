<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Module;
use App\Models\User;

class ModulePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::Teacher, Role::Admin], true);
    }

    public function view(User $user, Module $module): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        // Drafts are private to their author; teachers see other teachers' published modules.
        if ($user->role === Role::Teacher) {
            return $module->is_published || $module->created_by === $user->id;
        }

        return $module->is_published && $module->isUnlockedFor($user);
    }

    public function create(User $user): bool
    {
        return $user->isVerifiedTeacher() || $user->isAdmin();
    }

    public function update(User $user, Module $module): bool
    {
        return $user->isAdmin()
            || ($user->isVerifiedTeacher() && $module->created_by === $user->id);
    }

    public function delete(User $user, Module $module): bool
    {
        return $this->update($user, $module);
    }
}
