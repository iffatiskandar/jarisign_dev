<?php

namespace App\Http\Controllers\Api;

use App\Enums\SignCategory;
use App\Http\Controllers\Controller;
use App\Models\Sign;
use App\Services\Assets\AssetUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'category' => ['nullable', Rule::enum(SignCategory::class)],
        ]);

        $signs = Sign::query()
            ->where('is_active', true)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($inner) => $inner->whereLike('code', $term)->orWhereLike('name', $term));
            })
            ->with('assets')
            ->orderBy('id')
            ->paginate(min(max((int) $request->query('per_page', 50), 1), 100));

        return response()->json([
            'data' => $signs->map(fn (Sign $sign) => [
                'id' => $sign->id,
                'code' => $sign->code,
                'name' => $sign->name,
                'category' => $sign->category,
                // gloss/model_class are the scoring answer key; never ship them to clients.
                'assets' => $sign->assets->map(function ($asset) {
                    $signed = AssetUrl::signAsset($asset);

                    return [
                        'id' => $asset->id,
                        'kind' => $asset->kind,
                        'mime' => $asset->mime,
                        'url' => $signed['url'],
                        'expires_at' => $signed['expires_at'],
                    ];
                })->all(),
            ]),
            'meta' => [
                'current_page' => $signs->currentPage(),
                'last_page' => $signs->lastPage(),
                'per_page' => $signs->perPage(),
                'total' => $signs->total(),
            ],
        ]);
    }
}
