<?php

namespace App\Support;

use App\Models\Appointment;

class StatusBadge
{
    /**
     * @return array<string, array{label: string, badge: string}>
     */
    public static function map(): array
    {
        return [
            Appointment::STATUS_WAITING => [
                'label' => 'Menunggu',
                'badge' => 'bg-secondary',
            ],
            Appointment::STATUS_APPROVED => [
                'label' => 'Disetujui',
                'badge' => 'bg-success',
            ],
            Appointment::STATUS_IN_PROGRESS => [
                'label' => 'Sedang Berlangsung',
                'badge' => 'bg-warning text-dark',
            ],
            Appointment::STATUS_COMPLETED => [
                'label' => 'Selesai',
                'badge' => 'bg-primary',
            ],
            Appointment::STATUS_REJECTED => [
                'label' => 'Ditolak',
                'badge' => 'bg-danger',
            ],
            Appointment::STATUS_CANCELLED => [
                'label' => 'Dibatalkan',
                'badge' => 'bg-dark',
            ],
        ];
    }

    public static function label(string $status): string
    {
        return self::map()[$status]['label'] ?? ucfirst($status);
    }

    public static function badgeClass(string $status): string
    {
        return self::map()[$status]['badge'] ?? 'bg-secondary';
    }

    public static function formatTicketNumber(int $queueNumber): string
    {
        return sprintf('A-%02d', $queueNumber);
    }
}
