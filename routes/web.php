<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\ProgressController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/catat', [MealController::class, 'create'])->name('meals.create');
    Route::get('/catat/cari', [MealController::class, 'search'])->name('meals.search');
    Route::post('/catat', [MealController::class, 'store'])->name('meals.store');

    Route::get('/progres', [ProgressController::class, 'index'])->name('progress');
    Route::post('/progres/berat', [ProgressController::class, 'storeWeight'])->name('progress.weight');

    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
});