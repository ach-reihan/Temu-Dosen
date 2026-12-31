<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LecturerController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->query('q', ''));
        $today = now()->toDateString();

        $lecturers = User::where('tenant_id', $request->user()->tenant_id)
            ->where('role', User::ROLE_LECTURER)
            ->where('is_active', true)
            ->with([
                'lecturerProfile',
                'schedules' => fn ($q) => $q
                    ->where('status', Schedule::STATUS_ACTIVE)
                    ->whereDate('tanggal', '>=', $today)
                    ->withCount([
                        'appointments as used_quota_count' => fn ($aq) => $aq->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES),
                    ])
                    ->orderBy('tanggal')
                    ->orderBy('jam_mulai'),
            ])
            ->when($query !== '', function ($q) use ($query) {
                $like = '%'.$query.'%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('nama', 'like', $like)
                        ->orWhereHas('lecturerProfile', fn ($pq) => $pq->where('bidang_keahlian', 'like', $like));
                });
            })
            ->orderBy('nama')
            ->get();

        return view('student.lecturers.index', compact('lecturers', 'query'));
    }
}
