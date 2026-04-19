<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class DecolectaService
{
    protected string $baseUrl;
    protected string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.decolecta.base_url', 'https://api.decolecta.com/v1');
        $this->token = config('services.decolecta.token', '');
    }

    /**
     * Consultar DNI en la API Decolecta.
     * Retorna ['success' => bool, 'data' => array|string]
     */
    public function consultarDni(string $dni): array
    {
        if (empty($this->token)) {
            Log::warning('Decolecta Token no configurado.');
            return ['success' => false, 'error' => 'Servicio no configurado'];
        }

        try {
            $response = Http::withoutVerifying()
                ->withToken($this->token)
                ->get("{$this->baseUrl}/reniec/dni", [
                    'numero' => $dni
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'success' => true,
                    'name' => $data['full_name'] ?? trim(($data['first_name'] ?? '') . ' ' . ($data['first_last_name'] ?? '') . ' ' . ($data['second_last_name'] ?? ''))
                ];
            }

            return [
                'success' => false,
                'error' => 'La API respondió con error: ' . $response->status() . ' - ' . $response->body()
            ];
        } catch (\Exception $e) {
            Log::error('Decolecta API DNI Error: ' . $e->getMessage());
            
            $errorMessage = $e->getMessage();
            if (str_contains($errorMessage, 'cURL error') || str_contains($errorMessage, 'Connection was reset')) {
                return ['success' => false, 'error' => 'Problema de conexión: No se pudo alcanzar el servicio de búsqueda. Verifique su internet.'];
            }

            return ['success' => false, 'error' => 'Error al consultar el DNI. Inténtelo de nuevo más tarde.'];
        }
    }

    /**
     * Consultar RUC (Implementación similar, preparado para el futuro).
     */
    public function consultarRuc(string $ruc): array
    {
        if (empty($this->token)) {
            return ['success' => false, 'error' => 'Servicio no configurado'];
        }

        try {
            $response = Http::withoutVerifying()
                ->withToken($this->token)
                ->get("{$this->baseUrl}/sunat/ruc", [
                    'numero' => $ruc
                ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Podemos validar si la empresa está inactiva
                if (isset($data['estado']) && $data['estado'] !== 'ACTIVO') {
                    return [
                        'success' => false, 
                        'error' => 'RUC no válido. Estado actual: ' . $data['estado']
                    ];
                }

                $fullAddress = trim($data['direccion'] ?? '');
                
                // Si existe el distrito y no está vacío, lo agregamos para ser más específicos
                if (!empty($data['distrito']) && $data['distrito'] !== '-') {
                    $fullAddress .= ' - ' . $data['distrito'];
                }
                if (!empty($data['provincia']) && $data['provincia'] !== '-' && $data['provincia'] !== $data['distrito']) {
                    $fullAddress .= ', ' . $data['provincia'];
                }

                return [
                    'success' => true,
                    'name' => $data['razon_social'] ?? '',
                    'address' => $fullAddress
                ];
            }

            return [
                'success' => false,
                'error' => 'La API respondió con error: ' . $response->status() . ' - ' . $response->body()
            ];
        } catch (\Exception $e) {
            Log::error('Decolecta API RUC Error: ' . $e->getMessage());

            $errorMessage = $e->getMessage();
            if (str_contains($errorMessage, 'cURL error') || str_contains($errorMessage, 'Connection was reset')) {
                return ['success' => false, 'error' => 'Problema de conexión: No se pudo alcanzar el servicio de búsqueda. Verifique su internet.'];
            }

            return ['success' => false, 'error' => 'Error al consultar el RUC. Inténtelo de nuevo más tarde.'];
        }
    }
}
