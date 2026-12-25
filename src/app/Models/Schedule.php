<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['lecturer_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'lokasi', 'durasi_menit', 'kuota', 'status'])]
class Schedule extends Model
{
    public const UPDATED_AT = null;

    public const STATUS_ACTIVE = 'aktif';

    public const STATUS_CLOSED = 'tutup';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'durasi_menit' => 'integer',
            'kuota' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'schedule_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }
}
