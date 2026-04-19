<?php

namespace App\Http\Controllers;

use App\Services\DecolectaService;
use Illuminate\Http\JsonResponse;

class DocumentSearchController extends Controller
{
    protected DecolectaService $decolectaService;

    public function __construct(DecolectaService $decolectaService)
    {
        $this->decolectaService = $decolectaService;
    }

    public function search(string $type, string $number): JsonResponse
    {
        // Limpiamos los espacios por seguridad
        $number = trim($number);

        if ($type === 'dni' && strlen($number) === 8 && is_numeric($number)) {
            $result = $this->decolectaService->consultarDni($number);
            
            if ($result['success']) {
                return response()->json(['success' => true, 'name' => $result['name']]);
            }
            return response()->json(['success' => false, 'message' => $result['error']], 404);

        } elseif ($type === 'ruc' && strlen($number) === 11 && is_numeric($number)) {
            $result = $this->decolectaService->consultarRuc($number);
            
            if ($result['success']) {
                return response()->json(['success' => true, 'name' => $result['name']]);
            }
            return response()->json(['success' => false, 'message' => $result['error']], 404);
        }

        return response()->json(['success' => false, 'message' => 'Tipo o formato de documento inválido'], 400);
    }
}
