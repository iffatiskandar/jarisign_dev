<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Teach\FeedbackIndex;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\GuardianLink;
use App\Models\GuardianLinkCode;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\SrsCard;
use App\Models\SrsReview;
use App\Models\TelegramAccount;
use App\Models\TelegramSession;
use App\Models\User;
use App\Notifications\FeedbackReplied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class TelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.telegram.bot_token' => 'test-token',
            'services.telegram.webhook_secret' => 'hook-secret',
            'services.telegram.api_base' => 'https://telegram.test',
        ]);

        Http::fake(fn (ClientRequest $request) => Http::response([
            'ok' => true,
            'result' => ['message_id' => 1],
        ]));
    }

    private function webhook(int $updateId, int|string $chatId, array $message, string $secret = 'hook-secret')
    {
        return $this->postJson("/webhooks/telegram/{$secret}", [
            'update_id' => $updateId,
            'message' => array_merge([
                'chat' => ['id' => $chatId],
                'from' => ['id' => $chatId, 'first_name' => 'Pn Salma'],
            ], $message),
        ]);
    }

    /** @return list<string> */
    private function sentTexts(): array
    {
        return collect(Http::recorded())
            ->map(fn (array $pair) => (string) data_get($pair[0]->data(), 'text', ''))
            ->values()
            ->all();
    }

    private function lastSentText(): string
    {
        return (string) collect($this->sentTexts())->last();
    }

    private function lastSentRequest(): ClientRequest
    {
        return Http::recorded()->last()[0];
    }

    private function makeLinkedParent(User $student, int $chatId = 2001): User
    {
        $parent = User::factory()->create([
            'name' => 'Pn Salma',
            'email' => "tg_{$chatId}@telegram.local",
            'role' => Role::Parent,
            'phone' => '60123456789',
        ]);
        $guardian = $parent->guardianProfile()->create(['name' => 'Pn Salma', 'phone' => '60123456789']);
        $studentProfile = $student->studentProfile ?: $student->studentProfile()->create([]);
        GuardianLink::create([
            'guardian_profile_id' => $guardian->id,
            'student_profile_id' => $studentProfile->id,
            'relation' => 'guardian',
            'consent_at' => now(),
        ]);
        $parent->telegramAccount()->create([
            'chat_id' => (string) $chatId,
            'phone' => '60123456789',
            'verified_at' => now(),
        ]);

        return $parent;
    }

    public function test_webhook_requires_configured_secret_and_deduplicates_updates(): void
    {
        $this->webhook(1, 1001, ['text' => '/start'], 'wrong-secret')->assertNotFound();
        $this->assertDatabaseCount('telegram_sessions', 0);

        config(['services.telegram.webhook_secret' => '']);
        $this->postJson('/webhooks/telegram/anything', [
            'update_id' => 2,
            'message' => ['chat' => ['id' => 1001], 'text' => '/start'],
        ])->assertNotFound();

        config(['services.telegram.webhook_secret' => 'hook-secret']);
        $this->webhook(3, 1001, ['text' => '/start'])->assertOk();
        $this->webhook(3, 1001, ['text' => '/start'])->assertOk()->assertJsonPath('duplicate', true);
        $this->assertCount(1, $this->sentTexts(), 'Telegram retry must not send a second reply');

        Http::assertSent(fn (ClientRequest $request) => str_ends_with($request->url(), '/bottest-token/sendMessage')
            && (string) data_get($request->data(), 'chat_id') === '1001');
    }

    public function test_parent_onboarding_shares_contact_and_redeems_teacher_link_code(): void
    {
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        GuardianLinkCode::create([
            'student_id' => $student->id,
            'code' => 'ABCD1234',
            'expires_at' => now()->addDay(),
        ]);

        $this->webhook(10, 1001, ['text' => '/start'])->assertOk();
        $this->assertSame('awaiting_contact', TelegramSession::where('chat_id', '1001')->value('state'));
        $this->assertTrue((bool) data_get($this->lastSentRequest()->data(), 'reply_markup.keyboard.0.0.request_contact'));
        $this->assertStringContainsString('Share your phone number', $this->lastSentText());

        $this->webhook(11, 1001, ['contact' => ['phone_number' => '+60 12-345 6789']])->assertOk();
        $session = TelegramSession::where('chat_id', '1001')->firstOrFail();
        $this->assertSame('awaiting_code', $session->state);
        $this->assertSame('60123456789', $session->payload['phone']);
        $this->assertTrue((bool) data_get($this->lastSentRequest()->data(), 'reply_markup.remove_keyboard'));
        $this->assertDatabaseMissing('users', ['email' => 'tg_1001@telegram.local']);

        $this->webhook(12, 1001, ['text' => '/link ABCD1234'])->assertOk();

        $parent = User::where('email', 'tg_1001@telegram.local')->firstOrFail();
        $this->assertSame(Role::Parent, $parent->role);
        $this->assertSame('60123456789', $parent->phone);

        $account = TelegramAccount::where('chat_id', '1001')->firstOrFail();
        $this->assertSame($parent->id, $account->user_id);
        $this->assertSame('60123456789', $account->phone);
        $this->assertNotNull($account->verified_at);

        $guardian = $parent->guardianProfile()->firstOrFail();
        $this->assertSame('60123456789', $guardian->phone);
        $this->assertDatabaseHas('guardian_links', [
            'guardian_profile_id' => $guardian->id,
            'student_profile_id' => $student->studentProfile->id,
            'relation' => 'guardian',
        ]);
        $this->assertNotNull(GuardianLinkCode::where('code', 'ABCD1234')->value('used_at'));

        $session->refresh();
        $this->assertSame('linked', $session->state);
        $this->assertSame($student->id, $session->payload['student_id']);
        $this->assertStringContainsString('Linked to Aisyah', $this->lastSentText());
        $this->assertCount(3, $this->sentTexts());
    }

    public function test_reused_expired_and_unverified_code_attempts_are_rejected(): void
    {
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        $expired = GuardianLinkCode::create([
            'student_id' => $student->id,
            'code' => 'EXPIRED1',
            'expires_at' => now()->subMinute(),
        ]);
        TelegramSession::create([
            'chat_id' => '1002',
            'state' => 'awaiting_code',
            'payload' => ['phone' => '60111111111'],
        ]);

        $this->webhook(20, 1002, ['text' => 'EXPIRED1'])->assertOk();
        $this->assertStringContainsString('invalid, already used, or expired', $this->lastSentText());
        $this->assertDatabaseMissing('users', ['email' => 'tg_1002@telegram.local']);

        $this->webhook(21, 1003, ['text' => '/link ABCD1234'])->assertOk();
        $this->assertStringContainsString('share your phone number first', $this->lastSentText());
        $this->assertDatabaseMissing('users', ['email' => 'tg_1003@telegram.local']);

        $fresh = GuardianLinkCode::create([
            'student_id' => $student->id,
            'code' => 'GOODCODE',
            'expires_at' => now()->addDay(),
        ]);
        TelegramSession::create([
            'chat_id' => '1004',
            'state' => 'awaiting_code',
            'payload' => ['phone' => '60122222222'],
        ]);
        $this->webhook(22, 1004, ['text' => 'GOODCODE'])->assertOk();
        $this->assertNotNull($fresh->fresh()->used_at);

        TelegramSession::create([
            'chat_id' => '1005',
            'state' => 'awaiting_code',
            'payload' => ['phone' => '60133333333'],
        ]);
        $this->webhook(23, 1005, ['text' => 'GOODCODE'])->assertOk();
        $this->assertStringContainsString('invalid, already used, or expired', $this->lastSentText());
        $this->assertDatabaseMissing('users', ['email' => 'tg_1005@telegram.local']);
    }

    public function test_linked_parent_commands_multi_child_switching_feedback_and_reports(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Form 1 Bestari',
            'code' => ClassRoom::newCode(),
        ]);
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        ClassMember::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $sign = Sign::create([
            'code' => 'A',
            'name' => 'Letter A',
            'gloss' => 'A',
            'category' => 'alphabet',
            'model_class' => 'A',
        ]);
        $module = Module::create([
            'title' => 'Alphabet Basics',
            'slug' => 'alphabet-basics',
            'level' => 'L1',
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);
        $due = now()->addDays(2)->startOfHour();
        ModuleAssignment::create([
            'module_id' => $module->id,
            'class_id' => $class->id,
            'assigned_by' => $teacher->id,
            'due_at' => $due,
            'unlock_threshold' => 80,
        ]);

        Attempt::create([
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => 80,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'started_at' => now()->subMinutes(3),
            'completed_at' => now()->subMinute(),
        ]);
        $card = SrsCard::create([
            'user_id' => $student->id,
            'sign_id' => $sign->id,
            'stability' => 2.5,
            'difficulty' => 4.5,
            'reps' => 1,
            'lapses' => 0,
            'due_at' => now()->addDays(2),
            'last_grade' => 'good',
            'last_reviewed_at' => now(),
        ]);
        SrsReview::create([
            'srs_card_id' => $card->id,
            'grade' => 'good',
            'interval_days' => 2.5,
            'stability' => 2.5,
            'difficulty' => 4.5,
            'reviewed_at' => now(),
            'created_at' => now(),
        ]);

        $parent = $this->makeLinkedParent($student, 2001);
        $secondStudent = User::factory()->student()->create(['name' => 'Ahmad']);
        $secondStudent->studentProfile()->firstOrFail();
        GuardianLinkCode::create([
            'student_id' => $secondStudent->id,
            'code' => 'LINK2CODE',
            'expires_at' => now()->addDay(),
        ]);

        $this->webhook(30, 2001, ['text' => '/link LINK2CODE'])->assertOk();
        $this->assertStringContainsString('Linked to Ahmad', $this->lastSentText());
        $this->assertDatabaseCount('guardian_links', 2);

        $this->webhook(31, 2001, ['text' => '/children'])->assertOk();
        $this->assertStringContainsString('Your children:', $this->lastSentText());
        $this->assertStringContainsString('Aisyah', $this->lastSentText());
        $this->assertStringContainsString('Ahmad', $this->lastSentText());

        $this->webhook(32, 2001, ['text' => '/switch Aisyah'])->assertOk();
        $this->assertSame('Switched to Aisyah.', $this->lastSentText());
        $this->assertSame($student->id, TelegramSession::where('chat_id', '2001')->firstOrFail()->payload['student_id']);

        $this->webhook(33, 2001, ['text' => '/progress'])->assertOk();
        $text = $this->lastSentText();
        $this->assertStringContainsString('Progress for Aisyah', $text);
        $this->assertStringContainsString('Attempts: 1', $text);
        $this->assertStringContainsString('Average score: 80%', $text);
        $this->assertStringContainsString('Signs practised: 1', $text);
        $this->assertStringContainsString('SRS due now: 0', $text);

        $this->webhook(34, 2001, ['text' => '/attendance'])->assertOk();
        $text = $this->lastSentText();
        $this->assertStringContainsString('Classes for Aisyah', $text);
        $this->assertStringContainsString('Form 1 Bestari', $text);
        $this->assertStringContainsString('Attempts in the last 7 days: 1', $text);

        $this->webhook(35, 2001, ['text' => '/schedule'])->assertOk();
        $text = $this->lastSentText();
        $this->assertStringContainsString('Upcoming for Aisyah', $text);
        $this->assertStringContainsString('Alphabet Basics', $text);
        $this->assertStringContainsString($due->format('Y-m-d H:i'), $text);

        $this->webhook(36, 2001, ['text' => '/report week'])->assertOk();
        $text = $this->lastSentText();
        $this->assertStringContainsString('Report (week) for Aisyah', $text);
        $this->assertStringContainsString('Attempts: 1', $text);
        $this->assertStringContainsString('Average score: 80%', $text);
        $this->assertStringContainsString('Passed: 1', $text);
        $this->assertStringContainsString('SRS reviews: 1', $text);

        $this->webhook(37, 2001, ['text' => '/report month'])->assertOk();
        $this->assertStringContainsString('Report (month) for Aisyah', $this->lastSentText());

        $this->webhook(38, 2001, ['text' => '/feedback Aisyah needs extra practice'])->assertOk();
        $this->assertStringContainsString('sent to the teacher', $this->lastSentText());
        $this->assertDatabaseHas('feedback', [
            'author_id' => $parent->id,
            'student_id' => $student->id,
            'module_id' => null,
            'subject' => 'Telegram: Aisyah',
            'body' => 'needs extra practice',
            'status' => 'open',
        ]);
        $this->assertDatabaseCount('feedback', 1);

        $this->webhook(39, 2001, ['text' => '/feedback'])->assertOk();
        $this->assertStringContainsString('Usage: /feedback', $this->lastSentText());
        $this->assertDatabaseCount('feedback', 1);

        $this->webhook(40, 2001, ['text' => '/help'])->assertOk();
        $this->assertStringContainsString('/link <code>', $this->lastSentText());
    }

    public function test_teacher_inbox_shows_linked_parent_feedback_and_reply_pushes_telegram_and_in_app_notification(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $class = ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Form 1 Bestari',
            'code' => ClassRoom::newCode(),
        ]);
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        ClassMember::create([
            'class_id' => $class->id,
            'student_id' => $student->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        $parent = $this->makeLinkedParent($student, 3001);
        $feedback = Feedback::create([
            'author_id' => $parent->id,
            'student_id' => $student->id,
            'module_id' => null,
            'subject' => 'Telegram: Aisyah',
            'body' => 'Please help Aisyah with letter B.',
            'status' => 'open',
        ]);

        $this->assertTrue(Gate::forUser($teacher)->allows('view', $feedback));
        $this->assertTrue(Gate::forUser($teacher)->allows('update', $feedback));
        $this->assertFalse(Gate::forUser($otherTeacher)->allows('view', $feedback));
        $this->assertFalse(Gate::forUser($otherTeacher)->allows('update', $feedback));

        // Same parent, second child in another teacher's class: only that child's teacher sees the message.
        $otherClass = ClassRoom::create([
            'teacher_id' => $otherTeacher->id,
            'name' => 'Form 2 Cemerlang',
            'code' => ClassRoom::newCode(),
        ]);
        $otherChild = User::factory()->student()->create(['name' => 'Other Child']);
        ClassMember::create([
            'class_id' => $otherClass->id,
            'student_id' => $otherChild->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);
        GuardianLink::create([
            'guardian_profile_id' => $parent->guardianProfile()->firstOrFail()->id,
            'student_profile_id' => $otherChild->studentProfile->id,
            'relation' => 'guardian',
            'consent_at' => now(),
        ]);
        $unrelatedFeedback = Feedback::create([
            'author_id' => $parent->id,
            'student_id' => $otherChild->id,
            'subject' => 'Telegram: Other Child',
            'body' => 'Unrelated parent feedback.',
            'status' => 'open',
        ]);
        $this->assertFalse(Gate::forUser($teacher)->allows('view', $unrelatedFeedback));
        $this->assertFalse(Gate::forUser($teacher)->allows('update', $unrelatedFeedback));
        $this->assertTrue(Gate::forUser($otherTeacher)->allows('view', $unrelatedFeedback));
        $this->assertTrue(Gate::forUser($otherTeacher)->allows('update', $unrelatedFeedback));

        Livewire::actingAs($otherTeacher)
            ->test(FeedbackIndex::class)
            ->assertSee('Unrelated parent feedback.')
            ->assertDontSee('Please help Aisyah with letter B.');

        Livewire::actingAs($teacher)
            ->test(FeedbackIndex::class)
            ->assertSee('Please help Aisyah with letter B.')
            ->assertSee('Pn Salma')
            ->assertDontSee('Unrelated parent feedback.');

        Livewire::actingAs($otherTeacher)
            ->test(FeedbackIndex::class)
            ->call('reply', $feedback->id)
            ->assertForbidden();

        Livewire::actingAs($teacher)
            ->test(FeedbackIndex::class)
            ->set("replies.{$feedback->id}", '   ')
            ->call('reply', $feedback->id)
            ->assertHasErrors("replies.{$feedback->id}");
        $this->assertSame('open', $feedback->fresh()->status);
        $this->assertSame(0, $parent->notifications()->count());

        Livewire::actingAs($teacher)
            ->test(FeedbackIndex::class)
            ->set("replies.{$feedback->id}", 'We will practise letter B tomorrow.')
            ->call('reply', $feedback->id)
            ->assertHasNoErrors();

        $feedback->refresh();
        $this->assertSame('resolved', $feedback->status);
        $this->assertSame('We will practise letter B tomorrow.', $feedback->reply);
        $this->assertSame($teacher->id, $feedback->replied_by);
        $this->assertNotNull($feedback->replied_at);

        $notification = $parent->notifications()->firstOrFail();
        $this->assertSame(FeedbackReplied::class, $notification->type);
        $this->assertSame($feedback->id, $notification->data['feedback_id']);
        $this->assertSame('Telegram: Aisyah', $notification->data['subject']);
        $this->assertSame('We will practise letter B tomorrow.', $notification->data['reply']);

        $outbound = collect(Http::recorded())->map(fn (array $pair) => $pair[0])->last();
        $this->assertNotNull($outbound);
        $this->assertStringContainsString('/bottest-token/sendMessage', $outbound->url());
        $this->assertSame('3001', (string) data_get($outbound->data(), 'chat_id'));
        $this->assertStringContainsString('Teacher replied about Telegram: Aisyah:', (string) data_get($outbound->data(), 'text'));
        $this->assertStringContainsString('We will practise letter B tomorrow.', (string) data_get($outbound->data(), 'text'));
        $this->assertTrue((bool) data_get($outbound->data(), 'reply_markup.remove_keyboard'));
    }
}
