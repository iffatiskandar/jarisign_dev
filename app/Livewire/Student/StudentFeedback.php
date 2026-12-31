<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Feedback;
use App\Models\Module;
use Illuminate\Validation\Rule;
use Livewire\Component;

class StudentFeedback extends Component
{
    public string $moduleId = '';

    public string $subject = '';

    public string $body = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->role === Role::Student, 403);
    }

    public function submitFeedback(): void
    {
        $this->authorize('create', Feedback::class);

        $data = $this->validate([
            'moduleId' => ['nullable', 'integer', Rule::exists('modules', 'id')->where('is_published', true)],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        // Only modules the student can actually view may receive feedback.
        if (! empty($data['moduleId'])) {
            $module = Module::find($data['moduleId']);
            abort_unless($module !== null && auth()->user()->can('view', $module), 403);
        }

        Feedback::create([
            'author_id' => auth()->id(),
            'module_id' => $data['moduleId'] ?: null,
            'subject' => $data['subject'] ?: null,
            'body' => $data['body'],
            'status' => 'open',
        ]);

        $this->reset('moduleId', 'subject', 'body');
        session()->flash('status', 'Feedback submitted.');
    }

    public function deleteFeedback(int $id): void
    {
        $feedback = Feedback::findOrFail($id);
        $this->authorize('delete', $feedback);
        $feedback->delete();

        session()->flash('status', 'Feedback deleted.');
    }

    public function render()
    {
        return view('livewire.student.feedback', [
            'modules' => Module::where('is_published', true)->with('items.sign')->orderBy('level')->orderBy('position')->orderBy('id')->get(),
            'myFeedback' => Feedback::where('author_id', auth()->id())->with('module')->latest('id')->get(),
        ])->layout('components.layouts.app', ['title' => 'Feedback — JariSign']);
    }
}
