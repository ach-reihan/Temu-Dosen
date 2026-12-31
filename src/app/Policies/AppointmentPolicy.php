<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        if ($user->isAdmin()) {
            $appointment->loadMissing('schedule.lecturer');

            return $appointment->schedule->lecturer->tenant_id === $user->tenant_id;
        }

        if ($user->isStudent()) {
            return $appointment->student_id === $user->id;
        }

        if ($user->isLecturer()) {
            $appointment->loadMissing('schedule');

            return $appointment->schedule->lecturer_id === $user->id;
        }

        return false;
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->isStudent() && $appointment->student_id === $user->id;
    }

    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->isStudent() && $appointment->student_id === $user->id;
    }

    public function cancel(User $user, Appointment $appointment): bool
    {
        if ($user->isStudent() && $appointment->student_id === $user->id) {
            return true;
        }

        if ($user->isLecturer()) {
            $appointment->loadMissing('schedule');

            return $appointment->schedule->lecturer_id === $user->id;
        }

        return false;
    }

    public function manageQueue(User $user, Appointment $appointment): bool
    {
        if (! $user->isLecturer()) {
            return false;
        }

        $appointment->loadMissing('schedule');

        return $appointment->schedule->lecturer_id === $user->id;
    }
}
