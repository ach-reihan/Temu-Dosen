<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $lecturer = $request->user();
        $today = now()->toDateString();

        $todaySchedules = Schedule::where('lecturer_id', $lecturer->id)
            ->whereDate('tanggal', $today)
            ->withCount([
                'appointments as active_appointments_count' => fn ($q) => $q->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES),
                'appointments as waiting_count' => fn ($q) => $q->where('status', Appointment::STATUS_WAITING),
            ])
            ->orderBy('jam_mulai')
            ->get();

        $waitingTotal = Appointment::whereHas('schedule', fn ($q) => $q->where('lecturer_id', $lecturer->id))
            ->where('status', Appointment::STATUS_WAITING)
            ->count();

        $approvedTotal = Appointment::whereHas('schedule', fn ($q) => $q->where('lecturer_id', $lecturer->id))
            ->where('status', Appointment::STATUS_APPROVED)
            ->count();

        $inProgressTotal = Appointment::whereHas('schedule', fn ($q) => $q->where('lecturer_id', $lecturer->id))
            ->where('status', Appointment::STATUS_IN_PROGRESS)
            ->count();

        $completedTotal = Appointment::whereHas('schedule', fn ($q) => $q->where('lecturer_id', $lecturer->id))
            ->where('status', Appointment::STATUS_COMPLETED)
            ->count();

        return view('lecturer.dashboard', compact(
            'todaySchedules',
            'waitingTotal',
            'approvedTotal',
            'inProgressTotal',
            'completedTotal',
        ));
    }
}
