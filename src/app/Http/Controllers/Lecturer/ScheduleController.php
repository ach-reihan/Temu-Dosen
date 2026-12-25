<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Lecturer\StoreScheduleRequest;
use App\Http\Requests\Lecturer\UpdateScheduleRequest;
use App\Models\Appointment;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $schedules = Schedule::where('lecturer_id', $request->user()->id)
            ->withCount([
                'appointments as total_appointments_count',
                'appointments as used_quota_count' => fn ($q) => $q->whereIn('status', Appointment::QUOTA_COUNTING_STATUSES),
            ])
            ->orderByDesc('tanggal')
            ->orderBy('jam_mulai')
            ->get();

        return view('lecturer.schedules.index', compact('schedules'));
    }

    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Schedule::create([
            'lecturer_id' => $request->user()->id,
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'lokasi' => trim($data['lokasi']),
            'durasi_menit' => (int) $data['durasi_menit'],
            'kuota' => (int) $data['kuota'],
            'status' => Schedule::STATUS_ACTIVE,
        ]);

        return redirect()
            ->route('lecturer.schedules.index')
            ->with('success', 'Jadwal bimbingan berhasil ditambahkan.');
    }

    public function update(UpdateScheduleRequest $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->validated();

        $schedule->update([
            'tanggal' => $data['tanggal'],
            'jam_mulai' => $data['jam_mulai'].':00',
            'jam_selesai' => $data['jam_selesai'].':00',
            'lokasi' => trim($data['lokasi']),
            'durasi_menit' => (int) $data['durasi_menit'],
            'kuota' => (int) $data['kuota'],
            'status' => $data['status'],
        ]);

        return redirect()
            ->route('lecturer.schedules.index')
            ->with('success', 'Jadwal bimbingan berhasil diperbarui.');
    }

    public function close(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('close', $schedule);

        $schedule->update([
            'status' => Schedule::STATUS_CLOSED,
        ]);

        return redirect()
            ->route('lecturer.schedules.index')
            ->with('success', 'Jadwal bimbingan berhasil ditutup.');
    }

    public function destroy(Schedule $schedule): RedirectResponse
    {
        Gate::authorize('delete', $schedule);

        if ($schedule->appointments()->exists()) {
            return redirect()
                ->route('lecturer.schedules.index')
                ->with('error', 'Jadwal tidak dapat dihapus karena sudah memiliki reservasi. Gunakan tombol Tutup.');
        }

        $schedule->delete();

        return redirect()
            ->route('lecturer.schedules.index')
            ->with('success', 'Jadwal bimbingan berhasil dihapus.');
    }
}
