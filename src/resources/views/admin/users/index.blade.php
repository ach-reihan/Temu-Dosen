@extends('layouts.app')

@section('title', 'Manajemen Pengguna')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-2">
    <div>
        <h1 class="h4 fw-bold td-text-navy mb-1">Manajemen Pengguna</h1>
        <p class="text-muted small mb-0">Kelola akun administrator, dosen, dan mahasiswa.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn td-btn-primary">
        <i class="bi bi-person-plus-fill me-1"></i> Tambah Pengguna
    </a>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5">
                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama, email, atau NIM/NIP...">
            </div>
            <div class="col-12 col-md-4">
                <select name="role" class="form-select">
                    <option value="">Semua Peran</option>
                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Administrator</option>
                    <option value="dosen" {{ $role === 'dosen' ? 'selected' : '' }}>Dosen</option>
                    <option value="mahasiswa" {{ $role === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn td-btn-primary flex-grow-1">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($users->isEmpty())
            <div class="p-5 text-center text-muted">Tidak ada pengguna yang cocok dengan filter.</div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama &amp; Identitas</th>
                            <th>Email</th>
                            <th>Peran</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $item)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $item->nama }}</div>
                                    <div class="small text-muted">{{ $item->nim_nip }}</div>
                                </td>
                                <td class="small">{{ $item->email }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">
                                        {{ $item->isAdmin() ? 'Admin' : ($item->isLecturer() ? 'Dosen' : 'Mahasiswa') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $item->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap gap-1 justify-content-end">
                                        <a href="{{ route('admin.users.edit', $item) }}" class="btn btn-sm btn-outline-secondary">Ubah</a>
                                        @if ($item->id !== auth()->id())
                                            <form method="POST" action="{{ route('admin.users.toggle-active', $item) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $item->is_active ? 'btn-outline-warning' : 'btn-outline-success' }}">
                                                    {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.users.destroy', $item) }}" onsubmit="return confirm('Hapus pengguna ini? Pengguna dengan riwayat data tidak dapat dihapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($users->hasPages())
        <div class="card-footer bg-white">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
