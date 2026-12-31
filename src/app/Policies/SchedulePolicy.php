<?php

namespace App\Policies;

use App\Models\Schedule;
use App\Models\User;

class SchedulePolicy
{
    public function view(User $user, Schedule $schedule): bool
    {
        if ($user->isAdmin()) {
            $schedule->loadMissing('lecturer');

            return $schedule->lecturer->tenant_id === $user->tenant_id;
        }

        return $user->isLecturer() && $schedule->lecturer_id === $user->id;
    }

    public function update(User $user, Schedule $schedule): bool
    {
        return $user->isLecturer() && $schedule->lecturer_id === $user->id;
    }

    public function close(User $user, Schedule $schedule): bool
    {
        return $user->isLecturer() && $schedule->lecturer_id === $user->id;
    }

    public function delete(User $user, Schedule $schedule): bool
    {
        return $user->isLecturer() && $schedule->lecturer_id === $user->id;
    }
}
