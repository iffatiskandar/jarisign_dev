<?php

namespace App\Models;

use App\Enums\SignCategory;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use InvalidArgumentException;

#[Fillable(['code', 'name', 'gloss', 'category', 'description', 'model_class', 'is_active'])]
class Sign extends Model
{
    use Auditable, SoftDeletes;

    protected static function booted(): void
    {
        static::saving(function (Sign $sign) {
            if (SignCategory::tryFrom((string) $sign->category) === null) {
                throw new InvalidArgumentException('Invalid sign category.');
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function assets(): HasMany
    {
        return $this->hasMany(SignAsset::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'module_items')->withPivot('position');
    }
}
