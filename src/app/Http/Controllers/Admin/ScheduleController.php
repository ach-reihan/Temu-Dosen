<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(): View
    {
        $schedules = Schedule::with(['lecturer.lecturerProfile'])
            ->withCount([
                'appointments as total_appointments_count',
                'appointments as used_quota_count' => fn ($q) => $q->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES),
            ])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->paginate(12);

        return view('admin.schedules.index', compact('schedules'));
    }
}
