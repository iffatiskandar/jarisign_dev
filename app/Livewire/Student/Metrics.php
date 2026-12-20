<?php

namespace App\Livewire\Student;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\SrsCard;
use App\Services\Transcript\GlossTranscript;
use Livewire\Component;

class Metrics extends Component
{
    public function mount(): void
    {
        $user = auth()->user();
        abort_unless($user->role === Role::Student || $user->isAdmin(), 403);
    }

    public function render()
    {
        $user = auth()->user();

        $attempts = Attempt::query()
            ->where('user_id', $user->id)
            ->where('status', 'completed')
            ->with('module')
            ->latest('completed_at')
            ->limit(20)
            ->get();

        $transcript = app(GlossTranscript::class);
        $transcripts = $attempts->mapWithKeys(fn (Attempt $attempt) => [
            $attempt->id => $transcript->forAttempt($attempt),
        ]);

        $dueCards = SrsCard::query()
            ->where('user_id', $user->id)
            ->where('due_at', '<=', now())
            ->with('sign:id,code,name,gloss')
            ->orderBy('due_at')
            ->limit(15)
            ->get();

        return view('livewire.student.metrics', [
            'attempts' => $attempts,
            'transcripts' => $transcripts,
            'stats' => [
                'count' => Attempt::where('user_id', $user->id)->where('status', 'completed')->count(),
                'average' => round((float) Attempt::where('user_id', $user->id)->where('status', 'completed')->avg('score'), 2),
                'best' => Attempt::where('user_id', $user->id)->where('status', 'completed')->max('score'),
                'passed' => Attempt::where('user_id', $user->id)->where('status', 'completed')->where('passed', true)->count(),
                'srs_cards' => SrsCard::where('user_id', $user->id)->count(),
                'srs_due' => SrsCard::where('user_id', $user->id)->where('due_at', '<=', now())->count(),
            ],
            'dueCards' => $dueCards,
        ])->layout('components.layouts.app', ['title' => 'My metrics — BIM Constellation']);
    }
}
