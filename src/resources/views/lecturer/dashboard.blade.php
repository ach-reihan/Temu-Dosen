@extends('layouts.app')

@section('title', 'Dashboard Dosen')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Dashboard Dosen</h1>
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
                    <i class="bi bi-calendar-week-fill fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Jadwal Bimbingan</h2>
                </div>
                <p class="text-muted small mb-0">Pengelolaan slot jadwal, kuota, dan durasi per mahasiswa akan tersedia pada modul dosen (Fase 4).</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 text-warning">
                    <i class="bi bi-people-fill fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Panel Antrean</h2>
                </div>
                <p class="text-muted small mb-0">Setujui, tolak dengan alasan, panggil antrean berikutnya, dan selesaikan sesi bimbingan secara real-time.</p>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-2 mb-2 text-success">
                    <i class="bi bi-journal-text fs-5"></i>
                    <h2 class="h6 fw-semibold td-text-navy mb-0">Catatan Bimbingan</h2>
                </div>
                <p class="text-muted small mb-0">Arsip catatan revisi dan riwayat konsultasi mahasiswa yang telah selesai.</p>
            </div>
        </div>
    </div>
</div>
@endsection
