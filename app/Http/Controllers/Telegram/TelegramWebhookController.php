<?php

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramBot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request, string $secret, TelegramBot $bot): JsonResponse
    {
        $expected = (string) config('services.telegram.webhook_secret');
        abort_if($expected === '' || ! hash_equals($expected, $secret), 404);

        $update = $request->json()->all();
        $updateId = $update['update_id'] ?? null;

        if ($updateId === null) {
            return response()->json(['ok' => true]);
        }

        // Telegram retries webhooks; process each update_id once.
        $dedupeKey = 'telegram:update:'.$updateId;
        if (! Cache::add($dedupeKey, true, 86400)) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        try {
            $bot->handle($update);
        } catch (\Throwable $e) {
            // Release the dedupe key so Telegram's retry is not swallowed as a duplicate.
            Cache::forget($dedupeKey);
            throw $e;
        }

        return response()->json(['ok' => true]);
    }
}
