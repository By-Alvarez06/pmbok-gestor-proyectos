<?php

declare(strict_types=1);

use App\Http\Controllers\StatusController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StatusController::class, 'show'])->name('status.home');
Route::get('/estado', [StatusController::class, 'show'])->name('status.show');
Route::get('/health', [StatusController::class, 'health'])->name('status.health');
