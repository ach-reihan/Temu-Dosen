<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LogController as AdminLogController;
use App\Http\Controllers\Admin\ScheduleController as AdminScheduleController;
use App\Http\Controllers\Admin\TenantController as AdminTenantController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Lecturer\DashboardController as LecturerDashboardController;
use App\Http\Controllers\Lecturer\QueueController as LecturerQueueController;
use App\Http\Controllers\Lecturer\ScheduleController as LecturerScheduleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\LecturerController as StudentLecturerController;
use App\Http\Controllers\Student\ReservationController as StudentReservationController;
use App\Http\Controllers\TenantRegistrationController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function (AuthController $authController) {
    if (Auth::check()) {
        return redirect()->to($authController->dashboardUrlFor(Auth::user()));
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/daftar-institusi', [TenantRegistrationController::class, 'create'])->name('tenant.register');
    Route::post('/daftar-institusi', [TenantRegistrationController::class, 'store'])->name('tenant.register.store');
});

Route::middleware(['auth', 'tenant.active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/sandi', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

Route::prefix('mahasiswa')
    ->name('student.')
    ->middleware(['auth', 'tenant.active', 'role:mahasiswa'])
    ->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/dosen', [StudentLecturerController::class, 'index'])->name('lecturers.index');
        Route::get('/reservasi/{schedule}', [StudentReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservasi/{schedule}', [StudentReservationController::class, 'store'])->name('reservations.store');
        Route::get('/tiket', [StudentReservationController::class, 'index'])->name('tickets.index');
        Route::put('/reservasi/{appointment}', [StudentReservationController::class, 'update'])->name('reservations.update');
        Route::patch('/reservasi/{appointment}/batal', [StudentReservationController::class, 'cancel'])->name('reservations.cancel');
        Route::delete('/reservasi/{appointment}', [StudentReservationController::class, 'destroy'])->name('reservations.destroy');
        Route::get('/api/tiket-status', [StudentReservationController::class, 'ticketStatusJson'])->name('api.ticket-status');
    });

Route::prefix('dosen')
    ->name('lecturer.')
    ->middleware(['auth', 'tenant.active', 'role:dosen'])
    ->group(function () {
        Route::get('/dashboard', [LecturerDashboardController::class, 'index'])->name('dashboard');

        Route::get('/jadwal', [LecturerScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/jadwal', [LecturerScheduleController::class, 'store'])->name('schedules.store');
        Route::put('/jadwal/{schedule}', [LecturerScheduleController::class, 'update'])->name('schedules.update');
        Route::patch('/jadwal/{schedule}/tutup', [LecturerScheduleController::class, 'close'])->name('schedules.close');
        Route::delete('/jadwal/{schedule}', [LecturerScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('/antrean', [LecturerQueueController::class, 'index'])->name('queue.index');
        Route::get('/api/antrean-status', [LecturerQueueController::class, 'statusJson'])->name('api.queue-status');
        Route::patch('/antrean/{appointment}/setujui', [LecturerQueueController::class, 'approve'])->name('queue.approve');
        Route::patch('/antrean/{appointment}/tolak', [LecturerQueueController::class, 'reject'])->name('queue.reject');
        Route::post('/antrean/{schedule}/panggil-berikutnya', [LecturerQueueController::class, 'callNext'])->name('queue.call-next');
        Route::patch('/antrean/{appointment}/selesai', [LecturerQueueController::class, 'complete'])->name('queue.complete');
        Route::get('/catatan', [LecturerQueueController::class, 'notes'])->name('notes.index');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'tenant.active', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/institusi', [AdminTenantController::class, 'edit'])->name('tenant.edit');
        Route::put('/institusi', [AdminTenantController::class, 'update'])->name('tenant.update');
        Route::resource('/pengguna', AdminUserController::class)
            ->except(['show'])
            ->names('users')
            ->parameters(['pengguna' => 'user']);
        Route::patch('/pengguna/{user}/toggle-aktif', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::get('/jadwal', [AdminScheduleController::class, 'index'])->name('schedules.index');
        Route::get('/log', [AdminLogController::class, 'index'])->name('logs.index');
    });
