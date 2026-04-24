<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationGroup;
use App\Models\Room;
use App\Models\Stay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Exceptions\BusinessException;

class ReservationService
{
    public function __construct(
        private AvailabilityService $availability,
        private AuditService $audit,
        private CashRegisterService $cashService
    ) {}

    /**
     * Crear una o más reservas (grupo).
     */
    public function createReservations(array $clientData, array $reservationsData, ?array $paymentData = null): ReservationGroup
    {
        return DB::transaction(function () use ($clientData, $reservationsData, $paymentData) {
            $group = ReservationGroup::create([
                'code' => 'RES-' . strtoupper(Str::random(6)),
            ]);

            $totalAmount = 0;
            $reservations = [];

            foreach ($reservationsData as $resData) {
                // Bloqueo pesimista para prevenir concurrencia y sobre-venta de la habitación
                $room = Room::lockForUpdate()->findOrFail($resData['room_id']);

                if (!$this->availability->isAvailable($room->id, $resData['check_in_date'], $resData['check_out_date'])) {
                    throw new BusinessException("La habitación {$room->number} no está disponible en las fechas solicitadas.");
                }

                $nights = max(1, \Carbon\Carbon::parse($resData['check_in_date'])->diffInDays(\Carbon\Carbon::parse($resData['check_out_date'])));
                $price = $resData['price_per_night'] ?? $room->price_per_night;
                $total = $price * $nights;
                $totalAmount += $total;

                $reservation = $group->reservations()->create([
                    'room_id' => $room->id,
                    'client_name' => $clientData['name'],
                    'client_phone' => $clientData['phone'] ?? null,
                    'client_dni' => $clientData['dni'] ?? null,
                    'room_number_snapshot' => $room->number,
                    'check_in_date' => $resData['check_in_date'],
                    'check_out_date' => $resData['check_out_date'],
                    'price_per_night' => $price,
                    'total' => $total,
                    'status' => 'pending',
                    'created_by' => auth()->id(),
                ]);

                $reservations[] = $reservation;
                $this->audit->log('created', 'reservations', $reservation);
            }

            // Registrar pago inicial si lo hay (distribuido o aplicado al grupo, pero para simplificar, se aplica a la primera reserva o al grupo. Como polymorphic, requerirá asignarlo a una o varias reservas.
            // Para PMS single-tenant, aplicamos el pago a la primera reserva del grupo para que quede constancia, 
            // ya que un grupo de reservas no es 'payable' en la DB actual, solo Reservation.
            if ($paymentData && count($reservations) > 0) {
                $this->cashService->distributeIncome(
                    collect($reservations),
                    $paymentData['amount'],
                    $paymentData['method'],
                    $paymentData['reference'] ?? null,
                    'Pago de grupo'
                );
            }

            return $group;
        });
    }

    /**
     * Añadir una nueva habitación a un grupo existente
     */
    public function addRoomToGroup(\App\Models\ReservationGroup $group, array $roomData): Reservation
    {
        return DB::transaction(function () use ($group, $roomData) {
            $titular = $group->reservations()->first();
            if (!$titular) {
                throw new BusinessException('El grupo no tiene reservas base.');
            }

            $checkIn = \Carbon\Carbon::parse($roomData['check_in_date']);
            $checkOut = \Carbon\Carbon::parse($roomData['check_out_date']);
            $nights = $checkIn->diffInDays($checkOut);

            if ($nights <= 0) {
                throw new BusinessException('La fecha de salida debe ser posterior a la fecha de entrada.');
            }

            // Validar disponibilidad
            $overlapping = Reservation::where('room_id', $roomData['room_id'])
                ->whereNotIn('status', ['cancelled', 'converted'])
                ->where(function ($q) use ($checkIn, $checkOut) {
                    $q->whereBetween('check_in_date', [$checkIn, $checkOut->copy()->subDay()])
                      ->orWhereBetween('check_out_date', [$checkIn->copy()->addDay(), $checkOut])
                      ->orWhere(function ($q2) use ($checkIn, $checkOut) {
                          $q2->where('check_in_date', '<=', $checkIn)
                             ->where('check_out_date', '>=', $checkOut);
                      });
                })->exists();

            if ($overlapping) {
                $room = Room::find($roomData['room_id']);
                throw new BusinessException("La habitación {$room->number} no está disponible para las fechas seleccionadas.");
            }

            $room = Room::findOrFail($roomData['room_id']);

            $reservation = Reservation::create([
                'reservation_group_id' => $group->id,
                'room_id' => $room->id,
                'room_number_snapshot' => $room->number,
                'client_name' => $titular->client_name,
                'client_dni' => $titular->client_dni,
                'client_phone' => $titular->client_phone,
                'client_email' => $titular->client_email,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'price_per_night' => $roomData['price_per_night'],
                'total' => $roomData['price_per_night'] * $nights,
                'status' => 'pending',
                'created_by' => auth()->id(),
            ]);

            $reservation->syncStatus();

            $this->audit->log('created', 'reservations', $reservation, null, $reservation->toArray());

            return $reservation;
        });
    }

