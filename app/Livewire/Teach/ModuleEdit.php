<?php

namespace App\Livewire\Teach;

use App\Models\Module;
use App\Models\Sign;
use Illuminate\Validation\Rule;
use Livewire\Component;

class ModuleEdit extends Component
{
    public Module $module;

    public string $title = '';

    public string $level = 'L1';

    public string $description = '';

    public int $unlock_threshold = 80;

    public bool $is_published = false;

    public string $signId = '';

    public function mount(Module $module): void
    {
        $this->authorize('update', $module);

        $this->module = $module;
        $this->title = $module->title;
        $this->level = $module->level;
        $this->description = (string) $module->description;
        $this->unlock_threshold = $module->unlock_threshold;
        $this->is_published = $module->is_published;
    }

    public function save(): void
    {
        $this->authorize('update', $this->module);

        $data = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(['L1', 'L2', 'L3', 'L4'])],
            'description' => ['nullable', 'string', 'max:2000'],
            'unlock_threshold' => ['required', 'integer', 'min:1', 'max:100'],
            'is_published' => ['boolean'],
        ]);

        $this->module->update($data);
        session()->flash('status', 'Module saved.');
    }

    public function addSign(): void
    {
        $this->authorize('update', $this->module);

        $data = $this->validate([
            'signId' => ['required', 'integer', Rule::exists('signs', 'id')->whereNull('deleted_at')],
        ]);

        if ($this->module->items()->where('sign_id', $data['signId'])->exists()) {
            $this->addError('signId', 'That sign is already in this module.');

            return;
        }

        $this->module->items()->create([
            'sign_id' => $data['signId'],
            'position' => (int) $this->module->items()->max('position') + 1,
        ]);

        $this->reset('signId');
        session()->flash('status', 'Sign added.');
    }

    public function removeItem(int $itemId): void
    {
        $this->authorize('update', $this->module);

        $this->module->items()->whereKey($itemId)->delete();
        session()->flash('status', 'Sign removed.');
    }

    public function render()
    {
        $items = $this->module->items()->with('sign')->get();
        $available = Sign::query()
            ->where('is_active', true)
            ->whereNotIn('id', $items->pluck('sign_id'))
            ->orderBy('category')
            ->orderByRaw('LENGTH(code), code')
            ->get();

        return view('livewire.teach.module-edit', [
            'items' => $items,
            'available' => $available,
        ])->layout('components.layouts.app', ['title' => 'Edit '.$this->module->title.' — BIM Constellation']);
    }
}
