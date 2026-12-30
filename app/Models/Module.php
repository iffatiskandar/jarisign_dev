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

    /** Single-sign alphabet/number modules are open practice: any student can pick and solve them. */
    public function isOpenPractice(): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('sign')->get();

        return $items->count() === 1
            && in_array($items->first()->sign?->category, ['alphabet', 'number'], true);
    }

    /** A student can open a module once every earlier published module is mastered, or when it is assigned to them. */
    public function isUnlockedFor(User $user): bool
    {
        if ($this->isOpenPractice()) {
            return true;
        }

        $classIds = $user->memberships()->where('status', 'active')->pluck('class_id');

        $assigned = $this->assignments()
            ->where(fn ($query) => $query->where('student_id', $user->id)->orWhereIn('class_id', $classIds))
            ->exists();
        if ($assigned) {
            return true;
        }

        $position = (int) ($this->position ?? 0);
        $prior = static::where('is_published', true)
            ->where(function ($query) use ($position) {
                $query->where('level', '<', $this->level)
                    ->orWhere(fn ($q) => $q->where('level', $this->level)->where('position', '<', $position))
                    ->orWhere(fn ($q) => $q->where('level', $this->level)->where('position', $position)->where('id', '<', $this->id));
            })
            ->get();
        if ($prior->isEmpty()) {
            return true;
        }

        $best = Attempt::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereIn('module_id', $prior->pluck('id'))
            ->selectRaw('module_id, max(score) as best')
            ->groupBy('module_id')
            ->pluck('best', 'module_id');

        foreach ($prior as $module) {
            if (! isset($best[$module->id]) || (float) $best[$module->id] < max((int) $module->unlock_threshold, 1)) {
                return false;
            }
        }

        return true;
    }
}
