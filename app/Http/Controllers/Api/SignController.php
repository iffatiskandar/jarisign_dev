<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Sign;
use App\Services\Assets\AssetUrl;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $signs = Sign::query()
            ->where('is_active', true)
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->string('category')))
            ->when($request->filled('level'), fn ($q) => $q->where('level', $request->string('level')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%'.$request->string('q')->trim().'%';
                $q->where(fn ($inner) => $inner->whereLike('code', $term)->orWhereLike('name', $term));
            })
            ->with('assets')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $signs->map(fn (Sign $sign) => [
                'id' => $sign->id,
                'code' => $sign->code,
                'name' => $sign->name,
                'gloss' => $sign->gloss,
                'category' => $sign->category,
                'level' => $sign->level,
                'model_class' => $sign->model_class,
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
        ]);
    }
}
