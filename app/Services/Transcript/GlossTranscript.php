<?php

namespace App\Services\Transcript;

use App\Models\Attempt;
use App\Models\AttemptFrame;
use App\Models\Sign;

/**
 * Builds timestamped gloss transcript lines from an attempt's stored frames.
 * Frames carry prediction.sign_id + prediction.at (seconds since start) when recorded by the player.
 */
class GlossTranscript
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function forAttempt(Attempt $attempt): array
    {
        $frames = $attempt->frames()->orderBy('frame_index')->get();
        $signIds = $frames
            ->map(fn (AttemptFrame $frame) => $frame->prediction['sign_id'] ?? null)
            ->filter()
            ->unique()
            ->values();
        $signs = Sign::withTrashed()->whereIn('id', $signIds)->get()->keyBy('id');

        return $frames->map(function (AttemptFrame $frame) use ($signs) {
            $prediction = is_array($frame->prediction) ? $frame->prediction : [];
            $sign = $signs->get($prediction['sign_id'] ?? null);
            $seconds = isset($prediction['at']) && is_numeric($prediction['at'])
                ? (float) $prediction['at']
                : (float) $frame->frame_index * 2;
            $whole = max(0, (int) floor($seconds));

            return [
                'index' => $frame->frame_index,
                'timestamp' => sprintf('%02d:%02d', intdiv($whole, 60), $whole % 60),
                'gloss' => $sign?->gloss ?? ($prediction['label'] ?? '?'),
                'sign' => $sign?->name,
                'predicted' => $prediction['label'] ?? null,
                'first_predicted' => $prediction['first_predicted'] ?? null,
                'attempts' => (int) ($prediction['attempts'] ?? 1),
                'confidence' => $frame->confidence,
                'correct' => $prediction['correct'] ?? null,
            ];
        })->all();
    }
}
