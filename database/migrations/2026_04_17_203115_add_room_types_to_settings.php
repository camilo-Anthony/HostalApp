<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Insertar room.types solo si no existe ya
        $exists = DB::table('settings')->where('key', 'room.types')->exists();
        if (!$exists) {
            DB::table('settings')->insert([
                'key' => 'room.types',
                'value' => json_encode([
                    'single' => 'Simple',
                    'double' => 'Doble',
                    'matrimonial' => 'Matrimonial',
                    'suite' => 'Suite',
                    'dormitory' => 'Dormitorio',
                ]),
                'group' => 'operations',
                'type' => 'json',
                'description' => 'Tipos de habitación configurables por el hotel',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'room.types')->delete();
    }
};
