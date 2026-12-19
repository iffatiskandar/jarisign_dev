<?php

namespace App\Services\Srs;

use App\Models\SrsCard;
use App\Models\SrsReview;
use Carbon\CarbonInterface;

/**
 * FSRS-lite: four grades (again/hard/good/easy) updating stability, difficulty and due date.
 * Constants are a compact approximation of the FSRS-4 schedule, not a full parameter fit.
 */
class SrsScheduler
{
    public const GRADES = ['again', 'hard', 'good', 'easy'];

    public function review(SrsCard $card, string $grade, ?CarbonInterface $at = null): SrsReview
    {
        if (! in_array($grade, self::GRADES, true)) {
            throw new \InvalidArgumentException("Unknown SRS grade [{$grade}].");
        }

        $now = $at ?? now();
        $isNew = $card->last_reviewed_at === null;

        if ($isNew) {
            [$stability, $difficulty] = match ($grade) {
                'again' => [0.4, 6.5],
                'hard' => [1.2, 5.5],
                'good' => [2.5, 4.5],
                'easy' => [4.5, 3.0],
            };
        } else {
            $stability = max(0.2, (float) $card->stability * match ($grade) {
                'again' => 0.2,
                'hard' => 1.2,
                'good' => 2.3,
                'easy' => 3.0,
            });
            $difficulty = min(10.0, max(1.0, (float) $card->difficulty + match ($grade) {
                'again' => 1.0,
                'hard' => 0.3,
                'good' => 0.0,
                'easy' => -0.3,
            }));
        }

        $intervalDays = $grade === 'again'
            ? 0.0
            : round($stability * ($grade === 'easy' ? 1.3 : 1.0), 2);
        $dueAt = $grade === 'again'
            ? $now->copy()->addMinutes(10)
            : $now->copy()->addDays(max(1, (int) ceil($intervalDays)));

        $card->fill([
            'stability' => round($stability, 4),
            'difficulty' => round($difficulty, 4),
            'reps' => $card->reps + 1,
            'lapses' => $card->lapses + ($grade === 'again' ? 1 : 0),
            'due_at' => $dueAt,
            'last_grade' => $grade,
            'last_reviewed_at' => $now,
        ])->save();

        return $card->reviews()->create([
            'grade' => $grade,
            'interval_days' => $intervalDays,
            'stability' => $card->stability,
            'difficulty' => $card->difficulty,
            'reviewed_at' => $now,
            'created_at' => $now,
        ]);
    }
}