    /**
     * Cancelar reserva
     */
    public function cancelReservation(Reservation $reservation): void
    {
        if (in_array($reservation->status, ['cancelled', 'converted'])) {
            throw new BusinessException("La reserva ya está en estado {$reservation->status}.");
        }

        // Solo reservas sin pago pueden cancelarse (doc: 05_Reservas)
        if ($reservation->totalPaid() > 0) {
            throw new BusinessException(
                'No se puede cancelar una reserva con pagos registrados (S/ ' 
                . number_format($reservation->totalPaid(), 2) 
                . '). Gestione la devolución manualmente antes de cancelar.'
            );
        }

        $oldStatus = $reservation->status;
        $reservation->update(['status' => 'cancelled']);
        
        $this->audit->log('cancelled', 'reservations', $reservation, ['status' => $oldStatus], ['status' => 'cancelled']);
    }

    /**
     * Actualizar fechas de todas las reservas activas de un grupo
     */
    public function updateGroupDates(\App\Models\ReservationGroup $group, array $data): void
    {
        DB::transaction(function () use ($group, $data) {
            $newCheckIn = \Carbon\Carbon::parse($data['check_in_date']);
            $newCheckOut = \Carbon\Carbon::parse($data['check_out_date']);
            $nights = $newCheckIn->diffInDays($newCheckOut);

            if ($nights <= 0) {
                throw new BusinessException('La fecha de salida debe ser posterior a la fecha de entrada.');
            }

            $activeReservations = $group->reservations()->whereNotIn('status', ['cancelled', 'converted'])->get();

            if ($activeReservations->isEmpty()) {
                throw new BusinessException('No hay reservas activas en este grupo para modificar.');
            }

            foreach ($activeReservations as $reservation) {
                // Verificar disponibilidad de la habitación
                $overlapping = Reservation::where('room_id', $reservation->room_id)
                    ->where('id', '!=', $reservation->id)
                    ->whereNotIn('status', ['cancelled', 'converted'])
                    ->where(function ($q) use ($newCheckIn, $newCheckOut) {
                        $q->whereBetween('check_in_date', [$newCheckIn, $newCheckOut->copy()->subDay()])
                          ->orWhereBetween('check_out_date', [$newCheckIn->copy()->addDay(), $newCheckOut])
                          ->orWhere(function ($q2) use ($newCheckIn, $newCheckOut) {
                              $q2->where('check_in_date', '<=', $newCheckIn)
                                 ->where('check_out_date', '>=', $newCheckOut);
                          });
                    })->exists();

                if ($overlapping) {
                    throw new BusinessException("La habitación {$reservation->room_number_snapshot} no está disponible para las nuevas fechas.");
                }

                $oldCheckIn = $reservation->check_in_date->format('Y-m-d');
                $oldCheckOut = $reservation->check_out_date->format('Y-m-d');

                $reservation->update([
                    'check_in_date' => $newCheckIn,
                    'check_out_date' => $newCheckOut,
                    'total' => $reservation->price_per_night * $nights,
                ]);

                $reservation->syncStatus();

                $this->audit->log('updated', 'reservations', $reservation, 
                    ['check_in' => $oldCheckIn, 'check_out' => $oldCheckOut], 
                    ['check_in' => $newCheckIn->format('Y-m-d'), 'check_out' => $newCheckOut->format('Y-m-d')]
                );
            }
        });
    }

