<?php

namespace App\Policies;

use App\Models\Sign;
use App\Models\User;

class SignPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Sign $sign): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Sign $sign): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Sign $sign): bool
    {
        return $user->isAdmin();
    }
}
