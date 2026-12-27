<?php

namespace App\Http\Responses;

use App\Enums\Role;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        return redirect()->intended(match (auth()->user()?->role) {
            Role::Teacher => '/teach/classes',
            Role::Admin => '/admin/teachers',
            default => '/dashboard',
        });
    }
}
