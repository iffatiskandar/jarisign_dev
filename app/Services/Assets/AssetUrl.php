<?php

namespace App\Services\Assets;

use App\Models\ModelRegistry;
use App\Models\SignAsset;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * All private assets are served through short-lived signed Laravel routes, which stream local
 * files or redirect to a temporary Supabase/S3 URL depending on the configured disk driver.
 */
class AssetUrl
{
    public const TTL_MINUTES = 15;

    public static function signAsset(SignAsset $asset): array
    {
        $expires = now()->addMinutes(self::TTL_MINUTES);

        return [
            'url' => URL::temporarySignedRoute('assets.show', $expires, ['signAsset' => $asset->id]),
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    public static function model(ModelRegistry $model): array
    {
        $expires = now()->addMinutes(self::TTL_MINUTES);

        return [
            'url' => URL::temporarySignedRoute('models.file', $expires, ['modelRegistry' => $model->id]),
            'expires_at' => $expires->toIso8601String(),
        ];
    }

    public static function expiry(): Carbon
    {
        return now()->addMinutes(self::TTL_MINUTES);
    }
}
