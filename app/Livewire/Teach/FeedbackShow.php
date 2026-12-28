<?php

namespace App\Livewire\Teach;

use App\Models\Feedback;
use Livewire\Component;

class FeedbackShow extends Component
{
    public Feedback $feedback;

    public function mount(Feedback $feedback): void
    {
        $this->authorize('view', $feedback);
        $feedback->load(['author:id,name', 'module:id,title']);

        $this->feedback = $feedback;
    }

    public function render()
    {
        return view('livewire.teach.feedback-show')
            ->layout('components.layouts.app', ['title' => 'Feedback — JariSign']);
    }
}
