<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatatanController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CoachController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\MealController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PendampinganController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('coach', '[0-9]+');
Route::pattern('token', '[A-Za-z0-9]{64}');

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login']);
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register']);

    Route::get('/lupa-sandi', [PasswordResetController::class, 'formLink'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'kirimLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'formReset'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/catat', [MealController::class, 'create'])->name('meals.create');
    Route::get('/catat/cari', [MealController::class, 'search'])->name('meals.search');
    Route::post('/catat', [MealController::class, 'store'])->name('meals.store');
    Route::post('/catat/foto', [FotoController::class, 'baca'])->middleware('throttle:10,1')->name('meals.photo');
    Route::post('/catat/makanan', [CatatanController::class, 'makananBaru'])->name('meals.food');
    Route::patch('/catatan/item/{id}', [CatatanController::class, 'ubahItem'])->name('meals.item.update');
    Route::delete('/catatan/item/{id}', [CatatanController::class, 'hapusItem'])->name('meals.item.destroy');

    Route::get('/progres', [ProgressController::class, 'index'])->name('progress');
    Route::post('/progres/berat', [ProgressController::class, 'storeWeight'])->name('progress.weight');

    Route::get('/pengaturan', [SettingsController::class, 'edit'])->name('settings');
    Route::post('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifikasi/baca', [NotificationController::class, 'bacaSemua'])->name('notifications.read');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'buka'])->name('notifications.open');

    // Coach & chat
    Route::get('/coach', [CoachController::class, 'index'])->name('coach');
    Route::post('/coach/{coach}/chat', [CoachController::class, 'mulaiChat'])->name('coach.chat');
    Route::get('/chat', [ChatController::class, 'index'])->name('chat');
    Route::get('/chat/{id}', [ChatController::class, 'show'])->name('chat.show');
    Route::post('/chat/{id}', [ChatController::class, 'kirim'])->name('chat.kirim');
    Route::get('/chat/{id}/baru', [ChatController::class, 'baru'])->name('chat.baru');
    Route::post('/chat/{id}/call', [ChatController::class, 'jadwalCall'])->name('chat.call');
    Route::post('/chat/{id}/bagikan', [ChatController::class, 'bagikan'])->name('chat.bagikan');

    // Rencana makan & review mingguan
    Route::get('/rencana', [PendampinganController::class, 'rencana'])->name('plan.mine');
    Route::get('/chat/{id}/pendampingan', [PendampinganController::class, 'form'])->name('coach.pendampingan');
    Route::post('/chat/{id}/rencana', [PendampinganController::class, 'simpanRencana'])->name('coach.rencana');
    Route::post('/chat/{id}/review', [PendampinganController::class, 'simpanReview'])->name('coach.review');

    // Paket & pembayaran
    Route::get('/paket', [PlanController::class, 'index'])->name('plans');
    Route::post('/paket/checkout', [PlanController::class, 'checkout'])->name('plans.checkout');
    Route::get('/pembayaran/{id}', [PlanController::class, 'bayar'])->name('payments.show');
    Route::post('/pembayaran/{id}/konfirmasi', [PlanController::class, 'konfirmasi'])->name('payments.confirm');
    Route::post('/langganan/batal', [PlanController::class, 'batal'])->name('subscription.cancel');

    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
});