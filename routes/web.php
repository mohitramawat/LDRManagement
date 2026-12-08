<?php

use Illuminate\Support\Facades\Route;

// Public Website Routes (Preserved L.D. Ramawat Travels Website)
Route::view('/', 'public.home')->name('home');
Route::view('/about', 'public.about')->name('about');
Route::view('/contact', 'public.contact')->name('contact');

// Private Management Application Foundation
Route::middleware(['auth'])->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
});
