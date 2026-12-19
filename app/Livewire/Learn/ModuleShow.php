<?php

namespace App\Livewire\Learn;

use App\Models\Module;
use Livewire\Component;

class ModuleShow extends Component
{
    public Module $module;

    public function mount(Module $module): void
    {
        $this->authorize('view', $module);
        $this->module = $module;
    }

    public function render()
    {
        return view('livewire.learn.module-show', [
            'items' => $this->module->items()->with('sign')->get(),
        ])->layout('components.layouts.app', ['title' => $this->module->title.' — BIM Constellation']);
    }
}
