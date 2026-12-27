<?php

namespace App\Services\Attempts;

use App\Models\Assessment;
use App\Models\Attempt;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\SrsCard;
use App\Models\User;
use App\Services\Srs\SrsScheduler;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttemptService
{
    public function __construct(private SrsScheduler $srs) {}

    /**
     * Server-authoritative scoring: the expected class comes from the sign, never from the client.
     *
     * @param  array<string, mixed>  $data  validated StoreAttemptRequest payload
     * @return array{attempt: Attempt, srs: array<string, mixed>}
     */
    public function record(User $user, array $data): array
    {
        $module = Module::findOrFail($data['module_id']);
        abort_unless($user->can('view', $module), 403);

        $responses = collect($data['responses']);

        $duplicates = $responses->pluck('sign_id')->duplicates();
        if ($duplicates->isNotEmpty()) {
            throw ValidationException::withMessages([
                'responses' => 'Each module sign may only be answered once.',
            ]);
        }

        $responsesSignIds = $responses->pluck('sign_id')->unique()->values();

        $moduleSignIds = $module->items()->pluck('sign_id')->all();
        $outside = $responsesSignIds->diff($moduleSignIds);
        if ($outside->isNotEmpty()) {
            throw ValidationException::withMessages([
                'responses' => 'Every response sign must belong to the module.',
            ]);
        }

        $missing = collect($moduleSignIds)->diff($responsesSignIds);
        if ($missing->isNotEmpty()) {
            throw ValidationException::withMessages([
                'responses' => 'Every sign in the module must be answered exactly once.',
            ]);
        }

        $signs = Sign::whereIn('id', $responsesSignIds)->get()->keyBy('id');
        $threshold = $this->threshold($module, $user, $data['assessment_id'] ?? null);
        $now = now();

        $results = [];
        foreach ($responses as $index => $response) {
            $sign = $signs[$response['sign_id']];
            $expected = (string) ($sign->model_class ?? $sign->code);
            $predicted = trim((string) $response['predicted']);
            $correct = strcasecmp($predicted, $expected) === 0;
            $firstPredicted = isset($response['first_predicted']) ? trim((string) $response['first_predicted']) : null;
            $firstTryCorrect = $firstPredicted !== null
                ? strcasecmp($firstPredicted, $expected) === 0
                : $correct;
            $attempts = max(1, (int) ($response['attempts'] ?? 1));
            $results[] = [
                'index' => $index,
                'sign_id' => $sign->id,
                'predicted' => $predicted,
                'confidence' => isset($response['confidence']) ? (float) $response['confidence'] : null,
                'landmarks' => $response['landmarks'] ?? null,
                'at' => $response['at'] ?? null,
                'correct' => $correct,
                'first_predicted' => $firstPredicted,
                'first_try_correct' => $firstTryCorrect,
                'attempts' => $attempts,
            ];
        }

        $total = count($results);
        $correctCount = count(array_filter($results, fn (array $r) => $r['correct']));
        $firstTryCorrectCount = count(array_filter($results, fn (array $r) => $r['first_try_correct']));
        $reinforcedCount = count(array_filter($results, fn (array $r) => $r['attempts'] > 1));
        $score = round($correctCount / $total * 100, 2);

        $result = DB::transaction(function () use ($user, $module, $data, $threshold, $score, $correctCount, $firstTryCorrectCount, $reinforcedCount, $total, $results, $now) {
            $attempt = Attempt::create([
                'user_id' => $user->id,
                'module_id' => $module->id,
                'assessment_id' => $data['assessment_id'] ?? null,
                'score' => $score,
                'passed' => $score >= $threshold,
                'status' => 'completed',
                'model_version' => $data['model_version'],
                'started_at' => $data['started_at'] ?? $now,
                'completed_at' => $now,
            ]);

            foreach ($results as $r) {
                $attempt->frames()->create([
                    'frame_index' => $r['index'],
                    'landmarks' => $r['landmarks'],
                    'prediction' => [
                        'label' => $r['predicted'],
                        'correct' => $r['correct'],
                        'sign_id' => $r['sign_id'],
                        'at' => $r['at'],
                        'first_predicted' => $r['first_predicted'],
                        'first_try_correct' => $r['first_try_correct'],
                        'attempts' => $r['attempts'],
                    ],
                    'confidence' => $r['confidence'],
                    'model_version' => $data['model_version'],
                    'created_at' => $now,
                ]);
            }

            // One SRS update per sign per attempt: again if missed, hard if it needed reinforcement, else good.
            $grades = [];
            foreach ($results as $r) {
                $previous = $grades[$r['sign_id']] ?? null;
                $grade = ! $r['correct'] ? 'again' : ($r['attempts'] > 1 ? 'hard' : 'good');
                if ($previous === 'again' || $grade === 'again') {
                    $grades[$r['sign_id']] = 'again';
                } elseif ($previous === 'hard' || $grade === 'hard') {
                    $grades[$r['sign_id']] = 'hard';
                } else {
                    $grades[$r['sign_id']] = 'good';
                }
            }
            $srsSummary = [];
            foreach ($grades as $signId => $grade) {
                $card = SrsCard::firstOrCreate(
                    ['user_id' => $user->id, 'sign_id' => $signId],
                    ['stability' => 0, 'difficulty' => 0, 'due_at' => $now],
                );
                $this->srs->review($card, $grade, $now);
                $srsSummary[] = [
                    'sign_id' => $signId,
                    'grade' => $grade,
                    'due_at' => $card->due_at->toIso8601String(),
                ];
            }

            return [
                'attempt' => $attempt->load('frames'),
                'threshold' => $threshold,
                'correct_count' => $correctCount,
                'first_try_correct_count' => $firstTryCorrectCount,
                'reinforced_count' => $reinforcedCount,
                'total' => $total,
                'srs' => $srsSummary,
            ];
        });

        return $result;
    }

    private function threshold(Module $module, User $user, ?int $assessmentId): int
    {
        if ($assessmentId !== null) {
            $assessment = Assessment::where('module_id', $module->id)->find($assessmentId);
            if (! $assessment) {
                throw ValidationException::withMessages([
                    'assessment_id' => 'The assessment does not belong to this module.',
                ]);
            }

            return (int) $assessment->pass_threshold;
        }

        $classIds = $user->memberships()->where('status', 'active')->pluck('class_id');
        $assignment = ModuleAssignment::query()
            ->where('module_id', $module->id)
            ->where(function ($query) use ($user, $classIds) {
                $query->where('student_id', $user->id)->orWhereIn('class_id', $classIds);
            })
            ->orderByRaw('student_id is null')
            ->latest('id')
            ->first();

        return (int) ($assignment?->unlock_threshold ?? $module->unlock_threshold ?? 80);
    }
}
