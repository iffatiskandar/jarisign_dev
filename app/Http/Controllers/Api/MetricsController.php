<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attempt;
use App\Models\SrsCard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MetricsController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $attempts = Attempt::where('user_id', $user->id)->where('status', 'completed');

        return response()->json([
            'attempts_count' => (clone $attempts)->count(),
            'average_score' => round((float) (clone $attempts)->avg('score'), 2),
            'best_score' => (clone $attempts)->max('score'),
            'passed_count' => (clone $attempts)->where('passed', true)->count(),
            'latest_attempt' => (clone $attempts)->latest('completed_at')->first(),
            'srs_cards_count' => SrsCard::where('user_id', $user->id)->count(),
            'srs_due_count' => SrsCard::where('user_id', $user->id)->where('due_at', '<=', now())->count(),
        ]);
    }
}
