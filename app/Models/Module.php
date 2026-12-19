<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['level', 'title', 'slug', 'description', 'position', 'unlock_threshold', 'is_published', 'created_by'])]
class Module extends Model
{
    use Auditable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'unlock_threshold' => 'integer',
            'position' => 'integer',
        ];
    }

    public static function newSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'module';
        $slug = $base;
        $n = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$n}";
            $n++;
        }

        return $slug;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ModuleItem::class)->orderBy('position');
    }

    public function signs(): BelongsToMany
    {
        return $this->belongsToMany(Sign::class, 'module_items')->withPivot('position')->orderBy('module_items.position');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ModuleAssignment::class);
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }
}
