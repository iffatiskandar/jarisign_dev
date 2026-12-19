<?php

namespace App\Services\Telegram;

use App\Models\Feedback;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramClient
{
    public function configured(): bool
    {
        return filled(config('services.telegram.bot_token'));
    }

    public function sendMessage(string|int $chatId, string $text, ?array $replyMarkup = null): bool
    {
        $token = config('services.telegram.bot_token');
        if (blank($token)) {
            Log::warning('Telegram bot token is not configured; message skipped.');

            return false;
        }

        $payload = ['chat_id' => $chatId, 'text' => $text];
        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        try {
            $response = Http::asJson()
                ->timeout(10)
                ->post(rtrim((string) config('services.telegram.api_base'), '/')."/bot{$token}/sendMessage", $payload);
        } catch (\Throwable $e) {
            Log::warning('Telegram send failed: '.$e->getMessage());

            return false;
        }

        if ($response->failed()) {
            Log::warning('Telegram send failed: '.$response->status());
        }

        return $response->successful();
    }

    public function sendFeedbackReply(Feedback $feedback): bool
    {
        if (! $this->configured()) {
            return false;
        }

        $account = $feedback->author?->telegramAccount;
        if (! $account || $account->verified_at === null) {
            return false;
        }

        $subject = $feedback->subject ?: 'your feedback';
        $text = "Teacher replied about {$subject}:\n\n{$feedback->reply}";

        return $this->sendMessage($account->chat_id, $text, self::removeKeyboard());
    }

    public static function contactKeyboard(): array
    {
        return [
            'keyboard' => [[['text' => 'Share phone number', 'request_contact' => true]]],
            'resize_keyboard' => true,
            'one_time_keyboard' => true,
        ];
    }

    public static function removeKeyboard(): array
    {
        return ['remove_keyboard' => true];
    }
}
