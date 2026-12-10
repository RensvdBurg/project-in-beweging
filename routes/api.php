<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PushTokenController;
use Illuminate\Support\Facades\Route;

/*
| API voor de Android-app (map android/). Alles staat onder /api/v1 (zie bootstrap/app.php).
| De app logt in met een token (Laravel Sanctum, "Authorization: Bearer …"), nooit met de
| sessie van de website. Antwoorden zijn altijd JSON.
*/

Route::middleware('throttle:api-guest')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->name('api.login');
    Route::post('/register', [AuthController::class, 'register'])->name('api.register');
});

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::post('/push-token', [PushTokenController::class, 'store'])->name('api.push-token.store');
    Route::delete('/push-token', [PushTokenController::class, 'destroy'])->name('api.push-token.destroy');
});
