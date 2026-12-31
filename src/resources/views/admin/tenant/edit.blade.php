@extends('layouts.app')

@section('title', 'Profil Institusi')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Profil Institusi / Program Studi</h1>
        <p class="text-muted small mb-0">Kelola identitas ruang kerja (tenant) yang tampil bagi dosen dan mahasiswa di institusi Anda.</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
    </a>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-info-circle-fill me-2"></i>Ringkasan Ruang Kerja (Tenant)
                </h2>
            </div>
            <div class="card-body p-4">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted mb-3">Kode Tenant</dt>
                    <dd class="col-7 fw-semibold td-text-navy mb-3">{{ $tenant->kode }}</dd>

                    <dt class="col-5 text-muted mb-3">Slug Identitas</dt>
                    <dd class="col-7 mb-3"><code>{{ $tenant->slug }}</code></dd>

                    <dt class="col-5 text-muted mb-3">Status Layanan</dt>
                    <dd class="col-7 mb-3">
                        @if ($tenant->is_active)
                            <span class="badge bg-success">Aktif</span>
                        @else
                            <span class="badge bg-secondary">Nonaktif</span>
                        @endif
                    </dd>

                    <dt class="col-5 text-muted mb-3">Total Pengguna</dt>
                    <dd class="col-7 fw-semibold mb-3">{{ $tenant->users_count }} akun</dd>

                    <dt class="col-5 text-muted mb-0">Terdaftar Sejak</dt>
                    <dd class="col-7 mb-0">{{ $tenant->created_at?->format('d/m/Y H:i') }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-building-gear me-2"></i>Ubah Informasi Institusi
                </h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('admin.tenant.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="kode_display" class="form-label fw-semibold">Kode Institusi</label>
                        <input type="text" id="kode_display" class="form-control bg-light" value="{{ $tenant->kode }}" disabled>
                        <div class="form-text">Kode unik institusi tidak dapat diubah setelah pendaftaran.</div>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Program Studi / Institusi</label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            value="{{ old('nama', $tenant->nama) }}"
                            class="form-control @error('nama') is-invalid @enderror"
                            maxlength="150"
                            required
                        >
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="fakultas_institusi" class="form-label fw-semibold">Fakultas &amp; Perguruan Tinggi</label>
                        <input
                            type="text"
                            id="fakultas_institusi"
                            name="fakultas_institusi"
                            value="{{ old('fakultas_institusi', $tenant->fakultas_institusi) }}"
                            class="form-control @error('fakultas_institusi') is-invalid @enderror"
                            maxlength="150"
                            placeholder="Contoh: Fakultas Teknik, Universitas Lambung Mangkurat"
                        >
                        @error('fakultas_institusi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn td-btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
