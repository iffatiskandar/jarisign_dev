<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable(['teacher_id', 'name', 'code', 'description', 'level'])]
class ClassRoom extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'classes';

    public static function newCode(): string
    {
        do {
            $code = strtoupper(Str::random(6));
        } while (static::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_id');
    }

    public function invites(): HasMany
    {
        return $this->hasMany(Invite::class, 'class_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'class_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ModuleAssignment::class, 'class_id');
    }
}
