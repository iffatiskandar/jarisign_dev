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

#[Fillable(['title', 'slug', 'description', 'position', 'unlock_threshold', 'is_published', 'created_by'])]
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

    /** Letter A and Number 0 modules are the default starting points for students. */
    public function isStartingPoint(): bool
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('sign')->get();

        if ($items->count() !== 1) {
            return false;
        }

        $sign = $items->first()->sign;

        return $sign !== null && (
            ($sign->category === 'alphabet' && strtoupper((string) $sign->code) === 'A')
            || ($sign->category === 'number' && (string) $sign->code === '0')
        );
    }

    /** A student can open a module when it is a starting point, assigned to them, or its previous module was mastered or skipped. */
    public function isUnlockedFor(User $user): bool
    {
        if ($this->isStartingPoint()) {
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
        $previous = static::where('is_published', true)
            ->where(function ($query) use ($position) {
                $query->where('position', '<', $position)
                    ->orWhere(fn ($q) => $q->where('position', $position)->where('id', '<', $this->id));
            })
            ->orderByDesc('position')
            ->orderByDesc('id')
            ->first();
        if ($previous === null) {
            return true;
        }

        $threshold = max((int) $previous->unlock_threshold, 1);
        $attempts = Attempt::where('user_id', $user->id)
            ->where('module_id', $previous->id)
            ->where('status', 'completed')
            ->with('frames:id,attempt_id,prediction')
            ->get();

        return $attempts->contains(fn (Attempt $attempt) => (float) $attempt->score >= $threshold)
            || $attempts->contains(fn (Attempt $attempt) => $attempt->frames->isNotEmpty()
                && $attempt->frames->every(fn ($frame) => ($frame->prediction['label'] ?? null) === '-'));
    }
}
