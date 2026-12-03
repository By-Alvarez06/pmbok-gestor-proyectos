<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectAccessController;
use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StatusController::class, 'show'])->name('status.home');
Route::get('/estado', [StatusController::class, 'show'])->name('status.show');
Route::get('/health', [StatusController::class, 'health'])->name('status.health');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

    Route::get('/contrasena/olvide', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/contrasena/olvide', [PasswordResetController::class, 'sendLink'])
        ->middleware('throttle:password-reset')
        ->name('password.email');

    Route::get('/contrasena/restablecer/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/contrasena/restablecer', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])
        ->withoutMiddleware('active.user')
        ->name('logout');

    Route::get('/panel', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('proyectos')->name('projects.')->group(function (): void {
        Route::get('/', [ProjectAccessController::class, 'index'])->name('index');
        Route::get('/{project}', [ProjectAccessController::class, 'show'])->name('show');
        Route::put('/{project}', [ProjectAccessController::class, 'update'])->name('update');
    });

    Route::get('/admin/auditoria', [AuditLogController::class, 'index'])->name('admin.audit.index');

    Route::prefix('admin/usuarios')->name('admin.users.')->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/crear', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{user}/editar', [UserController::class, 'edit'])->name('edit');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
        Route::patch('/{user}/estado', [UserController::class, 'toggleStatus'])->name('toggle-status');
    });
});
