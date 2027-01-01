<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Auditable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
        ];
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    public function guardianProfile(): HasOne
    {
        return $this->hasOne(GuardianProfile::class);
    }

    public function telegramAccount(): HasOne
    {
        return $this->hasOne(TelegramAccount::class);
    }

    /** Classes owned by this teacher. */
    public function taughtClasses(): HasMany
    {
        return $this->hasMany(ClassRoom::class, 'teacher_id');
    }

    /** Class memberships as a student. */
    public function memberships(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'student_id');
    }

    /** Direct assignments as a student. */
    public function assignments(): HasMany
    {
        return $this->hasMany(ModuleAssignment::class, 'student_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isVerifiedTeacher(): bool
    {
        return $this->role === Role::Teacher
            && $this->hasVerifiedEmail()
            && $this->teacherProfile?->verified_at !== null;
    }

    public function canViewStudentMetrics(User $student): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        return $this->role === Role::Teacher
            && ClassMember::query()
                ->where('student_id', $student->id)
                ->whereHas('classRoom', fn ($query) => $query->where('teacher_id', $this->id))
                ->exists();
    }
}
