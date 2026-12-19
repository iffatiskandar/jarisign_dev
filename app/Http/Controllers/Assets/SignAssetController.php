<?php

namespace App\Http\Controllers\Assets;

use App\Http\Controllers\Controller;
use App\Models\SignAsset;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class SignAssetController extends Controller
{
    /** Route is protected by the `signed` middleware; the URL itself is the short-lived grant. */
    public function __invoke(SignAsset $signAsset): Response
    {
        $disk = $signAsset->disk ?: 'local';
        abort_unless(Storage::disk($disk)->exists($signAsset->path), 404);

        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return redirect()->away(Storage::disk($disk)->temporaryUrl($signAsset->path, now()->addMinutes(2)));
        }

        return response()->file(Storage::disk($disk)->path($signAsset->path), [
            'Content-Type' => $signAsset->mime ?: 'application/octet-stream',
            'Cache-Control' => 'private, max-age=60',
        ]);
    }
}
