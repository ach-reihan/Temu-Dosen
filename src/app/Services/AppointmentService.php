<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    /**
     * Book a consultation slot inside a transaction with row-level locking.
     *
     * @throws BusinessRuleException
     */
    public function bookSlot(int $scheduleId, User $student, string $topik, ?string $deskripsi = null): Appointment
    {
        return DB::transaction(function () use ($scheduleId, $student, $topik, $deskripsi) {
            /** @var Schedule $schedule */
            $schedule = Schedule::with('lecturer')
                ->where('id', $scheduleId)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $schedule->lecturer || $schedule->lecturer->tenant_id !== $student->tenant_id) {
                throw new AuthorizationException('Anda tidak dapat mengajukan reservasi pada jadwal program studi lain.');
            }

            if ($schedule->status !== Schedule::STATUS_ACTIVE) {
                throw new BusinessRuleException('Jadwal ini sedang ditutup dan tidak menerima pengajuan baru.');
            }

            $hasActiveAppointment = Appointment::where('schedule_id', $schedule->id)
                ->where('student_id', $student->id)
                ->whereIn('status', Appointment::ACTIVE_STATUSES)
                ->exists();

            if ($hasActiveAppointment) {
                throw new BusinessRuleException('Anda sudah memiliki pengajuan aktif pada jadwal ini.');
            }

            $usedQuota = Appointment::where('schedule_id', $schedule->id)
                ->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES)
                ->count();

            if ($usedQuota >= $schedule->kuota) {
                throw new BusinessRuleException('Kuota slot ini sudah penuh.');
            }

            $maxQueueNumber = (int) Appointment::where('schedule_id', $schedule->id)->max('no_antrean');
            $nextQueueNumber = $maxQueueNumber + 1;

            $appointment = Appointment::create([
                'schedule_id' => $schedule->id,
                'student_id' => $student->id,
                'no_antrean' => $nextQueueNumber,
                'topik' => trim($topik),
                'deskripsi' => $deskripsi !== null && trim($deskripsi) !== '' ? trim($deskripsi) : null,
                'status' => Appointment::STATUS_WAITING,
                'catatan_dosen' => null,
            ]);

            AppointmentLog::create([
                'appointment_id' => $appointment->id,
                'status_lama' => null,
                'status_baru' => Appointment::STATUS_WAITING,
                'changed_by' => $student->id,
            ]);

            return $appointment;
        });
    }

    /**
     * Compute active queues ahead and dynamic estimated consultation start time.
     *
     * @return array{active_ahead: int, estimated_time: string}
     */
    public function estimateTime(Appointment $appointment): array
    {
        $appointment->loadMissing('schedule');
        $schedule = $appointment->schedule;

        $activeAhead = Appointment::where('schedule_id', $appointment->schedule_id)
            ->where('no_antrean', '<', $appointment->no_antrean)
            ->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES)
            ->count();

        $startTime = Carbon::createFromFormat('H:i:s', strlen($schedule->jam_mulai) === 5 ? $schedule->jam_mulai.':00' : $schedule->jam_mulai);
        $estimated = $startTime->copy()->addMinutes($activeAhead * $schedule->durasi_menit);

        return [
            'active_ahead' => $activeAhead,
            'estimated_time' => $estimated->format('H:i'),
        ];
    }

    /**
     * Calculate remaining available quota for a schedule.
     */
    public function remainingQuota(Schedule $schedule): int
    {
        $used = Appointment::where('schedule_id', $schedule->id)
            ->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES)
            ->count();

        return max(0, $schedule->kuota - $used);
    }

    /**
     * Count how many appointments occupy quota on a schedule.
     */
    public function usedQuota(Schedule $schedule): int
    {
        return Appointment::where('schedule_id', $schedule->id)
            ->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES)
            ->count();
    }

    /**
     * Transition an appointment status under strict state machine and actor checks.
     *
     * @throws AuthorizationException
     * @throws BusinessRuleException
     */
    public function transitionStatus(
        Appointment $appointment,
        string $newStatus,
        User $actor,
        ?string $lecturerNote = null,
    ): Appointment {
        return DB::transaction(function () use ($appointment, $newStatus, $actor, $lecturerNote) {
            /** @var Appointment $locked */
            $locked = Appointment::with('schedule')
                ->where('id', $appointment->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $locked->status;
            $isStudentOwner = $actor->isStudent() && $locked->student_id === $actor->id;
            $isLecturerOwner = $actor->isLecturer() && $locked->schedule->lecturer_id === $actor->id;

            if (! $isStudentOwner && ! $isLecturerOwner) {
                throw new AuthorizationException('Anda tidak memiliki akses untuk mengubah status pengajuan ini.');
            }

            if (in_array($oldStatus, Appointment::TERMINAL_STATUSES, true)) {
                throw new BusinessRuleException('Status pengajuan sudah final dan tidak dapat diubah lagi.');
            }

            $allowed = match ($oldStatus) {
                Appointment::STATUS_WAITING => match ($newStatus) {
                    Appointment::STATUS_APPROVED => $isLecturerOwner,
                    Appointment::STATUS_REJECTED => $isLecturerOwner,
                    Appointment::STATUS_CANCELLED => $isStudentOwner,
                    default => false,
                },
                Appointment::STATUS_APPROVED => match ($newStatus) {
                    Appointment::STATUS_IN_PROGRESS => $isLecturerOwner,
                    Appointment::STATUS_CANCELLED => $isStudentOwner || $isLecturerOwner,
                    default => false,
                },
                Appointment::STATUS_IN_PROGRESS => match ($newStatus) {
                    Appointment::STATUS_COMPLETED => $isLecturerOwner,
                    default => false,
                },
                default => false,
            };

            if (! $allowed) {
                throw new BusinessRuleException("Perubahan status dari '{$oldStatus}' ke '{$newStatus}' tidak diizinkan.");
            }

            $updateData = ['status' => $newStatus];

            if ($newStatus === Appointment::STATUS_REJECTED) {
                $reason = $lecturerNote !== null ? trim($lecturerNote) : '';
                if ($reason === '') {
                    throw new BusinessRuleException('Alasan penolakan wajib diisi.');
                }
                $updateData['catatan_dosen'] = $reason;
            } elseif ($newStatus === Appointment::STATUS_COMPLETED && $lecturerNote !== null) {
                $updateData['catatan_dosen'] = trim($lecturerNote) !== '' ? trim($lecturerNote) : null;
            }

            $locked->update($updateData);

            AppointmentLog::create([
                'appointment_id' => $locked->id,
                'status_lama' => $oldStatus,
                'status_baru' => $newStatus,
                'changed_by' => $actor->id,
            ]);

            return $locked->fresh(['schedule', 'student']);
        });
    }

    /**
     * Call the next approved appointment in queue order for a lecturer's schedule.
     *
     * @throws AuthorizationException
     * @throws BusinessRuleException
     */
    public function callNext(Schedule $schedule, User $lecturer): Appointment
    {
        if (! $lecturer->isLecturer() || $schedule->lecturer_id !== $lecturer->id) {
            throw new AuthorizationException('Anda tidak memiliki akses ke antrean jadwal ini.');
        }

        return DB::transaction(function () use ($schedule, $lecturer) {
            /** @var Schedule $lockedSchedule */
            $lockedSchedule = Schedule::where('id', $schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasInProgress = Appointment::where('schedule_id', $lockedSchedule->id)
                ->where('status', Appointment::STATUS_IN_PROGRESS)
                ->exists();

            if ($hasInProgress) {
                throw new BusinessRuleException('Selesaikan antrean yang sedang berlangsung terlebih dahulu.');
            }

            $next = Appointment::where('schedule_id', $lockedSchedule->id)
                ->where('status', Appointment::STATUS_APPROVED)
                ->orderBy('no_antrean')
                ->first();

            if (! $next) {
                throw new BusinessRuleException('Tidak ada antrean berstatus Disetujui untuk dipanggil.');
            }

            return $this->transitionStatus($next, Appointment::STATUS_IN_PROGRESS, $lecturer);
        });
    }
}
