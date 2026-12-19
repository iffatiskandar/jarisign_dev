<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttemptRequest;
use App\Models\Attempt;
use App\Services\Attempts\AttemptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttemptController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $attempts = Attempt::where('user_id', $request->user()->id)
            ->with('module:id,title,slug')
            ->latest('id')
            ->get()
            ->map(fn (Attempt $attempt) => $this->present($attempt));

        return response()->json(['data' => $attempts]);
    }

    public function store(StoreAttemptRequest $request, AttemptService $service): JsonResponse
    {
        $result = $service->record($request->user(), $request->validated());

        return response()->json([
            'attempt' => $this->present($result['attempt']),
            'threshold' => $result['threshold'],
            'correct_count' => $result['correct_count'],
            'total' => $result['total'],
            'srs' => $result['srs'],
        ], 201);
    }

    public function show(Request $request, Attempt $attempt): JsonResponse
    {
        abort_unless($attempt->user_id === $request->user()->id || $request->user()->isAdmin(), 403);

        return response()->json(['data' => $this->present($attempt->load(['frames', 'module:id,title,slug']))]);
    }

    private function present(Attempt $attempt): array
    {
        return [
            'id' => $attempt->id,
            'module_id' => $attempt->module_id,
            'module' => $attempt->relationLoaded('module') ? $attempt->module?->only(['id', 'title', 'slug']) : null,
            'assessment_id' => $attempt->assessment_id,
            'score' => $attempt->score,
            'passed' => $attempt->passed,
            'status' => $attempt->status,
            'model_version' => $attempt->model_version,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'completed_at' => $attempt->completed_at?->toIso8601String(),
            'frames' => $attempt->relationLoaded('frames')
                ? $attempt->frames->map(fn ($frame) => [
                    'frame_index' => $frame->frame_index,
                    'prediction' => $frame->prediction,
                    'confidence' => $frame->confidence,
                    'model_version' => $frame->model_version,
                ])->all()
                : null,
        ];
    }
}
