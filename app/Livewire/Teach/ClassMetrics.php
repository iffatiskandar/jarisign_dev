<?php

namespace App\Livewire\Teach;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\ClassRoom;
use App\Models\ModuleAssignment;
use App\Models\User;
use App\Services\Transcript\GlossTranscript;
use Livewire\Component;

class ClassMetrics extends Component
{
    public ClassRoom $class;

    public function mount(ClassRoom $class): void
    {
        $this->authorize('view', $class);

        $user = auth()->user();
        abort_unless($user->isAdmin() || ($user->role === Role::Teacher && $class->teacher_id === $user->id), 403);

        $this->class = $class;
    }

    public function render()
    {
        $memberIds = $this->class->members()->pluck('student_id');
        $members = User::whereIn('id', $memberIds)->orderBy('name')->get();

        $completed = Attempt::query()
            ->whereIn('user_id', $memberIds)
            ->where('status', 'completed');

        $attempts = (clone $completed)
            ->with(['module:id,title', 'user:id,name'])
            ->latest('completed_at')
            ->get();

        $studentRows = $members->map(function (User $member) use ($attempts) {
            $own = $attempts->where('user_id', $member->id);

            return [
                'student' => $member,
                'attempts' => $own->count(),
                'average' => $own->isEmpty() ? null : round((float) $own->avg('score'), 2),
                'best' => $own->isEmpty() ? null : (float) $own->max('score'),
                'passed' => $own->where('passed', true)->count(),
                'last' => $own->max('completed_at'),
            ];
        });

        $assignments = ModuleAssignment::where('class_id', $this->class->id)->with('module:id,title')->get();
        $moduleIds = $assignments->pluck('module_id')->unique();
        $moduleRows = $assignments->groupBy('module_id')->map(function ($rows) use ($attempts) {
            $moduleAttempts = $attempts->where('module_id', $rows->first()->module_id);
            $bestByStudent = $moduleAttempts->groupBy('user_id')->map(fn ($own) => (float) $own->max('score'));

            $threshold = (int) ($rows->max('unlock_threshold') ?? 80);

            return [
                'module' => $rows->first()->module?->title ?? 'Module',
                'threshold' => $threshold,
                'attempts' => $moduleAttempts->count(),
                'average' => $moduleAttempts->isEmpty() ? null : round((float) $moduleAttempts->avg('score'), 2),
                'passed' => $bestByStudent->filter(fn ($best) => $best >= $threshold)->count(),
                'students' => $bestByStudent->count(),
            ];
        })->values();

        $recent = $attempts->take(15)->values();
        $transcript = app(GlossTranscript::class);
        $transcripts = $recent->mapWithKeys(fn (Attempt $attempt) => [
            $attempt->id => $transcript->forAttempt($attempt),
        ]);

        return view('livewire.teach.class-metrics', [
            'studentRows' => $studentRows,
            'moduleRows' => $moduleRows,
            'moduleIds' => $moduleIds->count(),
            'recent' => $recent,
            'transcripts' => $transcripts,
        ])->layout('components.layouts.app', ['title' => $this->class->name.' metrics — BIM Constellation']);
    }
}
