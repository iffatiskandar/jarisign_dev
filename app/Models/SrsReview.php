<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['srs_card_id', 'grade', 'interval_days', 'stability', 'difficulty', 'reviewed_at', 'created_at'])]
class SrsReview extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(SrsCard::class, 'srs_card_id');
    }
}
