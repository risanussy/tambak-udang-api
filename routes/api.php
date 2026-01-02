<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CycleController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\PondController;
use App\Http\Controllers\Api\SamplingController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard', [DashboardController::class, 'summary']);

    Route::get('/ponds', [PondController::class, 'index']);
    Route::get('/ponds/{pond}', [PondController::class, 'show']);

    Route::get('/cycles', [CycleController::class, 'index']);
    Route::post('/cycles', [CycleController::class, 'store']);
    Route::get('/cycles/{cycle}', [CycleController::class, 'show']);

    Route::get('/cycles/{cycle}/samplings', [SamplingController::class, 'indexByCycle']);
    Route::post('/samplings', [SamplingController::class, 'store']);
});
