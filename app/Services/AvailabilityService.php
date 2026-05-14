<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Reservation;
use App\Models\RoomMaintenance;
use App\Models\Stay;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * AvailabilityService — NÚCLEO CENTRAL DEL SISTEMA
 *
 * Única fuente de verdad para disponibilidad de habitaciones.
 * Todos los módulos delegan a este servicio.
 * Evalúa: estadías activas + reservas vigentes + mantenimientos programados.
 *
 * Regla de solapamiento: La fecha de salida NO se considera ocupada.
 * Esto permite continuidad operativa (check-out día 15, check-in día 15 = OK).
 */
class AvailabilityService
{
    /**
     * Obtener habitaciones disponibles en un rango de fechas.
     */
    public function getAvailableRooms(string $from, string $to, ?int $excludeStayId = null, ?int $excludeReservationId = null): Collection
    {
        $from = $this->normalizeFrom($from);
        $to = $this->normalizeTo($to);

        $blockedByStays = $this->getRoomsBlockedByStays($from, $to, $excludeStayId);
        $blockedByReservations = $this->getRoomsBlockedByReservations($from, $to, $excludeReservationId);
        $blockedByMaintenance = $this->getRoomsBlockedByMaintenance($from, $to);

        $blockedIds = $blockedByStays
            ->merge($blockedByReservations)
            ->merge($blockedByMaintenance)
            ->unique()
            ->values();

        $query = Room::whereNotIn('id', $blockedIds)->orderBy('number');

        return $query->get();
    }

    /**
     * Verificar si una habitación específica está disponible en un rango.
     */
    public function isAvailable(int $roomId, string $from, string $to, ?int $excludeStayId = null, ?int $excludeReservationId = null): bool
    {
        $from = $this->normalizeFrom($from);
        $to = $this->normalizeTo($to);

        return !$this->hasConflict($roomId, $from, $to, $excludeStayId, $excludeReservationId);
    }

    /**
     * Verificar si una habitación tiene conflicto en un rango.
     */
    public function hasConflict(int $roomId, string $from, string $to, ?int $excludeStayId = null, ?int $excludeReservationId = null): bool
    {
        $from = $this->normalizeFrom($from);
        $to = $this->normalizeTo($to);

        return $this->hasStayConflict($roomId, $from, $to, $excludeStayId)
            || $this->hasReservationConflict($roomId, $from, $to, $excludeReservationId)
            || $this->hasMaintenanceConflict($roomId, $from, $to);
    }

    /**
     * Obtener detalle de conflictos para una habitación.
     */
    public function getConflicts(int $roomId, string $from, string $to): array
    {
        $from = $this->normalizeFrom($from);
        $to = $this->normalizeTo($to);

        $conflicts = [];

        $stayConflicts = Stay::where('room_id', $roomId)
            ->whereIn('status', ['active', 'overdue'])
            ->where('check_in_at', '<', $to)
            ->where(function ($q) use ($from) {
                $q->where('estimated_checkout_at', '>', $from)
                  ->orWhereNull('actual_checkout_at');
            })
            ->get();

        foreach ($stayConflicts as $stay) {
            $conflicts[] = [
                'type' => 'stay',
                'detail' => "Huésped: {$stay->guest_name} ({$stay->check_in_at->format('d/m')} - {$stay->estimated_checkout_at->format('d/m')})",
            ];
        }

        $fromDate = substr($from, 0, 10);
        $toDate = substr($to, 0, 10);

        $reservationConflicts = Reservation::where('room_id', $roomId)
            ->whereNotIn('status', ['cancelled', 'converted'])
            ->whereDate('check_in_date', '<', $toDate)
            ->whereDate('check_out_date', '>', $fromDate)
            ->get();

        foreach ($reservationConflicts as $res) {
            $conflicts[] = [
                'type' => 'reservation',
                'detail' => "Reserva: {$res->client_name} ({$res->check_in_date->format('d/m')} - {$res->check_out_date->format('d/m')})",
            ];
        }

        $maintenanceConflicts = RoomMaintenance::where('room_id', $roomId)
            ->whereDate('start_date', '<', $toDate)
            ->where(fn($q) => $q->whereDate('end_date', '>', $fromDate)->orWhereNull('end_date'))
            ->get();

        foreach ($maintenanceConflicts as $maint) {
            $endLabel = $maint->end_date ? $maint->end_date->format('d/m') : 'Indefinido';
            $conflicts[] = [
                'type' => 'maintenance',
                'detail' => "Mantenimiento: {$maint->reason} ({$maint->start_date->format('d/m')} - {$endLabel})",
            ];
        }

        return $conflicts;
    }

