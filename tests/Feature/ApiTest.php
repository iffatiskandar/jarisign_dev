<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\ModelRegistry;
use App\Models\Module;
use App\Models\Sign;
use App\Models\SrsCard;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private function makeSign(string $code = 'A', array $attributes = []): Sign
    {
        return Sign::create($attributes + [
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

    private function makeModel(string $key = 'static-mlp-int8-v1', bool $default = true): ModelRegistry
    {
        return ModelRegistry::create([
            'key' => $key,
            'version' => 'v1',
            'task' => 'static',
            'vocabulary' => 'fingerspelling_numbers',
            'model' => 'mlp',
            'quant' => 'int8',
            'path' => 'v1/mlp/model_int8.onnx',
            'sha256' => str_repeat('a', 64),
            'size_bytes' => 80962,
            'temperature' => 0.8416406058967801,
            'is_default' => $default,
        ]);
    }

    private function tokenFor(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /** RequestGuard caches its user across test requests; reset when switching bearer tokens. */
    private function switchToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withToken($token);
    }

    public function test_attempt_endpoint_scores_srs_and_exposes_metrics_end_to_end(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher, ['unlock_threshold' => 75]);
        $signA = $this->makeSign('A');
        $signB = $this->makeSign('B');
        $module->items()->create(['sign_id' => $signA->id, 'position' => 1]);
        $module->items()->create(['sign_id' => $signB->id, 'position' => 2]);
        $this->makeModel();

        $response = $this->withToken($this->tokenFor($student))->postJson('/api/attempts', [
            'module_id' => $module->id,
            'model_version' => 'static-mlp-int8-v1',
            'score' => 100, // client-supplied scores are ignored
            'responses' => [
                [
                    'sign_id' => $signA->id,
                    'predicted' => 'A',
                    'confidence' => 0.95,
                    'landmarks' => array_fill(0, 126, 0.1),
                ],
                ['sign_id' => $signB->id, 'predicted' => 'C', 'confidence' => 0.4],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('attempt.score', 50)
            ->assertJsonPath('attempt.passed', false)
            ->assertJsonPath('threshold', 75)
            ->assertJsonPath('correct_count', 1)
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'srs');

        $attemptId = $response->json('attempt.id');
        $this->assertDatabaseHas('attempts', [
            'id' => $attemptId,
            'user_id' => $student->id,
            'module_id' => $module->id,
            'score' => 50,
            'passed' => false,
            'status' => 'completed',
            'model_version' => 'static-mlp-int8-v1',
        ]);
        $this->assertDatabaseCount('attempt_frames', 2);
        $this->assertDatabaseCount('srs_cards', 2);
        $this->assertDatabaseCount('srs_reviews', 2);

        $good = SrsCard::where('user_id', $student->id)->where('sign_id', $signA->id)->firstOrFail();
        $again = SrsCard::where('user_id', $student->id)->where('sign_id', $signB->id)->firstOrFail();
        $this->assertSame('good', $good->last_grade);
        $this->assertSame('again', $again->last_grade);
        $this->assertSame(1, (int) $again->reps, 'new card reviewed once');
        $this->assertTrue($again->due_at->isFuture());

        $token = $this->tokenFor($student);
        $this->withToken($token)->getJson('/api/metrics/me')
            ->assertOk()
            ->assertJsonPath('attempts_count', 1)
            ->assertJsonPath('average_score', 50)
            ->assertJsonPath('passed_count', 0)
            ->assertJsonPath('srs_cards_count', 2)
            ->assertJsonPath('srs_due_count', 0);

        $this->withToken($token)->getJson('/api/attempts')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $attemptId);

        $this->withToken($token)->getJson("/api/attempts/{$attemptId}")
            ->assertOk()
            ->assertJsonCount(2, 'data.frames')
            ->assertJsonPath('data.frames.0.prediction.correct', true);

        $other = User::factory()->student()->create();
        $this->switchToken($this->tokenFor($other))->getJson("/api/attempts/{$attemptId}")->assertForbidden();
    }

    public function test_attempt_scoring_uses_assessment_threshold_and_validates_boundaries(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $module = $this->makeModule($teacher);
        $sign = $this->makeSign('A');
        $module->items()->create(['sign_id' => $sign->id, 'position' => 1]);
        $otherModule = $this->makeModule($teacher, ['slug' => 'other']);
        $otherSign = $this->makeSign('Z');
        $otherModule->items()->create(['sign_id' => $otherSign->id, 'position' => 1]);
        $this->makeModel();
        $assessment = Assessment::create([
            'module_id' => $module->id,
            'title' => 'Check',
            'type' => 'drill',
            'pass_threshold' => 50,
        ]);
        $token = $this->tokenFor($student);

        $this->postJson('/api/attempts', [])->assertUnauthorized();
        $this->switchToken($this->tokenFor(User::factory()->teacher()->create()))
            ->postJson('/api/attempts', [])->assertForbidden();

        $valid = [
            'module_id' => $module->id,
            'assessment_id' => $assessment->id,
            'model_version' => 'static-mlp-int8-v1',
            'responses' => [['sign_id' => $sign->id, 'predicted' => 'A']],
        ];

        $this->switchToken($token)->postJson('/api/attempts', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['module_id', 'model_version', 'responses']);
        $this->withToken($token)->postJson('/api/attempts', array_replace($valid, ['model_version' => 'missing-model']))
            ->assertUnprocessable()->assertJsonValidationErrors('model_version');
        $this->withToken($token)->postJson('/api/attempts', array_replace($valid, [
            'responses' => [['sign_id' => $otherSign->id, 'predicted' => 'Z']],
        ]))->assertUnprocessable()->assertJsonValidationErrors('responses');
        $this->withToken($token)->postJson('/api/attempts', array_replace($valid, [
            'responses' => [['sign_id' => $sign->id]],
        ]))->assertUnprocessable()->assertJsonValidationErrors('responses.0.predicted');

        $this->assertDatabaseCount('attempts', 0);
        $this->assertDatabaseCount('srs_cards', 0);

        $hiddenModule = $this->makeModule($teacher, ['slug' => 'hidden', 'is_published' => false]);
        $hiddenSign = $this->makeSign('H');
        $hiddenModule->items()->create(['sign_id' => $hiddenSign->id, 'position' => 1]);
        $this->withToken($token)->postJson('/api/attempts', array_replace($valid, [
            'module_id' => $hiddenModule->id,
            'assessment_id' => null,
            'responses' => [['sign_id' => $hiddenSign->id, 'predicted' => 'H']],
        ]))->assertForbidden();
        $this->assertDatabaseCount('attempts', 0);

        $this->withToken($token)->postJson('/api/attempts', $valid)
            ->assertCreated()
            ->assertJsonPath('attempt.score', 100)
            ->assertJsonPath('attempt.passed', true)
            ->assertJsonPath('threshold', 50);
    }

    public function test_srs_review_schedules_cards_and_due_lists_only_due_cards(): void
    {
        $student = User::factory()->student()->create();
        $sign = $this->makeSign('A');
        $token = $this->tokenFor($student);

        $this->withToken($token)->postJson('/api/srs/review', ['sign_id' => $sign->id, 'grade' => 'impossible'])
            ->assertUnprocessable()->assertJsonValidationErrors('grade');

        $first = $this->withToken($token)->postJson('/api/srs/review', ['sign_id' => $sign->id, 'grade' => 'good'])
            ->assertOk()
            ->assertJsonPath('card.last_grade', 'good')
            ->assertJsonPath('card.reps', 1)
            ->assertJsonPath('review.grade', 'good');
        $this->assertEqualsWithDelta(2.5, $first->json('card.stability'), 0.001);
        $this->assertEqualsWithDelta(2.5, $first->json('review.interval_days'), 0.001);

        $second = $this->withToken($token)->postJson('/api/srs/review', ['sign_id' => $sign->id, 'grade' => 'easy'])
            ->assertOk()
            ->assertJsonPath('card.reps', 2)
            ->assertJsonPath('card.last_grade', 'easy');
        $this->assertEqualsWithDelta(7.5, $second->json('card.stability'), 0.001);
        $this->assertDatabaseCount('srs_cards', 1);
        $this->assertDatabaseCount('srs_reviews', 2);

        $this->withToken($token)->getJson('/api/srs/due')->assertOk()->assertJsonCount(0, 'data');

        $card = SrsCard::where('user_id', $student->id)->where('sign_id', $sign->id)->firstOrFail();
        $card->update(['due_at' => now()->subMinute()]);

        $this->withToken($token)->getJson('/api/srs/due')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.sign.id', $sign->id);
    }

    public function test_infer_static_proxies_to_sidecar_with_model_key_and_sequence_is_stubbed(): void
    {
        config([
            'services.infer.url' => 'http://sidecar.test',
            'services.infer.token' => 'side-token',
            'services.infer.timeout' => 3,
        ]);
        $this->makeModel();
        $student = User::factory()->student()->create();
        $token = $this->tokenFor($student);

        $this->postJson('/api/infer/static', ['landmarks' => array_fill(0, 126, 0.0)])->assertUnauthorized();

        $this->withToken($token)->postJson('/api/infer/static', ['landmarks' => [1, 2, 3]])->assertUnprocessable();
        $this->withToken($token)->postJson('/api/infer/static', [
            'landmarks' => array_fill(0, 126, 0.0),
            'model_key' => 'nope',
        ])->assertUnprocessable()->assertJsonValidationErrors('model_key');

        $mode = 'ok';
        Http::fake(function (Request $request) use (&$mode) {
            if ($mode === 'error') {
                return Http::response(['error' => 'boom'], 500);
            }
            if ($mode === 'down') {
                throw new ConnectionException('sidecar down');
            }

            return Http::response([
                'model_key' => 'static-mlp-int8-v1',
                'top' => ['label' => 'A', 'p' => 0.9],
                'top3' => [['label' => 'A', 'p' => 0.9]],
                'latency_ms' => 4.2,
            ]);
        });

        $this->withToken($token)->postJson('/api/infer/static', ['landmarks' => array_fill(0, 126, 0.25)])
            ->assertOk()
            ->assertJsonPath('top.label', 'A')
            ->assertJsonPath('model_key', 'static-mlp-int8-v1');

        Http::assertSent(fn (Request $request) => $request->url() === 'http://sidecar.test/infer/static'
            && $request->hasHeader('Authorization', 'Bearer side-token')
            && $request['model_key'] === 'static-mlp-int8-v1'
            && count($request['landmarks']) === 126
            && $request['landmarks'][0] === 0.25);

        $mode = 'error';
        $this->withToken($token)->postJson('/api/infer/static', ['landmarks' => array_fill(0, 126, 0.0)])
            ->assertStatus(502)
            ->assertJsonPath('upstream_status', 500);

        $mode = 'down';
        $this->withToken($token)->postJson('/api/infer/static', ['landmarks' => array_fill(0, 126, 0.0)])
            ->assertStatus(503);

        $this->withToken($token)->postJson('/api/infer/sequence', [])
            ->assertStatus(501)
            ->assertJsonPath('message', 'Sequence inference is a v1.5 feature.');
    }

    public function test_infer_static_returns_service_unavailable_without_a_default_model(): void
    {
        $student = User::factory()->student()->create();
        $this->makeModel('static-cnn-fp32-v1', false);

        $this->withToken($this->tokenFor($student))->postJson('/api/infer/static', [
            'landmarks' => array_fill(0, 126, 0.0),
        ])->assertStatus(503)->assertJsonPath('message', 'No inference model is configured.');
    }
}
