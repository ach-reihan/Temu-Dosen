@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
@php
    use App\Support\StatusBadge;
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Mahasiswa</h1>
        <p class="text-muted small mb-0">Selamat datang, {{ auth()->user()->nama }} ({{ auth()->user()->nim_nip }}).</p>
    </div>
    <a href="{{ route('student.lecturers.index') }}" class="btn td-btn-primary btn-sm">
        <i class="bi bi-calendar-plus me-1"></i> Ajukan Bimbingan Baru
    </a>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-ticket-perforated-fill text-warning me-2"></i>Tiket Antrean Aktif
                </h2>
                @if ($activeAppointment)
                    <span class="badge {{ StatusBadge::badgeClass($activeAppointment->status) }}" id="active-ticket-badge">
                        {{ StatusBadge::label($activeAppointment->status) }}
                    </span>
                @endif
            </div>
            <div class="card-body p-4">
                @if ($activeAppointment)
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-4">
                        <div class="text-center p-3 rounded-3 border bg-light" style="min-width: 120px;">
                            <div class="small text-muted">No. Antrean</div>
                            <div class="display-6 fw-bold text-warning mb-0">{{ StatusBadge::formatTicketNumber($activeAppointment->no_antrean) }}</div>
                        </div>
                        <div class="flex-grow-1">
                            <div class="fw-bold td-text-navy fs-5">{{ $activeAppointment->schedule->lecturer->nama }}</div>
                            <div class="small text-muted mb-2">
                                <i class="bi bi-calendar3 me-1"></i>{{ $activeAppointment->schedule->tanggal->format('d/m/Y') }}
                                &bull; {{ substr($activeAppointment->schedule->jam_mulai, 0, 5) }}–{{ substr($activeAppointment->schedule->jam_selesai, 0, 5) }}
                                <br>
                                <i class="bi bi-geo-alt me-1"></i>{{ $activeAppointment->schedule->lokasi }}
                            </div>
                            <div class="small mb-2">
                                <strong>Topik:</strong> {{ $activeAppointment->topik }}
                            </div>
                            <div class="d-flex flex-wrap gap-2 small">
                                <span class="badge bg-light text-dark border">
                                    Antrean di depan Anda: <strong id="active-ticket-ahead">{{ $activeMeta['active_ahead'] }}</strong>
                                </span>
                                <span class="badge bg-light text-dark border">
                                    Perkiraan jam temu: <strong id="active-ticket-est">{{ $activeMeta['estimated_time'] }}</strong>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <a href="{{ route('student.tickets.index') }}" class="btn btn-sm btn-outline-primary">Lihat Detail Tiket</a>
                    </div>
                @else
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-ticket-perforated fs-1 d-block mb-2"></i>
                        Anda belum memiliki tiket bimbingan yang aktif.
                        <div class="mt-3">
                            <a href="{{ route('student.lecturers.index') }}" class="btn td-btn-primary btn-sm">Cari Dosen &amp; Jadwal</a>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-search me-2"></i>Cari Dosen Cepat
                </h2>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-center">
                <p class="small text-muted mb-3">Cari dosen berdasarkan nama atau bidang keahlian untuk melihat jadwal bimbingan yang tersedia.</p>
                <form method="GET" action="{{ route('student.lecturers.index') }}">
                    <div class="input-group">
                        <input type="text" name="q" class="form-control" placeholder="Nama dosen / bidang keahlian...">
                        <button type="submit" class="btn td-btn-primary">Cari</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold td-text-navy mb-0">
            <i class="bi bi-clock-history me-2"></i>Riwayat Pengajuan Terbaru
        </h2>
        <a href="{{ route('student.tickets.index') }}" class="small text-decoration-none td-text-navy fw-semibold">Lihat Semua</a>
    </div>
    <div class="card-body p-0">
        @if ($recentHistory->isEmpty())
            <div class="p-4 text-center text-muted small">Belum ada riwayat pengajuan bimbingan.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tiket</th>
                            <th>Dosen</th>
                            <th>Tanggal</th>
                            <th>Topik</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentHistory as $item)
                            <tr>
                                <td class="fw-semibold td-text-navy">{{ StatusBadge::formatTicketNumber($item->no_antrean) }}</td>
                                <td>{{ $item->schedule->lecturer->nama }}</td>
                                <td>{{ $item->schedule->tanggal->format('d/m/Y') }}</td>
                                <td>{{ $item->topik }}</td>
                                <td>
                                    <span class="badge {{ StatusBadge::badgeClass($item->status) }}">
                                        {{ StatusBadge::label($item->status) }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

@if ($activeAppointment)
    @push('scripts')
    <script>
        (function () {
            const ticketId = {{ $activeAppointment->id }};
            const endpoint = @json(route('student.api.ticket-status'));

            async function pollTicket() {
                try {
                    const response = await fetch(endpoint, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) return;
                    const data = await response.json();
                    const found = (data.tickets || []).find(t => t.id === ticketId);
                    if (!found) {
                        window.location.reload();
                        return;
                    }
                    const badge = document.getElementById('active-ticket-badge');
                    const ahead = document.getElementById('active-ticket-ahead');
                    const est = document.getElementById('active-ticket-est');
                    if (badge) {
                        badge.className = `badge ${found.status_badge}`;
                        badge.textContent = found.status_label;
                    }
                    if (ahead) ahead.textContent = found.active_ahead;
                    if (est) est.textContent = found.estimated_time;
                } catch (e) {
                    // Ignore transient errors
                }
            }

            setInterval(pollTicket, 8000);
        })();
    </script>
    @endpush
@endif
