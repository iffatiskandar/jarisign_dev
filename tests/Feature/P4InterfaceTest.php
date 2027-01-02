<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Learn\ModulePlayer;
use App\Livewire\Learn\SignLibrary;
use App\Livewire\Messages\Index as MessagesIndex;
use App\Livewire\Student\Dashboard;
use App\Livewire\Student\JoinClassButton;
use App\Livewire\Student\Onboarding;
use App\Livewire\Student\StudentFeedback;
use App\Livewire\Teach\ClassMetrics;
use App\Models\Attempt;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Feedback;
use App\Models\GuardianLink;
use App\Models\Invite;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\ModuleAssignment;
use App\Models\Sign;
use App\Models\SignAsset;
use App\Models\Thread;
use App\Models\User;
use App\Services\Attempts\AttemptService;
use App\Services\Transcript\GlossTranscript;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class P4InterfaceTest extends TestCase
{
    use RefreshDatabase;

    private function makeSign(string $code = 'A'): Sign
    {
        return Sign::create([
            'code' => $code,
            'name' => "Letter {$code}",
            'gloss' => $code,
            'category' => 'alphabet',
            'model_class' => $code,
            'is_active' => true,
        ]);
    }

    private function makeModule(User $teacher, array $attributes = []): Module
    {
        return Module::create($attributes + [
            'title' => 'Alphabet',
            'slug' => 'alphabet',
            'position' => 1,
            'is_published' => true,
            'created_by' => $teacher->id,
        ]);
    }

    private function makeModel(string $key = 'static-mlp-int8-v1', bool $default = true): ModelRegistry
    {
        return ModelRegistry::create([
            'key' => $key,
            'version' => 'v1',
            'task' => 'static',
            'vocabulary' => 'fingerspelling_numbers',
            'model' => 'mlp',
            'quant' => str_contains($key, 'int8') ? 'int8' : 'fp32',
            'path' => 'v1/mlp/model_int8.onnx',
            'sha256' => str_repeat('a', 64),
            'size_bytes' => 80962,
            'temperature' => 0.93,
            'metrics' => ['test' => ['macro_f1' => 0.98]],
            'is_default' => $default,
            'published_at' => now(),
        ]);
    }

    private function makeClass(User $teacher, string $name = 'Form 1 Bestari'): ClassRoom
    {
        return ClassRoom::create([
            'teacher_id' => $teacher->id,
            'name' => $name,
            'code' => ClassRoom::newCode(),
        ]);
    }

    public function test_landing_page_shows_hero_without_decorative_bands(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Start Learning')
            ->assertDontSee('horizon-band', false)
            ->assertDontSee('starfield', false)
            ->assertDontSee('halftone', false)
            ->assertDontSee('hand-art', false)
            ->assertDontSee('placeholder motif');
    }

    public function test_student_onboarding_saves_guardian_and_consent(): void
    {
        $student = User::factory()->student()->create();

        Livewire::actingAs($student)
            ->test(Onboarding::class)
            ->assertSet('onboarded', false)
            ->assertDontSee('Starting level')
            ->set('guardianName', 'Pn Salma')
            ->set('guardianPhone', '60123456789')
            ->set('guardianRelation', 'Mother')
            ->set('consent', true)
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('onboarded', true)
            ->assertSee('Onboarding saved.');

        $profile = $student->studentProfile()->firstOrFail();
        $this->assertNotNull($profile->guardian_consent_at);
        $this->assertTrue($profile->hasCompletedOnboarding());
        $this->assertDatabaseHas('guardian_profiles', ['name' => 'Pn Salma', 'phone' => '60123456789']);
        $this->assertDatabaseCount('guardian_links', 1);
        $this->assertNotNull(GuardianLink::firstOrFail()->consent_at);

        Livewire::actingAs($student)
            ->test(Onboarding::class)
            ->set('guardianName', 'Pn Salma')
            ->set('guardianPhone', '')
            ->call('save')
            ->assertHasErrors('guardianPhone');

        $guardian = User::factory()->teacher()->create();
        $this->actingAs($guardian)->get(route('learn.onboarding'))->assertForbidden();
    }

    public function test_dashboard_shows_progress_map_and_student_joins_class_by_code(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $first = $this->makeModule($teacher, ['title' => 'Alphabet', 'slug' => 'alphabet', 'position' => 1]);
        $this->makeModule($teacher, ['title' => 'Numbers', 'slug' => 'numbers', 'position' => 2]);
        $class = $this->makeClass($teacher);
        Invite::create([
            'class_id' => $class->id,
            'code' => 'INVITE01',
            'created_by' => $teacher->id,
            'expires_at' => now()->addDay(),
        ]);

        $response = $this->actingAs($student)->get(route('dashboard'));
        $response->assertOk()
            ->assertSee('Progress map')
            ->assertSeeInOrder(['Mastered', 'In Progress', 'Unlocked', 'Locked'])
            ->assertDontSee('Constellation progress map')
            ->assertSee('Alphabet')
            ->assertSee('Numbers')
            ->assertDontSee('available')
            ->assertSee('unlocked')
            ->assertSee('locked')
            ->assertSee('Finish')
            ->assertSee(route('learn.onboarding'), false);

        Livewire::actingAs($student)
            ->test(JoinClassButton::class)
            ->call('toggle')
            ->assertSet('open', true)
            ->set('joinCode', 'invite01')
            ->call('joinClass')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('class_members', ['class_id' => $class->id, 'student_id' => $student->id]);
        $this->assertNotNull(Invite::where('code', 'INVITE01')->firstOrFail()->used_at);

        Livewire::actingAs($student)
            ->test(JoinClassButton::class)
            ->set('joinCode', 'NOPE')
            ->call('joinClass')
            ->assertHasErrors('joinCode');

        Attempt::create([
            'user_id' => $student->id,
            'module_id' => $first->id,
            'score' => 90,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'completed_at' => now(),
        ]);

        Livewire::actingAs($student)
            ->test(Dashboard::class)
            ->assertSee('mastered')
            ->assertSee('90%');
    }

    public function test_module_player_records_attempt_scores_and_renders_transcript(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $this->makeModel();
        $signA = $this->makeSign('A');
        $signB = $this->makeSign('B');
        $module = $this->makeModule($teacher);
        $module->items()->create(['sign_id' => $signA->id, 'position' => 1]);
        $module->items()->create(['sign_id' => $signB->id, 'position' => 2]);

        $this->actingAs($student)->get(route('learn.modules.play', $module))
            ->assertOk()
            ->assertSee('Start reinforcement');

        $component = Livewire::actingAs($student)
            ->test(ModulePlayer::class, ['module' => $module])
            ->call('startDrill')
            ->assertSet('phase', 'drill')
            ->assertSee('data-capture', false)
            ->assertSee('data-capture-prompt', false)
            ->assertSee('data-expected="A"', false)
            ->assertSee('Hint')
            ->assertSee('images/signs/a.png')
            ->assertDontSee('Sign 1 of 2')
            ->assertDontSee('recorded')
            ->assertSet('modelVersion', 'static-mlp-int8-v1');

        $token = $component->get('token');
        $component->call('recordCapture', $signA->id, 'A', 0.95, 'stale-token')
            ->assertSet('index', 0);

        $component->call('recordCapture', $signA->id, 'A', 0.95, $token)
            ->assertSet('index', 1);

        $nextToken = $component->get('token');
        $component->call('recordMiss', $signB->id, 'A', 0.9, $nextToken)
            ->assertSet('index', 1)
            ->assertSet('misses.'.$signB->id, 1)
            ->assertSee('not yet. Keep trying B');

        $component->call('recordCapture', $signB->id, 'B', 0.95, $nextToken)
            ->assertSet('phase', 'result')
            ->assertSet('result.total', 2)
            ->assertSet('result.correct_count', 2)
            ->assertSet('result.first_try_correct', 1)
            ->assertSet('result.reinforced', 1)
            ->assertSet('result.passed', true)
            ->assertSee('Gloss transcript')
            ->assertSee('correct')
            ->assertSee('try 2');

        $attempt = Attempt::with('frames')->firstOrFail();
        $this->assertSame($student->id, $attempt->user_id);
        $this->assertSame(100.0, $attempt->score);
        $this->assertSame('static-mlp-int8-v1', $attempt->model_version);
        $this->assertCount(2, $attempt->frames);
        $this->assertSame($signA->id, $attempt->frames[0]->prediction['sign_id']);
        $this->assertIsInt($attempt->frames[0]->prediction['at']);
        $this->assertSame(2, $attempt->frames[1]->prediction['attempts']);
        $this->assertSame('A', $attempt->frames[1]->prediction['first_predicted']);
        $this->assertFalse($attempt->frames[1]->prediction['first_try_correct']);
        $this->assertDatabaseCount('srs_cards', 2);
        $this->assertDatabaseHas('srs_cards', ['user_id' => $student->id, 'sign_id' => $signB->id, 'last_grade' => 'hard']);

        $lines = app(GlossTranscript::class)->forAttempt($attempt);
        $this->assertSame('A', $lines[0]['gloss']);
        $this->assertTrue($lines[0]['correct']);
        $this->assertSame('B', $lines[1]['gloss']);
        $this->assertTrue($lines[1]['correct']);
        $this->assertSame(2, $lines[1]['attempts']);
        $this->assertSame('A', $lines[1]['first_predicted']);
        $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', $lines[0]['timestamp']);
    }

    public function test_module_player_requires_model_registry_and_allows_skip(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $sign = $this->makeSign('C');
        $module = $this->makeModule($teacher, ['title' => 'No model', 'slug' => 'no-model']);
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);

        Livewire::actingAs($student)
            ->test(ModulePlayer::class, ['module' => $module])
            ->call('startDrill')
            ->call('skip')
            ->assertSet('phase', 'drill')
            ->assertSet('error', fn ($error) => $error !== '');

        $this->assertDatabaseCount('attempts', 0);

        $this->makeModel();
        Livewire::actingAs($student)
            ->test(ModulePlayer::class, ['module' => $module])
            ->call('startDrill')
            ->call('skip')
            ->assertSet('phase', 'result')
            ->assertSet('result.score', 0.0);

        $this->assertSame('-', Attempt::firstOrFail()->frames()->firstOrFail()->prediction['label']);
    }

    public function test_assignment_pinned_model_is_enforced_in_player(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $this->makeModel('static-mlp-fp32-v1', false);
        $this->makeModel('static-mlp-int8-v1', true);
        $sign = $this->makeSign('A');
        $module = $this->makeModule($teacher);
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);
        $class = $this->makeClass($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);
        ModuleAssignment::create([
            'module_id' => $module->id,
            'class_id' => $class->id,
            'assigned_by' => $teacher->id,
            'unlock_threshold' => 80,
            'required_model_version' => 'static-mlp-fp32-v1',
        ]);

        $component = Livewire::actingAs($student)
            ->test(ModulePlayer::class, ['module' => $module])
            ->assertSet('modelVersion', 'static-mlp-fp32-v1')
            ->call('startDrill')
            ->assertSee('static-mlp-fp32-v1')
            ->assertDontSee('Pinned to')
            ->assertSee('static-mlp-int8-v1');

        $component->call('captureModel', 'static-mlp-int8-v1')
            ->assertSet('modelVersion', 'static-mlp-fp32-v1');
    }

    public function test_metrics_page_shows_attempt_stats_and_gloss_transcripts(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $sign = $this->makeSign('A');
        $module = $this->makeModule($teacher);
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);

        $attempt = Attempt::create([
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => 88,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
        $attempt->frames()->create([
            'frame_index' => 0,
            'prediction' => ['label' => 'A', 'correct' => true, 'sign_id' => $sign->id, 'at' => 12],
            'confidence' => 0.97,
            'model_version' => 'static-mlp-int8-v1',
            'created_at' => now(),
        ]);

        $this->actingAs($student)->get(route('learn.metrics'))
            ->assertOk()
            ->assertSee('88.0%')
            ->assertSee('Attempts')
            ->assertSee('Average')
            ->assertSee('Best')
            ->assertSee('Passed')
            ->assertSee('Attempts &amp; gloss transcripts', false)
            ->assertSee('Alphabet')
            ->assertSee('88% · passed · static-mlp-int8-v1')
            ->assertSee('Gloss transcript')
            ->assertDontSee('Due reviews')
            ->assertDontSee('SRS cards')
            ->assertDontSee('Due now');

        $this->actingAs($teacher)->get(route('learn.metrics'))->assertForbidden();

        $lines = app(GlossTranscript::class)->forAttempt($attempt);
        $this->assertSame('00:12', $lines[0]['timestamp']);
        $this->assertSame('A', $lines[0]['gloss']);
        $this->assertSame(0.97, $lines[0]['confidence']);
    }

    public function test_teacher_can_view_metrics_for_students_in_their_classes(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create(['name' => 'Aisyah']);
        $otherStudent = User::factory()->student()->create(['name' => 'Other Student']);
        $module = $this->makeModule($teacher, ['title' => 'Alphabet']);
        $class = $this->makeClass($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);

        $attempt = Attempt::create([
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => 88,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
        $attempt->frames()->create([
            'frame_index' => 0,
            'prediction' => ['label' => 'A', 'correct' => true],
            'confidence' => 0.9,
            'model_version' => 'static-mlp-int8-v1',
            'created_at' => now(),
        ]);

        $this->actingAs($teacher)->get(route('teach.students.metrics', $student))
            ->assertOk()
            ->assertSee('Metrics for Aisyah')
            ->assertSee('88.0%')
            ->assertSee('Alphabet')
            ->assertSee('Gloss transcript');

        $this->actingAs($teacher)->get(route('teach.students.metrics', $otherStudent))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teach.students.metrics', $student))->assertForbidden();
        $this->actingAs($student)->get(route('teach.students.metrics', $otherStudent))->assertForbidden();
        $this->actingAs($admin)->get(route('teach.students.metrics', $otherStudent))
            ->assertOk()
            ->assertSee('Metrics for Other Student');
        $this->actingAs($student)->get(route('learn.metrics'))
            ->assertOk()
            ->assertSee('My metrics')
            ->assertDontSee('Metrics for');
    }

    public function test_sign_library_filters_and_renders_diagram_and_media_slots(): void
    {
        $sign = $this->makeSign('A');
        $this->makeSign('B');
        Sign::create([
            'code' => '1',
            'name' => 'Number 1',
            'gloss' => '1',
            'category' => 'number',
            'model_class' => '1',
            'is_active' => true,
        ]);
        SignAsset::create([
            'sign_id' => $sign->id,
            'kind' => 'video',
            'disk' => 'local',
            'path' => 'signs/A.mp4',
            'mime' => 'video/mp4',
            'meta' => ['variant' => 'MSL'],
        ]);

        $this->get(route('library.index'))
            ->assertOk()
            ->assertSee('Sign library')
            ->assertSee('Letter A')
            ->assertDontSee('All levels')
            ->assertDontSee('variant: MSL')
            ->assertDontSee('<video', false);

        Livewire::test(SignLibrary::class)
            ->set('q', 'Letter B')
            ->assertSee('Letter B')
            ->assertDontSee('Letter A')
            ->set('q', '')
            ->set('category', 'number')
            ->assertSee('Number 1')
            ->assertDontSee('Letter B')
            ->call('clearFilters')
            ->assertSet('category', '')
            ->assertSee('Letter A');
    }

    public function test_teacher_sees_class_metrics_and_exports_csv(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create(['name' => 'Aisyah', 'email' => 'aisyah@example.test']);
        $otherTeacher = User::factory()->teacher()->create();
        $this->makeModel();
        $module = $this->makeModule($teacher, ['title' => 'Alphabet']);
        $class = $this->makeClass($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);
        ModuleAssignment::create([
            'module_id' => $module->id,
            'class_id' => $class->id,
            'assigned_by' => $teacher->id,
            'unlock_threshold' => 80,
        ]);

        $attempt = Attempt::create([
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => 85,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);
        $attempt->frames()->create([
            'frame_index' => 0,
            'prediction' => ['label' => 'A', 'correct' => true],
            'confidence' => 0.9,
            'model_version' => 'static-mlp-int8-v1',
            'created_at' => now(),
        ]);

        $this->actingAs($teacher)->get(route('teach.classes.metrics', $class))
            ->assertOk()
            ->assertSee('Aisyah')
            ->assertSee('85')
            ->assertSee('Alphabet')
            ->assertSee(route('teach.students.metrics', $student), false)
            ->assertSee('Export CSV')
            ->assertDontSee('Export JSON');

        Livewire::actingAs($teacher)
            ->test(ClassMetrics::class, ['class' => $class])
            ->assertSee('Session transcript')
            ->assertSee('correct');

        $csv = $this->actingAs($teacher)->get(route('teach.classes.export', [$class, 'csv']));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('aisyah@example.test', $csv->streamedContent());
        $this->assertStringContainsString('Alphabet', $csv->streamedContent());

        $this->actingAs($otherTeacher)->get(route('teach.classes.metrics', $class))->assertForbidden();
        $this->actingAs($otherTeacher)->get(route('teach.classes.export', [$class, 'csv']))->assertForbidden();
        $this->actingAs($student)->get(route('teach.classes.metrics', $class))->assertForbidden();
        $this->actingAs($student)->get(route('teach.classes.export', [$class, 'csv']))->assertForbidden();
        $this->actingAs($teacher)->get(route('teach.classes.export', [$class, 'json']))->assertNotFound();
        $this->actingAs($teacher)->get(route('teach.classes.export', [$class, 'pdf']))->assertNotFound();
        auth()->logout();
        $this->get(route('teach.classes.metrics', $class))->assertRedirect('/login');
    }

    public function test_debug_panel_is_limited_to_admins(): void
    {
        $this->makeModel();
        $teacher = User::factory()->teacher()->create();
        $admin = User::factory()->admin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($teacher)->get(route('teach.debug'))->assertForbidden();

        $this->actingAs($admin)->get(route('teach.debug'))
            ->assertOk()
            ->assertSee('Debug panel')
            ->assertSee('data-debug="1"', false)
            ->assertSee('data-capture-topk', false)
            ->assertSee('data-debug-fps', false)
            ->assertSee('static-mlp-int8-v1');

        $this->actingAs($student)->get(route('teach.debug'))->assertForbidden();
    }

    public function test_chat_threads_are_scoped_to_student_creator_and_class_teacher(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $parent = User::factory()->create(['role' => Role::Parent]);
        $class = $this->makeClass($teacher);
        ClassMember::create(['class_id' => $class->id, 'student_id' => $student->id, 'status' => 'active', 'joined_at' => now()]);

        $this->actingAs($parent)->get(route('messages.index'))->assertForbidden();

        Livewire::actingAs($student)
            ->test(MessagesIndex::class)
            ->set('newClassId', (string) $class->id)
            ->set('newSubject', 'How do I sign A?')
            ->set('newBody', 'I struggle with the thumb position.')
            ->call('createThread')
            ->assertHasNoErrors()
            ->assertSee('How do I sign A?');

        $thread = Thread::with('messages')->firstOrFail();
        $this->assertSame($student->id, $thread->created_by);
        $this->assertCount(1, $thread->messages);

        Livewire::actingAs($teacher)
            ->test(MessagesIndex::class)
            ->assertSee('How do I sign A?')
            ->call('openThread', $thread->id)
            ->assertSee('I struggle with the thumb position.')
            ->set('replyBody', 'Keep the thumb tucked!')
            ->call('reply')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('messages', 2);
        $this->assertNotNull($thread->messages()->where('sender_id', $student->id)->firstOrFail()->read_at);

        $classmate = User::factory()->student()->create();
        ClassMember::create(['class_id' => $class->id, 'student_id' => $classmate->id, 'status' => 'active', 'joined_at' => now()]);
        Livewire::actingAs($classmate)
            ->test(MessagesIndex::class)
            ->assertSee('How do I sign A?')
            ->call('openThread', $thread->id)
            ->set('replyBody', 'Same question here.')
            ->call('reply')
            ->assertHasNoErrors();
        $this->assertDatabaseCount('messages', 3);

        Livewire::actingAs($otherTeacher)
            ->test(MessagesIndex::class)
            ->assertDontSee('How do I sign A?')
            ->call('openThread', $thread->id)
            ->assertForbidden();

        Livewire::actingAs($otherStudent)
            ->test(MessagesIndex::class)
            ->call('openThread', $thread->id)
            ->assertForbidden();

        Livewire::actingAs($otherStudent)
            ->test(MessagesIndex::class)
            ->set('newClassId', (string) $class->id)
            ->set('newSubject', 'Nope')
            ->set('newBody', 'Not in this class')
            ->call('createThread')
            ->assertForbidden();

        $this->assertDatabaseCount('threads', 1);
    }

    public function test_only_admin_publishes_system_wide_broadcasts_and_everyone_can_reply(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $parent = User::factory()->create(['role' => Role::Parent]);

        Livewire::actingAs($admin)
            ->test(MessagesIndex::class)
            ->set('newClassId', 'system')
            ->set('newSubject', 'System maintenance')
            ->set('newBody', 'The app will be updated tonight.')
            ->call('createThread')
            ->assertHasNoErrors()
            ->assertSee('System maintenance');

        $thread = Thread::firstOrFail();
        $this->assertNull($thread->class_id);
        $this->assertSame('system', $thread->scope);

        foreach ([$teacher, $student] as $viewer) {
            Livewire::actingAs($viewer)
                ->test(MessagesIndex::class)
                ->assertSee('System maintenance')
                ->call('openThread', $thread->id)
                ->set('replyBody', 'Noted.')
                ->call('reply')
                ->assertHasNoErrors();
        }
        $this->assertDatabaseCount('messages', 3);

        Livewire::actingAs($teacher)
            ->test(MessagesIndex::class)
            ->set('newClassId', 'system')
            ->set('newSubject', 'Not allowed')
            ->set('newBody', 'Teacher broadcast')
            ->call('createThread')
            ->assertForbidden();
        $this->assertDatabaseCount('threads', 1);

        $this->actingAs($parent)->get(route('messages.index'))->assertForbidden();
    }

    public function test_web_session_model_registry_route_serves_models_to_browser_widget(): void
    {
        $student = User::factory()->student()->create();
        $model = $this->makeModel();

        $this->get(route('learn.models'))->assertRedirect('/login');

        $this->actingAs($student)->getJson(route('learn.models'))
            ->assertOk()
            ->assertJsonPath('data.0.key', $model->key)
            ->assertJsonPath('data.0.is_default', true)
            ->assertJsonPath('data.0.url', fn (string $url) => str_contains($url, '/models/'.$model->id.'/file'))
            ->assertJsonStructure(['classes', 'data' => [['key', 'url', 'temperature', 'is_default']]]);
    }

    public function test_attempt_service_accepts_optional_frame_timestamps_from_api(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $this->makeModel();
        $sign = $this->makeSign('A');
        $module = $this->makeModule($teacher);
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);

        $result = app(AttemptService::class)->record($student, [
            'module_id' => $module->id,
            'model_version' => 'static-mlp-int8-v1',
            'responses' => [
                ['sign_id' => $sign->id, 'predicted' => 'A', 'confidence' => 0.9, 'at' => 7],
            ],
        ]);

        $this->assertSame(7, $result['attempt']->frames()->firstOrFail()->prediction['at']);
        $this->assertSame('00:07', app(GlossTranscript::class)->forAttempt($result['attempt'])[0]['timestamp']);
    }

    public function test_locked_module_is_forbidden_until_previous_is_mastered_or_assigned(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $first = $this->makeModule($teacher, ['title' => 'Alphabet', 'slug' => 'alphabet', 'position' => 1]);
        $second = $this->makeModule($teacher, ['title' => 'Numbers', 'slug' => 'numbers', 'position' => 2]);

        $this->actingAs($student)->get(route('learn.modules.show', $first))->assertOk();
        $this->actingAs($student)->get(route('learn.modules.show', $second))->assertForbidden();

        Attempt::create([
            'user_id' => $student->id,
            'module_id' => $first->id,
            'score' => 90,
            'passed' => true,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
            'completed_at' => now(),
        ]);
        $this->actingAs($student)->get(route('learn.modules.show', $second))->assertOk();

        $assigned = User::factory()->student()->create();
        ModuleAssignment::create([
            'module_id' => $second->id,
            'student_id' => $assigned->id,
            'assigned_by' => $teacher->id,
            'unlock_threshold' => 80,
        ]);
        $this->actingAs($assigned)->get(route('learn.modules.show', $second))->assertOk();
    }

    public function test_module_player_state_cannot_be_tampered_from_the_client(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $this->makeModel();
        $module = $this->makeModule($teacher);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($student)
            ->test(ModulePlayer::class, ['module' => $module])
            ->call('startDrill')
            ->set('responses', [['sign_id' => 1, 'predicted' => 'A']]);
    }

    public function test_student_feedback_page_is_scoped_to_author(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        Feedback::create([
            'author_id' => $student->id,
            'subject' => 'Camera question',
            'body' => 'Where do I stand?',
            'status' => 'resolved',
            'reply' => 'Stand one metre back.',
            'replied_by' => $teacher->id,
            'replied_at' => now(),
        ]);

        Livewire::actingAs($student)
            ->test(StudentFeedback::class)
            ->assertSee('Camera question')
            ->assertSee('Teacher reply')
            ->assertSee('Stand one metre back.');
    }
}
