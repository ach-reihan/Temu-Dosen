@extends('layouts.app')

@section('title', 'Log Sistem')

@section('content')
@php
    use App\Support\StatusBadge;
@endphp

<div class="mb-4">
    <h1 class="h4 fw-bold td-text-navy mb-1">Log Aktivitas Sistem</h1>
    <p class="text-muted small mb-0">Audit otomatis setiap perubahan status reservasi dari tabel <code>appointment_logs</code>.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.logs.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-6">
                <select name="status" class="form-select">
                    <option value="">Semua Status Baru</option>
                    @foreach ($validStatuses as $st)
                        <option value="{{ $st }}" {{ $status === $st ? 'selected' : '' }}>{{ StatusBadge::label($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn td-btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($logs->isEmpty())
            <div class="p-5 text-center text-muted">Belum ada log perubahan status yang cocok.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Waktu</th>
                            <th>Tiket &amp; Jadwal</th>
                            <th>Mahasiswa</th>
                            <th>Dosen</th>
                            <th>Perubahan Status</th>
                            <th>Diubah Oleh</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="small">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <div class="fw-semibold td-text-navy">{{ StatusBadge::formatTicketNumber($log->appointment->no_antrean) }}</div>
                                    <div class="small text-muted">{{ $log->appointment->schedule->tanggal->format('d/m/Y') }}</div>
                                </td>
                                <td class="small">{{ $log->appointment->student->nama }}</td>
                                <td class="small">{{ $log->appointment->schedule->lecturer->nama }}</td>
                                <td>
                                    @if ($log->status_lama)
                                        <span class="badge {{ StatusBadge::badgeClass($log->status_lama) }}">{{ StatusBadge::label($log->status_lama) }}</span>
                                        <i class="bi bi-arrow-right mx-1 text-muted"></i>
                                    @else
                                        <span class="badge bg-light text-muted border">Baru</span>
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
    @if ($logs->hasPages())
        <div class="card-footer bg-white">
            {{ $logs->links() }}
        </div>
    @endif
</div>
@endsection
