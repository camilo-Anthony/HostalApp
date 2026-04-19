<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Room;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Cargar las configuraciones globales limpias
        $this->call(SettingSeeder::class);

        // Cargar todo el catálogo base (Usuarios, Habitaciones, Productos)
        $this->call(FoundationSeeder::class);
    }
}
