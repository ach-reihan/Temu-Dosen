@extends('layouts.app')

@section('title', 'Daftar Akun Mahasiswa')

@section('content')
<div class="row justify-content-center py-3">
    <div class="col-12 col-sm-11 col-md-8 col-lg-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <h1 class="h4 fw-bold td-text-navy mb-1">Pendaftaran Akun Mahasiswa</h1>
                    <p class="text-muted small mb-0">Pilih program studi / institusi Anda. Akun dosen dan administrator dibuat oleh admin institusi.</p>
                </div>

                <form method="POST" action="{{ route('register.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="tenant_id" class="form-label fw-semibold">Program Studi / Institusi</label>
                        <select
                            id="tenant_id"
                            name="tenant_id"
                            class="form-select @error('tenant_id') is-invalid @enderror"
                            required
                        >
                            <option value="">-- Pilih Program Studi / Institusi --</option>
                            @foreach ($tenants as $tenant)
                                <option value="{{ $tenant->id }}" @selected((string) old('tenant_id') === (string) $tenant->id)>
                                    {{ $tenant->nama }}{{ $tenant->fakultas_institusi ? ' — ' . $tenant->fakultas_institusi : '' }} ({{ $tenant->kode }})
                                </option>
                            @endforeach
                        </select>
                        @error('tenant_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div class="form-text">
                            Institusi belum terdaftar?
                            <a href="{{ route('tenant.register') }}" class="td-text-navy text-decoration-none fw-semibold">Daftarkan program studi / institusi baru</a>.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            value="{{ old('nama') }}"
                            class="form-control @error('nama') is-invalid @enderror"
                            placeholder="Masukkan nama lengkap Anda"
                            maxlength="100"
                            required
                            autofocus
                        >
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="nim_nip" class="form-label fw-semibold">NIM</label>
                            <input
                                type="text"
                                id="nim_nip"
                                name="nim_nip"
                                value="{{ old('nim_nip') }}"
                                class="form-control @error('nim_nip') is-invalid @enderror"
                                placeholder="Contoh: 2310817110099"
                                maxlength="30"
                                required
                            >
                            @error('nim_nip')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="no_wa" class="form-label fw-semibold">Nomor WhatsApp <span class="text-muted fw-normal">(Opsional)</span></label>
                            <input
                                type="text"
                                id="no_wa"
                                name="no_wa"
                                value="{{ old('no_wa') }}"
                                class="form-control @error('no_wa') is-invalid @enderror"
                                placeholder="Contoh: 0821xxxxxxxx"
                                maxlength="20"
                            >
                            @error('no_wa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            class="form-control @error('email') is-invalid @enderror"
                            placeholder="Contoh: nama@mhs.ulm.ac.id"
                            maxlength="100"
                            required
                        >
                        @error('email')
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
                        <i class="bi bi-person-plus-fill me-1"></i> Daftar Sekarang
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center text-muted small mb-0">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="fw-semibold td-text-navy text-decoration-none">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
