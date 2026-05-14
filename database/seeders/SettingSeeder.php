<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Setting;
use Illuminate\Support\Str;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'business.name',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Nombre comercial (marca) que aparece en la web y logo alternativo.'
            ],
            [
                'key' => 'business.legal_name',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Razón social legal para facturación.'
            ],
            [
                'key' => 'business.logo',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Logotipo del sistema (dejar en blanco para usar el nombre en texto).'
            ],
            [
                'key' => 'business.address',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Dirección principal del negocio.'
            ],
            [
                'key' => 'business.phone',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Teléfono de contacto.'
            ],
            [
                'key' => 'business.email',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'Correo electrónico oficial.'
            ],
            [
                'key' => 'business.ruc',
                'value' => '',
                'group' => 'business',
                'type' => 'string',
                'description' => 'RUC de la empresa emisora.'
            ],
            [
                'key' => 'checkin.time',
                'value' => '14:00',
                'group' => 'operations',
                'type' => 'string',
                'description' => 'Hora oficial a partir de la cual un huésped puede ocupar la habitación.'
            ],
            [
                'key' => 'checkin.threshold',
                'value' => '06:00',
                'group' => 'operations',
                'type' => 'string',
                'description' => 'Límite de madrugada. Si un huésped llega antes de esta hora, se le cobra la noche anterior.'
            ],
            [
                'key' => 'checkout.time',
                'value' => '12:00',
                'group' => 'operations',
                'type' => 'string',
                'description' => 'Hora predeterminada a la que vence la estadía (Check-out).'
            ],
            [
                'key' => 'checkout.penalty_time',
                'value' => '18:00',
                'group' => 'operations',
                'type' => 'string',
                'description' => 'Hora a partir de la cual el sistema asume penalidades o cobros extra por salida tardía.'
            ],
            [
                'key' => 'reservation.expiration_hours',
                'value' => '24',
                'group' => 'operations',
                'type' => 'integer',
                'description' => 'Número de horas tras las cuales una reserva pendiente impaga expira automáticamente.'
            ],
            [
                'key' => 'api.global_token',
                'value' => Str::random(60),
                'group' => 'integrations',
                'type' => 'string',
                'description' => 'Token único para que servicios externos consulten o ingresen reservas a la API.'
            ],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}
