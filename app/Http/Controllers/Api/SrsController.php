<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SrsCard;
use App\Services\Srs\SrsScheduler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SrsController extends Controller
{
    public function review(Request $request, SrsScheduler $scheduler): JsonResponse
    {
        $data = $request->validate([
            'sign_id' => ['required', 'integer', 'exists:signs,id'],
            'grade' => ['required', 'string', Rule::in(SrsScheduler::GRADES)],
        ]);

        $card = SrsCard::firstOrCreate(
            ['user_id' => $request->user()->id, 'sign_id' => $data['sign_id']],
            ['stability' => 0, 'difficulty' => 0, 'due_at' => now()],
        );

        $review = $scheduler->review($card, $data['grade']);

        return response()->json([
            'card' => $card->fresh(),
            'review' => $review,
        ]);
    }

    public function due(Request $request): JsonResponse
    {
        $cards = SrsCard::where('user_id', $request->user()->id)
            ->where('due_at', '<=', now())
            ->with('sign:id,code,name,category')
            ->orderBy('due_at')
            ->get();

        return response()->json(['data' => $cards]);
    }
}
