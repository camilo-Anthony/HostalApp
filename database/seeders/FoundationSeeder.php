<?php

namespace Database\Seeders;

use App\Models\Room;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class FoundationSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🏗️ Inicializando catálogo base del HostalApp...');

        // 1. USUARIOS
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

        User::firstOrCreate(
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

        User::firstOrCreate(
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

        // 2. HABITACIONES (20 habitaciones)
        $roomsData = [
            ['number' => '101', 'type' => 'single',    'price_per_night' => 45.00,  'status' => 'available', 'floor' => '1'],
            ['number' => '102', 'type' => 'single',    'price_per_night' => 45.00,  'status' => 'available', 'floor' => '1'],
            ['number' => '103', 'type' => 'double',    'price_per_night' => 70.00,  'status' => 'available', 'floor' => '1'],
            ['number' => '104', 'type' => 'double',    'price_per_night' => 70.00,  'status' => 'available', 'floor' => '1'],
            ['number' => '105', 'type' => 'matrimonial','price_per_night' => 85.00,  'status' => 'available', 'floor' => '1'],
            ['number' => '201', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available', 'floor' => '2'],
            ['number' => '202', 'type' => 'double',    'price_per_night' => 75.00,  'status' => 'available', 'floor' => '2'],
            ['number' => '203', 'type' => 'double',    'price_per_night' => 75.00,  'status' => 'available', 'floor' => '2'],
            ['number' => '204', 'type' => 'matrimonial','price_per_night' => 90.00, 'status' => 'available', 'floor' => '2'],
            ['number' => '205', 'type' => 'suite',     'price_per_night' => 130.00, 'status' => 'available', 'floor' => '2'],
            ['number' => '301', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available', 'floor' => '3'],
            ['number' => '302', 'type' => 'single',    'price_per_night' => 50.00,  'status' => 'available', 'floor' => '3'],
            ['number' => '303', 'type' => 'double',    'price_per_night' => 80.00,  'status' => 'available', 'floor' => '3'],
            ['number' => '304', 'type' => 'matrimonial','price_per_night' => 95.00, 'status' => 'available', 'floor' => '3'],
            ['number' => '305', 'type' => 'suite',     'price_per_night' => 140.00, 'status' => 'available', 'floor' => '3'],
            ['number' => '401', 'type' => 'double',    'price_per_night' => 80.00,  'status' => 'available', 'floor' => '4'],
            ['number' => '402', 'type' => 'matrimonial','price_per_night' => 100.00,'status' => 'available', 'floor' => '4'],
            ['number' => '403', 'type' => 'suite',     'price_per_night' => 150.00, 'status' => 'available', 'floor' => '4'],
            ['number' => '404', 'type' => 'single',    'price_per_night' => 55.00,  'status' => 'available', 'floor' => '4'],
            ['number' => '405', 'type' => 'double',    'price_per_night' => 85.00,  'status' => 'available', 'floor' => '4'],
        ];

        foreach ($roomsData as $rd) {
            Room::firstOrCreate(['number' => $rd['number']], $rd);
        }

        // 3. PRODUCTOS
        $productsData = [
            ['name' => 'Agua mineral 500ml',    'category' => 'bebidas',   'price' => 2.50,  'stock' => 100, 'is_active' => true],
            ['name' => 'Coca-Cola 500ml',        'category' => 'bebidas',   'price' => 3.50,  'stock' => 50,  'is_active' => true],
            ['name' => 'Galletas surtidas',      'category' => 'snacks',    'price' => 3.00,  'stock' => 30,  'is_active' => true],
            ['name' => 'Jabón de tocador',       'category' => 'higiene',   'price' => 4.00,  'stock' => 20,  'is_active' => true],
            ['name' => 'Servicio Lavandería',    'category' => 'servicios', 'price' => 10.00, 'stock' => null,'is_active' => true],
        ];

        foreach ($productsData as $pd) {
            Product::firstOrCreate(['name' => $pd['name']], $pd);
        }

        $this->command->info('✅ Catálogo base cargado correctamente. Sistema listo para operar.');
    }
}
