<?php

namespace App\Services;

use App\Models\Receipt;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AuroraBillingService
{
    private string $baseUrl;
    private string $token;

    public function __construct()
    {
        $this->baseUrl = config('services.aurora.base_url');
        $this->token = config('services.aurora.token', '');
    }

    /**
     * Verificar si el servicio está configurado.
     */
    public function isConfigured(): bool
    {
        return !empty($this->token);
    }

    /**
     * Emitir un comprobante electrónico ante SUNAT a través de Aurora.
     * POST /documents
     */
    public function emitirComprobante(Receipt $receipt): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Aurora API no está configurada. Agregue AURORA_API_TOKEN en el archivo .env'
            ];
        }

        $receipt->load(['stay.sales.items', 'stay.room', 'stayGroup.stays.sales.items', 'stayGroup.stays.room']);
        
        $staysForItems = $receipt->stay_group_id && $receipt->stayGroup 
            ? $receipt->stayGroup->stays->where('status', '!=', 'cancelled')
            : collect([$receipt->stay]);

        // --- Determinar tipo de documento del cliente ---
        $clienteDocTipo = '-'; // Varios (sin documento)
        $clienteDoc = $receipt->client_document ?? '';
        
        if (strlen($clienteDoc) === 8 && ctype_digit($clienteDoc)) {
            $clienteDocTipo = '1'; // DNI
        } elseif (strlen($clienteDoc) === 11 && ctype_digit($clienteDoc)) {
            $clienteDocTipo = '6'; // RUC
        }

        // --- Tipo de comprobante ---
        $tipoComprobante = $receipt->type === 'factura' ? '01' : '03';

        // --- Construir Items ---
        $items = [];

        foreach ($staysForItems as $stay) {
            // Item: Servicio de Hospedaje
            $totalHospedaje = $stay->totalAmount();
            if ($totalHospedaje > 0) {
                $subtotalHospedaje = round($totalHospedaje / Receipt::IGV_FACTOR, 2);
                $igvHospedaje = round($totalHospedaje - $subtotalHospedaje, 2);

                $items[] = [
                    'unidad_de_medida' => 'ZZ',  // Servicios
                    'codigo' => 'HOSP001',
                    'descripcion' => "Servicio de Hospedaje - Hab. {$stay->room_number_snapshot} ({$stay->totalNights()} noches x S/ " . number_format((float)$stay->price_per_night, 2) . ")",
                    'cantidad' => $stay->totalNights() ?: 1,
                    'valor_unitario' => round((float)$stay->price_per_night / Receipt::IGV_FACTOR, 2),
                    'precio_unitario' => round((float)$stay->price_per_night, 2),
                    'subtotal' => $subtotalHospedaje,
                    'tipo_de_igv' => '10', // Gravado - Operación Onerosa
                    'igv' => $igvHospedaje,
                    'total' => round($totalHospedaje, 2),
                ];
            }

            // Items adicionales: Consumos de Tienda
            if ($stay->sales && $stay->sales->count() > 0) {
                foreach ($stay->sales as $sale) {
                    if ($sale->items) {
                        foreach ($sale->items as $saleItem) {
                            $totalItem = round((float)$saleItem->subtotal, 2);
                            $subtotalItem = round($totalItem / Receipt::IGV_FACTOR, 2);
                            $igvItem = round($totalItem - $subtotalItem, 2);

                            $items[] = [
                                'unidad_de_medida' => 'NIU', // Bienes (unidad)
                                'codigo' => 'PROD' . str_pad($saleItem->product_id ?? 0, 3, '0', STR_PAD_LEFT),
                                'descripcion' => $saleItem->product_name_snapshot ?? 'Producto',
                                'cantidad' => (int)$saleItem->quantity,
                                'valor_unitario' => round(((float)$saleItem->unit_price) / Receipt::IGV_FACTOR, 2),
                                'precio_unitario' => round((float)$saleItem->unit_price, 2),
                                'subtotal' => $subtotalItem,
                                'tipo_de_igv' => '10',
                                'igv' => $igvItem,
                                'total' => $totalItem,
                            ];
                        }
                    }
                }
            }
        }

        // --- Totales Generales ---
        $totalGeneral = round((float)$receipt->total_amount, 2);
        $totalGravada = round($totalGeneral / Receipt::IGV_FACTOR, 2);
        $totalIgv = round($totalGeneral - $totalGravada, 2);

        // --- Obtener datos del emisor desde Settings ---
        $sucursal = '0000'; // Sede principal

        // --- Payload final según OpenAPI de Aurora ---
        $payload = [
            'tipo_de_comprobante' => $tipoComprobante,
            'serie' => $receipt->series,
            'numero' => (int)$receipt->number,
            'cliente_tipo_de_documento' => $clienteDocTipo,
            'cliente_numero_de_documento' => $clienteDoc ?: '00000000',
            'cliente_denominacion' => $receipt->client_name,
            'cliente_direccion' => $receipt->client_address ?? '',
            'cliente_email' => '',
            'codigo_sunat_de_sucursal' => $sucursal,
            'fecha_de_emision' => ($receipt->issued_at ?? now())->format('d-m-Y'),
            'fecha_de_vencimiento' => ($receipt->issued_at ?? now())->format('d-m-Y'),
            'moneda' => 'PEN',
            'porcentaje_de_igv' => 18,
            'total_gravada' => $totalGravada,
            'total_igv' => $totalIgv,
            'total' => $totalGeneral,
            'forma_de_pago' => '1', // Contado
            'observaciones' => "Comprobante generado por HostalApp",
            'items' => $items,
        ];

        try {
            Log::info('Aurora API - Enviando comprobante', [
                'serie' => $receipt->series,
                'numero' => $receipt->number,
                'tipo' => $tipoComprobante,
                'total' => $totalGeneral,
            ]);

            $response = Http::withToken($this->token)
                ->timeout(30)
                ->post("{$this->baseUrl}/documents", $payload);

            $data = $response->json();

            if ($response->successful() && isset($data['aceptada_por_sunat'])) {
                Log::info('Aurora API - Comprobante procesado', [
                    'id' => $data['id'] ?? null,
                    'aceptada' => $data['aceptada_por_sunat'],
                    'hash' => $data['codigo_hash'] ?? null,
                ]);

                return [
                    'success' => true,
                    'aceptada' => $data['aceptada_por_sunat'] ?? false,
                    'pse_id' => $data['id'] ?? null,
                    'hash' => $data['codigo_hash'] ?? null,
                    'qr' => $data['cadena_para_codigo_qr'] ?? null,
                    'pdf_url' => $data['enlace_pdf'] ?? null,
                    'xml_url' => $data['enlace_xml'] ?? null,
                    'cdr_url' => $data['enlace_cdr'] ?? null,
                    'descripcion' => $data['sunat_descripcion'] ?? $data['sunat_description'] ?? '',
                    'nota' => $data['sunat_nota'] ?? $data['sunat_note'] ?? null,
                    'errors' => $data['sunat_error_soap'] ?? null,
                ];
            }

            // Error controlado (422, 403, 404)
            $errorMsg = $data['message'] ?? $data['sunat_error_soap'] ?? 'Error desconocido de Aurora';
            Log::error('Aurora API - Error al emitir', [
                'status' => $response->status(),
                'body' => $data,
            ]);

            return [
                'success' => false,
                'error' => "El servidor de SUNAT/Aurora reportó un problema: {$errorMsg}",
                'errors_detail' => $data['errors'] ?? null,
            ];
        } catch (\Exception $e) {
            Log::error('Aurora API - Excepción: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'No se pudo establecer conexión con el servicio de facturación. Verifique su conexión a internet o el estado del servidor de SUNAT.',
            ];
        }
    }

    /**
     * Anular un comprobante electrónico ante SUNAT.
     * POST /voided
     */
    public function anularComprobante(Receipt $receipt, string $motivo = 'Anulación solicitada por el usuario'): array
    {
        if (!$this->isConfigured()) {
            return [
                'success' => false,
                'error' => 'Aurora API no está configurada.'
            ];
        }

        $tipoComprobante = $receipt->type === 'factura' ? '01' : '03';

        $payload = [
            'tipo_de_comprobante' => $tipoComprobante,
            'serie' => $receipt->series,
            'numero' => (int)$receipt->number,
            'motivo' => $motivo,
        ];

        try {
            Log::info('Aurora API - Anulando comprobante', $payload);

            $response = Http::withToken($this->token)
                ->timeout(30)
                ->post("{$this->baseUrl}/voided", $payload);

            $data = $response->json();

            if ($response->successful() && isset($data['aceptada_por_sunat'])) {
                Log::info('Aurora API - Anulación procesada', [
                    'id' => $data['id'] ?? null,
                    'ticket' => $data['sunat_ticket_numero'] ?? null,
                    'aceptada' => $data['aceptada_por_sunat'],
                ]);

                return [
                    'success' => true,
                    'aceptada' => $data['aceptada_por_sunat'] ?? false,
                    'ticket' => $data['sunat_ticket_numero'] ?? null,
                    'descripcion' => $data['sunat_descripcion'] ?? '',
                ];
            }

            $errorMsg = $data['message'] ?? $data['sunat_error_soap'] ?? 'Error desconocido';
            Log::error('Aurora API - Error al anular', [
                'status' => $response->status(),
                'body' => $data,
            ]);

            return [
                'success' => false,
                'error' => "Aurora ({$response->status()}): {$errorMsg}",
            ];
        } catch (\Exception $e) {
            Log::error('Aurora API - Excepción al anular: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => 'Error de conexión con Aurora: ' . $e->getMessage(),
            ];
        }
    }
}
