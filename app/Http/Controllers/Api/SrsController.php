<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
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
        // Students only; staff schedule reviews through real attempts, not the API.
        abort_unless($request->user()->role === Role::Student || $request->user()->isAdmin(), 403);

        $data = $request->validate([
            'sign_id' => ['required', 'integer', 'exists:signs,id'],
            'grade' => ['required', 'string', Rule::in(SrsScheduler::GRADES)],
        ]);

        // Direct self-review may only re-grade cards created by real attempts,
        // and cannot push an interval beyond the longest due card already scheduled.
        $card = SrsCard::where('user_id', $request->user()->id)
            ->where('sign_id', $data['sign_id'])
            ->first();
        if (! $card) {
            return response()->json(['message' => 'No SRS card exists for that sign. Review it in a module first.'], 404);
        }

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
