<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Feedback;
use App\Models\Module;
use App\Models\ModuleAssignment;
use Livewire\Component;

class Dashboard extends Component
{
    public string $moduleId = '';

    public string $subject = '';

    public string $body = '';

    public function submitFeedback(): void
    {
        $this->authorize('create', Feedback::class);

        $data = $this->validate([
            'moduleId' => ['nullable', 'integer', 'exists:modules,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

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
        $user = auth()->user();

        $assignments = collect();
        $myFeedback = collect();
        $modules = collect();

        if ($user->role === Role::Student) {
            $classIds = $user->memberships()->where('status', 'active')->pluck('class_id');

            $assignments = ModuleAssignment::query()
                ->where(function ($query) use ($user, $classIds) {
                    $query->where('student_id', $user->id)->orWhereIn('class_id', $classIds);
                })
                ->with(['module', 'classRoom'])
                ->orderBy('due_at')
                ->get()
                ->filter(fn (ModuleAssignment $assignment) => $assignment->module !== null);

            $myFeedback = Feedback::where('author_id', $user->id)->with('module')->latest('id')->get();
            $modules = Module::where('is_published', true)->orderBy('level')->orderBy('position')->get();
        }

        return view('livewire.student.dashboard', [
            'assignments' => $assignments,
            'myFeedback' => $myFeedback,
            'modules' => $modules,
        ])->layout('components.layouts.app', ['title' => 'Dashboard — BIM Constellation']);
    }
}
