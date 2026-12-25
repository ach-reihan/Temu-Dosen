@extends('layouts.app')

@section('title', 'Semua Jadwal Bimbingan')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold td-text-navy mb-1">Monitoring Semua Jadwal</h1>
    <p class="text-muted small mb-0">Tampilan baca-saja seluruh slot jadwal bimbingan lintas dosen.</p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($schedules->isEmpty())
            <div class="p-5 text-center text-muted">Belum ada jadwal bimbingan yang dibuat.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Dosen</th>
                            <th>Lokasi</th>
                            <th>Kuota Terisi</th>
                            <th>Total Pengajuan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td class="fw-semibold">{{ $schedule->tanggal->format('d/m/Y') }}</td>
                                <td>{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                <td>{{ $schedule->lecturer->nama }}</td>
                                <td>{{ $schedule->lokasi }}</td>
                                <td>{{ $schedule->used_quota_count }} / {{ $schedule->kuota }}</td>
                                <td>{{ $schedule->total_appointments_count }}</td>
                                <td>
                                    <span class="badge {{ $schedule->isActive() ? 'bg-success' : 'bg-dark' }}">
                                        {{ $schedule->isActive() ? 'Aktif' : 'Tutup' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($schedules->hasPages())
        <div class="card-footer bg-white">
            {{ $schedules->links() }}
        </div>
    @endif
</div>
@endsection
