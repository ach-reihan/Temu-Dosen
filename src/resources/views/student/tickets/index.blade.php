@extends('layouts.app')

@section('title', 'Tiket Saya & Riwayat')

@section('content')
@php
    use App\Models\Appointment;
    use App\Support\StatusBadge;
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Tiket Saya &amp; Riwayat Bimbingan</h1>
        <p class="text-muted small mb-0">Status antrean diperbarui otomatis setiap beberapa detik.</p>
    </div>
    <a href="{{ route('student.lecturers.index') }}" class="btn td-btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i> Ajukan Bimbingan
    </a>
</div>

@if ($appointments->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center text-muted">
            <i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>
            Anda belum memiliki tiket bimbingan.
            <div class="mt-3">
                <a href="{{ route('student.lecturers.index') }}" class="btn td-btn-primary btn-sm">Cari Dosen &amp; Jadwal</a>
            </div>
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach ($appointments as $item)
            <div class="col-12" data-ticket-card="{{ $item->id }}">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                            <div class="d-flex flex-column flex-sm-row gap-3 flex-grow-1">
                                <div class="text-center p-3 rounded border bg-light align-self-start" style="min-width: 100px;">
                                    <div class="small text-muted">Tiket</div>
                                    <div class="h4 fw-bold td-text-navy mb-0">{{ StatusBadge::formatTicketNumber($item->no_antrean) }}</div>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <span class="fw-bold td-text-navy">{{ $item->schedule->lecturer->nama }}</span>
                                        <span class="badge {{ StatusBadge::badgeClass($item->status) }}" data-ticket-badge="{{ $item->id }}">
                                            {{ StatusBadge::label($item->status) }}
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-2">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $item->schedule->tanggal->format('d/m/Y') }}
                                        &bull; {{ substr($item->schedule->jam_mulai, 0, 5) }} - {{ substr($item->schedule->jam_selesai, 0, 5) }}
                                        &bull; <i class="bi bi-geo-alt me-1"></i>{{ $item->schedule->lokasi }}
                                    </div>
                                    <div class="mb-1"><strong>Topik:</strong> {{ $item->topik }}</div>
                                    @if ($item->deskripsi)
                                        <div class="small text-muted mb-2">{{ $item->deskripsi }}</div>
                                    @endif

                                    @if (isset($estimates[$item->id]))
                                        <div class="d-flex flex-wrap gap-2 small mt-2">
                                            <span class="badge bg-light text-dark border">
                                                Antrean di depan Anda: <strong data-ticket-ahead="{{ $item->id }}">{{ $estimates[$item->id]['active_ahead'] }}</strong>
                                            </span>
                                            <span class="badge bg-light text-dark border">
                                                Perkiraan jam temu: <strong data-ticket-est="{{ $item->id }}">{{ $estimates[$item->id]['estimated_time'] }}</strong>
                                            </span>
                                        </div>
                                    @endif

                                    @if ($item->catatan_dosen)
                                        <div class="mt-3 p-3 rounded border {{ $item->status === Appointment::STATUS_REJECTED ? 'bg-danger-subtle border-danger-subtle' : 'bg-primary-subtle border-primary-subtle' }} small">
                                            <div class="fw-semibold mb-1">
                                                {{ $item->status === Appointment::STATUS_REJECTED ? 'Alasan Penolakan:' : 'Catatan Dosen:' }}
                                            </div>
                                            <div>{{ $item->catatan_dosen }}</div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="d-flex flex-row flex-md-column gap-2 justify-content-start align-items-md-end flex-shrink-0">
                                @if ($item->status === Appointment::STATUS_WAITING)
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editTicketModal{{ $item->id }}">
                                        Ubah Topik
                                    </button>
                                    <form method="POST" action="{{ route('student.reservations.cancel', $item) }}" onsubmit="return confirm('Batalkan pengajuan bimbingan ini?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Batalkan</button>
                                    </form>
                                    <form method="POST" action="{{ route('student.reservations.destroy', $item) }}" onsubmit="return confirm('Hapus pengajuan ini secara permanen?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                    </form>
                                @elseif ($item->status === Appointment::STATUS_APPROVED)
                                    <form method="POST" action="{{ route('student.reservations.cancel', $item) }}" onsubmit="return confirm('Batalkan pengajuan yang sudah disetujui ini?');">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-warning">Batalkan</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($item->status === Appointment::STATUS_WAITING)
                <div class="modal fade" id="editTicketModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('student.reservations.update', $item) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h2 class="modal-title h6 fw-bold td-text-navy">Ubah Topik {{ StatusBadge::formatTicketNumber($item->no_antrean) }}</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Topik Bimbingan <span class="text-danger">*</span></label>
                                        <input type="text" name="topik" value="{{ $item->topik }}" class="form-control" maxlength="150" required>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label fw-semibold">Deskripsi Singkat</label>
                                        <textarea name="deskripsi" rows="3" class="form-control" maxlength="1500">{{ $item->deskripsi }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn td-btn-primary">Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif
@endsection

@push('scripts')
<script>
    (function () {
        const endpoint = @json(route('student.api.ticket-status'));
        const hasActive = @json(! empty($estimates));
        if (!hasActive) return;

        let lastSignature = null;

        async function pollTickets() {
            try {
                const response = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) return;
                const data = await response.json();
                const tickets = data.tickets || [];

                const currentSignature = JSON.stringify(tickets.map(t => [t.id, t.status]));
                if (lastSignature !== null && currentSignature !== lastSignature) {
                    if (!document.querySelector('.modal.show')) {
                        window.location.reload();
                        return;
                    }
                }
                lastSignature = currentSignature;

                tickets.forEach(t => {
                    const badge = document.querySelector(`[data-ticket-badge="${t.id}"]`);
                    const ahead = document.querySelector(`[data-ticket-ahead="${t.id}"]`);
                    const est = document.querySelector(`[data-ticket-est="${t.id}"]`);
                    if (badge) {
                        badge.className = `badge ${t.status_badge}`;
                        badge.textContent = t.status_label;
                    }
                    if (ahead) ahead.textContent = t.active_ahead;
                    if (est) est.textContent = t.estimated_time;
                });
            } catch (e) {
                // Ignore transient errors
            }
        }

        setInterval(pollTickets, 8000);
    })();
</script>
@endpush
