@extends('layouts.app')

@section('title', 'Jadwal Bimbingan Saya')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Jadwal Bimbingan Saya</h1>
        <p class="text-muted small mb-0">Kelola slot waktu, lokasi, durasi per mahasiswa, dan kuota bimbingan.</p>
    </div>
    <button type="button" class="btn td-btn-primary" data-bs-toggle="modal" data-bs-target="#createScheduleModal">
        <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
    </button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($schedules->isEmpty())
            <div class="p-5 text-center text-muted">
                <i class="bi bi-calendar-week fs-1 d-block mb-2"></i>
                Anda belum memiliki jadwal bimbingan. Klik <strong>Tambah Jadwal</strong> untuk membuka slot baru.
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Waktu</th>
                            <th>Lokasi</th>
                            <th>Durasi</th>
                            <th>Kuota</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td class="fw-semibold">{{ $schedule->tanggal->format('d/m/Y') }}</td>
                                <td>{{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }}</td>
                                <td>{{ $schedule->lokasi }}</td>
                                <td>{{ $schedule->durasi_menit }} mnt</td>
                                <td>
                                    <span class="fw-semibold">{{ $schedule->used_quota_count }}</span> / {{ $schedule->kuota }}
                                </td>
                                <td>
                                    <span class="badge {{ $schedule->isActive() ? 'bg-success' : 'bg-dark' }}">
                                        {{ $schedule->isActive() ? 'Aktif' : 'Tutup' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        <a href="{{ route('lecturer.queue.index', ['schedule_id' => $schedule->id]) }}" class="btn btn-sm btn-outline-primary" title="Lihat Antrean">
                                            <i class="bi bi-people"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editScheduleModal{{ $schedule->id }}">
                                            Ubah
                                        </button>
                                        @if ($schedule->total_appointments_count > 0)
                                            @if ($schedule->isActive())
                                                <form method="POST" action="{{ route('lecturer.schedules.close', $schedule) }}" onsubmit="return confirm('Tutup jadwal ini? Mahasiswa tidak akan bisa mengajukan reservasi baru.');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-sm btn-outline-warning">Tutup</button>
                                                </form>
                                            @endif
                                        @else
                                            <form method="POST" action="{{ route('lecturer.schedules.destroy', $schedule) }}" onsubmit="return confirm('Hapus jadwal ini secara permanen?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createScheduleModal" tabindex="-1" aria-labelledby="createScheduleLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('lecturer.schedules.store') }}">
                @csrf
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-bold td-text-navy" id="createScheduleLabel">Tambah Jadwal Bimbingan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="create_tanggal" class="form-label fw-semibold">Tanggal</label>
                        <input type="date" id="create_tanggal" name="tanggal" value="{{ old('tanggal', now()->toDateString()) }}" class="form-control" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label for="create_jam_mulai" class="form-label fw-semibold">Jam Mulai</label>
                            <input type="time" id="create_jam_mulai" name="jam_mulai" value="{{ old('jam_mulai', '09:00') }}" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label for="create_jam_selesai" class="form-label fw-semibold">Jam Selesai</label>
                            <input type="time" id="create_jam_selesai" name="jam_selesai" value="{{ old('jam_selesai', '11:00') }}" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="create_lokasi" class="form-label fw-semibold">Lokasi Pertemuan</label>
                        <input type="text" id="create_lokasi" name="lokasi" value="{{ old('lokasi', auth()->user()->lecturerProfile?->ruang_kerja) }}" class="form-control" maxlength="100" placeholder="Contoh: Ruang Dosen TI Lt. 2 - R.204" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="create_durasi" class="form-label fw-semibold">Durasi / Mahasiswa (menit)</label>
                            <input type="number" id="create_durasi" name="durasi_menit" value="{{ old('durasi_menit', 15) }}" min="1" max="180" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label for="create_kuota" class="form-label fw-semibold">Kuota Mahasiswa</label>
                            <input type="number" id="create_kuota" name="kuota" value="{{ old('kuota', 6) }}" min="1" max="100" class="form-control" required>
                        </div>
                    </div>
                    <div class="form-text mt-2">Pastikan (Kuota &times; Durasi) tidak melebihi rentang waktu jadwal.</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn td-btn-primary">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Modals -->
@foreach ($schedules as $schedule)
    <div class="modal fade" id="editScheduleModal{{ $schedule->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="{{ route('lecturer.schedules.update', $schedule) }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h6 fw-bold td-text-navy">Ubah Jadwal Bimbingan</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal</label>
                            <input type="date" name="tanggal" value="{{ $schedule->tanggal->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Jam Mulai</label>
                                <input type="time" name="jam_mulai" value="{{ substr($schedule->jam_mulai, 0, 5) }}" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Jam Selesai</label>
                                <input type="time" name="jam_selesai" value="{{ substr($schedule->jam_selesai, 0, 5) }}" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Lokasi Pertemuan</label>
                            <input type="text" name="lokasi" value="{{ $schedule->lokasi }}" class="form-control" maxlength="100" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Durasi (menit)</label>
                                <input type="number" name="durasi_menit" value="{{ $schedule->durasi_menit }}" min="1" max="180" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Kuota</label>
                                <input type="number" name="kuota" value="{{ $schedule->kuota }}" min="1" max="100" class="form-control" required>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select" required>
                                <option value="aktif" {{ $schedule->status === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                <option value="tutup" {{ $schedule->status === 'tutup' ? 'selected' : '' }}>Tutup</option>
                            </select>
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
@endforeach
@endsection
