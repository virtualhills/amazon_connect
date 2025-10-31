<?php

declare(strict_types=1);

use App\Http\Controllers\AmazonCallbackController;
use App\Http\Controllers\AuthInitController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;

Route::post('/v1/auth/init', [AuthInitController::class, 'init'])->name('auth.init');
Route::get('/callback/amazon', [AmazonCallbackController::class, 'handle'])->name('amazon.callback');
Route::get('/v1/auth/session/{id}', [SessionController::class, 'show'])->name('auth.session.show');
