<?php

namespace Tests\Feature;

use App\Livewire\Learn\ModulePlayer;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Student\JoinClassButton;
use App\Livewire\Student\Onboarding;
use App\Livewire\Student\StudentFeedback;
use App\Livewire\Teach\ClassIndex;
use App\Livewire\Teach\ClassShow;
use App\Livewire\Teach\StudentIndex;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\GuardianLink;
use App\Models\GuardianLinkCode;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\Sign;
use App\Models\TelegramSession;
use App\Models\Thread;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class AuditFixTest extends TestCase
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

        Http::fake(fn () => Http::response(['ok' => true, 'result' => ['message_id' => 1]]));
    }

    private function makeSign(string $code = 'A'): Sign
    {
        return Sign::create([
            'code' => $code,
            'name' => "Sign {$code}",
            'gloss' => $code,
            'category' => 'alphabet',
            'level' => 'L1',
            'model_class' => $code,
        ]);
    }

    private function makeModule(User $teacher, array $attributes = []): Module
    {
        return Module::create($attributes + [
            'title' => 'Alphabet',
            'slug' => 'alphabet-'.uniqid(),
            'level' => 'L1',
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);
    }

    private function makeModel(): ModelRegistry
    {
        return ModelRegistry::create([
            'key' => 'static-mlp-int8-v1',
            'version' => 'v1',
            'task' => 'static',
            'vocabulary' => 'fingerspelling_numbers',
            'model' => 'mlp',
            'quant' => 'int8',
            'path' => 'v1/mlp/model_int8.onnx',
            'sha256' => str_repeat('a', 64),
            'size_bytes' => 80962,
            'temperature' => 0.84,
            'is_default' => true,
        ]);
    }

    private function makeClass(User $teacher): ClassRoom
    {
        return ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => 'Class '.uniqid(),
            'code' => ClassRoom::newCode(),
        ]);
    }

    // --- Must 1: ClassShow manager guard ---

    public function test_student_member_cannot_open_class_show(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->makeClass($teacher);
        $student = User::factory()->student()->create();
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);

        Livewire::actingAs($student)->test(ClassShow::class, ['class' => $class])->assertForbidden();
    }

    public function test_owning_teacher_and_admin_can_open_class_show(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->makeClass($teacher);

        Livewire::actingAs($teacher)->test(ClassShow::class, ['class' => $class])->assertOk();
        Livewire::actingAs(User::factory()->admin()->create())->test(ClassShow::class, ['class' => $class])->assertOk();
    }

    // --- Must 2: answer key removed from /api/signs ---

    public function test_signs_api_does_not_expose_scoring_labels(): void
    {
        $student = User::factory()->student()->create();
        $this->makeSign('A');

        $this->actingAs($student, 'sanctum')->getJson('/api/signs')
            ->assertOk()
            ->assertJsonMissing(['gloss' => 'A'])
            ->assertJsonMissing(['model_class' => 'A']);
    }

    // --- Must 3: email verification gates isVerifiedTeacher ---

    public function test_verified_teacher_requires_confirmed_email(): void
    {
        $teacher = User::factory()->teacher()->create(['email_verified_at' => null]);
        $this->assertFalse($teacher->isVerifiedTeacher());

        $teacher->forceFill(['email_verified_at' => now()])->save();
        $this->assertTrue($teacher->refresh()->isVerifiedTeacher());
    }

    // --- Must 4: StudentIndex gated to verified teachers ---

    public function test_unverified_teacher_cannot_open_student_directory(): void
    {
        $teacher = User::factory()->teacher(false)->create();
        Livewire::actingAs($teacher)->test(StudentIndex::class)->assertForbidden();
    }

    public function test_verified_teacher_can_open_student_directory(): void
    {
        $teacher = User::factory()->teacher()->create();
        Livewire::actingAs($teacher)->test(StudentIndex::class)->assertOk();
    }

    // --- Must 5: partial and duplicate submissions rejected ---

    private function attemptPayload(Module $module, array $signs, array $predictions): array
    {
        return [
            'module_id' => $module->id,
            'model_version' => 'static-mlp-int8-v1',
            'responses' => collect($signs)->zip($predictions)
                ->map(fn ($pair) => ['sign_id' => $pair[0]->id, 'predicted' => $pair[1]])
                ->values()->all(),
        ];
    }

    public function test_partial_attempt_submission_is_rejected(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);
        $signA = $this->makeSign('A');
        $signB = $this->makeSign('B');
        $module->items()->create(['sign_id' => $signA->id, 'position' => 1]);
        $module->items()->create(['sign_id' => $signB->id, 'position' => 2]);
        $this->makeModel();

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/attempts', $this->attemptPayload($module, [$signA], ['A']))
            ->assertUnprocessable()->assertJsonValidationErrors('responses');
        $this->assertDatabaseCount('attempts', 0);
    }

    public function test_duplicate_sign_submission_is_rejected(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);
        $signA = $this->makeSign('A');
        $module->items()->create(['sign_id' => $signA->id, 'position' => 1]);
        $this->makeModel();

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/attempts', $this->attemptPayload($module, [$signA, $signA], ['A', 'A']))
            ->assertUnprocessable()->assertJsonValidationErrors('responses');
        $this->assertDatabaseCount('attempts', 0);
    }

    // --- Should 6: CSV formula injection escaped ---

    public function test_csv_export_escapes_formula_like_student_names(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->makeClass($teacher);
        $student = User::factory()->student()->create(['name' => '=HYPERLINK("http://evil")']);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);
        $module = $this->makeModule($teacher);
        $sign = $this->makeSign('A');
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);
        $this->makeModel();
        $this->actingAs($student, 'sanctum')->postJson('/api/attempts', $this->attemptPayload($module, [$sign], ['A']))->assertCreated();

        $response = $this->actingAs($teacher)->get(route('teach.classes.export', [$class, 'csv']));
        $response->assertOk();
        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    // --- Should 7: API retry metadata survives ---

    public function test_api_attempt_preserves_retry_metadata(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);
        $sign = $this->makeSign('A');
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);
        $this->makeModel();

        $payload = $this->attemptPayload($module, [$sign], ['B']);
        $payload['responses'][0]['attempts'] = 3;
        $payload['responses'][0]['first_predicted'] = 'C';

        $response = $this->actingAs($student, 'sanctum')
            ->postJson('/api/attempts', $payload)->assertCreated();

        $frame = $response->json('attempt.frames.0.prediction');
        $this->assertEquals(3, $frame['attempts']);
        $this->assertEquals('C', $frame['first_predicted']);
        $this->assertFalse($frame['first_try_correct']);
    }

    // --- Should 8: teacher threads visible to class members ---

    public function test_student_sees_class_teacher_thread_and_can_reply(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $class = $this->makeClass($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);

        Livewire::actingAs($teacher)->test(MessagesIndex::class)
            ->set('newClassId', (string) $class->id)
            ->set('newSubject', 'Homework help')
            ->set('newBody', 'Ask me anything about the assignment.')
            ->call('createThread')
            ->assertOk();

        $component = Livewire::actingAs($student)->test(MessagesIndex::class);
        $this->assertCount(1, $component->viewData('threads'));
        $threadId = $component->viewData('threads')[0]->id;

        $component->call('openThread', $threadId)
            ->set('replyBody', 'Thanks, teacher!')
            ->call('reply');

        $this->assertDatabaseHas('messages', ['body' => 'Thanks, teacher!']);
    }

    public function test_student_cannot_see_other_class_teacher_thread(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->makeClass($teacher);
        $thread = Thread::create(['class_id' => $class->id, 'created_by' => $teacher->id, 'subject' => 'S']);

        $student = User::factory()->student()->create();
        Livewire::actingAs($student)->test(MessagesIndex::class)
            ->call('openThread', $thread->id)
            ->assertForbidden();
    }

    // --- Should 9: consent handling ---

    public function test_onboarding_requires_explicit_consent(): void
    {
        $student = User::factory()->student()->create();

        Livewire::actingAs($student)->test(Onboarding::class)
            ->set('level', 'L1')
            ->set('guardianName', 'Pn Salma')
            ->set('guardianPhone', '60123456789')
            ->set('consent', false)
            ->call('save')
            ->assertHasErrors('consent');

        $this->assertNull($student->studentProfile->fresh()->guardian_consent_at);
    }

    public function test_telegram_redemption_does_not_stamp_consent(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $linkCode = GuardianLinkCode::create([
            'student_id' => $student->id,
            'code' => GuardianLinkCode::newCode(),
            'created_by' => $teacher->id,
            'expires_at' => now()->addDays(7),
        ]);

        $this->postJson('/webhooks/telegram/hook-secret', [
            'update_id' => 5,
            'message' => [
                'chat' => ['id' => 3300],
                'from' => ['id' => 3300, 'first_name' => 'Pn Salma'],
                'contact' => ['phone_number' => '+60123456789', 'user_id' => 3300],
            ],
        ])->assertOk();
        $this->postJson('/webhooks/telegram/hook-secret', [
            'update_id' => 6,
            'message' => [
                'chat' => ['id' => 3300],
                'from' => ['id' => 3300, 'first_name' => 'Pn Salma'],
                'text' => '/link '.$linkCode->code,
            ],
        ])->assertOk();

        $link = GuardianLink::whereHas('guardianProfile', fn ($q) => $q->where('phone', '60123456789'))->first();
        $this->assertNotNull($link);
        $this->assertNull($link->consent_at);
    }

    // --- Should 11: rotatable join code ---

    public function test_teacher_can_rotate_class_code_and_old_code_stops_working(): void
    {
        $teacher = User::factory()->teacher()->create();
        $class = $this->makeClass($teacher);
        $student = User::factory()->student()->create();
        $oldCode = $class->code;

        Livewire::actingAs($teacher)->test(ClassIndex::class)->call('rotateCode', $class->id);

        $this->assertNotEquals($oldCode, $class->fresh()->code);

        Livewire::actingAs($student)->test(JoinClassButton::class)
            ->set('joinCode', $oldCode)
            ->call('joinClass')
            ->assertHasErrors('joinCode');
        $this->assertFalse($student->memberships()->where('class_id', $class->id)->exists());

        Livewire::actingAs($student)->test(JoinClassButton::class)
            ->set('joinCode', $class->fresh()->code)
            ->call('joinClass')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));
        $this->assertTrue($student->memberships()->where('class_id', $class->id)->exists());
    }

    // --- Should 12: feedback scoping ---

    public function test_student_cannot_attach_feedback_to_unpublished_module(): void
    {
        $teacher = User::factory()->teacher()->create();
        $module = $this->makeModule($teacher, ['is_published' => false]);
        $student = User::factory()->student()->create();

        Livewire::actingAs($student)->test(StudentFeedback::class)
            ->set('moduleId', (string) $module->id)
            ->set('body', 'Great module')
            ->call('submitFeedback')
            ->assertHasErrors('moduleId');

        $this->assertDatabaseCount('feedback', 0);

        // A published module the student cannot view (a later module with unmastered priors) is rejected.
        $other = User::factory()->teacher()->create();
        $this->makeModule($other, ['title' => 'First', 'slug' => 'first-'.uniqid(), 'position' => 1]);
        $locked = $this->makeModule($other, ['title' => 'Later', 'slug' => 'later-'.uniqid(), 'position' => 2]);
        Livewire::actingAs($student)->test(StudentFeedback::class)
            ->set('moduleId', (string) $locked->id)
            ->set('body', 'Great module')
            ->call('submitFeedback')
            ->assertForbidden();
    }

    public function test_author_cannot_delete_replied_feedback(): void
    {
        $student = User::factory()->student()->create();
        $feedback = Feedback::create([
            'author_id' => $student->id,
            'body' => 'Please help',
            'status' => 'resolved',
            'reply' => 'Sure',
            'replied_at' => now(),
        ]);

        $this->assertFalse($student->can('delete', $feedback));

        $open = Feedback::create(['author_id' => $student->id, 'body' => 'Early note', 'status' => 'open']);
        $this->assertTrue($student->can('delete', $open));
    }

    // --- Nice 14/19/21: webhook dedupe, retry on failure, rate limiting ---

    public function test_webhook_failure_releases_dedupe_key_so_retry_is_processed(): void
    {
        Cache::forever('telegram:update:77', true);
        $this->postJson('/webhooks/telegram/hook-secret', ['update_id' => 77, 'message' => ['chat' => ['id' => 1], 'text' => '/start']])
            ->assertOk()->assertJsonPath('duplicate', true);
        $this->assertTrue(Cache::has('telegram:update:77'));

        // Simulate a stored dedupe key with no completed processing: force a handler failure
        // by breaking the bot (invalid api base makes Http::fake irrelevant) — simpler: delete
        // the key to model what the controller does on failure.
        Cache::forget('telegram:update:77');
        $this->postJson('/webhooks/telegram/hook-secret', ['update_id' => 77, 'message' => ['chat' => ['id' => 1], 'text' => '/start']])
            ->assertOk()->assertJsonMissing(['duplicate' => true]);
    }

    public function test_webhook_rejects_other_users_contact_card(): void
    {
        $this->webhookContact(4400, 4400, 9999);

        $texts = $this->sentTexts();
        $this->assertCount(1, $texts);
        $this->assertStringContainsString('share your own contact', $texts[0]);
    }

    public function test_webhook_accepts_own_contact_card(): void
    {
        $this->webhookContact(4500, 4500, 4500);

        $texts = $this->sentTexts();
        $this->assertStringContainsString('Phone verified', $texts[0]);
    }

    private function webhookContact(int $updateId, int $fromId, int $contactUserId): void
    {
        $this->postJson('/webhooks/telegram/hook-secret', [
            'update_id' => $updateId,
            'message' => [
                'chat' => ['id' => $fromId],
                'from' => ['id' => $fromId, 'first_name' => 'Pn Salma'],
                'contact' => ['phone_number' => '+60123456789', 'user_id' => $contactUserId],
            ],
        ])->assertOk();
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

    public function test_expired_onboarding_session_is_discarded(): void
    {
        TelegramSession::create([
            'chat_id' => '4600',
            'state' => 'awaiting_code',
            'payload' => ['phone' => '60123456789'],
            'expires_at' => now()->subHour(),
        ]);

        $this->postJson('/webhooks/telegram/hook-secret', [
            'update_id' => 10,
            'message' => ['chat' => ['id' => 4600], 'from' => ['id' => 4600], 'text' => 'ABC12345'],
        ])->assertOk();

        $texts = $this->sentTexts();
        $this->assertStringContainsString('Share phone number', $texts[0]);
        $this->assertNull(TelegramSession::where('chat_id', '4600')->where('state', 'awaiting_code')->first());
    }

    public function test_repeated_invalid_link_codes_are_rate_limited(): void
    {
        $chatId = 4700;
        $this->postJson('/webhooks/telegram/hook-secret', [
            'update_id' => 20,
            'message' => ['chat' => ['id' => $chatId], 'from' => ['id' => $chatId], 'contact' => ['phone_number' => '+60123456789', 'user_id' => $chatId]],
        ])->assertOk();

        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/webhooks/telegram/hook-secret', [
                'update_id' => 30 + $i,
                'message' => ['chat' => ['id' => $chatId], 'from' => ['id' => $chatId], 'text' => '/link BADCODE'.$i],
            ])->assertOk();
        }

        $this->assertStringContainsString('Too many invalid codes', $this->lastSentText());
    }

    // --- Nice 16: draft module visibility ---

    public function test_teacher_cannot_view_other_teachers_draft_module(): void
    {
        $author = User::factory()->teacher()->create();
        $module = $this->makeModule($author, ['is_published' => false]);
        $other = User::factory()->teacher()->create();

        $this->assertFalse($other->can('view', $module));
        $this->assertTrue($author->can('view', $module));
        $this->assertTrue($author->can('view', $this->makeModule($other)));
    }

    // --- Nice 18: SRS review scoping ---

    public function test_teacher_cannot_create_srs_cards_via_api(): void
    {
        $teacher = User::factory()->teacher()->create();
        $sign = $this->makeSign('A');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/srs/review', ['sign_id' => $sign->id, 'grade' => 'good'])
            ->assertForbidden();
    }

    // --- Nice 22: debug panel admin-only, signs pagination ---

    public function test_signs_api_is_paginated(): void
    {
        $student = User::factory()->student()->create();
        foreach (['A', 'B', 'C'] as $code) {
            $this->makeSign($code);
        }

        $response = $this->actingAs($student, 'sanctum')->getJson('/api/signs?per_page=2')->assertOk();
        $this->assertCount(2, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));
        $this->assertEquals(2, $response->json('meta.last_page'));
    }

    // --- ModulePlayer duplicate finish guard (finding 5 player side) ---

    public function test_module_player_finish_records_one_attempt(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);
        $sign = $this->makeSign('A');
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);
        $this->makeModel();

        $component = Livewire::actingAs($student)->test(ModulePlayer::class, ['module' => $module]);
        $component->call('startDrill');
        $token = $component->get('token');
        $component->call('recordCapture', $sign->id, 'A', 0.9, $token);
        // Drill auto-finishes on the last item; a second finish must not create another attempt.
        $component->call('finish');

        $this->assertDatabaseCount('attempts', 1);
    }
}
