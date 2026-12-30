<?php

namespace Tests\Feature;

use App\Models\ModelRegistry;
use App\Models\Sign;
use App\Models\SignAsset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AssetsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSign(array $attributes = []): Sign
    {
        return Sign::create($attributes + [
            'code' => 'A',
            'name' => 'Letter A',
            'gloss' => 'A',
            'category' => 'alphabet',
            'level' => 'L1',
            'model_class' => 'A',
        ]);
    }

    private function makeModel(array $attributes = []): ModelRegistry
    {
        return ModelRegistry::create($attributes + [
            'key' => 'static-mlp-int8-v1',
            'version' => 'v1',
            'task' => 'static',
            'vocabulary' => 'fingerspelling_numbers',
            'model' => 'mlp',
            'quant' => 'int8',
            'path' => 'v1/mlp/model_int8.onnx',
            'sha256' => str_repeat('b', 64),
            'size_bytes' => 80962,
            'temperature' => 0.8416406058967801,
            'is_default' => true,
        ]);
    }

    public function test_signs_api_returns_short_lived_signed_asset_urls_that_serve_local_files(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('signs/a.png', 'png-bytes');

        $sign = $this->makeSign();
        $asset = SignAsset::create([
            'sign_id' => $sign->id,
            'kind' => 'diagram',
            'disk' => 'local',
            'path' => 'signs/a.png',
            'mime' => 'image/png',
        ]);

        $this->getJson('/api/signs')->assertUnauthorized();
        $this->getJson('/api/models')->assertUnauthorized();

        $this->actingAs(User::factory()->student()->create());

        $response = $this->getJson('/api/signs')
            ->assertOk()
            ->assertJsonPath('data.0.id', $sign->id)
            ->assertJsonPath('data.0.assets.0.id', $asset->id);

        $url = $response->json('data.0.assets.0.url');
        $expiresAt = Carbon::parse($response->json('data.0.assets.0.expires_at'));

        $this->assertStringContainsString("/assets/signs/{$asset->id}", $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertTrue($expiresAt->between(now()->addMinutes(14), now()->addMinutes(16)));

        $served = $this->get($url)->assertOk();
        $this->assertSame('png-bytes', $served->baseResponse->getFile()->getContent());
        $served->assertHeader('content-type', 'image/png');

        $this->get("/assets/signs/{$asset->id}")->assertForbidden();
        $this->get($url.'tampered')->assertForbidden();

        $expired = URL::temporarySignedRoute('assets.show', now()->subMinute(), ['signAsset' => $asset->id]);
        $this->get($expired)->assertForbidden();

        $missing = SignAsset::create([
            'sign_id' => $sign->id,
            'kind' => 'video',
            'disk' => 'local',
            'path' => 'signs/missing.mp4',
            'mime' => 'video/mp4',
        ]);
        $missingUrl = URL::temporarySignedRoute('assets.show', now()->addMinutes(5), ['signAsset' => $missing->id]);
        $this->get($missingUrl)->assertNotFound();
    }

    public function test_signs_api_filters_by_category_level_and_search_term(): void
    {
        $this->actingAs(User::factory()->student()->create());
        $this->makeSign(['code' => 'A', 'name' => 'Letter A', 'category' => 'alphabet', 'level' => 'L1']);
        $this->makeSign(['code' => 'B', 'name' => 'Letter B', 'category' => 'alphabet', 'level' => 'L2']);
        $this->makeSign(['code' => 'ONE', 'name' => 'Number One', 'gloss' => '1', 'category' => 'number', 'level' => 'L1', 'model_class' => '1']);

        $this->getJson('/api/signs?category=number')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'ONE');
        $this->getJson('/api/signs?level=L2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', 'B');
        $this->getJson('/api/signs?q=Letter')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_models_api_returns_classes_and_signed_model_file_urls(): void
    {
        Storage::fake('models');
        Storage::disk('models')->put('v1/mlp/model_int8.onnx', 'model-bytes');
        $model = $this->makeModel();

        $this->actingAs(User::factory()->student()->create());

        $response = $this->getJson('/api/models')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'static-mlp-int8-v1')
            ->assertJsonPath('data.0.is_default', true);

        $this->assertCount(37, $response->json('classes'));
        $this->assertContains('A', $response->json('classes'));
        $this->assertContains('10', $response->json('classes'));

        $url = $response->json('data.0.url');
        $expiresAt = Carbon::parse($response->json('data.0.url_expires_at'));
        $this->assertStringContainsString("/models/{$model->id}/file", $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertTrue($expiresAt->between(now()->addMinutes(14), now()->addMinutes(16)));

        $served = $this->get($url)->assertOk();
        $this->assertSame('model-bytes', $served->baseResponse->getFile()->getContent());
        $served->assertHeader('content-type', 'application/octet-stream');

        $this->get("/models/{$model->id}/file")->assertForbidden();
        $expired = URL::temporarySignedRoute('models.file', now()->subMinute(), ['modelRegistry' => $model->id]);
        $this->get($expired)->assertForbidden();

        Storage::disk('models')->delete('v1/mlp/model_int8.onnx');
        $this->get($url)->assertNotFound();
    }

    public function test_signed_model_urls_validate_when_https_is_terminated_at_a_public_proxy(): void
    {
        Storage::fake('models');
        Storage::disk('models')->put('v1/mlp/model_int8.onnx', 'model-bytes');
        $model = $this->makeModel();

        URL::forceScheme('https');
        $url = URL::temporarySignedRoute('models.file', now()->addMinutes(5), ['modelRegistry' => $model->id]);
        URL::forceScheme(null);

        $this->withServerVariables([
            'REMOTE_ADDR' => '203.0.113.10',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ])->get(preg_replace('/^https:/', 'http:', $url, 1))->assertOk();
    }
}
