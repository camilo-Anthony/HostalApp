<?php

namespace App\Services;

use App\Models\Room;
use App\Models\Stay;
use App\Models\StayExtension;
use App\Models\StayGroup;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Exceptions\BusinessException;

class StayService
{
    public function __construct(
        private AvailabilityService $availability,
        private CashRegisterService $cashService,
        private AuditService $audit,
    ) {}

    /**
     * Registrar múltiples check-ins (Grupo).
     */
    public function checkInGroup(array $guestData, array $roomsData, ?array $paymentData = null): StayGroup
    {
        return DB::transaction(function () use ($guestData, $roomsData, $paymentData) {
            $group = StayGroup::create([
                'code' => 'STAY-' . strtoupper(Str::random(6)),
                'observations' => $guestData['observations'] ?? null,
            ]);

            $stays = [];
            foreach ($roomsData as $roomData) {
                // Remove individual payment logic inside checkIn for groups
                $checkInData = array_merge($guestData, [
                    'room_id' => $roomData['id'],
                    'price_per_night' => $roomData['price_per_night'],
                    'check_in_at' => $guestData['check_in_at'],
                    'estimated_checkout_at' => $guestData['estimated_checkout_at'],
                    'stay_group_id' => $group->id,
                    'reservation_id' => $roomData['reservation_id'] ?? null,
                ]);
                $stays[] = $this->checkIn($checkInData, false); // false = don't process payment inside checkIn
            }

            // Distribute payment if needed
            if (!empty($paymentData['amount']) && $paymentData['amount'] > 0 && count($stays) > 0) {
                $this->cashService->distributeIncome(
                    collect($stays),
                    $paymentData['amount'],
                    $paymentData['method'] ?? 'cash',
                    $paymentData['reference'] ?? null,
                    'Pago grupal adelantado'
                );
            }

            return $group;
        });
    }

