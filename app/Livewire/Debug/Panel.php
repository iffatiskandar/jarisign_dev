<?php

namespace App\Livewire\Debug;

use App\Enums\Role;
use App\Models\ModelRegistry;
use Livewire\Component;

class Panel extends Component
{
    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ($user->isAdmin() || $user->role === Role::Teacher), 403);
    }

    public function render()
    {
        return view('livewire.debug.panel', [
            'models' => ModelRegistry::orderByDesc('is_default')->orderBy('key')->get()
                ->map(fn (ModelRegistry $model) => ['key' => $model->key, 'is_default' => $model->is_default])
                ->all(),
        ])->layout('components.layouts.app', ['title' => 'Debug panel — BIM Constellation']);
    }
}
