<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Attempt;
use Livewire\Component;

class Metrics extends Component
{
    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user->role === Role::Student || $user->isAdmin(), 403);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.student.metrics', [
            'stats' => [
                'count' => Attempt::where('user_id', $user->id)->where('status', 'completed')->count(),
                'average' => round((float) Attempt::where('user_id', $user->id)->where('status', 'completed')->avg('score'), 2),
                'best' => Attempt::where('user_id', $user->id)->where('status', 'completed')->max('score'),
                'passed' => Attempt::where('user_id', $user->id)->where('status', 'completed')->where('passed', true)->count(),
            ],
        ])->layout('components.layouts.app', ['title' => 'My metrics — JariSign']);
    }
}
