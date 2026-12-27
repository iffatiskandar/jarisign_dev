<?php

namespace App\Services\Telegram;

use App\Enums\Role;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\Feedback;
use App\Models\GuardianLink;
use App\Models\GuardianLinkCode;
use App\Models\GuardianProfile;
use App\Models\ModuleAssignment;
use App\Models\SrsCard;
use App\Models\SrsReview;
use App\Models\StudentProfile;
use App\Models\TelegramAccount;
use App\Models\TelegramSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TelegramBot
{
    public function __construct(private TelegramClient $client) {}

    public function handle(array $update): void
    {
        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return;
        }

        $chatId = (string) ($message['chat']['id'] ?? '');
        if ($chatId === '') {
            return;
        }

        $text = trim((string) ($message['text'] ?? ''));
        $fromName = trim((string) ($message['from']['first_name'] ?? 'Parent')) ?: 'Parent';

        $account = TelegramAccount::where('chat_id', $chatId)->whereNotNull('verified_at')->first();
        if ($account) {
            $this->handleLinked($account, $chatId, $text);

            return;
        }

        $this->handleOnboarding($chatId, $message, $text, $fromName);
    }

    private function handleOnboarding(string $chatId, array $message, string $text, string $fromName): void
    {
        $session = $this->liveSession($chatId);
        $contact = $message['contact'] ?? null;

        if (is_array($contact) && filled($contact['phone_number'] ?? null)) {
            // Accept only the sender's own contact card, never a forwarded/shared one.
            $contactUserId = $contact['user_id'] ?? null;
            $fromId = $message['from']['id'] ?? null;
            if ($contactUserId !== null && $fromId !== null && (string) $contactUserId !== (string) $fromId) {
                $this->client->sendMessage($chatId, 'Please share your own contact using the button below.', TelegramClient::contactKeyboard());

                return;
            }

            $phone = $this->normalizePhone((string) $contact['phone_number']);
            TelegramSession::updateOrCreate(
                ['chat_id' => $chatId],
                ['state' => 'awaiting_code', 'payload' => ['phone' => $phone], 'expires_at' => now()->addDay()],
            );
            $this->client->sendMessage(
                $chatId,
                "Phone verified. Now send the parent link code from your child's teacher (e.g. /link ABCD1234).",
                TelegramClient::removeKeyboard(),
            );

            return;
        }

        if ($text === '' || str_starts_with(strtolower($text), '/start')) {
            TelegramSession::updateOrCreate(
                ['chat_id' => $chatId],
                ['state' => 'awaiting_contact', 'payload' => null, 'expires_at' => now()->addDay()],
            );
            $this->client->sendMessage(
                $chatId,
                'Welcome to JariSign. Share your phone number to verify and link to your child.',
                TelegramClient::contactKeyboard(),
            );

            return;
        }

        $phone = $session?->payload['phone'] ?? null;
        $code = null;
        if (preg_match('/^\/link(?:\s+([A-Za-z0-9]+))?$/i', $text, $m)) {
            $code = strtoupper($m[1] ?? '');
        } elseif ($session?->state === 'awaiting_code' && preg_match('/^[A-Za-z0-9]{4,12}$/', $text)) {
            $code = strtoupper($text);
        }

        if ($code !== null && $code !== '') {
            if (! $phone) {
                $this->client->sendMessage($chatId, 'Please share your phone number first with /start.', TelegramClient::contactKeyboard());

                return;
            }
            $this->redeemCode($chatId, (string) $phone, $code, $fromName);

            return;
        }

        if (! $phone) {
            $this->client->sendMessage($chatId, 'Please tap Share phone number to start.', TelegramClient::contactKeyboard());
        } else {
            $this->client->sendMessage($chatId, "Send the parent link code from your child's teacher (8 letters/numbers), or /start to begin again.");
        }
    }

    private function redeemCode(string $chatId, string $phone, string $code, string $fromName, ?TelegramAccount $account = null): void
    {
        // Brute-force guard: 5 failed redemptions per chat locks code entry for 15 minutes.
        $failsKey = 'telegram:redeem-fails:'.$chatId;
        if (Cache::get($failsKey, 0) >= 5) {
            $this->client->sendMessage($chatId, 'Too many invalid codes. Please try again in 15 minutes.');

            return;
        }

        $linkCode = GuardianLinkCode::where('code', $code)->first();
        $student = $linkCode ? User::find($linkCode->student_id) : null;

        if (! $linkCode || ! $linkCode->isValid()) {
            Cache::add($failsKey, 0, 900);
            Cache::increment($failsKey);
            $this->client->sendMessage($chatId, 'That link code is invalid, already used, or expired.');

            return;
        }

        if (! $student || $student->role !== Role::Student) {
            $this->client->sendMessage($chatId, 'That link code is not linked to a student account.');

            return;
        }

        try {
            DB::transaction(function () use ($chatId, $phone, $fromName, $linkCode, $student, $account) {
                $parent = $account?->user ?? User::firstOrCreate(
                    ['email' => "tg_{$chatId}@telegram.local"],
                    [
                        'name' => $fromName,
                        'role' => Role::Parent,
                        'password' => Hash::make(Str::random(40)),
                        'phone' => $phone,
                    ],
                );

                $guardian = GuardianProfile::firstOrCreate(
                    ['user_id' => $parent->id],
                    ['name' => $parent->name, 'phone' => $phone],
                );
                if ($guardian->phone !== $phone) {
                    $guardian->update(['phone' => $phone]);
                }

                $studentProfile = $student->studentProfile ?: $student->studentProfile()->create([]);

                // consent_at is NOT stamped here: redemption is not consent. It is set
                // by the student's onboarding consent step (Onboarding::save).
                GuardianLink::firstOrCreate(
                    ['guardian_profile_id' => $guardian->id, 'student_profile_id' => $studentProfile->id],
                    ['relation' => 'guardian'],
                );

                if ($account === null) {
                    TelegramAccount::updateOrCreate(
                        ['chat_id' => $chatId],
                        ['user_id' => $parent->id, 'phone' => $phone, 'verified_at' => now()],
                    );
                }

                $claimed = GuardianLinkCode::whereKey($linkCode->id)->whereNull('used_at')->update(['used_at' => now()]);
                if ($claimed === 0) {
                    throw new \RuntimeException('Link code was already redeemed.');
                }

                TelegramSession::updateOrCreate(
                    ['chat_id' => $chatId],
                    ['state' => 'linked', 'payload' => ['student_id' => $student->id], 'expires_at' => null],
                );
            });
        } catch (\Throwable $e) {
            report($e);
            $this->client->sendMessage($chatId, 'Could not link that code right now. Please try again later.');

            return;
        }

        $this->client->sendMessage(
            $chatId,
            "Linked to {$student->name}. Commands: /progress, /attendance, /schedule, /report, /feedback, /children, /switch, /link",
            TelegramClient::removeKeyboard(),
        );
    }

    private function commandLink(TelegramAccount $account, string $chatId, string $text): void
    {
        if (! preg_match('/^\/link(?:\s+([A-Za-z0-9]{4,12}))?$/i', trim($text), $matches) || empty($matches[1])) {
            $this->client->sendMessage($chatId, 'Usage: /link <parent link code>');

            return;
        }

        $this->redeemCode($chatId, (string) $account->phone, strtoupper($matches[1]), $account->user->name, $account);
    }

    private function handleLinked(TelegramAccount $account, string $chatId, string $text): void
    {
        $command = strtolower((string) (preg_split('/\s+/', $text)[0] ?? ''));

        match ($command) {
            '', '/start', '/help' => $this->client->sendMessage(
                $chatId,
                "Commands:\n/children - linked children\n/switch <name> - choose a child\n/link <code> - link another child\n/progress - mastery summary\n/attendance - classes and recent activity\n/schedule - upcoming deadlines\n/report [week|month] - summary\n/feedback [child] <message> - message the teacher",
            ),
            '/children' => $this->commandChildren($account, $chatId),
            '/switch' => $this->commandSwitch($account, $chatId, $text),
            '/link' => $this->commandLink($account, $chatId, $text),
            '/progress' => $this->commandProgress($account, $chatId),
            '/attendance' => $this->commandAttendance($account, $chatId),
            '/schedule' => $this->commandSchedule($account, $chatId),
            '/report' => $this->commandReport($account, $chatId, $text),
            '/feedback' => $this->commandFeedback($account, $chatId, $text),
            default => $this->client->sendMessage($chatId, 'Unknown command. Send /help for the command list.'),
        };
    }

    private function commandChildren(TelegramAccount $account, string $chatId): void
    {
        $children = $this->childrenFor($account);
        if ($children->isEmpty()) {
            $this->client->sendMessage($chatId, 'No children linked yet. Use /start with a teacher link code.');

            return;
        }

        $active = $this->activeChild($chatId) ?? $children->first();
        $lines = ['Your children:'];
        foreach ($children as $child) {
            $lines[] = ($child->id === $active->id ? '* ' : '- ').$child->name;
        }
        $this->client->sendMessage($chatId, implode("\n", $lines));
    }

    private function commandSwitch(TelegramAccount $account, string $chatId, string $text): void
    {
        $arg = trim((string) preg_replace('/^\/switch\s*/i', '', $text));
        $children = $this->childrenFor($account);
        if ($arg === '') {
            $this->client->sendMessage($chatId, 'Usage: /switch <child name>');

            return;
        }

        $child = $children->first(fn (User $c) => strcasecmp($c->name, $arg) === 0)
            ?? $children->first(fn (User $c) => str_contains(strtolower($c->name), strtolower($arg)));

        if (! $child) {
            $this->client->sendMessage($chatId, "No linked child matches \"{$arg}\".");

            return;
        }

        TelegramSession::updateOrCreate(
            ['chat_id' => $chatId],
            ['state' => 'linked', 'payload' => ['student_id' => $child->id], 'expires_at' => null],
        );
        $this->client->sendMessage($chatId, "Switched to {$child->name}.");
    }

    private function commandProgress(TelegramAccount $account, string $chatId): void
    {
        $child = $this->resolveChild($account, $chatId);
        if (! $child) {
            $this->client->sendMessage($chatId, 'No child linked yet. Use /start with a teacher link code.');

            return;
        }

        $attempts = Attempt::where('user_id', $child->id)->where('status', 'completed');
        $count = (clone $attempts)->count();
        $avg = $count > 0 ? round((float) (clone $attempts)->avg('score'), 1) : 0;
        $latest = (clone $attempts)->latest('completed_at')->first();
        $cards = SrsCard::where('user_id', $child->id);
        $practised = (clone $cards)->whereNotNull('last_reviewed_at')->count();
        $due = (clone $cards)->where('due_at', '<=', now())->count();

        $lines = [
            "Progress for {$child->name}",
            "Attempts: {$count}",
            "Average score: {$avg}%",
            "Signs practised: {$practised}",
            "SRS due now: {$due}",
        ];
        if ($latest) {
            $lines[] = 'Latest: '.rtrim(rtrim(number_format((float) $latest->score, 2, '.', ''), '0'), '.').'% on '.($latest->completed_at?->toDateString() ?? '');
        }
        $this->client->sendMessage($chatId, implode("\n", $lines));
    }

    private function commandAttendance(TelegramAccount $account, string $chatId): void
    {
        $child = $this->resolveChild($account, $chatId);
        if (! $child) {
            $this->client->sendMessage($chatId, 'No child linked yet. Use /start with a teacher link code.');

            return;
        }

        $memberships = ClassMember::where('student_id', $child->id)->with('classRoom')->get();
        $lines = ["Classes for {$child->name}"];
        if ($memberships->isEmpty()) {
            $lines[] = 'No classes joined yet.';
        }
        foreach ($memberships as $membership) {
            $lines[] = '- '.($membership->classRoom?->name ?? 'Class')
                .' ('.($membership->status ?: 'active').', joined '.($membership->joined_at?->toDateString() ?? 'n/a').')';
        }
        $recent = Attempt::where('user_id', $child->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', now()->subDays(7))
            ->count();
        $lines[] = "Attempts in the last 7 days: {$recent}";
        $this->client->sendMessage($chatId, implode("\n", $lines));
    }

    private function commandSchedule(TelegramAccount $account, string $chatId): void
    {
        $child = $this->resolveChild($account, $chatId);
        if (! $child) {
            $this->client->sendMessage($chatId, 'No child linked yet. Use /start with a teacher link code.');

            return;
        }

        $classIds = ClassMember::where('student_id', $child->id)->where('status', 'active')->pluck('class_id');
        $assignments = ModuleAssignment::query()
            ->where(fn ($query) => $query->where('student_id', $child->id)->orWhereIn('class_id', $classIds))
            ->whereNotNull('due_at')
            ->where('due_at', '>=', now())
            ->with(['module', 'classRoom'])
            ->orderBy('due_at')
            ->get();

        $lines = ["Upcoming for {$child->name}"];
        if ($assignments->isEmpty()) {
            $lines[] = 'No upcoming deadlines.';
        }
        foreach ($assignments as $assignment) {
            $lines[] = '- '.($assignment->module?->title ?? 'Module')
                .' ('.($assignment->classRoom?->name ?? 'Individual').'): due '
                .$assignment->due_at->format('Y-m-d H:i');
        }
        $this->client->sendMessage($chatId, implode("\n", $lines));
    }

    private function commandReport(TelegramAccount $account, string $chatId, string $text): void
    {
        $child = $this->resolveChild($account, $chatId);
        if (! $child) {
            $this->client->sendMessage($chatId, 'No child linked yet. Use /start with a teacher link code.');

            return;
        }

        $arg = strtolower(trim((string) preg_replace('/^\/report\s*/i', '', $text)));
        $days = $arg === 'month' ? 30 : 7;
        $label = $days === 30 ? 'month' : 'week';
        $since = now()->subDays($days);

        $attempts = Attempt::where('user_id', $child->id)
            ->where('status', 'completed')
            ->where('completed_at', '>=', $since);
        $count = (clone $attempts)->count();
        $avg = $count > 0 ? round((float) (clone $attempts)->avg('score'), 1) : 0;
        $passed = (clone $attempts)->where('passed', true)->count();
        $reviews = SrsReview::whereHas('card', fn ($query) => $query->where('user_id', $child->id))
            ->where('reviewed_at', '>=', $since)
            ->count();
        $practised = SrsCard::where('user_id', $child->id)->where('last_reviewed_at', '>=', $since)->count();

        $lines = [
            "Report ({$label}) for {$child->name}",
            "Attempts: {$count}",
            "Average score: {$avg}%",
            "Passed: {$passed}",
            "SRS reviews: {$reviews}",
            "Signs practised: {$practised}",
        ];
        $this->client->sendMessage($chatId, implode("\n", $lines));
    }

    private function commandFeedback(TelegramAccount $account, string $chatId, string $text): void
    {
        $arg = trim((string) preg_replace('/^\/feedback\s*/i', '', $text));
        if ($arg === '') {
            $this->client->sendMessage($chatId, 'Usage: /feedback [child name] <message>');

            return;
        }

        $children = $this->childrenFor($account);
        $child = $this->resolveChild($account, $chatId);
        $body = $arg;

        $firstToken = (string) strtok($arg, " \n");
        $rest = trim(substr($arg, strlen($firstToken)));
        if ($rest !== '') {
            $matched = $children->first(fn (User $c) => strcasecmp($c->name, $firstToken) === 0
                || str_contains(strtolower($c->name), strtolower($firstToken)));
            if ($matched) {
                $child = $matched;
                $body = $rest;
            }
        }

        if (! $child) {
            $this->client->sendMessage($chatId, 'No child linked yet. Use /start with a teacher link code.');

            return;
        }

        Feedback::create([
            'author_id' => $account->user_id,
            'student_id' => $child->id,
            'module_id' => null,
            'subject' => 'Telegram: '.$child->name,
            'body' => Str::limit($body, 2000, ''),
            'status' => 'open',
        ]);

        $this->client->sendMessage($chatId, "Thanks, your message about {$child->name} was sent to the teacher.");
    }

    /** @return Collection<int, User> */
    private function childrenFor(TelegramAccount $account): Collection
    {
        $guardianId = GuardianProfile::where('user_id', $account->user_id)->value('id');
        if ($guardianId === null) {
            return collect();
        }

        $studentProfileIds = GuardianLink::where('guardian_profile_id', $guardianId)->pluck('student_profile_id');

        return User::whereIn('id', StudentProfile::whereIn('id', $studentProfileIds)->pluck('user_id'))
            ->orderBy('id')
            ->get();
    }

    private function activeChild(string $chatId): ?User
    {
        // Linked sessions never expire; onboarding sessions do.
        $session = TelegramSession::where('chat_id', $chatId)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
        $studentId = $session?->payload['student_id'] ?? null;

        return $studentId ? User::find($studentId) : null;
    }

    private function resolveChild(TelegramAccount $account, string $chatId): ?User
    {
        $children = $this->childrenFor($account);
        $active = $this->activeChild($chatId);

        if ($active && $children->contains('id', $active->id)) {
            return $active;
        }

        return $children->first();
    }

    /** Expired onboarding sessions are treated as absent so stale phone state cannot be reused. */
    private function liveSession(string $chatId): ?TelegramSession
    {
        $session = TelegramSession::where('chat_id', $chatId)->first();
        if ($session === null) {
            return null;
        }

        if ($session->expires_at !== null && $session->expires_at->isPast()) {
            $session->delete();

            return null;
        }

        return $session;
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }
}
