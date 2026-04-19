<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Reservas externas por API
Route::post('/reservations', [\App\Http\Controllers\Api\ReservationController::class, 'store'])
    ->middleware('throttle:60,1');
