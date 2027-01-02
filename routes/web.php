<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredBusinessController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisteredBusinessController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredBusinessController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => view('dashboard'))
        ->middleware('permission:DASHBOARD_VIEW')
        ->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('permission:USER_MANAGE')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('users.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('users.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('users.store');
        Route::get('/staff/{user}/edit', [StaffController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::patch('/staff/{user}/status', [StaffController::class, 'toggleStatus'])->whereNumber('user')->name('users.status');
    });
});
