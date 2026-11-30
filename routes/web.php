<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureRole;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'service' => config('app.name'),
    'message' => 'AntriSehat API — lihat /health dan /api/*',
]));

// ---- Autentikasi ----
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// Nama route "dashboard" dipertahankan, diarahkan ke panel admin yang baru.
Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', EnsureRole::class.':admin'])
    ->name('dashboard');

// ---- Panel admin ----
// Halaman wajib login sebagai admin. Data tetap diambil dari /api/*
// memakai header X-Staff-Token (diisi lewat modal "Atur Token Staf").
Route::middleware(['auth', EnsureRole::class.':admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::view('/dokter', 'admin.doctors.index')->name('doctors');
        Route::view('/antrean', 'admin.queues.index')->name('queues');
        Route::view('/janji-temu', 'admin.appointments')->name('appointments');
    });

// ---- Halaman pasien ----
Route::view('/pasien', 'pasien.home')
    ->middleware(['auth', EnsureRole::class.':pasien'])
    ->name('pasien.home');

// Health check untuk smoke test Jenkins. Sengaja di luar grup middleware "web"
// (session/cookie/CSRF) agar tidak ikut gagal/menulis session saat DB bermasalah.
Route::get('/health', HealthController::class)
    ->withoutMiddleware('web')
    ->name('health');