    // --- Private helpers ---

    private function normalizeFrom(string $date): string
    {
        if (strlen($date) <= 10) {
            $hour = \App\Models\Setting::getValue('checkin.time', '14:00');
            return "{$date} {$hour}:00";
        }
        return $date;
    }

    private function normalizeTo(string $date): string
    {
        if (strlen($date) <= 10) {
            $hour = \App\Models\Setting::getValue('checkout.time', '12:00');
            return "{$date} {$hour}:00";
        }
        return $date;
    }

    private function getRoomsBlockedByStays(string $from, string $to, ?int $excludeStayId): Collection
    {
        $fromCarbon = \Carbon\Carbon::parse($from);
        $toCarbon = \Carbon\Carbon::parse($to);
        $endOfToday = now()->endOfDay();

        return Stay::whereIn('status', ['active', 'overdue'])
            ->when($excludeStayId, fn($q) => $q->where('id', '!=', $excludeStayId))
            ->where('check_in_at', '<', $toCarbon)
            ->where(function ($q) use ($fromCarbon, $endOfToday) {
                // Normal: estimated_checkout_at > from
                $q->where('estimated_checkout_at', '>', $fromCarbon)
                  // Overdue: estimated_checkout_at ya pasó pero bloquea hasta fin del día
                  ->orWhere(function ($q2) use ($fromCarbon, $endOfToday) {
                      $q2->where('estimated_checkout_at', '<', now())
                         ->where($endOfToday, '>', $fromCarbon);
                  });
            })
            ->pluck('room_id');
    }

    private function getRoomsBlockedByReservations(string $from, string $to, ?int $excludeReservationId): Collection
    {
        $fromDate = substr($from, 0, 10);
        $toDate = substr($to, 0, 10);

        return Reservation::whereNotIn('status', ['cancelled', 'converted'])
            ->whereDate('check_in_date', '<', $toDate)
            ->whereDate('check_out_date', '>', $fromDate)
            ->when($excludeReservationId, fn($q) => $q->where('id', '!=', $excludeReservationId))
            ->pluck('room_id');
    }

    private function getRoomsBlockedByMaintenance(string $from, string $to): Collection
    {
        $fromDate = substr($from, 0, 10);
        $toDate = substr($to, 0, 10);

        return RoomMaintenance::whereDate('start_date', '<', $toDate)
            ->where(fn($q) => $q->whereDate('end_date', '>', $fromDate)->orWhereNull('end_date'))
            ->pluck('room_id');
    }

    private function hasStayConflict(int $roomId, string $from, string $to, ?int $excludeStayId): bool
    {
        $fromCarbon = \Carbon\Carbon::parse($from);
        $toCarbon = \Carbon\Carbon::parse($to);
        $endOfToday = now()->endOfDay();

        return Stay::where('room_id', $roomId)
            ->whereIn('status', ['active', 'overdue'])
            ->when($excludeStayId, fn($q) => $q->where('id', '!=', $excludeStayId))
            ->where('check_in_at', '<', $toCarbon)
            ->where(function ($q) use ($fromCarbon, $endOfToday) {
                $q->where('estimated_checkout_at', '>', $fromCarbon)
                  ->orWhere(function ($q2) use ($fromCarbon, $endOfToday) {
                      $q2->where('estimated_checkout_at', '<', now())
                         ->where($endOfToday, '>', $fromCarbon);
                  });
            })
            ->exists();
    }

    private function hasReservationConflict(int $roomId, string $from, string $to, ?int $excludeReservationId): bool
    {
        $fromDate = substr($from, 0, 10);
        $toDate = substr($to, 0, 10);

        return Reservation::where('room_id', $roomId)
            ->whereNotIn('status', ['cancelled', 'converted'])
            ->whereDate('check_in_date', '<', $toDate)
            ->whereDate('check_out_date', '>', $fromDate)
            ->when($excludeReservationId, fn($q) => $q->where('id', '!=', $excludeReservationId))
            ->exists();
    }

    private function hasMaintenanceConflict(int $roomId, string $from, string $to): bool
    {
        $fromDate = substr($from, 0, 10);
        $toDate = substr($to, 0, 10);

        return RoomMaintenance::where('room_id', $roomId)
            ->whereDate('start_date', '<', $toDate)
            ->where(fn($q) => $q->whereDate('end_date', '>', $fromDate)->orWhereNull('end_date'))
            ->exists();
    }
}
