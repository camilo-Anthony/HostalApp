<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Reservas externas por API
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::post('/reservations', [\App\Http\Controllers\Api\ReservationController::class, 'store']);
});
