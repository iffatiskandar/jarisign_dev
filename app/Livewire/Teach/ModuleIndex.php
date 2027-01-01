<?php

namespace App\Livewire\Teach;

use App\Models\Module;
use Livewire\Component;

class ModuleIndex extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Module::class);
    }

    public function delete(int $id): void
    {
        $module = Module::findOrFail($id);
        $this->authorize('delete', $module);
        $module->delete();

        session()->flash('status', 'Module deleted.');
    }

    public function render()
    {
        $user = auth()->user();

        $modules = Module::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->where(
                fn ($q) => $q->where('created_by', $user->id)->orWhere('is_published', true)
            ))
            ->withCount('items')
            ->orderBy('position')
            ->orderBy('id')
            ->get();

        return view('livewire.teach.module-index', ['modules' => $modules])
            ->layout('components.layouts.app', ['title' => 'Modules — JariSign']);
    }
}
