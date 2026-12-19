<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['attempt_id', 'frame_index', 'landmarks', 'prediction', 'confidence', 'model_version', 'created_at'])]
class AttemptFrame extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'landmarks' => 'array',
            'prediction' => 'array',
            'confidence' => 'float',
            'created_at' => 'datetime',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(Attempt::class);
    }
}
