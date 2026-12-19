<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sign_id', 'kind', 'disk', 'path', 'mime', 'meta'])]
class SignAsset extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function sign(): BelongsTo
    {
        return $this->belongsTo(Sign::class);
    }
}
