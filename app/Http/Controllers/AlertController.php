<?php

namespace App\Http\Controllers;

use App\Models\Alert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AlertController extends Controller
{
    public function index()
    {
        $activeAlerts = Alert::active()->latest('created_at')->get();
        $attendedAlerts = Alert::where('status', 'attended')
            ->latest('attended_at')
            ->take(20)
            ->get();
            
        // Alertas Dinámicas (Bloqueantes)
        $overdueStays = \App\Models\Stay::where('status', 'active')
            ->where('estimated_checkout_at', '<', now())
            ->with('room')
            ->get();
            
        $overdueCleaning = \App\Models\Room::where('status', 'cleaning')
            ->where('updated_at', '<', now()->subHours(3))
            ->get();
            
        $ghostReservations = \App\Models\Reservation::whereIn('status', ['confirmed', 'pending'])
            ->where('check_in_date', '<', today())
            ->with('room')
            ->get();
            
        // Liquidaciones pendientes (Estadías finalizadas donde el balance no es exactamente cero)
        $settlementsPending = \App\Models\Stay::where('status', 'finished')
            ->with('cashMovements', 'sales')
            ->get()
            ->filter(fn($stay) => round($stay->balance(), 2) !== 0.00)
            ->values();

        return view('alerts.index', compact('activeAlerts', 'attendedAlerts', 'overdueStays', 'overdueCleaning', 'ghostReservations', 'settlementsPending'));
    }

    /**
     * Marcar alerta como atendida.
     */
    public function attend(Alert $alert)
    {
        $alert->update([
            'status' => 'attended',
            'attended_by' => Auth::id(),
            'attended_at' => now(),
        ]);

        return back()->with('success', 'Alerta marcada como atendida.');
    }

    /**
     * Descartar/ignorar alerta.
     */
    public function dismiss(Alert $alert)
    {
        $alert->update([
            'status' => 'dismissed',
            'attended_by' => Auth::id(),
            'attended_at' => now(),
        ]);

        return back()->with('success', 'Alerta descartada.');
    }
}
