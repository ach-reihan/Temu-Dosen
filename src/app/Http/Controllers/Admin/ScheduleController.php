<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $tenantId = $request->user()->tenant_id;

        $schedules = Schedule::with(['lecturer.lecturerProfile'])
            ->whereHas('lecturer', fn ($q) => $q->where('tenant_id', $tenantId))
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
