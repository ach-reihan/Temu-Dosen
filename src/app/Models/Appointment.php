<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['schedule_id', 'student_id', 'no_antrean', 'topik', 'deskripsi', 'status', 'catatan_dosen'])]
class Appointment extends Model
{
    public const STATUS_WAITING = 'menunggu';

    public const STATUS_APPROVED = 'disetujui';

    public const STATUS_IN_PROGRESS = 'berlangsung';

    public const STATUS_COMPLETED = 'selesai';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_CANCELLED = 'dibatalkan';

    public const ACTIVE_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
    ];

    public const QUOTA_COUNTING_STATUSES = [
        self::STATUS_WAITING,
        self::STATUS_APPROVED,
        self::STATUS_IN_PROGRESS,
        self::STATUS_COMPLETED,
    ];

    public const TERMINAL_STATUSES = [
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'no_antrean' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'schedule_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(AppointmentLog::class, 'appointment_id');
    }
}
