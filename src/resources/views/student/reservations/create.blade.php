@extends('layouts.app')

@section('title', 'Formulir Pengajuan Bimbingan')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="mb-3">
            <a href="{{ route('student.lecturers.index') }}" class="text-decoration-none small td-text-navy">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Dosen
            </a>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom py-3">
                <h1 class="h5 fw-bold td-text-navy mb-0">Ajukan Reservasi Bimbingan</h1>
            </div>
            <div class="card-body p-4">
                <div class="p-3 rounded bg-light border mb-4">
                    <div class="fw-bold td-text-navy fs-6 mb-1">{{ $schedule->lecturer->nama }}</div>
                    <div class="small text-muted">
                        <div><i class="bi bi-calendar3 me-1"></i>{{ $schedule->tanggal->format('d/m/Y') }} &bull; {{ substr($schedule->jam_mulai, 0, 5) }} - {{ substr($schedule->jam_selesai, 0, 5) }} ({{ $schedule->durasi_menit }} menit/mahasiswa)</div>
                        <div><i class="bi bi-geo-alt me-1"></i>{{ $schedule->lokasi }}</div>
                        <div class="mt-1">
                            Sisa kuota:
                            <span class="badge {{ $remainingQuota > 0 ? 'bg-success' : 'bg-danger' }}">{{ $remainingQuota }} / {{ $schedule->kuota }}</span>
                        </div>
                    </div>
                </div>

                @if ($alreadyBooked)
                    <div class="alert alert-info mb-0">
                        <i class="bi bi-info-circle-fill me-2"></i>Anda sudah memiliki pengajuan aktif pada jadwal ini.
                        <a href="{{ route('student.tickets.index') }}" class="alert-link">Lihat Tiket Saya</a>.
                    </div>
                @elseif (! $schedule->isActive())
                    <div class="alert alert-warning mb-0">
                        <i class="bi bi-lock-fill me-2"></i>Jadwal ini sedang ditutup dan tidak menerima pengajuan baru.
                    </div>
                @elseif ($remainingQuota <= 0)
                    <div class="alert alert-danger mb-0">
                        <i class="bi bi-exclamation-octagon-fill me-2"></i>Kuota slot ini sudah penuh.
                    </div>
                @else
                    <form method="POST" action="{{ route('student.reservations.store', $schedule) }}" novalidate>
                        @csrf

                        <div class="mb-3">
                            <label for="topik" class="form-label fw-semibold">Topik Bimbingan <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="topik"
                                name="topik"
                                value="{{ old('topik') }}"
                                class="form-control @error('topik') is-invalid @enderror"
                                maxlength="150"
                                placeholder="Contoh: Review Bab II Landasan Teori"
                                required
                                autofocus
                            >
                            @error('topik')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="deskripsi" class="form-label fw-semibold">Deskripsi Singkat <span class="text-muted fw-normal">(Opsional)</span></label>
                            <textarea
                                id="deskripsi"
                                name="deskripsi"
                                rows="4"
                                class="form-control @error('deskripsi') is-invalid @enderror"
                                maxlength="1500"
                                placeholder="Jelaskan secara singkat hal yang ingin didiskusikan atau progres terakhir..."
                            >{{ old('deskripsi') }}</textarea>
                            @error('deskripsi')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('student.lecturers.index') }}" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn td-btn-primary px-4">
                                <i class="bi bi-send-fill me-1"></i> Kirim Pengajuan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
