<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RatingController;

// Halaman utama
Route::get('/', function () {
    return redirect()->route('projects.index');
});

// Register dan login
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.process');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('demo.auth')
    ->name('logout');

// Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('demo.auth')
    ->name('dashboard');

// Fitur proyek untuk semua pengguna login
Route::middleware('demo.auth')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])
        ->name('projects.index');

    Route::post('/projects/{project}/ratings', [RatingController::class, 'store'])
        ->whereNumber('project')
        ->name('ratings.store');

    Route::get('/projects/{project}', [ProjectController::class, 'show'])
        ->whereNumber('project')
        ->name('projects.show');
});

// Fitur pengelolaan proyek untuk klien dan admin
Route::middleware(['demo.auth', 'role:klien,admin'])->group(function () {
    Route::get('/projects/create', [ProjectController::class, 'create'])
        ->name('projects.create');

    Route::post('/projects', [ProjectController::class, 'store'])
        ->name('projects.store');

    Route::get('/projects/{project}/edit', [ProjectController::class, 'edit'])
        ->whereNumber('project')
        ->name('projects.edit');

    Route::put('/projects/{project}', [ProjectController::class, 'update'])
        ->whereNumber('project')
        ->name('projects.update');

    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])
        ->whereNumber('project')
        ->name('projects.destroy');

    Route::post('/projects/{project}/bids/{bid}/winner', [BidController::class, 'selectWinner'])
        ->whereNumber('project')
        ->whereNumber('bid')
        ->name('bids.winner');

    Route::post('/projects/{project}/complete', [ProjectController::class, 'complete'])
        ->whereNumber('project')
        ->name('projects.complete');
});

// Fitur penawaran developer
Route::middleware(['demo.auth', 'role:developer'])->group(function () {
    Route::post('/projects/{project}/bids', [BidController::class, 'store'])
        ->whereNumber('project')
        ->name('bids.store');

    Route::put('/bids/{bid}', [BidController::class, 'update'])
        ->whereNumber('bid')
        ->name('bids.update');

    Route::delete('/bids/{bid}', [BidController::class, 'destroy'])
        ->whereNumber('bid')
        ->name('bids.destroy');
});

// Panel administrasi
Route::middleware(['demo.auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::delete('/users/{user}', [UserController::class, 'destroy'])
            ->whereNumber('user')
            ->name('users.destroy');
    });