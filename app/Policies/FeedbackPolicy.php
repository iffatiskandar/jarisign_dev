<?php

namespace App\Policies;

use App\Enums\Role;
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
            || ($user->role === Role::Teacher && $feedback->module?->created_by === $user->id);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, [Role::Student, Role::Teacher, Role::Parent], true);
    }

    public function update(User $user, Feedback $feedback): bool
    {
        return $user->isAdmin() || ($feedback->module?->created_by === $user->id);
    }

    public function delete(User $user, Feedback $feedback): bool
    {
        return $user->isAdmin() || $feedback->author_id === $user->id;
    }
}
