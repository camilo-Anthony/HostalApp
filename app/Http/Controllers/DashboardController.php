<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Stay;
use App\Models\Reservation;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Alert;

class DashboardController extends Controller
{
    public function index()
    {
        $rooms = Room::all();
        $roomStats = [
            'total' => $rooms->count(),
            'available' => $rooms->where('status', 'available')->count(),
            'occupied' => $rooms->where('status', 'occupied')->count(),
            'cleaning' => $rooms->where('status', 'cleaning')->count(),
            'maintenance' => $rooms->where('status', 'maintenance')->count(),
        ];

        $today = now()->toDateString();

        // Estadías
        $activeStays = Stay::active()->with(['room', 'sales', 'cashMovements'])->get();
        $activeStaysCount = $activeStays->count();
        $overdueStays = $activeStays->filter(
            fn($s) => $s->status === 'active' && $s->estimated_checkout_at < now()
        );

        // Cobros pendientes (solo huéspedes activos)
        $pendingBalance = $activeStays->sum(fn($stay) => max(0, $stay->balance()));

        // Salidas con saldos por liquidar (Estadías terminadas con balance != 0)
        $settlementsPending = Stay::where('status', 'finished')->with(['sales', 'cashMovements'])->get()->filter(fn($s) => round($s->balance(), 2) !== 0.00);

        // Check-outs esperados hoy
        $todayExpectedCheckouts = Stay::where('status', 'active')
            ->whereDate('estimated_checkout_at', $today)
            ->count();

        // Reservas próximas (3 días)
        $upcomingReservations = Reservation::whereIn('status', ['pending', 'confirmed', 'completed'])
            ->where('check_in_date', '>=', $today)
            ->where('check_in_date', '<=', now()->addDays(3)->toDateString())
            ->with('room')
            ->get();

        $todayReservations = Reservation::whereIn('status', ['pending', 'confirmed', 'completed'])
            ->where('check_in_date', $today)
            ->count();

        // Habitaciones libres por tipo
        $availableByType = $rooms->where('status', 'available')->groupBy('type')->map->count();

        // Ingresos por método de pago (hoy)
        $incomeByMethod = CashMovement::where('type', 'income')->whereDate('created_at', $today)
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        // Caja activa
        $activeCash = CashRegister::open()->first();

        // --- Alertas y Tareas de todo el Sistema ---
        $lowStockProducts = Product::active()->whereNotNull('stock')->where('stock', '<=', 5)->get();
        $activeAlerts = Alert::active()->get();
        $cleaningRooms = $rooms->where('status', 'cleaning');

        return view('dashboard.index', compact(
            'roomStats',
            'activeStaysCount', 'overdueStays',
            'pendingBalance', 'todayExpectedCheckouts', 'availableByType',
            'upcomingReservations', 'todayReservations',
            'incomeByMethod', 'activeCash',
            'settlementsPending',
            'lowStockProducts', 'activeAlerts', 'cleaningRooms'
        ));
    }
}
