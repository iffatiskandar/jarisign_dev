<?php

namespace App\Http\Responses;

use App\Enums\Role;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json('', 201);
        }

        return redirect()->intended(match (auth()->user()?->role) {
            Role::Teacher => '/teach/classes',
            Role::Admin => '/admin/teachers',
            default => '/dashboard',
        });
    }
}
