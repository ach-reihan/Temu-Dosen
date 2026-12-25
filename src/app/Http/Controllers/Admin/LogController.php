<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $validStatuses = [
            Appointment::STATUS_WAITING,
            Appointment::STATUS_APPROVED,
            Appointment::STATUS_IN_PROGRESS,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_REJECTED,
            Appointment::STATUS_CANCELLED,
        ];

        $logs = AppointmentLog::with(['appointment.schedule.lecturer', 'appointment.student', 'changer'])
            ->when(in_array($status, $validStatuses, true), fn ($q) => $q->where('status_baru', $status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.logs.index', compact('logs', 'status', 'validStatuses'));
    }
}
