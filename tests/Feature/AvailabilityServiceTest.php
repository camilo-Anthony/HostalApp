<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomMaintenance;
use App\Models\Setting;
use App\Models\Stay;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private AvailabilityService $service;
    private Room $room;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AvailabilityService();

        // Crear settings necesarios para normalización de fechas
        Setting::create(['key' => 'checkin.time', 'value' => '14:00', 'group' => 'operations', 'type' => 'string']);
        Setting::create(['key' => 'checkout.time', 'value' => '12:00', 'group' => 'operations', 'type' => 'string']);
        Setting::create(['key' => 'checkin.threshold', 'value' => '06:00', 'group' => 'operations', 'type' => 'string']);

        // Crear usuario y habitación de prueba
        $this->user = User::create([
            'name' => 'Admin Test',
            'username' => 'admin_test',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
            'is_protected' => false,
        ]);

        $this->room = Room::create([
            'number' => '101',
            'type' => 'single',
            'price_per_night' => 50.00,
            'status' => 'available',
            'floor' => '1',
        ]);
    }

    // ─── Tests: Habitación libre ───────────────────────────────────

    public function test_room_is_available_when_no_conflicts(): void
    {
        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertTrue($isAvailable);
    }

    public function test_room_appears_in_available_list_when_free(): void
    {
        $rooms = $this->service->getAvailableRooms('2026-06-01', '2026-06-05');

        $this->assertTrue($rooms->contains('id', $this->room->id));
    }

    // ─── Tests: Conflictos con Estadías ────────────────────────────

    public function test_room_is_not_available_when_active_stay_overlaps(): void
    {
        Stay::create([
            'room_id' => $this->room->id,
            'guest_name' => 'Juan Pérez',
            'guest_dni' => '12345678',
            'room_number_snapshot' => '101',
            'price_per_night' => 50.00,
            'check_in_at' => Carbon::parse('2026-06-02 14:00:00'),
            'estimated_checkout_at' => Carbon::parse('2026-06-04 12:00:00'),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertFalse($isAvailable);
    }

    public function test_room_excluded_from_list_when_stay_overlaps(): void
    {
        Stay::create([
            'room_id' => $this->room->id,
            'guest_name' => 'María López',
            'guest_dni' => '87654321',
            'room_number_snapshot' => '101',
            'price_per_night' => 50.00,
            'check_in_at' => Carbon::parse('2026-06-01 14:00:00'),
            'estimated_checkout_at' => Carbon::parse('2026-06-03 12:00:00'),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        $rooms = $this->service->getAvailableRooms('2026-06-01', '2026-06-05');

        $this->assertFalse($rooms->contains('id', $this->room->id));
    }

    public function test_room_available_when_stay_is_excluded(): void
    {
        $stay = Stay::create([
            'room_id' => $this->room->id,
            'guest_name' => 'Pedro García',
            'guest_dni' => '11111111',
            'room_number_snapshot' => '101',
            'price_per_night' => 50.00,
            'check_in_at' => Carbon::parse('2026-06-02 14:00:00'),
            'estimated_checkout_at' => Carbon::parse('2026-06-04 12:00:00'),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        // Al excluir la propia estadía (ej: al editarla), la habitación debe estar libre
        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-02',
            '2026-06-04',
            $stay->id // excludeStayId
        );

        $this->assertTrue($isAvailable);
    }

    // ─── Tests: Conflictos con Reservas ────────────────────────────

    public function test_room_is_not_available_when_reservation_overlaps(): void
    {
        Reservation::create([
            'room_id' => $this->room->id,
            'client_name' => 'Ana Torres',
            'client_dni' => '22222222',
            'room_number_snapshot' => '101',
            'check_in_date' => '2026-06-03',
            'check_out_date' => '2026-06-06',
            'price_per_night' => 50.00,
            'total' => 150.00,
            'status' => 'confirmed',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertFalse($isAvailable);
    }

    public function test_cancelled_reservation_does_not_block(): void
    {
        Reservation::create([
            'room_id' => $this->room->id,
            'client_name' => 'Reserva Cancelada',
            'client_dni' => '33333333',
            'room_number_snapshot' => '101',
            'check_in_date' => '2026-06-01',
            'check_out_date' => '2026-06-05',
            'price_per_night' => 50.00,
            'total' => 200.00,
            'status' => 'cancelled',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertTrue($isAvailable, 'Una reserva cancelada no debería bloquear la disponibilidad');
    }

    public function test_converted_reservation_does_not_block(): void
    {
        Reservation::create([
            'room_id' => $this->room->id,
            'client_name' => 'Ya Convertida',
            'client_dni' => '44444444',
            'room_number_snapshot' => '101',
            'check_in_date' => '2026-06-01',
            'check_out_date' => '2026-06-05',
            'price_per_night' => 50.00,
            'total' => 200.00,
            'status' => 'converted',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertTrue($isAvailable, 'Una reserva convertida a check-in no debería bloquear');
    }

    // ─── Tests: Conflictos con Mantenimiento ───────────────────────

    public function test_room_is_not_available_when_in_maintenance(): void
    {
        RoomMaintenance::create([
            'room_id' => $this->room->id,
            'start_date' => '2026-06-02',
            'end_date' => '2026-06-04',
            'reason' => 'Pintura de paredes',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-01',
            '2026-06-05'
        );

        $this->assertFalse($isAvailable);
    }

    public function test_indefinite_maintenance_blocks_room(): void
    {
        RoomMaintenance::create([
            'room_id' => $this->room->id,
            'start_date' => '2026-06-01',
            'end_date' => null,
            'reason' => 'Remodelación total',
            'created_by' => $this->user->id,
        ]);

        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-10',
            '2026-06-15'
        );

        $this->assertFalse($isAvailable, 'Mantenimiento sin fecha fin bloquea indefinidamente');
    }

    // ─── Tests: Regla de Continuidad Operativa ─────────────────────

    public function test_checkout_day_allows_new_checkin_same_day(): void
    {
        // Regla clave: la fecha de salida NO se considera ocupada.
        // Check-out día 5, check-in día 5 = OK
        Reservation::create([
            'room_id' => $this->room->id,
            'client_name' => 'Huésped Saliente',
            'client_dni' => '55555555',
            'room_number_snapshot' => '101',
            'check_in_date' => '2026-06-01',
            'check_out_date' => '2026-06-05', // Sale el 5
            'price_per_night' => 50.00,
            'total' => 200.00,
            'status' => 'confirmed',
            'created_by' => $this->user->id,
        ]);

        // Nuevo huésped entra el mismo día que sale el otro
        $isAvailable = $this->service->isAvailable(
            $this->room->id,
            '2026-06-05', // Entra el 5
            '2026-06-08'
        );

        $this->assertTrue($isAvailable, 'Check-out y check-in el mismo día deben ser compatibles');
    }

    // ─── Tests: getConflicts detalle ───────────────────────────────

    public function test_get_conflicts_returns_all_conflict_types(): void
    {
        // Crear los 3 tipos de conflicto para la misma habitación y rango
        Stay::create([
            'room_id' => $this->room->id,
            'guest_name' => 'Huésped Activo',
            'guest_dni' => '66666666',
            'room_number_snapshot' => '101',
            'price_per_night' => 50.00,
            'check_in_at' => Carbon::parse('2026-07-01 14:00:00'),
            'estimated_checkout_at' => Carbon::parse('2026-07-05 12:00:00'),
            'status' => 'active',
            'created_by' => $this->user->id,
        ]);

        Reservation::create([
            'room_id' => $this->room->id,
            'client_name' => 'Reserva Futura',
            'client_dni' => '77777777',
            'room_number_snapshot' => '101',
            'check_in_date' => '2026-07-02',
            'check_out_date' => '2026-07-06',
            'price_per_night' => 50.00,
            'total' => 200.00,
            'status' => 'pending',
            'created_by' => $this->user->id,
        ]);

        RoomMaintenance::create([
            'room_id' => $this->room->id,
            'start_date' => '2026-07-03',
            'end_date' => '2026-07-04',
            'reason' => 'Plomería',
            'created_by' => $this->user->id,
        ]);

        $conflicts = $this->service->getConflicts(
            $this->room->id,
            '2026-07-01',
            '2026-07-07'
        );

        $types = array_column($conflicts, 'type');

        $this->assertContains('stay', $types);
        $this->assertContains('reservation', $types);
        $this->assertContains('maintenance', $types);
        $this->assertCount(3, $conflicts);
    }

    public function test_no_conflicts_returns_empty_array(): void
    {
        $conflicts = $this->service->getConflicts(
            $this->room->id,
            '2026-08-01',
            '2026-08-05'
        );

        $this->assertEmpty($conflicts);
    }
}
