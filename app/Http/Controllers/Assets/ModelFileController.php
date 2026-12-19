<?php

namespace App\Http\Controllers\Assets;

use App\Http\Controllers\Controller;
use App\Models\ModelRegistry;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ModelFileController extends Controller
{
    public function __invoke(ModelRegistry $modelRegistry): Response
    {
        $disk = 'models';
        abort_unless(Storage::disk($disk)->exists($modelRegistry->path), 404);

        if (config("filesystems.disks.{$disk}.driver") !== 'local') {
            return redirect()->away(Storage::disk($disk)->temporaryUrl($modelRegistry->path, now()->addMinutes(2)));
        }

        return response()->file(Storage::disk($disk)->path($modelRegistry->path), [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
