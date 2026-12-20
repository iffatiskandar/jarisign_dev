<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'level', 'baseline', 'guardian_consent_at'])]
class StudentProfile extends Model
{
    use Auditable;

    protected function casts(): array
    {
        return [
            'baseline' => 'array',
            'guardian_consent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardianLinks(): HasMany
    {
        return $this->hasMany(GuardianLink::class);
    }

    public function hasCompletedOnboarding(): bool
    {
        return isset($this->baseline['onboarded_at']);
    }
}
