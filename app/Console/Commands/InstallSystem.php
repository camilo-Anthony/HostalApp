<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

#[Signature('hostal:install')]
#[Description('Instala el sistema HostalApp desde cero (Migraciones, Configuraciones, y Admin)')]
class InstallSystem extends Command
{
    public function handle()
    {
        $this->info('=============================================');
        $this->info('    INSTALADOR DE HOSTALAPP (ENTREGA EN BLANCO)  ');
        $this->info('=============================================');
        
        $this->warn('⚠ ADVERTENCIA: Esto eliminará toda la base de datos actual y la reconstruirá en blanco.');
        if (!$this->confirm('¿Estás seguro de que deseas continuar?', false)) {
            $this->info('Instalación cancelada.');
            return;
        }

        $this->info("\n1. Limpiando y creando estructura de base de datos...");
        Artisan::call('migrate:fresh', [], $this->getOutput());

        $this->info("\n2. Sembrando configuraciones maestras...");
        Artisan::call('db:seed', ['--class' => 'Database\Seeders\SettingSeeder'], $this->getOutput());

        $this->info("\n3. Creación del Usuario Administrador Principal");
        $name = $this->ask('Nombre del administrador:', 'Administrador Principal');
        
        $username = null;
        while (!$username) {
            $username = $this->ask('Nombre de usuario (login):', 'admin');
        }

        $password = null;
        while (!$password || strlen($password) < 4) {
            $password = $this->secret('Contraseña (mínimo 4 caracteres):');
            if (!$password || strlen($password) < 4) {
                $this->error('La contraseña debe tener al menos 4 caracteres.');
            }
        }

        User::create([
            'name' => $name,
            'username' => $username,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_active' => true,
            'is_protected' => true,
        ]);

        $this->info("\n✅ ¡Sistema Instalado Exitosamente!");
        $this->info("Puedes iniciar sesión con el usuario: {$username}");
    }
}