    /**
     * Convertir reserva en estadía (Hacer Check-in desde reserva)
     */
    public function convertToStay(Reservation $reservation, array $stayData): Stay
    {
        return DB::transaction(function () use ($reservation, $stayData) {
            if (in_array($reservation->status, ['cancelled', 'converted'])) {
                throw new BusinessException("No se puede hacer el check-in de una reserva cancelada o ya convertida.");
            }

            $room = Room::findOrFail($reservation->room_id);

            // Validar disponibilidad temporal completa (doc: 04_Huespedes)
            $checkIn = $stayData['check_in_at'] ?? now()->toDateTimeString();
            $checkOut = $stayData['estimated_checkout_at'] 
                ?? \Carbon\Carbon::parse($reservation->check_out_date)->setHour(12)->toDateTimeString();

            if (!$this->availability->isAvailable(
                $room->id, $checkIn, $checkOut,
                excludeReservationId: $reservation->id
            )) {
                throw new BusinessException(
                    "La habitación {$room->number} ya no está disponible en las fechas solicitadas. "
                    . "Verifique conflictos con otras estadías o mantenimientos."
                );
            }

            // Bloquear si la habitación está en mantenimiento (bloqueo operativo duro)
            if ($room->status === 'maintenance') {
                throw new BusinessException("La habitación {$room->number} está en mantenimiento y no puede asignarse. Retire el mantenimiento primero.");
            }

            // Crear la estadía base
            $observations = $stayData['observations'] ?? "Check-in desde reserva #{$reservation->id}";
            
            // Si estaba en limpieza, anotar en observaciones
            if ($room->status === 'cleaning') {
                $observations .= " | ⚠ Habitación estaba en estado limpieza al momento del check-in.";
            }

            $stay = Stay::create([
                'stay_group_id' => null,
                'room_id' => $reservation->room_id,
                'reservation_id' => $reservation->id,
                'guest_name' => $stayData['guest_name'] ?? $reservation->client_name,
                'guest_dni' => $stayData['guest_dni'] ?? $reservation->client_dni ?? '',
                'guest_phone' => $stayData['guest_phone'] ?? $reservation->client_phone ?? '',
                'room_number_snapshot' => $reservation->room_number_snapshot,
                'check_in_at' => $stayData['check_in_at'] ?? now(),
                'estimated_checkout_at' => $stayData['estimated_checkout_at'] ?? \Carbon\Carbon::parse($reservation->check_out_date)->setHour(12),
                'price_per_night' => $reservation->price_per_night,
                'observations' => $observations,
                'status' => 'active',
                'created_by' => auth()->id(),
            ]);

            // Traspasar pagos de la reserva a la estadía
            foreach ($reservation->cashMovements as $payment) {
                $payment->update([
                    'movable_type' => Stay::class,
                    'movable_id' => $stay->id,
                    'notes' => trim($payment->notes . "\n(Transferido desde reserva #{$reservation->id})")
                ]);
            }

            $reservation->update(['status' => 'converted']);
            
            // Habitación → occupied (sin importar si venía de available o cleaning)
            $room->update(['status' => 'occupied']);

            $this->audit->log('converted_to_stay', 'reservations', $reservation);
            $this->audit->log('created', 'stays', $stay);

            return $stay;
        });
    }