    /**
     * Registrar check-in.
     */
    public function checkIn(array $data, bool $processPayment = true): Stay
    {
        return DB::transaction(function () use ($data, $processPayment) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);

            // 1. Validar disponibilidad via AvailabilityService
            if (!$this->availability->isAvailable(
                $room->id,
                $data['check_in_at'],
                $data['estimated_checkout_at'],
                excludeReservationId: $data['reservation_id'] ?? null
            )) {
                throw new BusinessException('La habitación ' . $room->number . ' no está disponible en las fechas seleccionadas.');
            }

            // 1.5 Validar estado físico crítico
            if ($room->status === 'maintenance') {
                throw new BusinessException('La habitación ' . $room->number . ' está inhabilitada por MANTENIMIENTO físico.');
            }
            if ($room->status === 'cleaning') {
                throw new BusinessException('La habitación ' . $room->number . ' se encuentra en LIMPIEZA. Marque la habitación como "Disponible" antes de asignar una estadía.');
            }

            // 2. Crear grupo si es necesario
            $stayGroupId = null;
            if (isset($data['stay_group_id'])) {
                $stayGroupId = $data['stay_group_id'];
            }

            // 3. Crear estadía
            $stay = Stay::create([
                'room_id' => $room->id,
                'stay_group_id' => $stayGroupId,
                'reservation_id' => $data['reservation_id'] ?? null,
                'guest_dni' => $data['guest_dni'],
                'guest_name' => $data['guest_name'],
                'guest_phone' => $data['guest_phone'] ?? null,
                'room_number_snapshot' => $room->number,
                'price_per_night' => $data['price_per_night'] ?? $room->price_per_night,
                'check_in_at' => $data['check_in_at'],
                'estimated_checkout_at' => $data['estimated_checkout_at'],
                'status' => 'active',
                'observations' => $data['observations'] ?? null,
                'created_by' => Auth::id(),
            ]);

            // 4. Cambiar estado de habitación → occupied
            $room->update(['status' => 'occupied']);

            // 5. Registrar pago inicial si se proporciona
            if ($processPayment && !empty($data['payment_amount']) && $data['payment_amount'] > 0) {
                $this->cashService->registerIncome(
                    $stay,
                    $data['payment_amount'],
                    $data['payment_method'] ?? 'cash',
                    $data['payment_reference'] ?? null,
                );
            }

            // 6. Auditoría
            $this->audit->log('check_in', 'stays', $stay, null, [
                'room' => $room->number,
                'guest' => $stay->guest_name,
            ]);

            return $stay;
        });
    }

    /**
     * Extender estadía — registra evento auditable en stay_extensions.
     */
    public function extendStay(Stay $stay, string $newCheckoutAt, ?string $reason = null, ?array $paymentData = null): Stay
    {
        return DB::transaction(function () use ($stay, $newCheckoutAt, $reason, $paymentData) {
            $oldCheckout = $stay->estimated_checkout_at->toDateTimeString();

            // 1. Validar disponibilidad en el nuevo rango
            if (!$this->availability->isAvailable(
                $stay->room_id,
                $oldCheckout,
                $newCheckoutAt,
                excludeStayId: $stay->id
            )) {
                throw new BusinessException('No se puede extender: conflicto con reserva o mantenimiento futuro.');
            }

            // 2. Registrar extensión como evento auditable
            StayExtension::create([
                'stay_id' => $stay->id,
                'previous_checkout_at' => $oldCheckout,
                'new_checkout_at' => $newCheckoutAt,
                'reason' => $reason,
                'extended_by' => Auth::id(),
            ]);

            // 3. Actualizar fecha estimada y reiniciar estado
            $stay->update([
                'estimated_checkout_at' => $newCheckoutAt,
                'status' => 'active',
            ]);

            // 4. Limpiar alertas de salida vencida
            $stay->alerts()->where('title', 'Salida Vencida')->update(['status' => 'attended']);

            // 4. Registrar pago adicional si se proporciona
            if (!empty($paymentData['amount']) && $paymentData['amount'] > 0) {
                $this->cashService->registerIncome(
                    $stay,
                    $paymentData['amount'],
                    $paymentData['method'] ?? 'cash',
                    $paymentData['reference'] ?? null,
                );
            }

            // 5. Auditoría
            $this->audit->log('extend_stay', 'stays', $stay, [
                'estimated_checkout_at' => $oldCheckout,
            ], [
                'estimated_checkout_at' => $newCheckoutAt,
                'reason' => $reason,
            ]);

            return $stay->fresh();
        });
    }

    public function checkOut(Stay $stay): Stay
    {
        return DB::transaction(function () use ($stay) {
            $lockedStay = Stay::lockForUpdate()->find($stay->id);
            
            if (!$lockedStay || !$lockedStay->isActive()) {
                throw new BusinessException('Esta estadía ya fue finalizada o no es válida.');
            }

            // 1. Manejo de Alertas Financieras (Saldos Pendientes de Liquidar)
            $balance = $lockedStay->balance();
            if (round($balance, 2) !== 0.00) {
                $type = $balance > 0 ? 'Deuda' : 'Devolución';
                $severity = $balance > 0 ? 'warning' : 'critical'; // Reembolso es crítico para caja física
                $absBalance = number_format(abs($balance), 2);
    
                \App\Models\Alert::create([
                    'title' => "{$type} Pendiente (Checkout): S/ {$absBalance}",
                    'message' => "La Habitación {$lockedStay->room_number_snapshot} se cerró con un saldo de S/ {$absBalance} a favor del " . ($balance > 0 ? 'hotel' : 'huésped') . " ({$lockedStay->guest_name}). Liquide el saldo en el siguiente turno.",
                    'severity' => $severity,
                    'module' => 'Finanzas',
                    'alertable_type' => Stay::class,
                    'alertable_id' => $lockedStay->id,
                    'status' => 'active',
                ]);
            }

            // 2. Actualizar estadía
            $lockedStay->update([
                'actual_checkout_at' => now(),
                'status' => 'finished',
            ]);

            // 2. Habitación → cleaning
            $lockedStay->room->update(['status' => 'cleaning']);

            // 3. Auditoría
            $this->audit->log('check_out', 'stays', $lockedStay, null, [
                'room' => $lockedStay->room_number_snapshot,
                'guest' => $lockedStay->guest_name,
                'total_paid' => $lockedStay->totalPaid(),
            ]);

            return $lockedStay->fresh();
        });
    }

    /**
     * Extensión grupal — extiende todas las estadías activas de un grupo a la misma fecha.
     * Valida disponibilidad de cada habitación antes de proceder.
     */
    public function extendGroup(StayGroup $group, string $newCheckoutAt, ?string $reason = null, ?array $paymentData = null): array
    {
        return DB::transaction(function () use ($group, $newCheckoutAt, $reason, $paymentData) {
            $activeStays = Stay::where('stay_group_id', $group->id)
                ->whereIn('status', ['active', 'overdue'])
                ->lockForUpdate()
                ->get();

            if ($activeStays->isEmpty()) {
                throw new BusinessException('No hay estadías activas en este grupo para extender.');
            }

            // 1. Validar disponibilidad de TODAS las habitaciones primero
            $conflicts = [];
            foreach ($activeStays as $stay) {
                $oldCheckout = $stay->estimated_checkout_at->toDateTimeString();
                if (!$this->availability->isAvailable($stay->room_id, $oldCheckout, $newCheckoutAt, excludeStayId: $stay->id)) {
                    $conflicts[] = $stay->room_number_snapshot;
                }
            }

            if (!empty($conflicts)) {
                throw new BusinessException('No se puede extender: las habitaciones ' . implode(', ', $conflicts) . ' tienen conflicto de disponibilidad.');
            }

            // 2. Extender todas
            $results = [];
            foreach ($activeStays as $stay) {
                $oldCheckout = $stay->estimated_checkout_at->toDateTimeString();

                StayExtension::create([
                    'stay_id' => $stay->id,
                    'previous_checkout_at' => $oldCheckout,
                    'new_checkout_at' => $newCheckoutAt,
                    'reason' => $reason ? "[Grupo {$group->code}] {$reason}" : "[Grupo {$group->code}]",
                    'extended_by' => Auth::id(),
                ]);

                $stay->update([
                    'estimated_checkout_at' => $newCheckoutAt,
                    'status' => 'active',
                ]);

                $stay->alerts()->where('title', 'Salida Vencida')->update(['status' => 'attended']);

                $this->audit->log('extend_stay', 'stays', $stay, [
                    'estimated_checkout_at' => $oldCheckout,
                ], [
                    'estimated_checkout_at' => $newCheckoutAt,
                    'reason' => $reason,
                    'group_code' => $group->code,
                ]);

                $results[] = $stay->room_number_snapshot;
            }

            // 3. Pago opcional (se aplica a la PRIMERA estadía del grupo como referencia)
            if (!empty($paymentData['amount']) && $paymentData['amount'] > 0) {
                $this->cashService->registerIncome(
                    $activeStays->first(),
                    $paymentData['amount'],
                    $paymentData['method'] ?? 'cash',
                    $paymentData['reference'] ?? null,
                    "Pago extensión grupal ({$group->code})"
                );
            }

            return $results;
        });
    }

    /**
     * Checkout grupal — cierra todas las estadías activas de un grupo.
     * Reutiliza la lógica de checkOut individual para cada estadía.
     */
    public function checkOutGroup(StayGroup $group): array
    {
        return DB::transaction(function () use ($group) {
            $activeStays = Stay::where('stay_group_id', $group->id)
                ->whereIn('status', ['active', 'overdue'])
                ->lockForUpdate()
                ->get();

            if ($activeStays->isEmpty()) {
                throw new BusinessException('No hay estadías activas en este grupo para cerrar.');
            }

            $results = [];
            foreach ($activeStays as $stay) {
                // Reutilizar lógica de checkout individual
                $balance = $stay->balance();
                if (round($balance, 2) !== 0.00) {
                    $type = $balance > 0 ? 'Deuda' : 'Devolución';
                    $severity = $balance > 0 ? 'warning' : 'critical';
                    $absBalance = number_format(abs($balance), 2);

                    \App\Models\Alert::create([
                        'title' => "{$type} Pendiente (Checkout Grupal): S/ {$absBalance}",
                        'message' => "La Habitación {$stay->room_number_snapshot} (Grupo {$group->code}) se cerró con un saldo de S/ {$absBalance} a favor del " . ($balance > 0 ? 'hotel' : 'huésped') . " ({$stay->guest_name}).",
                        'severity' => $severity,
                        'module' => 'Finanzas',
                        'alertable_type' => Stay::class,
                        'alertable_id' => $stay->id,
                        'status' => 'active',
                    ]);
                }

                $stay->update([
                    'actual_checkout_at' => now(),
                    'status' => 'finished',
                ]);

                $stay->room->update(['status' => 'cleaning']);

                $this->audit->log('check_out', 'stays', $stay, null, [
                    'room' => $stay->room_number_snapshot,
                    'guest' => $stay->guest_name,
                    'total_paid' => $stay->totalPaid(),
                    'group_code' => $group->code,
                ]);

                $results[] = $stay->room_number_snapshot;
            }

            return $results;
        });
    }
}
