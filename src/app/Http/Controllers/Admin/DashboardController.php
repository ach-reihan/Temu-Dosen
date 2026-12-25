<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'admins' => User::where('role', User::ROLE_ADMIN)->count(),
            'lecturers' => User::where('role', User::ROLE_LECTURER)->count(),
            'students' => User::where('role', User::ROLE_STUDENT)->count(),
            'active_schedules' => Schedule::where('status', Schedule::STATUS_ACTIVE)->count(),
            'waiting_appointments' => Appointment::where('status', Appointment::STATUS_WAITING)->count(),
            'completed_appointments' => Appointment::where('status', Appointment::STATUS_COMPLETED)->count(),
        ];

        $recentLogs = AppointmentLog::with(['appointment.schedule.lecturer', 'appointment.student', 'changer'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('stats', 'recentLogs'));
    }
}
