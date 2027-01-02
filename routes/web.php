<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredBusinessController;
use App\Http\Controllers\CategoryController;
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

    Route::middleware('permission:CATEGORY_VIEW')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    });

    Route::middleware('permission:CATEGORY_MANAGE')->group(function () {
        Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->whereNumber('category')->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->whereNumber('category')->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->whereNumber('category')->name('categories.destroy');
    });

    Route::middleware('permission:USER_MANAGE')->group(function () {
        Route::get('/staff', [StaffController::class, 'index'])->name('users.index');
        Route::get('/staff/create', [StaffController::class, 'create'])->name('users.create');
        Route::post('/staff', [StaffController::class, 'store'])->name('users.store');
        Route::get('/staff/{user}/edit', [StaffController::class, 'edit'])->whereNumber('user')->name('users.edit');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::patch('/staff/{user}/status', [StaffController::class, 'toggleStatus'])->whereNumber('user')->name('users.status');
    });
});
