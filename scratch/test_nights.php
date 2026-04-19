<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Stay;
use Carbon\Carbon;

function test($checkIn, $checkOut, $msg) {
    $nights = Stay::calculateOperativeNights($checkIn, $checkOut);
    echo "[$msg] In: $checkIn | Out: $checkOut | Nights: $nights\n";
}

// Escenario 1: Estancia normal 1 noche
test('2026-04-18 10:00:00', '2026-04-19 11:00:00', 'Normal 1 night');

// Escenario 2: Estancia 1 noche, checkout tarde (pasado las 18:00)
test('2026-04-18 10:00:00', '2026-04-19 19:00:00', 'Late checkout 2 nights');

// Escenario 3: Estancia recién creada (mismo día)
test('2026-04-18 10:00:00', '2026-04-18 15:00:00', 'Check out same day');

// Escenario 4: Estancia de 2 días, checkout al 2do día temprano
test('2026-04-18 10:00:00', '2026-04-20 09:00:00', '2 days, early checkout');
