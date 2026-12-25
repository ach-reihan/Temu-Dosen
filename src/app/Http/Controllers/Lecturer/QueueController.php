<?php

namespace App\Http\Controllers\Lecturer;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\CompleteAppointmentRequest;
use App\Http\Requests\Lecturer\RejectAppointmentRequest;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Services\AppointmentService;
use App\Support\StatusBadge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
    ) {
    }

    public function index(Request $request): View
    {
        $lecturer = $request->user();

        $schedules = Schedule::where('lecturer_id', $lecturer->id)
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        $selectedSchedule = null;
        if ($request->filled('schedule_id')) {
            $selectedSchedule = $schedules->firstWhere('id', (int) $request->integer('schedule_id'));
        }

        if (! $selectedSchedule) {
            $today = now()->toDateString();
            $selectedSchedule = $schedules->first(fn (Schedule $s) => $s->tanggal->toDateString() === $today && $s->isActive())
                ?? $schedules->firstWhere('status', Schedule::STATUS_ACTIVE)
                ?? $schedules->first();
        }

        $appointments = collect();
        $estimates = [];
        $usedQuota = 0;

        if ($selectedSchedule) {
            $appointments = Appointment::with(['student'])
                ->where('schedule_id', $selectedSchedule->id)
                ->orderBy('no_antrean')
                ->get();

            foreach ($appointments as $item) {
                $estimates[$item->id] = $this->appointmentService->estimateTime($item);
            }

            $usedQuota = $this->appointmentService->usedQuota($selectedSchedule);
        }

        return view('lecturer.queue.index', compact(
            'schedules',
            'selectedSchedule',
            'appointments',
            'estimates',
            'usedQuota',
        ));
    }

    public function statusJson(Request $request): JsonResponse
    {
        $scheduleId = (int) $request->integer('schedule_id');
        $schedule = Schedule::findOrFail($scheduleId);

        Gate::authorize('view', $schedule);

        $appointments = Appointment::with(['student'])
            ->where('schedule_id', $schedule->id)
            ->orderBy('no_antrean')
            ->get();

        $rows = $appointments->map(function (Appointment $item) {
            $meta = $this->appointmentService->estimateTime($item);

            return [
                'id' => $item->id,
                'ticket_number' => StatusBadge::formatTicketNumber($item->no_antrean),
                'student_name' => $item->student->nama,
                'status' => $item->status,
                'status_label' => StatusBadge::label($item->status),
                'status_badge' => StatusBadge::badgeClass($item->status),
                'estimated_time' => $meta['estimated_time'],
            ];
        });

        return response()->json([
            'used_quota' => $this->appointmentService->usedQuota($schedule),
            'remaining_quota' => $this->appointmentService->remainingQuota($schedule),
            'appointments' => $rows,
        ]);
    }

    public function approve(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('manageQueue', $appointment);

        try {
            $this->appointmentService->transitionStatus(
                $appointment,
                Appointment::STATUS_APPROVED,
                $request->user(),
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan antrean '.StatusBadge::formatTicketNumber($appointment->no_antrean).' telah disetujui.');
    }

    public function reject(RejectAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        try {
            $this->appointmentService->transitionStatus(
                $appointment,
                Appointment::STATUS_REJECTED,
                $request->user(),
                $request->validated('catatan_dosen'),
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan antrean '.StatusBadge::formatTicketNumber($appointment->no_antrean).' telah ditolak.');
    }

    public function callNext(Request $request, Schedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $schedule);

        try {
            $called = $this->appointmentService->callNext($schedule, $request->user());
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Memanggil antrean '.StatusBadge::formatTicketNumber($called->no_antrean).' ('.$called->student->nama.').');
    }

    public function complete(CompleteAppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        try {
            $this->appointmentService->transitionStatus(
                $appointment,
                Appointment::STATUS_COMPLETED,
                $request->user(),
                $request->validated('catatan_dosen'),
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Sesi bimbingan '.StatusBadge::formatTicketNumber($appointment->no_antrean).' telah diselesaikan.');
    }

    public function notes(Request $request): View
    {
        $notes = Appointment::with(['student', 'schedule'])
            ->whereHas('schedule', fn ($q) => $q->where('lecturer_id', $request->user()->id))
            ->where('status', Appointment::STATUS_COMPLETED)
            ->orderByDesc('updated_at')
            ->paginate(10);

        return view('lecturer.notes.index', compact('notes'));
    }
}
