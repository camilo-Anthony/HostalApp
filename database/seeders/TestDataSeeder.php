<?php

namespace Database\Seeders;

use App\Models\CashRegister;
use App\Models\CashMovement;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Reservation;
use App\Models\ReservationGroup;
use App\Models\Room;
use App\Models\RoomMaintenance;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stay;
use App\Models\StayExtension;
use App\Models\StayGroup;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🏨 Creando datos de prueba para Antigravity...');

        // =====================================================================
        // 1. USUARIOS
        // =====================================================================
        $this->command->info('👤 Creando usuarios...');

        $admin = User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Administrador',
                'password' => 'admin123',
                'role' => 'admin',
                'is_active' => true,
                'is_protected' => true,
            ]
        );

        $recep1 = User::firstOrCreate(
            ['username' => 'maria'],
            [
                'name' => 'María López',
                'password' => 'recep123',
                'role' => 'receptionist',
                'is_active' => true,
                'is_protected' => false,
                'created_by' => $admin->id,
            ]
        );

        $recep2 = User::firstOrCreate(
            ['username' => 'carlos'],
            [
                'name' => 'Carlos Quispe',
                'password' => 'recep123',
                'role' => 'receptionist',
                'is_active' => true,
                'is_protected' => false,
                'created_by' => $admin->id,
            ]
        );

        // =====================================================================
        // 2. HABITACIONES (20 habitaciones en 4 pisos)
        // =====================================================================
        $this->command->info('🛏️  Creando habitaciones...');

        $roomsData = [
            // Piso 1
            ['number' => '101', 'type' => 'single',    'price_per_night' => 45.00,  'status' => 'available',   'floor' => '1', 'description' => 'Habitación simple con ventana al patio'],
            ['number' => '102', 'type' => 'single',    'price_per_night' => 45.00,  'status' => 'available',   'floor' => '1', 'description' => 'Habitación simple interior'],
            ['number' => '103', 'type' => 'double',    'price_per_night' => 70.00,  'status' => 'available',   'floor' => '1', 'description' => 'Habitación doble con baño privado'],
            ['number' => '104', 'type' => 'double',    'price_per_night' => 70.00,  'status' => 'available',   'floor' => '1', 'description' => 'Habitación doble vista a la calle'],
            ['number' => '105', 'type' => 'matrimonial','price_per_night' => 85.00,  'status' => 'available',   'floor' => '1', 'description' => 'Matrimonial con TV y frigobar'],
            // Piso 2
            ['number' => '201', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available',   'floor' => '2', 'description' => 'Simple renovada con A/C'],
            ['number' => '202', 'type' => 'double',    'price_per_night' => 75.00,  'status' => 'available',   'floor' => '2', 'description' => 'Doble con balcón'],
            ['number' => '203', 'type' => 'double',    'price_per_night' => 75.00,  'status' => 'available',   'floor' => '2', 'description' => 'Doble estándar'],
            ['number' => '204', 'type' => 'matrimonial','price_per_night' => 90.00, 'status' => 'available',   'floor' => '2', 'description' => 'Matrimonial premium'],
            ['number' => '205', 'type' => 'suite',     'price_per_night' => 130.00, 'status' => 'available',   'floor' => '2', 'description' => 'Suite con sala y jacuzzi'],
            // Piso 3
            ['number' => '301', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available',   'floor' => '3', 'description' => 'Simple con vista panorámica'],
            ['number' => '302', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available',   'floor' => '3', 'description' => 'Simple económica'],
            ['number' => '303', 'type' => 'double',    'price_per_night' => 80.00,  'status' => 'available',   'floor' => '3', 'description' => 'Doble superior'],
            ['number' => '304', 'type' => 'matrimonial','price_per_night' => 95.00, 'status' => 'available',   'floor' => '3', 'description' => 'Matrimonial deluxe'],
            ['number' => '305', 'type' => 'suite',     'price_per_night' => 140.00, 'status' => 'available',   'floor' => '3', 'description' => 'Suite ejecutiva'],
            // Piso 4
            ['number' => '401', 'type' => 'double',    'price_per_night' => 80.00,  'status' => 'available',   'floor' => '4', 'description' => 'Doble con terraza'],
            ['number' => '402', 'type' => 'matrimonial','price_per_night' => 100.00,'status' => 'available',   'floor' => '4', 'description' => 'Matrimonial con terraza privada'],
            ['number' => '403', 'type' => 'suite',     'price_per_night' => 150.00, 'status' => 'available',   'floor' => '4', 'description' => 'Suite presidencial'],
            ['number' => '404', 'type' => 'single',    'price_per_night' => 55.00,  'status' => 'available',   'floor' => '4', 'description' => 'Simple premium último piso'],
            ['number' => '405', 'type' => 'double',    'price_per_night' => 85.00,  'status' => 'available',   'floor' => '4', 'description' => 'Doble último piso con vista'],
        ];

        $rooms = [];
        foreach ($roomsData as $rd) {
            $rooms[$rd['number']] = Room::firstOrCreate(['number' => $rd['number']], $rd);
        }

        // =====================================================================
        // 3. PRODUCTOS DE TIENDA (15 productos)
        // =====================================================================
        $this->command->info('🛒 Creando productos...');

        $productsData = [
            // Bebidas
            ['name' => 'Agua mineral 500ml',    'category' => 'bebidas',   'price' => 2.50,  'stock' => 120, 'is_active' => true],
            ['name' => 'Coca-Cola 500ml',        'category' => 'bebidas',   'price' => 3.50,  'stock' => 80,  'is_active' => true],
            ['name' => 'Inca Kola 500ml',        'category' => 'bebidas',   'price' => 3.50,  'stock' => 60,  'is_active' => true],
            ['name' => 'Cerveza Cusqueña 330ml', 'category' => 'bebidas',   'price' => 7.00,  'stock' => 48,  'is_active' => true],
            ['name' => 'Jugo de naranja',        'category' => 'bebidas',   'price' => 5.00,  'stock' => 30,  'is_active' => true],
            // Snacks
            ['name' => 'Galletas surtidas',      'category' => 'snacks',    'price' => 3.00,  'stock' => 40,  'is_active' => true],
            ['name' => 'Papas Lays',             'category' => 'snacks',    'price' => 4.00,  'stock' => 35,  'is_active' => true],
            ['name' => 'Chocolate Sublime',      'category' => 'snacks',    'price' => 3.50,  'stock' => 50,  'is_active' => true],
            ['name' => 'Maní salado',            'category' => 'snacks',    'price' => 2.00,  'stock' => 25,  'is_active' => true],
            // Higiene
            ['name' => 'Jabón de tocador',       'category' => 'higiene',   'price' => 4.00,  'stock' => 30,  'is_active' => true],
            ['name' => 'Shampoo sachet',         'category' => 'higiene',   'price' => 2.50,  'stock' => 50,  'is_active' => true],
            ['name' => 'Cepillo dental',         'category' => 'higiene',   'price' => 5.00,  'stock' => 20,  'is_active' => true],
            ['name' => 'Pasta dental',           'category' => 'higiene',   'price' => 4.50,  'stock' => 20,  'is_active' => true],
            // Servicios
            ['name' => 'Lavandería (por prenda)','category' => 'servicios', 'price' => 8.00,  'stock' => null, 'is_active' => true],
            ['name' => 'Toalla extra',           'category' => 'servicios', 'price' => 5.00,  'stock' => 15,  'is_active' => true],
        ];

        $products = [];
        foreach ($productsData as $pd) {
            $products[] = Product::firstOrCreate(['name' => $pd['name']], $pd);
        }

        // =====================================================================
        // 4. CAJA DIARIA (abierta hoy)
        // =====================================================================
        $this->command->info('💰 Abriendo caja diaria...');

        $cashRegister = CashRegister::firstOrCreate(
            ['status' => 'open'],
            [
                'opening_amount' => 200.00,
                'opened_at' => Carbon::today()->setHour(7)->setMinute(0),
                'status' => 'open',
                'opened_by' => $recep1->id,
            ]
        );

        // =====================================================================
        // 5. ESTADÍAS ACTIVAS (huéspedes actuales — 6 habitaciones ocupadas)
        // =====================================================================
        $this->command->info('🧳 Creando estadías activas...');

        $now = Carbon::now();

        // --- Estadía 1: Huésped individual simple (llegó hace 2 días) ---
        $stay1 = Stay::create([
            'room_id' => $rooms['101']->id,
            'guest_dni' => '72345678',
            'guest_name' => 'Pedro Ramírez Soto',
            'guest_phone' => '951234567',
            'room_number_snapshot' => '101',
            'price_per_night' => 45.00,
            'check_in_at' => $now->copy()->subDays(2)->setHour(14),
            'estimated_checkout_at' => $now->copy()->addDays(1)->setHour(12),
            'status' => 'active',
            'observations' => 'Viaje de negocios. Pidió factura.',
            'created_by' => $recep1->id,
        ]);
        $rooms['101']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay1->id,
            'amount' => 90.00, 'method' => 'cash',
            'notes' => 'Pago 2 noches al check-in',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        // --- Estadía 2: Huésped con extensión (llegó hace 4 días, extendió 2) ---
        $stay2 = Stay::create([
            'room_id' => $rooms['204']->id,
            'guest_dni' => '45678912',
            'guest_name' => 'Ana Lucía Torres',
            'guest_phone' => '962345678',
            'room_number_snapshot' => '204',
            'price_per_night' => 90.00,
            'check_in_at' => $now->copy()->subDays(4)->setHour(15),
            'estimated_checkout_at' => $now->copy()->addDays(2)->setHour(12),
            'status' => 'active',
            'observations' => 'Turista. Extendió su estadía.',
            'created_by' => $recep2->id,
        ]);
        $rooms['204']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay2->id,
            'amount' => 180.00, 'method' => 'transfer',
            'reference' => 'Yape',
            'notes' => 'Pago 2 noches iniciales',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay2->id,
            'amount' => 180.00, 'method' => 'transfer',
            'reference' => 'Yape',
            'notes' => 'Pago extensión 2 noches más',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);
        StayExtension::create([
            'stay_id' => $stay2->id,
            'previous_checkout_at' => $now->copy()->subDays(2)->setHour(12),
            'new_checkout_at' => $now->copy()->addDays(2)->setHour(12),
            'reason' => 'Turista extendió por viaje adicional',
            'extended_by' => $recep2->id,
        ]);

        // --- Estadía 3 y 4: Grupo familiar (2 habitaciones, llegó ayer) ---
        $stayGroup = StayGroup::create([
            'code' => StayGroup::generateCode(),
            'observations' => 'Familia Mendoza - 2 habitaciones',
        ]);

        $stay3 = Stay::create([
            'room_id' => $rooms['202']->id,
            'stay_group_id' => $stayGroup->id,
            'guest_dni' => '10234567',
            'guest_name' => 'Roberto Mendoza García',
            'guest_phone' => '973456789',
            'room_number_snapshot' => '202',
            'price_per_night' => 75.00,
            'check_in_at' => $now->copy()->subDays(1)->setHour(16),
            'estimated_checkout_at' => $now->copy()->addDays(3)->setHour(12),
            'status' => 'active',
            'observations' => 'Padre de familia - grupo',
            'created_by' => $recep1->id,
        ]);
        $rooms['202']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay3->id,
            'amount' => 150.00, 'method' => 'cash',
            'notes' => 'Adelanto 2 noches familia',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        $stay4 = Stay::create([
            'room_id' => $rooms['203']->id,
            'stay_group_id' => $stayGroup->id,
            'guest_dni' => '10234568',
            'guest_name' => 'Luisa Mendoza García',
            'guest_phone' => '973456780',
            'room_number_snapshot' => '203',
            'price_per_night' => 75.00,
            'check_in_at' => $now->copy()->subDays(1)->setHour(16),
            'estimated_checkout_at' => $now->copy()->addDays(3)->setHour(12),
            'status' => 'active',
            'observations' => 'Hija mayor - grupo',
            'created_by' => $recep1->id,
        ]);
        $rooms['203']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay4->id,
            'amount' => 75.00, 'method' => 'cash',
            'notes' => 'Adelanto 1 noche',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        // --- Estadía 5: Suite ocupada (llegó hoy) ---
        $stay5 = Stay::create([
            'room_id' => $rooms['205']->id,
            'guest_dni' => '87654321',
            'guest_name' => 'Empresa TechSolutions SAC',
            'guest_phone' => '984567890',
            'room_number_snapshot' => '205',
            'price_per_night' => 130.00,
            'check_in_at' => $now->copy()->setHour(10),
            'estimated_checkout_at' => $now->copy()->addDays(5)->setHour(12),
            'status' => 'active',
            'observations' => 'Ejecutivo de empresa. Requiere factura con RUC.',
            'created_by' => $admin->id,
        ]);
        $rooms['205']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay5->id,
            'amount' => 650.00, 'method' => 'transfer',
            'reference' => 'Transferencia BCP',
            'notes' => 'Pago total 5 noches por empresa',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);

        // --- Estadía 6: Overdue (debió salir ayer) ---
        $stay6 = Stay::create([
            'room_id' => $rooms['302']->id,
            'guest_dni' => '11223344',
            'guest_name' => 'Jorge Castillo Vega',
            'guest_phone' => '995678901',
            'room_number_snapshot' => '302',
            'price_per_night' => 50.00,
            'check_in_at' => $now->copy()->subDays(3)->setHour(14),
            'estimated_checkout_at' => $now->copy()->subDays(1)->setHour(12),
            'status' => 'overdue',
            'observations' => 'No se ha presentado a recepción para check-out.',
            'created_by' => $recep2->id,
        ]);
        $rooms['302']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay6->id,
            'amount' => 100.00, 'method' => 'cash',
            'notes' => 'Pago 2 noches iniciales',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);

        // --- Estadía 7: Early Check-in (antes de las 6 AM) ---
        $stay7 = Stay::create([
            'room_id' => $rooms['301']->id,
            'guest_dni' => '88887777',
            'guest_name' => 'Madrugador López',
            'guest_phone' => '999888777',
            'room_number_snapshot' => '301',
            'price_per_night' => 50.00,
            'check_in_at' => clone clone clone clone clone clone $now->copy()->startOfDay()->setHour(4),
            'estimated_checkout_at' => clone clone clone clone clone clone $now->copy()->startOfDay()->setHour(12),
            'status' => 'active',
            'observations' => 'Entró en madrugada. Su estadía vence HOY al mediodía.',
            'created_by' => $recep1->id,
        ]);
        $rooms['301']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay7->id,
            'amount' => 50.00, 'method' => 'cash',
            'notes' => 'Pago 1 noche madrugada',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        // --- Estadía 8: Check-in Mañana (después de las 6 AM) ---
        $stay8 = Stay::create([
            'room_id' => $rooms['305']->id,
            'guest_dni' => '99991111',
            'guest_name' => 'Mañanero Sánchez',
            'guest_phone' => '999111222',
            'room_number_snapshot' => '305',
            'price_per_night' => 140.00,
            'check_in_at' => clone clone clone clone clone clone $now->copy()->startOfDay()->setHour(8),
            'estimated_checkout_at' => clone clone clone clone clone clone $now->copy()->addDay()->startOfDay()->setHour(12),
            'status' => 'active',
            'observations' => 'Entró en la mañana. Su estadía vence MAÑANA al mediodía.',
            'created_by' => $recep2->id,
        ]);
        $rooms['305']->update(['status' => 'occupied']);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stay8->id,
            'amount' => 140.00, 'method' => 'cash',
            'notes' => 'Pago 1 noche mañana',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);

        // =====================================================================
        // 6. ESTADÍAS FINALIZADAS (historial — 4 estadías pasadas)
        // =====================================================================
        $this->command->info('📋 Creando estadías finalizadas...');

        // --- Estadía finalizada 1 ---
        $stayF1 = Stay::create([
            'room_id' => $rooms['103']->id,
            'guest_dni' => '33445566',
            'guest_name' => 'Valentina Rojas Díaz',
            'guest_phone' => '911234567',
            'room_number_snapshot' => '103',
            'price_per_night' => 70.00,
            'check_in_at' => $now->copy()->subDays(10)->setHour(14),
            'estimated_checkout_at' => $now->copy()->subDays(7)->setHour(12),
            'actual_checkout_at' => $now->copy()->subDays(7)->setHour(11)->setMinute(30),
            'status' => 'finished',
            'observations' => 'Estadía sin inconvenientes.',
            'created_by' => $recep1->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stayF1->id,
            'amount' => 210.00, 'method' => 'cash',
            'notes' => 'Pago total 3 noches',
            'created_by' => $recep1->id,
        ]);

        // --- Estadía finalizada 2 ---
        $stayF2 = Stay::create([
            'room_id' => $rooms['304']->id,
            'guest_dni' => '55667788',
            'guest_name' => 'Miguel Ángel Paredes',
            'guest_phone' => '922345678',
            'room_number_snapshot' => '304',
            'price_per_night' => 95.00,
            'check_in_at' => $now->copy()->subDays(8)->setHour(16),
            'estimated_checkout_at' => $now->copy()->subDays(5)->setHour(12),
            'actual_checkout_at' => $now->copy()->subDays(5)->setHour(12)->setMinute(15),
            'status' => 'finished',
            'created_by' => $recep2->id,
        ]);
        // DEVOLUCION PENDIENTE: El huésped pagó 350.00 por un total de 285.00 (Balance: -65.00)
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stayF2->id,
            'amount' => 350.00, 'method' => 'transfer',
            'reference' => 'Plin',
            'notes' => 'Pago excesivo. Queda saldo a devolver.',
            'created_by' => $recep2->id,
        ]);

        // --- Estadía finalizada 3 ---
        $stayF3 = Stay::create([
            'room_id' => $rooms['401']->id,
            'guest_dni' => '99887766',
            'guest_name' => 'Sofía Herrera Campos',
            'guest_phone' => '933456789',
            'room_number_snapshot' => '401',
            'price_per_night' => 80.00,
            'check_in_at' => $now->copy()->subDays(6)->setHour(13),
            'estimated_checkout_at' => $now->copy()->subDays(4)->setHour(12),
            'actual_checkout_at' => $now->copy()->subDays(4)->setHour(11),
            'status' => 'finished',
            'created_by' => $recep1->id,
        ]);
        // DEUDA PENDIENTE: El huésped pagó solo 100.00 por un total de 160.00 (Balance: +60.00)
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stayF3->id,
            'amount' => 100.00, 'method' => 'cash',
            'notes' => 'Pago parcial 2 noches. Queda deuda pendiente.',
            'created_by' => $recep1->id,
        ]);

        // --- Estadía finalizada 4 (con venta de tienda) ---
        $stayF4 = Stay::create([
            'room_id' => $rooms['105']->id,
            'guest_dni' => '44332211',
            'guest_name' => 'Diego Fernández Luna',
            'guest_phone' => '944567890',
            'room_number_snapshot' => '105',
            'price_per_night' => 85.00,
            'check_in_at' => $now->copy()->subDays(5)->setHour(15),
            'estimated_checkout_at' => $now->copy()->subDays(2)->setHour(12),
            'actual_checkout_at' => $now->copy()->subDays(2)->setHour(12)->setMinute(45),
            'status' => 'finished',
            'created_by' => $admin->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Stay::class, 'movable_id' => $stayF4->id,
            'amount' => 280.00, 'method' => 'cash',
            'notes' => 'Pago total: 3 noches + consumos tienda',
            'created_by' => $admin->id,
        ]);

        // =====================================================================
        // 7. VENTAS DE TIENDA
        // =====================================================================
        $this->command->info('🛍️  Creando ventas de tienda...');

        // Venta cargada a habitación (room_charge) — estadía activa
        $sale1 = Sale::create([
            'stay_id' => $stay2->id,
            'total' => 14.00,
            'type' => 'room_charge',
            'cash_register_id' => $cashRegister->id,
            'created_by' => $recep1->id,
        ]);
        SaleItem::create([
            'sale_id' => $sale1->id,
            'product_id' => $products[3]->id, // Cerveza
            'product_name_snapshot' => 'Cerveza Cusqueña 330ml',
            'quantity' => 2,
            'unit_price' => 7.00,
            'subtotal' => 14.00,
        ]);

        // Venta directa (pago inmediato)
        $sale2 = Sale::create([
            'stay_id' => null,
            'total' => 10.50,
            'type' => 'direct',
            'cash_register_id' => $cashRegister->id,
            'created_by' => $recep2->id,
        ]);
        SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $products[0]->id,
            'product_name_snapshot' => 'Agua mineral 500ml',
            'quantity' => 2,
            'unit_price' => 2.50,
            'subtotal' => 5.00,
        ]);
        SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $products[7]->id,
            'product_name_snapshot' => 'Chocolate Sublime',
            'quantity' => 1,
            'unit_price' => 3.50,
            'subtotal' => 3.50,
        ]);
        SaleItem::create([
            'sale_id' => $sale2->id,
            'product_id' => $products[8]->id,
            'product_name_snapshot' => 'Maní salado',
            'quantity' => 1,
            'unit_price' => 2.00,
            'subtotal' => 2.00,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Sale::class, 'movable_id' => $sale2->id,
            'amount' => 10.50, 'method' => 'cash',
            'notes' => 'Venta directa en recepción',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);

        // Venta cargada a estadía finalizada
        $sale3 = Sale::create([
            'stay_id' => $stayF4->id,
            'total' => 25.00,
            'type' => 'room_charge',
            'created_by' => $recep1->id,
        ]);
        SaleItem::create([
            'sale_id' => $sale3->id,
            'product_id' => $products[3]->id,
            'product_name_snapshot' => 'Cerveza Cusqueña 330ml',
            'quantity' => 2,
            'unit_price' => 7.00,
            'subtotal' => 14.00,
        ]);
        SaleItem::create([
            'sale_id' => $sale3->id,
            'product_id' => $products[13]->id,
            'product_name_snapshot' => 'Lavandería (por prenda)',
            'quantity' => 1,
            'unit_price' => 8.00,
            'subtotal' => 8.00,
        ]);
        SaleItem::create([
            'sale_id' => $sale3->id,
            'product_id' => $products[14]->id,
            'product_name_snapshot' => 'Toalla extra',
            'quantity' => 1,
            'unit_price' => 5.00,
            'subtotal' => 5.00 ,
        ]);
        // Venta extra a grupo familiar
        $sale4 = Sale::create([
            'stay_id' => $stay3->id,
            'total' => 7.00,
            'type' => 'room_charge',
            'cash_register_id' => $cashRegister->id,
            'created_by' => $recep1->id,
        ]);
        SaleItem::create([
            'sale_id' => $sale4->id,
            'product_id' => $products[1]->id,
            'product_name_snapshot' => 'Coca-Cola 500ml',
            'quantity' => 2,
            'unit_price' => 3.50,
            'subtotal' => 7.00,
        ]);

        // =====================================================================
        // 8. COMPROBANTES (Recibos emitidos para estadías finalizadas)
        // =====================================================================
        $this->command->info('🧾 Creando comprobantes...');

        Receipt::create([
            'stay_id' => $stayF1->id,
            'type' => 'boleta',
            'series' => 'B001',
            'number' => 1,
            'client_name' => 'Valentina Rojas Díaz',
            'client_document' => '33445566',
            'total_amount' => 210.00,
            'status' => 'issued',
            'sunat_estado' => 'aceptado',
            'sunat_hash' => 'hash_simulado_001',
            'issued_at' => $now->copy()->subDays(7),
            'created_by' => $recep1->id,
        ]);

        Receipt::create([
            'stay_id' => $stayF2->id,
            'type' => 'boleta',
            'series' => 'B001',
            'number' => 2,
            'client_name' => 'Miguel Ángel Paredes',
            'client_document' => '55667788',
            'total_amount' => 285.00,
            'status' => 'issued',
            'sunat_estado' => 'aceptado',
            'sunat_hash' => 'hash_simulado_002',
            'issued_at' => $now->copy()->subDays(5),
            'created_by' => $recep2->id,
        ]);

        Receipt::create([
            'stay_id' => $stayF3->id,
            'type' => 'boleta',
            'series' => 'B001',
            'number' => 3,
            'client_name' => 'Sofía Herrera Campos',
            'client_document' => '99887766',
            'total_amount' => 160.00,
            'status' => 'issued',
            'sunat_estado' => 'aceptado',
            'sunat_hash' => 'hash_simulado_003',
            'issued_at' => $now->copy()->subDays(4),
            'created_by' => $recep1->id,
        ]);

        Receipt::create([
            'stay_id' => $stayF4->id,
            'type' => 'factura',
            'series' => 'F001',
            'number' => 1,
            'client_name' => 'Diego Fernández Luna',
            'client_document' => '44332211',
            'client_address' => 'Av. Los Álamos 123, Lima',
            'total_amount' => 280.00,
            'status' => 'issued',
            'sunat_estado' => 'aceptado',
            'sunat_hash' => 'hash_simulado_004',
            'issued_at' => $now->copy()->subDays(2),
            'created_by' => $admin->id,
        ]);

        // =====================================================================
        // 9. RESERVAS
        // =====================================================================
        $this->command->info('📅 Creando reservas...');

        // --- Reserva individual futura (pendiente, sin pago) ---
        Reservation::create([
            'room_id' => $rooms['301']->id,
            'client_name' => 'Fernando Gutiérrez',
            'client_phone' => '955123456',
            'room_number_snapshot' => '301',
            'check_in_date' => $now->copy()->addDays(5),
            'check_out_date' => $now->copy()->addDays(8),
            'price_per_night' => 50.00,
            'total' => 150.00,
            'status' => 'pending',
            'created_by' => $recep1->id,
        ]);

        // --- Reserva confirmada (con pago parcial) ---
        $resv2 = Reservation::create([
            'room_id' => $rooms['304']->id,
            'client_name' => 'Laura Martínez',
            'client_phone' => '966234567',
            'client_dni' => '78901234',
            'room_number_snapshot' => '304',
            'check_in_date' => $now->copy()->addDays(3),
            'check_out_date' => $now->copy()->addDays(6),
            'price_per_night' => 95.00,
            'total' => 285.00,
            'status' => 'confirmed',
            'created_by' => $recep2->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Reservation::class, 'movable_id' => $resv2->id,
            'amount' => 100.00, 'method' => 'transfer',
            'reference' => 'Yape',
            'notes' => 'Adelanto reserva',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep2->id,
        ]);

        // --- Reserva completada (pago total) ---
        $resv3 = Reservation::create([
            'room_id' => $rooms['403']->id,
            'client_name' => 'Empresa Inversiones SAC',
            'client_phone' => '977345678',
            'client_dni' => '20603274742',
            'room_number_snapshot' => '403',
            'check_in_date' => $now->copy()->addDays(7),
            'check_out_date' => $now->copy()->addDays(10),
            'price_per_night' => 150.00,
            'total' => 450.00,
            'status' => 'completed',
            'created_by' => $admin->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Reservation::class, 'movable_id' => $resv3->id,
            'amount' => 450.00, 'method' => 'transfer',
            'reference' => 'Transferencia BCP',
            'notes' => 'Pago total reserva empresarial',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);

        // --- Grupo de reservas (pareja — 2 habitaciones) ---
        $resvGroup = ReservationGroup::create([
            'code' => ReservationGroup::generateCode(),
            'observations' => 'Pareja aniversario — 2 habitaciones contiguas',
        ]);

        $resv4 = Reservation::create([
            'room_id' => $rooms['401']->id,
            'reservation_group_id' => $resvGroup->id,
            'client_name' => 'Andrés Villanueva',
            'client_phone' => '988456789',
            'room_number_snapshot' => '401',
            'check_in_date' => $now->copy()->addDays(10),
            'check_out_date' => $now->copy()->addDays(13),
            'price_per_night' => 80.00,
            'total' => 240.00,
            'status' => 'confirmed',
            'created_by' => $recep1->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Reservation::class, 'movable_id' => $resv4->id,
            'amount' => 120.00, 'method' => 'transfer',
            'reference' => 'Yape',
            'notes' => 'Adelanto 50% grupo',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        $resv5 = Reservation::create([
            'room_id' => $rooms['402']->id,
            'reservation_group_id' => $resvGroup->id,
            'client_name' => 'Andrés Villanueva',
            'client_phone' => '988456789',
            'room_number_snapshot' => '402',
            'check_in_date' => $now->copy()->addDays(10),
            'check_out_date' => $now->copy()->addDays(13),
            'price_per_night' => 100.00,
            'total' => 300.00,
            'status' => 'confirmed',
            'created_by' => $recep1->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Reservation::class, 'movable_id' => $resv5->id,
            'amount' => 150.00, 'method' => 'transfer',
            'reference' => 'Yape',
            'notes' => 'Adelanto 50% grupo',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        // --- Reserva cancelada (historial) ---
        Reservation::create([
            'room_id' => $rooms['103']->id,
            'client_name' => 'Ricardo Salazar',
            'client_phone' => '999567890',
            'room_number_snapshot' => '103',
            'check_in_date' => $now->copy()->addDays(1),
            'check_out_date' => $now->copy()->addDays(3),
            'price_per_night' => 70.00,
            'total' => 140.00,
            'status' => 'cancelled',
            'created_by' => $recep2->id,
        ]);

        // --- Reserva para mañana (próxima a check-in) ---
        $resv7 = Reservation::create([
            'room_id' => $rooms['303']->id,
            'client_name' => 'Carmen Delgado',
            'client_phone' => '911678901',
            'client_dni' => '12345678',
            'room_number_snapshot' => '303',
            'check_in_date' => $now->copy()->addDays(1),
            'check_out_date' => $now->copy()->addDays(4),
            'price_per_night' => 80.00,
            'total' => 240.00,
            'status' => 'confirmed',
            'created_by' => $recep1->id,
        ]);
        CashMovement::create([
            'type' => 'income',
            'category' => 'payment',
            'movable_type' => Reservation::class, 'movable_id' => $resv7->id,
            'amount' => 80.00, 'method' => 'cash',
            'notes' => 'Adelanto 1 noche presencial',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);

        // =====================================================================
        // 10. EGRESOS
        // =====================================================================
        $this->command->info('📤 Creando egresos...');

        CashMovement::create([
            'type' => 'expense',
            'amount' => 120.00, 'notes' => 'Compra de sábanas y fundas',
            'category' => 'compras', 'method' => 'cash',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);
        CashMovement::create([
            'type' => 'expense',
            'amount' => 45.00, 'notes' => 'Productos de limpieza',
            'category' => 'limpieza', 'method' => 'cash',
            'cash_register_id' => $cashRegister->id, 'created_by' => $recep1->id,
        ]);
        CashMovement::create([
            'type' => 'expense',
            'amount' => 80.00, 'notes' => 'Reparación grifo habitación 104 - Gasfitero Sr. López',
            'category' => 'mantenimiento', 'method' => 'cash',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);
        CashMovement::create([
            'type' => 'expense',
            'amount' => 350.00, 'notes' => 'Pago servicio de internet mes actual',
            'category' => 'servicios', 'method' => 'transfer',
            'reference' => 'Recibo Movistar',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);
        CashMovement::create([
            'type' => 'expense',
            'amount' => 200.00, 'notes' => 'Pago servicio de luz',
            'category' => 'servicios', 'method' => 'transfer',
            'reference' => 'Recibo Enel',
            'cash_register_id' => $cashRegister->id, 'created_by' => $admin->id,
        ]);

        // =====================================================================
        // 11. MANTENIMIENTO PROGRAMADO
        // =====================================================================
        $this->command->info('🔧 Creando mantenimientos...');

        // Habitación 104 — en mantenimiento activo
        RoomMaintenance::create([
            'room_id' => $rooms['104']->id,
            'start_date' => $now->copy()->subDays(1),
            'end_date' => $now->copy()->addDays(3),
            'reason' => 'Reparación de tuberías en el baño',
            'created_by' => $admin->id,
        ]);
        $rooms['104']->update(['status' => 'maintenance']);

        // Mantenimiento futuro programado
        RoomMaintenance::create([
            'room_id' => $rooms['301']->id,
            'start_date' => $now->copy()->addDays(15),
            'end_date' => $now->copy()->addDays(18),
            'reason' => 'Pintura y renovación de pisos',
            'created_by' => $admin->id,
        ]);

        // Habitación en limpieza
        $rooms['105']->update(['status' => 'cleaning']);

        // =====================================================================
        // RESUMEN FINAL
        // =====================================================================
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('  ✅ DATOS DE PRUEBA CREADOS EXITOSAMENTE');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info("  👤 Usuarios:            3 (1 admin + 2 recepcionistas)");
        $this->command->info("  🛏️  Habitaciones:        20 (4 pisos)");
        $this->command->info("  🧳 Estadías activas:    6 (1 overdue, 1 grupo, 1 extendida)");
        $this->command->info("  📋 Estadías finalizadas: 4");
        $this->command->info("  📅 Reservas:            7 (pendiente, confirmadas, completada, cancelada)");
        $this->command->info("  🛒 Productos tienda:    15");
        $this->command->info("  🛍️  Ventas:              4 (2 cargo a hab, 1 directa, 1 historial)");
        $this->command->info("  🧾 Comprobantes:        4 (3 boletas + 1 factura)");
        $this->command->info("  📤 Egresos:             5");
        $this->command->info("  💰 Caja:                1 abierta");
        $this->command->info("  🔧 Mantenimientos:      2 (1 activo + 1 programado)");
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('  🔑 Login: admin / admin123');
        $this->command->info('           maria / recep123');
        $this->command->info('           carlos / recep123');
        $this->command->info('═══════════════════════════════════════════════');
    }
}

