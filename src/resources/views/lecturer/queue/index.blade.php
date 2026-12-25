@extends('layouts.app')

@section('title', 'Panel Antrean Bimbingan')

@section('content')
@php
    use App\Models\Appointment;
    use App\Support\StatusBadge;
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Panel Antrean Bimbingan</h1>
        <p class="text-muted small mb-0">Kelola persetujuan, pemanggilan antrean, dan catatan hasil bimbingan.</p>
    </div>

    @if ($selectedSchedule)
        <form method="POST" action="{{ route('lecturer.queue.call-next', $selectedSchedule) }}">
            @csrf
            <button type="submit" class="btn btn-warning fw-semibold text-dark">
                <i class="bi bi-megaphone-fill me-1"></i> Panggil Antrean Berikutnya
            </button>
        </form>
    @endif
</div>

@if ($schedules->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center text-muted">
            <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
            Belum ada jadwal bimbingan. Silakan buat jadwal terlebih dahulu.
            <div class="mt-3">
                <a href="{{ route('lecturer.schedules.index') }}" class="btn td-btn-primary btn-sm">Ke Halaman Jadwal</a>
            </div>
        </div>
    </div>
@else
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('lecturer.queue.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-8">
                    <label for="schedule_id" class="form-label fw-semibold small">Pilih Slot Jadwal</label>
                    <select id="schedule_id" name="schedule_id" class="form-select" onchange="this.form.submit()">
                        @foreach ($schedules as $schedule)
                            <option value="{{ $schedule->id }}" {{ $selectedSchedule && $selectedSchedule->id === $schedule->id ? 'selected' : '' }}>
                                {{ $schedule->tanggal->format('d/m/Y') }} &bull; {{ substr($schedule->jam_mulai, 0, 5) }}–{{ substr($schedule->jam_selesai, 0, 5) }} &bull; {{ $schedule->lokasi }} ({{ $schedule->isActive() ? 'Aktif' : 'Tutup' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-4 text-md-end">
                    @if ($selectedSchedule)
                        <div class="small text-muted">Kuota Terisi</div>
                        <div class="fw-bold td-text-navy">
                            <span id="queue-used-quota">{{ $usedQuota }}</span> / {{ $selectedSchedule->kuota }} mahasiswa
                            <span class="badge bg-light text-muted border ms-1" id="queue-live-indicator">Live</span>
                        </div>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            @if ($appointments->isEmpty())
                <div class="p-5 text-center text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    Belum ada mahasiswa yang mendaftar pada slot jadwal ini.
                </div>
            @else
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>No. Antrean</th>
                                <th>Mahasiswa</th>
                                <th>Topik</th>
                                <th>Estimasi</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($appointments as $item)
                                <tr data-appointment-row="{{ $item->id }}">
                                    <td>
                                        <span class="fw-bold fs-6 td-text-navy">{{ StatusBadge::formatTicketNumber($item->no_antrean) }}</span>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->student->nama }}</div>
                                        <div class="small text-muted">{{ $item->student->nim_nip }}</div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold">{{ $item->topik }}</div>
                                        @if ($item->deskripsi)
                                            <div class="small text-muted">{{ $item->deskripsi }}</div>
                                        @endif
                                        @if ($item->catatan_dosen)
                                            <div class="small mt-1 p-2 bg-light rounded border">
                                                <strong>{{ $item->status === Appointment::STATUS_REJECTED ? 'Alasan Tolak:' : 'Catatan:' }}</strong>
                                                {{ $item->catatan_dosen }}
                                            </div>
                                        @endif
                                    </td>
                                    <td data-estimated-time="{{ $item->id }}">
                                        {{ $estimates[$item->id]['estimated_time'] ?? '-' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ StatusBadge::badgeClass($item->status) }}" data-status-badge="{{ $item->id }}">
                                            {{ StatusBadge::label($item->status) }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if ($item->status === Appointment::STATUS_WAITING)
                                            <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                                <form method="POST" action="{{ route('lecturer.queue.approve', $item) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-success">Setujui</button>
                                                </form>
                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $item->id }}">
                                                    Tolak
                                                </button>
                                            </div>
                                        @elseif ($item->status === Appointment::STATUS_IN_PROGRESS)
                                            <button type="button" class="btn btn-sm td-btn-primary" data-bs-toggle="modal" data-bs-target="#completeModal{{ $item->id }}">
                                                Selesaikan
                                            </button>
                                        @else
                                            <span class="text-muted small">&mdash;</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    @foreach ($appointments as $item)
        @if ($item->status === Appointment::STATUS_WAITING)
            <div class="modal fade" id="rejectModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('lecturer.queue.reject', $item) }}">
                            @csrf
                            @method('PATCH')
                            <div class="modal-header">
                                <h2 class="modal-title h6 fw-bold text-danger">Tolak Pengajuan {{ StatusBadge::formatTicketNumber($item->no_antrean) }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-2">Mahasiswa: <strong>{{ $item->student->nama }}</strong></p>
                                <label class="form-label fw-semibold">Alasan Penolakan <span class="text-danger">*</span></label>
                                <textarea name="catatan_dosen" class="form-control" rows="3" maxlength="1000" placeholder="Jelaskan alasan penolakan secara singkat dan jelas..." required></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-danger">Kirim Penolakan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif

        @if ($item->status === Appointment::STATUS_IN_PROGRESS)
            <div class="modal fade" id="completeModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('lecturer.queue.complete', $item) }}">
                            @csrf
                            @method('PATCH')
                            <div class="modal-header">
                                <h2 class="modal-title h6 fw-bold td-text-navy">Selesaikan Bimbingan {{ StatusBadge::formatTicketNumber($item->no_antrean) }}</h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>
                            <div class="modal-body">
                                <p class="small text-muted mb-2">Mahasiswa: <strong>{{ $item->student->nama }}</strong> &bull; {{ $item->topik }}</p>
                                <label class="form-label fw-semibold">Catatan / Revisi Bimbingan</label>
                                <textarea name="catatan_dosen" class="form-control" rows="4" maxlength="2000" placeholder="Tuliskan rangkuman arahan atau poin revisi untuk mahasiswa..."></textarea>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn td-btn-primary">Simpan &amp; Selesaikan</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endif
@endsection

@if ($selectedSchedule)
    @push('scripts')
    <script>
        (function () {
            const endpoint = @json(route('lecturer.api.queue-status', ['schedule_id' => $selectedSchedule->id]));
            let lastSignature = null;

            async function pollQueue() {
                try {
                    const response = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) return;
                    const data = await response.json();

                    const usedEl = document.getElementById('queue-used-quota');
                    if (usedEl) usedEl.textContent = data.used_quota;

                    const currentSignature = JSON.stringify(data.appointments.map(a => [a.id, a.status]));
                    if (lastSignature !== null && currentSignature !== lastSignature) {
                        // Reload cleanly when a new student registers or status changes externally
                        if (!document.querySelector('.modal.show')) {
                            window.location.reload();
                            return;
                        }
                    }
                    lastSignature = currentSignature;

                    data.appointments.forEach(item => {
                        const badge = document.querySelector(`[data-status-badge="${item.id}"]`);
                        if (badge) {
                            badge.className = `badge ${item.status_badge}`;
                            badge.textContent = item.status_label;
                        }
                        const est = document.querySelector(`[data-estimated-time="${item.id}"]`);
                        if (est) est.textContent = item.estimated_time;
                    });
                } catch (e) {
                    // Ignore transient network errors during polling
                }
            }

            setInterval(pollQueue, 8000);
        })();
    </script>
    @endpush
@endif
