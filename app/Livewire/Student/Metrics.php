<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\User;
use App\Services\Transcript\GlossTranscript;
use Livewire\Component;

class Metrics extends Component
{
    public int $studentId = 0;

    public bool $isOwn = true;

    public ?string $studentName = null;

    public function mount(?User $student = null): void
    {
        $viewer = auth()->user();

        if ($student === null) {
            abort_unless($viewer->role === Role::Student || $viewer->isAdmin(), 403);
            $this->studentId = $viewer->id;
            $this->studentName = $viewer->name;

            return;
        }

        abort_unless($student->role === Role::Student, 404);
        abort_unless($viewer->canViewStudentMetrics($student), 403);

        $this->studentId = $student->id;
        $this->studentName = $student->name;
        $this->isOwn = $viewer->id === $student->id;
    }

    public function render()
    {
        $attempts = Attempt::query()
            ->where('user_id', $this->studentId)
            ->where('status', 'completed')
            ->with('module')
            ->latest('completed_at')
            ->limit(20)
            ->get();

        $transcript = app(GlossTranscript::class);
        $transcripts = $attempts->mapWithKeys(fn (Attempt $attempt) => [
            $attempt->id => $transcript->forAttempt($attempt),
        ]);

        return view('livewire.student.metrics', [
            'attempts' => $attempts,
            'transcripts' => $transcripts,
            'stats' => [
                'count' => Attempt::where('user_id', $this->studentId)->where('status', 'completed')->count(),
                'average' => round((float) Attempt::where('user_id', $this->studentId)->where('status', 'completed')->avg('score'), 2),
                'best' => Attempt::where('user_id', $this->studentId)->where('status', 'completed')->max('score'),
                'passed' => Attempt::where('user_id', $this->studentId)->where('status', 'completed')->where('passed', true)->count(),
            ],
        ])->layout('components.layouts.app', [
            'title' => ($this->isOwn ? 'My metrics' : $this->studentName.' metrics').' — JariSign',
        ]);
    }
}
