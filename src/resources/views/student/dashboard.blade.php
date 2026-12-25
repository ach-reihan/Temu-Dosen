@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Mahasiswa</h1>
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
                <div class="d-flex align-items-center gap-2 mb-2 text-warning">
                    <i class="bi bi-ticket-perforated-fill fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Tiket Antrean Aktif</h2>
                </div>
                <p class="text-muted small mb-0">Ringkasan tiket aktif dan estimasi jam temu akan tersedia pada modul bimbingan (Fase 4).</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 td-text-navy">
                    <i class="bi bi-search fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Cari Dosen</h2>
                </div>
                <p class="text-muted small mb-0">Pencarian dosen berdasarkan nama atau bidang keahlian serta pengajuan reservasi akan segera tersedia.</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 text-success">
                    <i class="bi bi-clock-history fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Riwayat Bimbingan</h2>
                </div>
                <p class="text-muted small mb-0">Pantau status pengajuan, catatan dosen, dan alasan penolakan dari riwayat bimbingan Anda.</p>
            </div>
        </div>
    </div>
</div>
@endsection