    /**
     * Update an existing reservation's dates or room.
     */
    public function updateReservation(Reservation $reservation, array $data): Reservation
    {
        return DB::transaction(function () use ($reservation, $data) {
            if (in_array($reservation->status, ['cancelled', 'converted'])) {
                throw new BusinessException('No se puede modificar una reserva que ya está cancelada o convertida.');
            }

            $room = Room::lockForUpdate()->findOrFail($data['room_id']);

            // Validar disponibilidad temporal excluyendo la reserva actual
            if (!$this->availability->isAvailable(
                $room->id, $data['check_in_date'], $data['check_out_date'],
                excludeReservationId: $reservation->id
            )) {
                throw new BusinessException("La habitación {$room->number} no está disponible en las nuevas fechas solicitadas.");
            }

            $nights = max(1, \Carbon\Carbon::parse($data['check_in_date'])->diffInDays(\Carbon\Carbon::parse($data['check_out_date'])));
            $price = $data['price_per_night'] ?? $reservation->price_per_night;
            $newTotal = $price * $nights;

            // Validar que el nuevo total no sea menor a lo que ya han pagado
            if ($newTotal < $reservation->totalPaid()) {
                throw new BusinessException(
                    'No se puede modificar. El nuevo total (S/ ' . number_format($newTotal, 2) . 
                    ') es menor a lo ya pagado (S/ ' . number_format($reservation->totalPaid(), 2) . 
                    '). Gestione la devolución antes de reducir los días u otorgar un cuarto más barato.'
                );
            }

            $oldState = [
                'room_number_snapshot' => $reservation->room_number_snapshot,
                'check_in_date' => $reservation->check_in_date->toDateString(),
                'check_out_date' => $reservation->check_out_date->toDateString(),
                'total' => $reservation->total
            ];

            $reservation->update([
                'room_id' => $room->id,
                'room_number_snapshot' => $room->number,
                'check_in_date' => $data['check_in_date'],
                'check_out_date' => $data['check_out_date'],
                'price_per_night' => $price,
                'total' => $newTotal,
            ]);

            $reservation->syncStatus();

            $this->audit->log('updated', 'reservations', $reservation, $oldState, [
                'room_number_snapshot' => $reservation->room_number_snapshot,
                'check_in_date' => $reservation->check_in_date->toDateString(),
                'check_out_date' => $reservation->check_out_date->toDateString(),
                'total' => $reservation->total
            ]);

            return $reservation->fresh();
        });
    }

    /**
     * Convertir un grupo completo de reservas a estadías bajo un StayGroup.
     */
    public function convertGroupToStays(ReservationGroup $group): \App\Models\StayGroup
    {
        return DB::transaction(function () use ($group) {
            $activeReservations = $group->reservations()
                ->whereNotIn('status', ['cancelled', 'converted'])
                ->get();

            if ($activeReservations->isEmpty()) {
                throw new BusinessException('No hay reservas activas en este grupo para convertir.');
            }

            // Create StayGroup
            $stayGroup = \App\Models\StayGroup::create([
                'code' => \App\Models\StayGroup::generateCode(),
                'observations' => "Convertido desde reserva grupal {$group->code}",
            ]);

            foreach ($activeReservations as $reservation) {
                $room = Room::lockForUpdate()->findOrFail($reservation->room_id);

                // Block if room is in maintenance
                if ($room->status === 'maintenance') {
                    throw new BusinessException(
                        "La habitación {$room->number} está en mantenimiento. Retire el mantenimiento antes de hacer el check-in grupal."
                    );
                }

                $checkIn = now();
                $checkOut = \Carbon\Carbon::parse($reservation->check_out_date)->setHour(12);

                $observations = "Check-in grupal desde reserva #{$reservation->id}";
                if ($room->status === 'cleaning') {
                    $observations .= " | ⚠ Habitación estaba en limpieza.";
                }

                $stay = Stay::create([
                    'stay_group_id' => $stayGroup->id,
                    'room_id' => $reservation->room_id,
                    'reservation_id' => $reservation->id,
                    'guest_name' => $reservation->client_name,
                    'guest_dni' => $reservation->client_dni ?? '',
                    'guest_phone' => $reservation->client_phone ?? '',
                    'room_number_snapshot' => $reservation->room_number_snapshot,
                    'check_in_at' => $checkIn,
                    'estimated_checkout_at' => $checkOut,
                    'price_per_night' => $reservation->price_per_night,
                    'observations' => $observations,
                    'status' => 'active',
                    'created_by' => auth()->id(),
                ]);

                // Transfer payments from reservation to stay
                foreach ($reservation->cashMovements as $payment) {
                    $payment->update([
                        'movable_type' => Stay::class,
                        'movable_id' => $stay->id,
                        'notes' => trim($payment->notes . "\n(Transferido desde reserva #{$reservation->id})")
                    ]);
                }

                $reservation->update(['status' => 'converted']);
                $room->update(['status' => 'occupied']);

                $this->audit->log('converted_to_stay', 'reservations', $reservation);
                $this->audit->log('created', 'stays', $stay);
            }

            return $stayGroup;
        });
    }
}
