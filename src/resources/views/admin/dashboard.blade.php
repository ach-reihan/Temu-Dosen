@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('content')
@php
    use App\Support\StatusBadge;
@endphp

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Administrator</h1>
        <p class="text-muted small mb-0">
            Ringkasan data pengguna, jadwal, dan aktivitas untuk
            <span class="fw-semibold text-dark">{{ $tenant?->nama }}</span>
            @if ($tenant?->kode)
                <span class="badge bg-light text-dark border ms-1">{{ $tenant->kode }}</span>
            @endif
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.tenant.edit') }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-building me-1"></i> Profil Institusi
        </a>
        <a href="{{ route('admin.users.create') }}" class="btn td-btn-primary btn-sm">
            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
        </a>
        <a href="{{ route('admin.logs.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-activity me-1"></i> Lihat Log Sistem
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Admin</div>
                <div class="h3 fw-bold td-text-navy mb-0">{{ $stats['admins'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Dosen</div>
                <div class="h3 fw-bold td-text-navy mb-0">{{ $stats['lecturers'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Mahasiswa</div>
                <div class="h3 fw-bold td-text-navy mb-0">{{ $stats['students'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Jadwal Aktif</div>
                <div class="h3 fw-bold text-success mb-0">{{ $stats['active_schedules'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Menunggu</div>
                <div class="h3 fw-bold text-warning mb-0">{{ $stats['waiting_appointments'] }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-4 col-lg-2">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Selesai</div>
                <div class="h3 fw-bold text-primary mb-0">{{ $stats['completed_appointments'] }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold td-text-navy mb-0">
            <i class="bi bi-activity me-2"></i>Aktivitas Perubahan Status Terbaru
        </h2>
        <a href="{{ route('admin.logs.index') }}" class="small fw-semibold td-text-navy text-decoration-none">Lihat Semua Log</a>
    </div>
    <div class="card-body p-0">
        @if ($recentLogs->isEmpty())
            <div class="p-4 text-center text-muted small">Belum ada log aktivitas.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Tiket</th>
                            <th>Mahasiswa</th>
                            <th>Perubahan Status</th>
                            <th>Diubah Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentLogs as $log)
                            <tr>
                                <td class="small">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="fw-semibold td-text-navy">{{ StatusBadge::formatTicketNumber($log->appointment->no_antrean) }}</td>
                                <td>{{ $log->appointment->student->nama }}</td>
                                <td>
                                    @if ($log->status_lama)
                                        <span class="badge {{ StatusBadge::badgeClass($log->status_lama) }}">{{ StatusBadge::label($log->status_lama) }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    @endif
                                    <span class="badge {{ StatusBadge::badgeClass($log->status_baru) }}">{{ StatusBadge::label($log->status_baru) }}</span>
                                </td>
                                <td class="small">{{ $log->changer->nama }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
