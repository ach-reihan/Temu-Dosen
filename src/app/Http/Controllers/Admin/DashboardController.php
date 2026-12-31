<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentLog;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tenant = $request->user()->tenant;
        $tenantId = $request->user()->tenant_id;

        $stats = [
            'admins' => User::where('tenant_id', $tenantId)->where('role', User::ROLE_ADMIN)->count(),
            'lecturers' => User::where('tenant_id', $tenantId)->where('role', User::ROLE_LECTURER)->count(),
            'students' => User::where('tenant_id', $tenantId)->where('role', User::ROLE_STUDENT)->count(),
            'active_schedules' => Schedule::where('status', Schedule::STATUS_ACTIVE)
                ->whereHas('lecturer', fn ($q) => $q->where('tenant_id', $tenantId))
                ->count(),
            'waiting_appointments' => Appointment::where('status', Appointment::STATUS_WAITING)
                ->whereHas('schedule.lecturer', fn ($q) => $q->where('tenant_id', $tenantId))
                ->count(),
            'completed_appointments' => Appointment::where('status', Appointment::STATUS_COMPLETED)
                ->whereHas('schedule.lecturer', fn ($q) => $q->where('tenant_id', $tenantId))
                ->count(),
        ];

        $recentLogs = AppointmentLog::with(['appointment.schedule.lecturer', 'appointment.student', 'changer'])
            ->whereHas('appointment.schedule.lecturer', fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact('tenant', 'stats', 'recentLogs'));
    }
}
