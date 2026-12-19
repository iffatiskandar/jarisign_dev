<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ModelRegistry;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class InferController extends Controller
{
    /** Server-side fallback: forwards 126-dim landmarks to the Rust sidecar with its bearer token. */
    public function static(Request $request): JsonResponse
    {
        $data = $request->validate([
            'landmarks' => ['required', 'array', 'size:126'],
            'landmarks.*' => ['numeric'],
            'model_key' => ['nullable', 'string', 'exists:model_registry,key'],
        ]);

        $modelKey = $data['model_key'] ?? ModelRegistry::where('is_default', true)->value('key');
        if ($modelKey === null) {
            return response()->json(['message' => 'No inference model is configured.'], 503);
        }

        $url = rtrim((string) config('services.infer.url'), '/').'/infer/static';

        try {
            $response = Http::withToken((string) config('services.infer.token'))
                ->acceptJson()
                ->timeout((int) config('services.infer.timeout', 5))
                ->post($url, [
                    'landmarks' => array_map('floatval', $data['landmarks']),
                    'model_key' => $modelKey,
                ]);
        } catch (ConnectionException) {
            return response()->json(['message' => 'Inference sidecar is unavailable.'], 503);
        }

        if ($response->failed()) {
            return response()->json([
                'message' => 'Inference sidecar rejected the request.',
                'upstream_status' => $response->status(),
                'upstream' => $response->json(),
            ], 502);
        }

        return response()->json($response->json());
    }

    public function sequence(): JsonResponse
    {
        return response()->json(['message' => 'Sequence inference is a v1.5 feature.'], 501);
    }
}
