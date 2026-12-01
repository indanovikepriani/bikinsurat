<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminMonitoringController;
use App\Http\Controllers\AdminTemplateController;
use App\Http\Controllers\AdminTestimonialController;
use App\Http\Controllers\AdminTrendingController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LetterController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SecretAdminAuthController;
use App\Http\Controllers\TestimonialController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LetterController::class, 'landing'])->name('home');
Route::get('/buat-surat', [LetterController::class, 'generator'])->name('generator');
Route::get('/riwayat', [LetterController::class, 'history'])->name('history');

Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [AuthController::class, 'login'])->name('login.store');
Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
Route::post('/daftar', [AuthController::class, 'register'])->name('register.store');
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('layanan')->group(function () {
    Route::get('/templates', [LetterController::class, 'templates'])->name('api.templates');
    Route::post('/generate-letter', [LetterController::class, 'generate'])->name('api.letter.generate');
    Route::post('/extract-document-fields', [LetterController::class, 'extractDocumentFields'])->name('api.letter.extract-fields');
    Route::delete('/letters/{letter}', [LetterController::class, 'destroyLetter'])->middleware('auth')->name('api.letters.destroy');
    Route::post('/payment/qris', [PaymentController::class, 'createQris'])->name('api.payment.qris');
    Route::get('/payment/{orderId}/status', [PaymentController::class, 'status'])->name('api.payment.status');
    Route::post('/payment/{orderId}/simulate', [PaymentController::class, 'simulate'])->name('api.payment.simulate');
    Route::post('/testimonials', [TestimonialController::class, 'store'])->name('api.testimonials.store');
});

Route::prefix('secret/admin')->name('secret.admin.')->group(function () {
    Route::get('/login', [SecretAdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [SecretAdminAuthController::class, 'login'])->name('login.store');
    Route::post('/logout', [SecretAdminAuthController::class, 'logout'])->name('logout');

    Route::middleware('admin.auth')->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/health', [AdminDashboardController::class, 'health'])->name('health');

        Route::post('/templates', [AdminTemplateController::class, 'store'])->name('templates.store');
        Route::put('/templates/{template}', [AdminTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [AdminTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::post('/trending', [AdminTrendingController::class, 'update'])->name('trending.update');

        Route::post('/logs/clear', [AdminMonitoringController::class, 'clearLogs'])->name('logs.clear');
        Route::post('/logs/{log}/resolve', [AdminMonitoringController::class, 'resolveLog'])->name('logs.resolve');
        Route::post('/testimonials/{testimonial}/status', [AdminTestimonialController::class, 'updateStatus'])->name('testimonials.status');
    });
});
