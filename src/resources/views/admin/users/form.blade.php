@extends('layouts.app')

@section('title', $target->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="mb-3">
            <a href="{{ route('admin.users.index') }}" class="text-decoration-none small td-text-navy">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Pengguna
            </a>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3">
                <h1 class="h5 fw-bold td-text-navy mb-0">
                    {{ $target->exists ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru' }}
                </h1>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="{{ $target->exists ? route('admin.users.update', $target) : route('admin.users.store') }}" novalidate>
                    @csrf
                    @if ($target->exists)
                        @method('PUT')
                    @endif

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-7">
                            <label for="nama" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" id="nama" name="nama" value="{{ old('nama', $target->nama) }}" class="form-control @error('nama') is-invalid @enderror" maxlength="100" required>
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="role" class="form-label fw-semibold">Peran <span class="text-danger">*</span></label>
                            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                <option value="mahasiswa" {{ old('role', $target->role) === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                                <option value="dosen" {{ old('role', $target->role) === 'dosen' ? 'selected' : '' }}>Dosen</option>
                                <option value="admin" {{ old('role', $target->role) === 'admin' ? 'selected' : '' }}>Administrator</option>
                            </select>
                            @error('role')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="nim_nip" class="form-label fw-semibold">NIM / NIP <span class="text-danger">*</span></label>
                            <input type="text" id="nim_nip" name="nim_nip" value="{{ old('nim_nip', $target->nim_nip) }}" class="form-control @error('nim_nip') is-invalid @enderror" maxlength="30" required>
                            @error('nim_nip')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="no_wa" class="form-label fw-semibold">Nomor WhatsApp</label>
                            <input type="text" id="no_wa" name="no_wa" value="{{ old('no_wa', $target->no_wa) }}" class="form-control @error('no_wa') is-invalid @enderror" maxlength="20">
                            @error('no_wa')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" value="{{ old('email', $target->email) }}" class="form-control @error('email') is-invalid @enderror" maxlength="100" required>
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="password" class="form-label fw-semibold">
                                Kata Sandi {!! $target->exists ? '<span class="text-muted fw-normal">(Kosongkan jika tidak diubah)</span>' : '<span class="text-danger">*</span>' !!}
                            </label>
                            <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Minimal 8 karakter" {{ $target->exists ? '' : 'required' }}>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $target->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_active">Akun Aktif</label>
                    </div>

                    <div id="lecturer-profile-fields" class="border rounded p-3 bg-light mb-4" style="display: {{ old('role', $target->role) === 'dosen' ? 'block' : 'none' }};">
                        <h2 class="h6 fw-semibold td-text-navy mb-3">Profil Tambahan Dosen</h2>
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-5">
                                <label for="nidn" class="form-label fw-semibold">NIDN</label>
                                <input type="text" id="nidn" name="nidn" value="{{ old('nidn', $target->lecturerProfile?->nidn) }}" class="form-control @error('nidn') is-invalid @enderror" maxlength="20">
                                @error('nidn')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-md-7">
                                <label for="ruang_kerja" class="form-label fw-semibold">Ruang Kerja</label>
                                <input type="text" id="ruang_kerja" name="ruang_kerja" value="{{ old('ruang_kerja', $target->lecturerProfile?->ruang_kerja) }}" class="form-control @error('ruang_kerja') is-invalid @enderror" maxlength="100">
                                @error('ruang_kerja')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div>
                            <label for="bidang_keahlian" class="form-label fw-semibold">Bidang Keahlian</label>
                            <input type="text" id="bidang_keahlian" name="bidang_keahlian" value="{{ old('bidang_keahlian', $target->lecturerProfile?->bidang_keahlian) }}" class="form-control @error('bidang_keahlian') is-invalid @enderror" maxlength="150">
                            @error('bidang_keahlian')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('admin.users.index') }}" class="btn btn-light">Batal</a>
                        <button type="submit" class="btn td-btn-primary px-4">
                            {{ $target->exists ? 'Simpan Perubahan' : 'Buat Pengguna' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const roleSelect = document.getElementById('role');
        const profileBox = document.getElementById('lecturer-profile-fields');
        if (!roleSelect || !profileBox) return;

        function toggleBox() {
            profileBox.style.display = roleSelect.value === 'dosen' ? 'block' : 'none';
        }

        roleSelect.addEventListener('change', toggleBox);
        toggleBox();
    })();
</script>
@endpush
