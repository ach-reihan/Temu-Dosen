@extends('layouts.app')

@section('title', 'Dashboard Dosen')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Dosen</h1>
        <p class="text-muted small mb-0">Selamat datang, {{ auth()->user()->nama }} ({{ auth()->user()->nim_nip }}).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('lecturer.schedules.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-calendar-plus me-1"></i> Kelola Jadwal
        </a>
        <a href="{{ route('lecturer.queue.index') }}" class="btn td-btn-primary btn-sm">
            <i class="bi bi-people-fill me-1"></i> Buka Panel Antrean
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Menunggu Persetujuan</div>
                <div class="h3 fw-bold text-secondary mb-0">{{ $waitingTotal }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Disetujui</div>
                <div class="h3 fw-bold text-success mb-0">{{ $approvedTotal }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Sedang Berlangsung</div>
                <div class="h3 fw-bold text-warning mb-0">{{ $inProgressTotal }}</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small mb-1">Selesai</div>
                <div class="h3 fw-bold text-primary mb-0">{{ $completedTotal }}</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
        <h2 class="h6 fw-semibold td-text-navy mb-0">
            <i class="bi bi-calendar-day me-2"></i>Jadwal Bimbingan Hari Ini
        </h2>
        <span class="badge bg-light text-dark border">{{ now()->translatedFormat('d M Y') }}</span>
    </div>
    <div class="card-body p-0">
        @if ($todaySchedules->isEmpty())
            <div class="p-4 text-center text-muted">
                <i class="bi bi-calendar-x fs-2 d-block mb-2"></i>
                Belum ada jadwal bimbingan untuk hari ini.
                <div class="mt-2">
                    <a href="{{ route('lecturer.schedules.index') }}" class="btn btn-sm td-btn-primary">Buat Jadwal Baru</a>
                </div>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jam</th>
                            <th>Lokasi</th>
                            <th>Kuota Terisi</th>
                            <th>Menunggu</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($todaySchedules as $schedule)
                            <tr>
                                <td class="fw-semibold">{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                <td>{{ $schedule->lokasi }}</td>
                                <td>{{ $schedule->active_appointments_count }} / {{ $schedule->kuota }}</td>
                                <td><span class="badge bg-secondary">{{ $schedule->waiting_count }}</span></td>
                                <td>
                                    <span class="badge {{ $schedule->isActive() ? 'bg-success' : 'bg-dark' }}">
                                        {{ $schedule->isActive() ? 'Aktif' : 'Tutup' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('lecturer.queue.index', ['schedule_id' => $schedule->id]) }}" class="btn btn-sm td-btn-primary">
                                        Lihat Antrean
                                    </a>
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
