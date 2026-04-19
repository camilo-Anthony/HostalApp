<?php

namespace Database\Seeders;

use App\Models\Alert;
use App\Models\AuditLog;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Product;
use App\Models\Receipt;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Stay;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class MassDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🚀 Generando 100 registros por tabla...');
        $now = Carbon::now();
        $admin = User::where('username', 'admin')->first();
        $users = User::all();
        $rooms = Room::all();
        $products = Product::all();

        if (!$admin || $rooms->isEmpty() || $products->isEmpty()) {
            $this->command->error('❌ Ejecuta primero: php artisan db:seed --class=DatabaseSeeder');
            return;
        }

        $userIds = $users->pluck('id')->toArray();
        $roomIds = $rooms->pluck('id')->toArray();
        $productIds = $products->pluck('id')->toArray();

        $methods = ['cash', 'transfer', 'yape', 'plin', 'card'];
        $statuses = ['active', 'active', 'active', 'overdue', 'finished', 'finished', 'finished', 'finished'];
        $guestNames = [
            'Juan Pérez', 'María García', 'Carlos López', 'Ana Torres', 'Roberto Díaz',
            'Lucía Mendoza', 'Pedro Castillo', 'Sofia Herrera', 'Miguel Paredes', 'Carmen Rojas',
            'Fernando Ruiz', 'Isabel Flores', 'Diego Vargas', 'Patricia Salazar', 'Andrés Morales',
            'Gabriela Soto', 'Ricardo Cruz', 'Daniela Paz', 'José Ríos', 'Valentina Silva',
            'Eduardo Ramírez', 'Camila Ortega', 'Martín Aguirre', 'Laura Vega', 'Héctor Guzmán',
        ];
        $dniBase = 10000000;
        $phoneBase = 900000000;

        // =====================================================================
        // 1. STAYS (100 — mix of active, overdue, finished)
        // =====================================================================
        $this->command->info('🧳 Creando 100 estadías...');
        $stays = [];
        for ($i = 0; $i < 100; $i++) {
            $daysAgo = rand(1, 90);
            $nights = rand(1, 7);
            $status = $statuses[array_rand($statuses)];
            $room = $rooms->random();
            $price = $room->price_per_night;
            $checkIn = $now->copy()->subDays($daysAgo)->setHour(rand(10, 20));
            $checkOut = $checkIn->copy()->addDays($nights)->setHour(12);

            $data = [
                'room_id' => $room->id,
                'guest_dni' => (string)($dniBase + $i),
                'guest_name' => $guestNames[$i % count($guestNames)] . ' ' . chr(65 + ($i % 26)),
                'guest_phone' => (string)($phoneBase + $i),
                'room_number_snapshot' => $room->number,
                'price_per_night' => $price,
                'check_in_at' => $checkIn,
                'estimated_checkout_at' => $checkOut,
                'status' => $status,
                'created_by' => $userIds[array_rand($userIds)],
            ];

            if ($status === 'finished') {
                $data['actual_checkout_at'] = $checkOut->copy()->subMinutes(rand(0, 120));
            }

            $stays[] = Stay::create($data);
        }

        // =====================================================================
        // 2. CASH REGISTERS (closed history — 30 past + 1 open already exists)
        // =====================================================================
        $this->command->info('💰 Creando historial de cajas...');
        $cashRegisters = [];
        for ($i = 0; $i < 30; $i++) {
            $daysAgo = $i + 2; // start from 2 days ago backwards
            $opening = $now->copy()->subDays($daysAgo)->setHour(7)->setMinute(0);
            $closing = $opening->copy()->setHour(rand(20, 23))->setMinute(rand(0, 59));
            $openingAmount = rand(100, 500);
            $expectedAmount = $openingAmount + rand(200, 2000);
            $actualAmount = $expectedAmount + rand(-50, 20);

            $cashRegisters[] = CashRegister::create([
                'opening_amount' => $openingAmount,
                'expected_amount' => $expectedAmount,
                'actual_amount' => $actualAmount,
                'opened_at' => $opening,
                'closed_at' => $closing,
                'closing_notes' => $i % 3 === 0 ? 'Turno sin novedad' : null,
                'status' => 'closed',
                'opened_by' => $userIds[array_rand($userIds)],
                'closed_by' => $userIds[array_rand($userIds)],
            ]);
        }

        // =====================================================================
        // 3. CASH MOVEMENTS / PAYMENTS (100 incomes for stays)
        // =====================================================================
        $this->command->info('💸 Creando 100 pagos de estadías...');
        $activeCash = CashRegister::where('status', 'open')->first();
        $allCashIds = array_merge(
            $activeCash ? [$activeCash->id] : [],
            collect($cashRegisters)->pluck('id')->toArray()
        );

        for ($i = 0; $i < 100; $i++) {
            $stay = $stays[$i];
            $amount = $stay->price_per_night * rand(1, 3);
            CashMovement::create([
                'type' => 'income',
                'category' => 'payment',
                'movable_type' => Stay::class,
                'movable_id' => $stay->id,
                'amount' => $amount,
                'method' => $methods[array_rand($methods)],
                'reference' => rand(0, 1) ? 'OP-' . rand(100000, 999999) : null,
                'notes' => 'Pago estadía huésped',
                'cash_register_id' => $allCashIds[array_rand($allCashIds)],
                'created_by' => $userIds[array_rand($userIds)],
                'created_at' => $stay->check_in_at->copy()->addHours(rand(0, 12)),
            ]);
        }

        // =====================================================================
        // 4. EXPENSES (100)
        // =====================================================================
        $this->command->info('📤 Creando 100 egresos...');
        $expenseDescs = [
            'Compra de sábanas', 'Productos de limpieza', 'Reparación baño', 'Servicio de internet',
            'Pago de luz', 'Pago de agua', 'Compra de toallas', 'Material de oficina',
            'Mantenimiento ascensor', 'Compra amenities', 'Gas para cocina', 'Jabón líquido',
            'Reparación puerta', 'Cerrajería', 'Fumigación', 'Pintura exterior',
            'Compra colchón', 'TV nueva habitación', 'Control remoto A/C', 'Extintor recarga',
        ];
        $expenseCategories = ['compras', 'limpieza', 'mantenimiento', 'servicios', 'personal', 'otros'];

        for ($i = 0; $i < 100; $i++) {
            $daysAgo = rand(0, 60);
            CashMovement::create([
                'type' => 'expense',
                'category' => $expenseCategories[array_rand($expenseCategories)],
                'amount' => rand(10, 500) + (rand(0, 99) / 100),
                'method' => $methods[array_rand($methods)],
                'reference' => rand(0, 1) ? 'BOL-' . rand(1000, 9999) : null,
                'notes' => $expenseDescs[array_rand($expenseDescs)] . ' #' . ($i + 1),
                'cash_register_id' => $allCashIds[array_rand($allCashIds)],
                'created_by' => $userIds[array_rand($userIds)],
                'created_at' => $now->copy()->subDays($daysAgo)->setHour(rand(8, 18)),
            ]);
        }

        // =====================================================================
        // 5. SALES (100)
        // =====================================================================
        $this->command->info('🛍️  Creando 100 ventas...');
        $sales = [];
        for ($i = 0; $i < 100; $i++) {
            $type = rand(0, 1) ? 'direct' : 'room_charge';
            $qty = rand(1, 4);
            $product = $products->random();
            $total = $product->price * $qty;

            $sale = Sale::create([
                'stay_id' => $type === 'room_charge' ? $stays[array_rand($stays)]->id : null,
                'total' => $total,
                'type' => $type,
                'cash_register_id' => $allCashIds[array_rand($allCashIds)],
                'created_by' => $userIds[array_rand($userIds)],
            ]);

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'quantity' => $qty,
                'unit_price' => $product->price,
                'subtotal' => $total,
            ]);

            // Direct sales generate a payment
            if ($type === 'direct') {
                CashMovement::create([
                    'type' => 'income',
                    'category' => 'payment',
                    'movable_type' => Sale::class,
                    'movable_id' => $sale->id,
                    'amount' => $total,
                    'method' => $methods[array_rand($methods)],
                    'notes' => 'Venta directa tienda',
                    'cash_register_id' => $allCashIds[array_rand($allCashIds)],
                    'created_by' => $userIds[array_rand($userIds)],
                    'created_at' => $now->copy()->subDays(rand(0, 45))->setHour(rand(8, 21)),
                ]);
            }

            $sales[] = $sale;
        }

        // =====================================================================
        // 6. RESERVATIONS (100)
        // =====================================================================
        $this->command->info('📅 Creando 100 reservas...');
        $resvStatuses = ['pending', 'confirmed', 'confirmed', 'completed', 'cancelled', 'converted'];

        for ($i = 0; $i < 100; $i++) {
            $daysOffset = rand(-30, 60); // past and future
            $nights = rand(1, 7);
            $room = $rooms->random();
            $status = $resvStatuses[array_rand($resvStatuses)];

            Reservation::create([
                'room_id' => $room->id,
                'client_name' => $guestNames[$i % count($guestNames)] . ' R',
                'client_phone' => (string)($phoneBase + 5000 + $i),
                'client_dni' => rand(0, 1) ? (string)($dniBase + 5000 + $i) : null,
                'room_number_snapshot' => $room->number,
                'check_in_date' => $now->copy()->addDays($daysOffset),
                'check_out_date' => $now->copy()->addDays($daysOffset + $nights),
                'price_per_night' => $room->price_per_night,
                'total' => $room->price_per_night * $nights,
                'status' => $status,
                'created_by' => $userIds[array_rand($userIds)],
            ]);
        }

        // =====================================================================
        // 7. RECEIPTS (100 — linked to finished stays)
        // =====================================================================
        $this->command->info('🧾 Creando 100 comprobantes...');
        $finishedStays = collect($stays)->where('status', 'finished')->values();

        for ($i = 0; $i < 100; $i++) {
            $stay = $finishedStays->count() > 0
                ? $finishedStays[$i % $finishedStays->count()]
                : $stays[$i % count($stays)];

            $type = rand(0, 2) > 0 ? 'boleta' : 'factura';

            Receipt::create([
                'stay_id' => $stay->id,
                'type' => $type,
                'series' => $type === 'factura' ? 'F001' : 'B001',
                'client_name' => $stay->guest_name,
                'client_document' => $stay->guest_dni,
                'client_address' => $type === 'factura' ? 'Av. Principal ' . rand(100, 999) . ', Lima' : null,
                'total_amount' => $stay->price_per_night * rand(1, 5),
                'status' => rand(0, 10) > 1 ? 'issued' : 'annulled',
                'created_by' => $userIds[array_rand($userIds)],
            ]);
        }

        // =====================================================================
        // 8. AUDIT LOGS (100)
        // =====================================================================
        $this->command->info('📋 Creando 100 registros de auditoría...');
        $auditActions = ['create', 'update', 'delete', 'login', 'logout'];
        $auditModules = ['stays', 'rooms', 'sales', 'reservations', 'cash_register', 'users', 'receipts', 'expenses', 'products', 'settings'];
        $auditDetails = [
            'Nuevo check-in registrado', 'Habitación actualizada', 'Venta creada',
            'Reserva confirmada', 'Caja cerrada', 'Usuario desactivado',
            'Comprobante emitido', 'Egreso registrado', 'Producto actualizado',
            'Configuración modificada', 'Extensión de estadía', 'Pago recibido',
            'Check-out realizado', 'Reserva cancelada', 'Caja abierta',
        ];

        for ($i = 0; $i < 100; $i++) {
            $daysAgo = rand(0, 60);
            AuditLog::create([
                'user_id' => $userIds[array_rand($userIds)],
                'action' => $auditActions[array_rand($auditActions)],
                'module' => $auditModules[array_rand($auditModules)],
                'auditable_type' => Stay::class,
                'auditable_id' => rand(1, 100),
                'old_values' => rand(0, 1) ? ['status' => 'active'] : null,
                'new_values' => ['status' => 'finished'],
                'ip_address' => '192.168.1.' . rand(1, 254),
                'created_at' => $now->copy()->subDays($daysAgo)->setHour(rand(7, 23))->setMinute(rand(0, 59)),
            ]);
        }

        // =====================================================================
        // 9. ALERTS (100 — mix active and attended)
        // =====================================================================
        $this->command->info('🔔 Creando 100 alertas...');
        $alertTitles = [
            'Estadía vencida', 'Limpieza pendiente', 'Stock bajo', 'Reserva próxima',
            'Pago pendiente', 'Mantenimiento requerido', 'Check-out atrasado',
            'Caja con descuadre', 'Huésped sin DNI', 'Producto agotado',
        ];
        $severities = ['info', 'warning', 'critical'];

        for ($i = 0; $i < 100; $i++) {
            $isAttended = rand(0, 1);
            $daysAgo = rand(0, 30);
            Alert::create([
                'title' => $alertTitles[array_rand($alertTitles)],
                'message' => 'Alerta generada automáticamente #' . ($i + 1),
                'severity' => $severities[array_rand($severities)],
                'module' => ['stays', 'rooms', 'sales', 'cash_register'][rand(0, 3)],
                'alertable_type' => Stay::class,
                'alertable_id' => rand(1, 50),
                'status' => $isAttended ? 'attended' : 'active',
                'attended_by' => $isAttended ? $userIds[array_rand($userIds)] : null,
                'attended_at' => $isAttended ? $now->copy()->subDays($daysAgo)->addHours(rand(1, 8)) : null,
                'created_at' => $now->copy()->subDays($daysAgo)->setHour(rand(6, 22)),
            ]);
        }

        // =====================================================================
        // SUMMARY
        // =====================================================================
        $this->command->info('');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('  ✅ DATOS MASIVOS CREADOS');
        $this->command->info('═══════════════════════════════════════════════');
        $this->command->info('  🧳 Estadías:      100');
        $this->command->info('  💰 Cajas cerradas: 30');
        $this->command->info('  💸 Pagos:          100');
        $this->command->info('  📤 Egresos:        100');
        $this->command->info('  🛍️  Ventas:         100');
        $this->command->info('  📅 Reservas:       100');
        $this->command->info('  🧾 Comprobantes:   100');
        $this->command->info('  📋 Auditoría:      100');
        $this->command->info('  🔔 Alertas:        100');
        $this->command->info('═══════════════════════════════════════════════');
    }
}
