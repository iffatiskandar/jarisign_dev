<?php

namespace App\Livewire\Teach;

use App\Models\Module;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ModuleIndex extends Component
{
    public string $title = '';

    public string $level = 'L1';

    public string $description = '';

    public int $unlock_threshold = 80;

    public bool $is_published = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Module::class);
    }

    public function save(): void
    {
        $this->authorize('create', Module::class);

        $data = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['L1', 'L2', 'L3', 'L4'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'unlock_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'is_published' => ['boolean'],
        ]);

        Module::create($data + [
            'slug' => Module::newSlug($data['title']),
            'position' => (int) Module::max('position') + 1,
            'created_by' => auth()->id(),
        ]);

        $this->reset('title', 'level', 'description', 'unlock_threshold', 'is_published');
        session()->flash('status', 'Module created.');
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
            ->orderBy('level')
            ->orderBy('position')
            ->get();

        return view('livewire.teach.module-index', ['modules' => $modules])
            ->layout('components.layouts.app', ['title' => 'Modules — BIM Constellation']);
    }
}
