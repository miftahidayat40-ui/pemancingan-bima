<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PeralatanDapurController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::get('/peralatan-dapur', [PeralatanDapurController::class, 'index']);
Route::get('/peralatan-dapur/{peralatan_dapur}', [PeralatanDapurController::class, 'show']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/peralatan-dapur', [PeralatanDapurController::class, 'store']);
    Route::put('/peralatan-dapur/{peralatan_dapur}', [PeralatanDapurController::class, 'update']);
    Route::patch('/peralatan-dapur/{peralatan_dapur}', [PeralatanDapurController::class, 'update']);
    Route::delete('/peralatan-dapur/{peralatan_dapur}', [PeralatanDapurController::class, 'destroy']);
});
