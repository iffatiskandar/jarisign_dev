<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'sign_id', 'stability', 'difficulty', 'reps', 'lapses', 'due_at', 'last_grade', 'last_reviewed_at'])]
class SrsCard extends Model
{
    protected function casts(): array
    {
        return [
            'stability' => 'float',
            'difficulty' => 'float',
            'due_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sign(): BelongsTo
    {
        return $this->belongsTo(Sign::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(SrsReview::class);
    }
}
