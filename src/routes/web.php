<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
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
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profil/sandi', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
});

Route::prefix('mahasiswa')
    ->name('student.')
    ->middleware(['auth', 'role:mahasiswa'])
    ->group(function () {
        Route::view('/dashboard', 'student.dashboard')->name('dashboard');
    });

Route::prefix('dosen')
    ->name('lecturer.')
    ->middleware(['auth', 'role:dosen'])
    ->group(function () {
        Route::view('/dashboard', 'lecturer.dashboard')->name('dashboard');
    });

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::view('/dashboard', 'admin.dashboard')->name('dashboard');
    });
