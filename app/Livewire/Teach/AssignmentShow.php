<?php

namespace App\Livewire\Teach;

use App\Models\ModuleAssignment;
use Livewire\Component;

class AssignmentShow extends Component
{
    public ModuleAssignment $assignment;

    public function mount(ModuleAssignment $assignment): void
    {
        $this->authorize('view', $assignment);
        $assignment->load(['module:id,title,slug,level', 'classRoom:id,name', 'assigner:id,name']);

        $this->assignment = $assignment;
    }

    public function render()
    {
        return view('livewire.teach.assignment-show')
            ->layout('components.layouts.app', ['title' => 'Assignment — JariSign']);
    }
}
