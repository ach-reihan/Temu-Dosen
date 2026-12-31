@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="row justify-content-center align-items-center py-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 56px; height: 56px; background-color: #1B365D;">
                        <i class="bi bi-calendar2-check-fill text-warning fs-4"></i>
                    </div>
                    <h1 class="h4 fw-bold td-text-navy mb-1">Masuk ke TemuDosen</h1>
                    <p class="text-muted small mb-0">Layanan SaaS penjadwalan dan antrean bimbingan dosen</p>
                </div>

                <form method="POST" action="{{ route('login.attempt') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="identifier" class="form-label fw-semibold">Email atau NIM/NIP</label>
                        <input
                            type="text"
                            id="identifier"
                            name="identifier"
                            value="{{ old('identifier') }}"
                            class="form-control @error('identifier') is-invalid @enderror"
                            placeholder="Contoh: mhs1@temudosen.test atau 2310817110001"
                            required
                            autofocus
                        >
                        @error('identifier')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control @error('password') is-invalid @enderror"
                            placeholder="Masukkan kata sandi Anda"
                            required
                        >
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn td-btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                    </button>
                </form>

                <hr class="my-4">

                <p class="text-center text-muted small mb-2">
                    Mahasiswa baru dan belum punya akun?
                    <a href="{{ route('register') }}" class="fw-semibold td-text-navy text-decoration-none">Daftar di sini</a>
                </p>
                <p class="text-center text-muted small mb-0">
                    Ingin mendaftarkan program studi atau institusi baru?
                    <a href="{{ route('tenant.register') }}" class="fw-semibold td-text-navy text-decoration-none">Daftar Institusi</a>
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
