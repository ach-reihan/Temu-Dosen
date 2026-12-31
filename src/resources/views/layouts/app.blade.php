<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TemuDosen') — Layanan SaaS Bimbingan Akademik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --td-navy: #1B365D;
            --td-navy-dark: #132744;
            --td-accent: #E8941A;
            --td-bg: #F8F9FA;
        }
        body {
            background-color: var(--td-bg);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .td-navbar {
            background-color: var(--td-navy);
        }
        .td-btn-primary {
            background-color: var(--td-navy);
            border-color: var(--td-navy);
            color: #fff;
        }
        .td-btn-primary:hover,
        .td-btn-primary:focus {
            background-color: var(--td-navy-dark);
            border-color: var(--td-navy-dark);
            color: #fff;
        }
        .td-text-navy {
            color: var(--td-navy);
        }
        .td-accent-bar {
            height: 4px;
            background-color: var(--td-accent);
        }
        main {
            flex: 1;
        }
    </style>
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark td-navbar shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-semibold d-flex align-items-center gap-2" href="{{ route('home') }}">
                <i class="bi bi-calendar2-check-fill text-warning"></i>
                <span>TemuDosen</span>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNavbar">
                @auth
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                        @if (auth()->user()->isStudent())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('student.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('student.dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('student.lecturers.*') || request()->routeIs('student.reservations.create') ? 'active fw-semibold' : '' }}" href="{{ route('student.lecturers.index') }}">
                                    <i class="bi bi-search me-1"></i> Cari Dosen
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('student.tickets.*') ? 'active fw-semibold' : '' }}" href="{{ route('student.tickets.index') }}">
                                    <i class="bi bi-ticket-perforated me-1"></i> Tiket Saya
                                </a>
                            </li>
                        @elseif (auth()->user()->isLecturer())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('lecturer.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('lecturer.dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('lecturer.schedules.*') ? 'active fw-semibold' : '' }}" href="{{ route('lecturer.schedules.index') }}">
                                    <i class="bi bi-calendar-week me-1"></i> Jadwal Saya
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('lecturer.queue.*') ? 'active fw-semibold' : '' }}" href="{{ route('lecturer.queue.index') }}">
                                    <i class="bi bi-people me-1"></i> Panel Antrean
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('lecturer.notes.*') ? 'active fw-semibold' : '' }}" href="{{ route('lecturer.notes.index') }}">
                                    <i class="bi bi-journal-text me-1"></i> Riwayat Catatan
                                </a>
                            </li>
                        @elseif (auth()->user()->isAdmin())
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active fw-semibold' : '' }}" href="{{ route('admin.dashboard') }}">
                                    <i class="bi bi-speedometer2 me-1"></i> Dashboard
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.users.index') }}">
                                    <i class="bi bi-person-badge me-1"></i> Pengguna
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.schedules.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.schedules.index') }}">
                                    <i class="bi bi-calendar3 me-1"></i> Semua Jadwal
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.logs.index') }}">
                                    <i class="bi bi-activity me-1"></i> Log Sistem
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('admin.tenant.*') ? 'active fw-semibold' : '' }}" href="{{ route('admin.tenant.edit') }}">
                                    <i class="bi bi-building me-1"></i> Institusi
                                </a>
                            </li>
                        @endif
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active fw-semibold' : '' }}" href="{{ route('profile.edit') }}">
                                <i class="bi bi-person-circle me-1"></i> Profil
                            </a>
                        </li>
                    </ul>

                    <div class="d-flex flex-column flex-lg-row align-items-lg-center gap-2 gap-lg-3">
                        <div class="text-white-50 small d-flex flex-wrap align-items-center gap-2">
                            @if (auth()->user()->tenant)
                                <span class="badge bg-light text-dark" title="Program Studi / Institusi">
                                    <i class="bi bi-building me-1"></i>{{ auth()->user()->tenant->nama }}
                                </span>
                            @endif
                            <span class="badge bg-warning text-dark text-uppercase">
                                @if (auth()->user()->isAdmin())
                                    Administrator
                                @elseif (auth()->user()->isLecturer())
                                    Dosen
                                @else
                                    Mahasiswa
                                @endif
                            </span>
                            <span class="text-white">{{ auth()->user()->nama }}</span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-light btn-sm">
                                <i class="bi bi-box-arrow-right me-1"></i> Keluar
                            </button>
                        </form>
                    </div>
                @else
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('login') ? 'active fw-semibold' : '' }}" href="{{ route('login') }}">Masuk</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('register') ? 'active fw-semibold' : '' }}" href="{{ route('register') }}">Daftar Mahasiswa</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('tenant.register*') ? 'active fw-semibold' : '' }}" href="{{ route('tenant.register') }}">Daftar Institusi</a>
                        </li>
                    </ul>
                @endauth
            </div>
        </div>
    </nav>
    <div class="td-accent-bar"></div>

    <main class="py-4">
        <div class="container">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-circle-fill me-2"></i>Periksa kembali input Anda:</div>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            @auth
                @if (auth()->user()->tenant)
                    &copy; {{ date('Y') }} TemuDosen &mdash; {{ auth()->user()->tenant->nama }}{{ auth()->user()->tenant->fakultas_institusi ? ', ' . auth()->user()->tenant->fakultas_institusi : '' }}
                @else
                    &copy; {{ date('Y') }} TemuDosen &mdash; Layanan SaaS Penjadwalan &amp; Antrean Bimbingan Akademik
                @endif
            @else
                &copy; {{ date('Y') }} TemuDosen &mdash; Layanan SaaS Penjadwalan &amp; Antrean Bimbingan Akademik
            @endauth
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
