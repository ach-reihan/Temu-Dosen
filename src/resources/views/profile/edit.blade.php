@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Profil Saya</h1>
        <p class="text-muted small mb-0">Perbarui informasi akun dan kata sandi Anda.</p>
    </div>
    <span class="badge bg-secondary-subtle text-dark border px-3 py-2">
        {{ $user->isAdmin() ? 'Administrator' : ($user->isLecturer() ? 'Dosen' : 'Mahasiswa') }} &bull; {{ $user->nim_nip }}
    </span>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-person-lines-fill me-2"></i>Informasi Akun
                </h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="tenant_display" class="form-label fw-semibold">Program Studi / Institusi</label>
                        <input
                            type="text"
                            id="tenant_display"
                            class="form-control bg-light"
                            value="{{ $user->tenant ? $user->tenant->nama . ' (' . $user->tenant->kode . ')' . ($user->tenant->fakultas_institusi ? ' — ' . $user->tenant->fakultas_institusi : '') : '-' }}"
                            disabled
                        >
                    </div>

                    <div class="mb-3">
                        <label for="nim_nip_display" class="form-label fw-semibold">{{ $user->isLecturer() ? 'NIP' : ($user->isAdmin() ? 'ID Administrator' : 'NIM') }}</label>
                        <input type="text" id="nim_nip_display" class="form-control bg-light" value="{{ $user->nim_nip }}" disabled>
                        <div class="form-text">Nomor identitas hanya dapat diubah oleh administrator.</div>
                    </div>

                    <div class="mb-3">
                        <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                        <input
                            type="text"
                            id="nama"
                            name="nama"
                            value="{{ old('nama', $user->nama) }}"
                            class="form-control @error('nama') is-invalid @enderror"
                            maxlength="100"
                            required
                        >
                        @error('nama')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label fw-semibold">Email</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                class="form-control @error('email') is-invalid @enderror"
                                maxlength="100"
                                required
                            >
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="no_wa" class="form-label fw-semibold">Nomor WhatsApp</label>
                            <input
                                type="text"
                                id="no_wa"
                                name="no_wa"
                                value="{{ old('no_wa', $user->no_wa) }}"
                                class="form-control @error('no_wa') is-invalid @enderror"
                                maxlength="20"
                                placeholder="Contoh: 0812xxxxxxxx"
                            >
                            @error('no_wa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    @if ($user->isLecturer())
                        <hr class="my-4">
                        <h3 class="h6 fw-semibold td-text-navy mb-3">Data Profil Dosen</h3>

                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label for="nidn" class="form-label fw-semibold">NIDN</label>
                                <input
                                    type="text"
                                    id="nidn"
                                    name="nidn"
                                    value="{{ old('nidn', $user->lecturerProfile?->nidn) }}"
                                    class="form-control @error('nidn') is-invalid @enderror"
                                    maxlength="20"
                                >
                                @error('nidn')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-7">
                                <label for="ruang_kerja" class="form-label fw-semibold">Ruang Kerja</label>
                                <input
                                    type="text"
                                    id="ruang_kerja"
                                    name="ruang_kerja"
                                    value="{{ old('ruang_kerja', $user->lecturerProfile?->ruang_kerja) }}"
                                    class="form-control @error('ruang_kerja') is-invalid @enderror"
                                    maxlength="100"
                                    placeholder="Contoh: Ruang Dosen TI Lt. 2 - R.204"
                                >
                                @error('ruang_kerja')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="bidang_keahlian" class="form-label fw-semibold">Bidang Keahlian</label>
                            <input
                                type="text"
                                id="bidang_keahlian"
                                name="bidang_keahlian"
                                value="{{ old('bidang_keahlian', $user->lecturerProfile?->bidang_keahlian) }}"
                                class="form-control @error('bidang_keahlian') is-invalid @enderror"
                                maxlength="150"
                                placeholder="Contoh: Rekayasa Perangkat Lunak"
                            >
                            @error('bidang_keahlian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn td-btn-primary px-4">
                            <i class="bi bi-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h2 class="h6 fw-semibold td-text-navy mb-0">
                    <i class="bi bi-shield-lock-fill me-2"></i>Ubah Kata Sandi
                </h2>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ route('profile.password.update') }}" novalidate>
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="current_password" class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                        <input
                            type="password"
                            id="current_password"
                            name="current_password"
                            class="form-control @error('current_password') is-invalid @enderror"
                            required
                        >
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Kata Sandi Baru</label>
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

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input
                            type="password"
                            id="password_confirmation"
                            name="password_confirmation"
                            class="form-control"
                            placeholder="Ulangi kata sandi baru"
                            required
                        >
                    </div>

                    <button type="submit" class="btn td-btn-primary w-100">
                        <i class="bi bi-key-fill me-1"></i> Perbarui Kata Sandi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
