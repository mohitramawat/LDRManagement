<?php

use App\Http\Controllers\Auth\EmailOtpController;
use Illuminate\Support\Facades\Route;

// Public Website Routes (Preserved L.D. Ramawat Travels Website)
Route::view('/', 'public.home')->name('home');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');

// Optional Email OTP Verification Routes
Route::middleware('auth')->group(function () {
    Route::get('/verify-otp', [EmailOtpController::class, 'show'])->name('otp.verify');
    Route::post('/verify-otp', [EmailOtpController::class, 'verify'])
        ->middleware('throttle:otp-verify')
        ->name('otp.verify.submit');
    Route::post('/verify-otp/resend', [EmailOtpController::class, 'resend'])
        ->middleware('throttle:otp-resend')
        ->name('otp.resend');
});

// Private Management Application Foundation
Route::middleware(['auth', 'otp.verified'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
});
