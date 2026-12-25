@extends('layouts.app')

@section('title', 'Cari Dosen & Jadwal')

@section('content')
<div class="mb-4">
    <h1 class="h4 fw-bold td-text-navy mb-1">Cari Dosen &amp; Jadwal Bimbingan</h1>
    <p class="text-muted small mb-0">Temukan dosen pembimbing berdasarkan nama atau bidang keahlian, lalu pilih slot jadwal yang tersedia.</p>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('student.lecturers.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-9">
                <input type="text" name="q" value="{{ $query }}" class="form-control" placeholder="Cari nama dosen atau bidang keahlian (contoh: Basis Data, Jaringan)...">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn td-btn-primary flex-grow-1">
                    <i class="bi bi-search me-1"></i> Cari
                </button>
                @if ($query !== '')
                    <a href="{{ route('student.lecturers.index') }}" class="btn btn-outline-secondary">Reset</a>
                @endif
            </div>
        </form>
    </div>
</div>

@if ($lecturers->isEmpty())
    <div class="card border-0 shadow-sm">
        <div class="card-body p-5 text-center text-muted">
            <i class="bi bi-person-x fs-1 d-block mb-2"></i>
            Dosen dengan kata kunci "<strong>{{ $query }}</strong>" tidak ditemukan.
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach ($lecturers as $lecturer)
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-bottom py-3">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                            <div>
                                <h2 class="h6 fw-bold td-text-navy mb-1">{{ $lecturer->nama }}</h2>
                                <div class="small text-muted">
                                    <span><i class="bi bi-award me-1"></i>{{ $lecturer->lecturerProfile?->bidang_keahlian ?: 'Belum dicantumkan' }}</span>
                                    @if ($lecturer->lecturerProfile?->ruang_kerja)
                                        <span class="ms-3"><i class="bi bi-geo-alt me-1"></i>{{ $lecturer->lecturerProfile->ruang_kerja }}</span>
                                    @endif
                                </div>
                            </div>
                            <span class="badge bg-light text-dark border">NIP: {{ $lecturer->nim_nip }}</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        @if ($lecturer->schedules->isEmpty())
                            <div class="p-3 text-muted small">Belum ada slot jadwal aktif mendatang untuk dosen ini.</div>
                        @else
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jam</th>
                                            <th>Lokasi</th>
                                            <th>Durasi</th>
                                            <th>Sisa Kuota</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($lecturer->schedules as $schedule)
                                            @php
                                                $remaining = max(0, $schedule->kuota - $schedule->used_quota_count);
                                            @endphp
                                            <tr>
                                                <td class="fw-semibold">{{ $schedule->tanggal->format('d/m/Y') }}</td>
                                                <td>{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                                <td>{{ $schedule->lokasi }}</td>
                                                <td>{{ $schedule->durasi_menit }} mnt</td>
                                                <td>
                                                    <span class="badge {{ $remaining > 0 ? 'bg-success' : 'bg-danger' }}">
                                                        {{ $remaining > 0 ? "{$remaining} tersisa" : 'Penuh' }}
                                                    </span>
                                                </td>
                                                <td class="text-end">
                                                    @if ($remaining > 0)
                                                        <a href="{{ route('student.reservations.create', $schedule) }}" class="btn btn-sm td-btn-primary">
                                                            Ajukan Bimbingan
                                                        </a>
                                                    @else
                                                        <button type="button" class="btn btn-sm btn-secondary" disabled>Penuh</button>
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
            </div>
        @endforeach
    </div>
@endif
@endsection
