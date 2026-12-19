<?php

namespace App\Livewire\Teach;

use App\Models\Feedback;
use Livewire\Component;

class FeedbackIndex extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Feedback::class);
    }

    public function resolve(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);
        $feedback->update(['status' => 'resolved']);

        session()->flash('status', 'Feedback marked resolved.');
    }

    public function reopen(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('update', $feedback);
        $feedback->update(['status' => 'open']);

        session()->flash('status', 'Feedback reopened.');
    }

    public function delete(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('delete', $feedback);
        $feedback->delete();

        session()->flash('status', 'Feedback deleted.');
    }

    public function render()
    {
        $user = auth()->user();

        $feedback = Feedback::query()
            ->when(! $user->isAdmin(), fn ($query) => $query->whereHas('module', fn ($m) => $m->where('created_by', $user->id)))
            ->with(['author', 'module'])
            ->latest('id')
            ->get();

        return view('livewire.teach.feedback-index', ['feedback' => $feedback])
            ->layout('components.layouts.app', ['title' => 'Feedback — BIM Constellation']);
    }
}
