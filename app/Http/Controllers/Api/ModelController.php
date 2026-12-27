<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ModelRegistry;
use App\Services\Assets\AssetUrl;
use Illuminate\Http\JsonResponse;

class ModelController extends Controller
{
    public function index(): JsonResponse
    {
        $models = ModelRegistry::orderByDesc('is_default')->orderBy('key')->get();

        return response()->json([
            'classes' => $this->classes(),
            'data' => $models->map(function (ModelRegistry $model) {
                $signed = AssetUrl::model($model);

                return [
                    'id' => $model->id,
                    'key' => $model->key,
                    'version' => $model->version,
                    'task' => $model->task,
                    'vocabulary' => $model->vocabulary,
                    'model' => $model->model,
                    'quant' => $model->quant,
                    'sha256' => $model->sha256,
                    'size_bytes' => $model->size_bytes,
                    'temperature' => $model->temperature,
                    'metrics' => $model->metrics,
                    'is_default' => $model->is_default,
                    'url' => $signed['url'],
                    'url_expires_at' => $signed['expires_at'],
                ];
            }),
        ]);
    }

    /** Class label order mirrors the feature contract in ml/common.py and the browser model registry. */
    private function classes(): array
    {
        $path = storage_path('app/models/registry.json');
        if (! is_file($path)) {
            return [];
        }

        $registry = json_decode((string) file_get_contents($path), true);

        return is_array($registry['classes'] ?? null) ? $registry['classes'] : [];
    }
}
