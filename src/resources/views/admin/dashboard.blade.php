@extends('layouts.app')

@section('title', 'Dashboard Administrator')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Administrator</h1>
        <p class="text-muted small mb-0">Selamat datang, {{ auth()->user()->nama }} ({{ auth()->user()->nim_nip }}).</p>
    </div>
    <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-person-gear me-1"></i> Kelola Profil
    </a>
</div>

<div class="row g-4">
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 td-text-navy">
                    <i class="bi bi-person-badge-fill fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Manajemen Pengguna</h2>
                </div>
                <p class="text-muted small mb-0">Pengelolaan akun admin, dosen, mahasiswa, serta aktivasi akun akan tersedia pada modul admin (Fase 4).</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 text-warning">
                    <i class="bi bi-calendar3 fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Monitoring Jadwal</h2>
                </div>
                <p class="text-muted small mb-0">Ringkasan seluruh jadwal bimbingan dan reservasi lintas dosen.</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 text-secondary">
                    <i class="bi bi-activity fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Log Sistem</h2>
                </div>
                <p class="text-muted small mb-0">Pantau audit perubahan status reservasi dari tabel <code>appointment_logs</code>.</p>
            </div>
        </div>
    </div>
</div>
@endsection
