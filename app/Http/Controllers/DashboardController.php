<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Stay;
use App\Models\Reservation;
use App\Models\CashMovement;
use App\Models\Sale;
use App\Models\Alert;
use App\Models\CashRegister;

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
        $occupancyRate = $roomStats['total'] > 0
            ? round(($roomStats['occupied'] / $roomStats['total']) * 100)
            : 0;

        $today = now()->toDateString();

        // Estadías
        $activeStays = Stay::active()->with(['sales', 'cashMovements'])->get();
        $activeStaysCount = $activeStays->count();
        $todayCheckIns = Stay::whereDate('check_in_at', $today)->count();
        $todayCheckOuts = Stay::whereDate('actual_checkout_at', $today)->count();
        $overdueStays = Stay::where('status', 'active')
            ->where('estimated_checkout_at', '<', now())
            ->with('room')
            ->get();

        // Cobros pendientes (suma de balances positivos de estadías activas/vencidas)
        $pendingBalance = $activeStays->sum(fn($stay) => max(0, $stay->balance()));

        // Salidas con saldos por liquidar (Estadías terminadas con balance != 0)
        $settlementsPending = Stay::where('status', 'finished')->get()->filter(fn($s) => round($s->balance(), 2) !== 0.00);
        $totalSettlementsToRefund = $settlementsPending->filter(fn($s) => $s->balance() < 0)->sum(fn($s) => abs($s->balance()));
        $totalSettlementsToCollect = $settlementsPending->filter(fn($s) => $s->balance() > 0)->sum(fn($s) => $s->balance());

        // Check-outs esperados hoy (activas/vencidas con checkout estimado hoy)
        $todayExpectedCheckouts = Stay::where('status', 'active')
            ->whereDate('estimated_checkout_at', $today)
            ->count();

        // Reservas
        $upcomingReservations = Reservation::whereIn('status', ['pending', 'confirmed', 'completed'])
            ->where('check_in_date', '>=', $today)
            ->where('check_in_date', '<=', now()->addDays(3)->toDateString())
            ->with('room')
            ->get();

        $todayReservations = Reservation::whereIn('status', ['pending', 'confirmed', 'completed'])
            ->where('check_in_date', $today)
            ->count();

        // Habitaciones libres por tipo
        $availableRooms = Room::where('status', 'available')->get();
        $availableByType = $availableRooms->groupBy('type')->map->count();

        // Finanzas del día
        $todayIncome = CashMovement::where('type', 'income')->whereDate('created_at', $today)->sum('amount');
        $todayExpenses = CashMovement::where('type', 'expense')->whereDate('created_at', $today)->sum('amount');
        $todaySales = Sale::whereDate('created_at', $today)->sum('total');

        // Finanzas del mes
        $monthIncome = CashMovement::where('type', 'income')->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)->sum('amount');
        $monthExpenses = CashMovement::where('type', 'expense')->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)->sum('amount');

        // Ingresos por método de pago (hoy)
        $incomeByMethod = CashMovement::where('type', 'income')->whereDate('created_at', $today)
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        // Caja activa
        $activeCash = CashRegister::open()->first();

        // --- Nuevas Métricas Financieras y Rendimiento ---
        // 1. RevPAR (Revenue Per Available Room)
        $totalRooms = max($roomStats['total'], 1);
        $todayRevPAR = $todayIncome / $totalRooms;
        $daysInMonth = now()->day;
        $monthRevPAR = $monthIncome / ($totalRooms * $daysInMonth);

        // 2. Ocupación Histórica (Últimos 7 días)
        $occupancyHistory = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $occupied = Stay::whereDate('check_in_at', '<=', $date)
                ->where(function($q) use ($date) {
                    $q->whereDate('actual_checkout_at', '>=', $date)
                      ->orWhereNull('actual_checkout_at');
                })->count();
            
            $rate = $roomStats['total'] > 0 ? round(($occupied / $roomStats['total']) * 100) : 0;
            $occupancyHistory[] = [
                'date' => now()->subDays($i)->format('d M'),
                'rate' => $rate,
                'occupied' => $occupied
            ];
        }

        return view('dashboard.index', compact(
            'roomStats', 'occupancyRate',
            'activeStaysCount', 'todayCheckIns', 'todayCheckOuts', 'overdueStays',
            'pendingBalance', 'todayExpectedCheckouts', 'availableByType',
            'upcomingReservations', 'todayReservations',
            'todayIncome', 'todayExpenses', 'todaySales',
            'monthIncome', 'monthExpenses',
            'incomeByMethod', 'activeCash',
            'settlementsPending', 'totalSettlementsToRefund', 'totalSettlementsToCollect',
            'todayRevPAR', 'monthRevPAR', 'occupancyHistory'
        ));
    }
}
