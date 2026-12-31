<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreReservationRequest;
use App\Http\Requests\Student\UpdateReservationRequest;
use App\Models\Appointment;
use App\Models\Schedule;
use App\Services\AppointmentService;
use App\Support\StatusBadge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointmentService,
    ) {
    }

    public function create(Request $request, Schedule $schedule): View|RedirectResponse
    {
        $schedule->load(['lecturer.lecturerProfile']);
        abort_unless(
            $schedule->lecturer && $schedule->lecturer->tenant_id === $request->user()->tenant_id,
            403,
            'Anda tidak memiliki akses ke jadwal dari program studi lain.',
        );
        $remainingQuota = $this->appointmentService->remainingQuota($schedule);
        $alreadyBooked = Appointment::where('schedule_id', $schedule->id)
            ->where('student_id', $request->user()->id)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->exists();

        return view('student.reservations.create', compact('schedule', 'remainingQuota', 'alreadyBooked'));
    }

    public function store(StoreReservationRequest $request, Schedule $schedule): RedirectResponse
    {
        try {
            $appointment = $this->appointmentService->bookSlot(
                $schedule->id,
                $request->user(),
                $request->validated('topik'),
                $request->validated('deskripsi'),
            );
        } catch (BusinessRuleException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('student.tickets.index')
            ->with('success', 'Pengajuan berhasil dikirim! Nomor antrean Anda: '.StatusBadge::formatTicketNumber($appointment->no_antrean).'.');
    }

    public function index(Request $request): View
    {
        $appointments = Appointment::with(['schedule.lecturer.lecturerProfile'])
            ->where('student_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        $estimates = [];
        foreach ($appointments as $item) {
            if (in_array($item->status, Appointment::ACTIVE_STATUSES, true)) {
                $estimates[$item->id] = $this->appointmentService->estimateTime($item);
            }
        }

        return view('student.tickets.index', compact('appointments', 'estimates'));
    }

    public function update(UpdateReservationRequest $request, Appointment $appointment): RedirectResponse
    {
        if ($appointment->status !== Appointment::STATUS_WAITING) {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu yang dapat diubah.');
        }

        $data = $request->validated();
        $appointment->update([
            'topik' => trim($data['topik']),
            'deskripsi' => isset($data['deskripsi']) && trim($data['deskripsi']) !== '' ? trim($data['deskripsi']) : null,
        ]);

        return back()->with('success', 'Topik bimbingan berhasil diperbarui.');
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        try {
            $this->appointmentService->transitionStatus(
                $appointment,
                Appointment::STATUS_CANCELLED,
                $request->user(),
            );
        } catch (BusinessRuleException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pengajuan bimbingan berhasil dibatalkan.');
    }

    public function destroy(Appointment $appointment): RedirectResponse
    {
        Gate::authorize('delete', $appointment);

        if ($appointment->status !== Appointment::STATUS_WAITING) {
            return back()->with('error', 'Hanya pengajuan berstatus Menunggu yang dapat dihapus.');
        }

        $appointment->delete();

        return back()->with('success', 'Pengajuan bimbingan berhasil dihapus.');
    }

    public function ticketStatusJson(Request $request): JsonResponse
    {
        $appointments = Appointment::with(['schedule'])
            ->where('student_id', $request->user()->id)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->orderByDesc('created_at')
            ->get();

        $payload = $appointments->map(function (Appointment $item) {
            $meta = $this->appointmentService->estimateTime($item);

            return [
                'id' => $item->id,
                'ticket_number' => StatusBadge::formatTicketNumber($item->no_antrean),
                'status' => $item->status,
                'status_label' => StatusBadge::label($item->status),
                'status_badge' => StatusBadge::badgeClass($item->status),
                'active_ahead' => $meta['active_ahead'],
                'estimated_time' => $meta['estimated_time'],
                'remaining_quota' => $this->appointmentService->remainingQuota($item->schedule),
            ];
        });

        return response()->json([
            'tickets' => $payload,
        ]);
    }
}
