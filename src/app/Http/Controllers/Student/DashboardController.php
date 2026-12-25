<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
    ) {
    }

    public function index(Request $request): View
    {
        $student = $request->user();

        $activeAppointment = Appointment::with(['schedule.lecturer.lecturerProfile'])
            ->where('student_id', $student->id)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->orderByRaw("CASE status WHEN 'berlangsung' THEN 1 WHEN 'disetujui' THEN 2 ELSE 3 END")
            ->orderBy('created_at')
            ->first();

        $activeMeta = $activeAppointment ? $this->appointmentService->estimateTime($activeAppointment) : null;

        $recentHistory = Appointment::with(['schedule.lecturer'])
            ->where('student_id', $student->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('student.dashboard', compact('activeAppointment', 'activeMeta', 'recentHistory'));
    }
}
