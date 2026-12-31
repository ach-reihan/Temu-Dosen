@extends('layouts.app')

@section('title', 'Pendaftaran Institusi Baru')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-12 col-sm-11 col-md-9 col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 56px; height: 56px; background-color: #1B365D;">
                        <i class="bi bi-building-add text-warning fs-4"></i>
                    </div>
                    <h1 class="h4 fw-bold td-text-navy mb-1">Daftarkan Institusi / Program Studi</h1>
                    <p class="text-muted small mb-0">Buat ruang kerja TemuDosen mandiri yang terisolasi untuk program studi atau institusi Anda.</p>
                </div>

                <form method="POST" action="{{ route('tenant.register.store') }}" novalidate>
                    @csrf

                    <h2 class="h6 fw-semibold td-text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-building me-1"></i> Data Program Studi / Institusi
                    </h2>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-4">
                            <label for="kode" class="form-label fw-semibold">Kode Institusi</label>
                            <input
                                type="text"
                                id="kode"
                                name="kode"
                                value="{{ old('kode') }}"
                                class="form-control text-uppercase @error('kode') is-invalid @enderror"
                                placeholder="Contoh: SI-ULM"
                                maxlength="30"
                                required
                                autofocus
                            >
                            @error('kode')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Huruf, angka, tanda hubung (-).</div>
                        </div>
                        <div class="col-12 col-md-8">
                            <label for="nama_tenant" class="form-label fw-semibold">Nama Program Studi / Institusi</label>
                            <input
                                type="text"
                                id="nama_tenant"
                                name="nama_tenant"
                                value="{{ old('nama_tenant') }}"
                                class="form-control @error('nama_tenant') is-invalid @enderror"
                                placeholder="Contoh: S1 Sistem Informasi"
                                maxlength="150"
                                required
                            >
                            @error('nama_tenant')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="fakultas_institusi" class="form-label fw-semibold">Fakultas &amp; Perguruan Tinggi <span class="text-muted fw-normal">(Opsional)</span></label>
                        <input
                            type="text"
                            id="fakultas_institusi"
                            name="fakultas_institusi"
                            value="{{ old('fakultas_institusi') }}"
                            class="form-control @error('fakultas_institusi') is-invalid @enderror"
                            placeholder="Contoh: Fakultas Teknik, Universitas Lambung Mangkurat"
                            maxlength="150"
                        >
                        @error('fakultas_institusi')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <h2 class="h6 fw-semibold td-text-navy border-bottom pb-2 mb-3">
                        <i class="bi bi-person-badge me-1"></i> Akun Administrator Pertama
                    </h2>

                    <div class="mb-3">
                        <label for="admin_nama" class="form-label fw-semibold">Nama Lengkap Administrator</label>
                        <input
                            type="text"
                            id="admin_nama"
                            name="admin_nama"
                            value="{{ old('admin_nama') }}"
                            class="form-control @error('admin_nama') is-invalid @enderror"
                            placeholder="Contoh: Admin Prodi Sistem Informasi"
                            maxlength="100"
                            required
                        >
                        @error('admin_nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="admin_nim_nip" class="form-label fw-semibold">ID / NIP Administrator</label>
                            <input
                                type="text"
                                id="admin_nim_nip"
                                name="admin_nim_nip"
                                value="{{ old('admin_nim_nip') }}"
                                class="form-control @error('admin_nim_nip') is-invalid @enderror"
                                placeholder="Contoh: ADM-SI01"
                                maxlength="30"
                                required
                            >
                            @error('admin_nim_nip')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="admin_no_wa" class="form-label fw-semibold">Nomor WhatsApp <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input
                                type="text"
                                id="admin_no_wa"
                                name="admin_no_wa"
                                value="{{ old('admin_no_wa') }}"
                                class="form-control @error('admin_no_wa') is-invalid @enderror"
                                placeholder="Contoh: 0812xxxxxxxx"
                                maxlength="20"
                            >
                            @error('admin_no_wa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="admin_email" class="form-label fw-semibold">Email Administrator</label>
                        <input
                            type="email"
                            id="admin_email"
                            name="admin_email"
                            value="{{ old('admin_email') }}"
                            class="form-control @error('admin_email') is-invalid @enderror"
                            placeholder="Contoh: admin.si@kampus.ac.id"
                            maxlength="100"
                            required
                        >
                        @error('admin_email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="form-control @error('password') is-invalid @enderror"
                                placeholder="Minimal 8 karakter"
                                required
                            >
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                class="form-control"
                                placeholder="Ulangi kata sandi"
                                required
                            >
                        </div>
                    </div>

                    <button type="submit" class="btn td-btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Daftarkan Institusi &amp; Mulai
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center text-muted small mb-1">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="fw-semibold td-text-navy text-decoration-none">Masuk di sini</a>
                </p>
                <p class="text-center text-muted small mb-0">
                    Anda mahasiswa di institusi yang sudah terdaftar?
                    <a href="{{ route('register') }}" class="fw-semibold td-text-navy text-decoration-none">Daftar sebagai Mahasiswa</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
