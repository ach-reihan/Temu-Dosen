<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['tenant_id', 'nama', 'nim_nip', 'email', 'no_wa', 'password_hash', 'role', 'is_active'])]
#[Hidden(['password_hash'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const UPDATED_AT = null;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_LECTURER = 'dosen';

    public const ROLE_STUDENT = 'mahasiswa';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password_hash' => 'hashed',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Override the default auth password column value.
     */
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    /**
     * Override the default auth password column name.
     */
    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    /**
     * The users table does not have a remember_token column.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function lecturerProfile(): HasOne
    {
        return $this->hasOne(LecturerProfile::class, 'user_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'lecturer_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'student_id');
    }

    public function changedAppointmentLogs(): HasMany
    {
        return $this->hasMany(AppointmentLog::class, 'changed_by');
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isLecturer(): bool
    {
        return $this->role === self::ROLE_LECTURER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function belongsToSameTenant(self $other): bool
    {
        return $this->tenant_id === $other->tenant_id;
    }
}
