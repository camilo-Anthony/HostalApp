<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\Stay;
use App\Services\AuditService;
use App\Services\AuroraBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private AuroraBillingService $aurora
    ) {}

    /**
     * Listado general de comprobantes.
     */
    public function index(Request $request)
    {
        $query = Receipt::with(['stay', 'creator'])->latest('issued_at');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $receipts = $query->paginate(25);

        return view('receipts.index', compact('receipts'));
    }

    /**
     * Formulario para generar un nuevo comprobante de una estadía.
     */
    public function create(Request $request)
    {
        $stay = Stay::with(['room', 'cashMovements', 'sales.items', 'receipts'])->findOrFail($request->stay_id);

        if ($stay->status !== 'finished') {
            return redirect()->route('stays.show', $stay)
                ->with('error', 'El comprobante solo se puede generar una vez finalizada la estadía (Check-out completado).');
        }

        // Bloquear emisión si el huésped aún tiene deuda pendiente
        if ($stay->balance() > 0) {
            return redirect()->route('stays.show', $stay)
                ->with('error', 'No se puede emitir comprobante: el huésped aún tiene una deuda pendiente de S/ ' . number_format($stay->balance(), 2) . '. Registre el pago primero.');
        }

        // Bloquear si ya existe un comprobante activo (issued) para esta estadía
        $activeReceipt = $stay->receipts->where('status', 'issued')->first();
        if ($activeReceipt) {
            return redirect()->route('stays.show', $stay)
                ->with('error', 'Ya existe un comprobante activo (' . $activeReceipt->formatNumber() . '). Anúlelo primero si necesita emitir uno nuevo.');
        }

        $totalPayments = $stay->totalPaid();
        $expectedTotal = $stay->totalAmount() + $stay->totalConsumptions();
        $auroraConfigured = $this->aurora->isConfigured();

        return view('receipts.create', compact('stay', 'totalPayments', 'expectedTotal', 'auroraConfigured'));
    }

    /**
     * Registrar y emitir el comprobante (local + Aurora/SUNAT).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'stay_id' => 'required|exists:stays,id',
            'type' => 'required|in:boleta,factura,nota',
            'client_name' => 'required|string|max:100',
            'client_document' => 'nullable|string|max:15',
            'client_address' => 'nullable|string|max:150',
            'total_amount' => 'required|numeric|min:0.01',
        ]);

        if ($data['type'] === 'factura' && !preg_match('/^[0-9]{11}$/', $data['client_document'] ?? '')) {
            return back()->withInput()->with('error', 'El RUC es obligatorio para Facturas y debe tener exactamente 11 dígitos.');
        }

        $stay = Stay::findOrFail($data['stay_id']);

        if ($stay->status !== 'finished') {
            return back()->with('error', 'La estadía debe estar finalizada para emitir un comprobante.');
        }

        // Validación de deuda pendiente (devoluciones sí se permiten)
        if ($stay->balance() > 0) {
            return back()->with('error', 'No se puede emitir comprobante: deuda pendiente de S/ ' . number_format($stay->balance(), 2) . '.');
        }

        // Bloqueo preventivo: No permitir quemar series B/F si no hay conexión con SUNAT
        if ($data['type'] !== 'nota' && !$this->aurora->isConfigured()) {
            return back()->with('error', 'ERROR FISCAL: El sistema no tiene configurado el Token de SUNAT/Aurora. No se pueden emitir Boletas o Facturas hasta que se configure. Use "Nota de Venta" para registros internos.');
        }

        // Comenzar Bloqueo Transaccional Crítico para Secuencias de Comprobantes
        try {
            return \Illuminate\Support\Facades\DB::transaction(function () use ($data, $stay) {
                // Re-evaluar bloqueo de duplicados bajo candado
                $activeReceipt = $stay->receipts()->where('status', 'issued')->lockForUpdate()->first();
                if ($activeReceipt) {
                    throw new \Exception('Ya existe un comprobante activo (' . $activeReceipt->formatNumber() . '). Anúlelo primero si necesita emitir uno nuevo.');
                }

            // Determinar serie
            $series = match($data['type']) {
                'factura' => 'F001',
                'nota'    => 'N001',
                default   => 'B001'
            };

            // Calcular siguiente número bloqueando la tabla para esta serie específica
            $lastReceipt = Receipt::where('series', $series)->lockForUpdate()->orderByDesc('number')->first();
            $nextNumber = $lastReceipt ? $lastReceipt->number + 1 : 1;

            // 1. Crear el receipt en BD local
            $receipt = Receipt::create([
                'stay_id' => $stay->id,
                'type' => $data['type'],
                'series' => $series,
                'number' => $nextNumber,
                'client_name' => $data['client_name'],
                'client_document' => $data['client_document'],
                'client_address' => $data['client_address'],
                'total_amount' => $data['total_amount'],
                'created_by' => Auth::id(),
                'status' => 'issued',
                'issued_at' => now(), // Inicialización explícita para evitar errores en servicios asíncronos
                'sunat_estado' => $data['type'] === 'nota' ? 'aceptado' : 'pendiente',
            ]);

            // 2. Enviar a Aurora (SUNAT) si está configurado y NO es nota de venta
            $sunatMsg = '';
            if ($data['type'] === 'nota') {
                $sunatMsg = ' | Comprobante Interno (No reportado a SUNAT)';
            } elseif ($this->aurora->isConfigured()) {
                $result = $this->aurora->emitirComprobante($receipt);

                if ($result['success']) {
                    $receipt->update([
                        'sunat_estado' => $result['aceptada'] ? 'aceptado' : 'rechazado',
                        'sunat_hash' => $result['hash'],
                        'sunat_pdf_url' => $result['pdf_url'],
                        'sunat_xml_url' => $result['xml_url'],
                        'sunat_cdr_url' => $result['cdr_url'],
                        'sunat_errors' => $result['errors'],
                        'pse_id' => $result['pse_id'],
                    ]);

                    $sunatMsg = $result['aceptada']
                        ? ' | SUNAT: ✅ Aceptado'
                        : ' | SUNAT: ⚠️ Rechazado / Observado';
                } else {
                    // ERROR CRÍTICO: Rollback para no quemar el número de serie
                    throw new \Exception("Error SUNAT/Aurora: " . $result['error']);
                }
            } else {
                $sunatMsg = ' | Comprobante Interno (Solo guardado local)';
            }

            // 3. Auditoría
            $this->audit->log('receipt_issued', 'receipts', $receipt, null, [
                'type' => $receipt->type,
                'number' => $receipt->formatNumber(),
                'total' => $receipt->total_amount,
                'sunat' => $receipt->sunat_estado,
            ]);

                return redirect()->route('stays.show', $stay)
                    ->with('success', 'Comprobante ' . $receipt->formatNumber() . ' generado exitosamente.' . $sunatMsg)
                    ->with('print_receipt_id', $receipt->id);
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * Descargar o ver el comprobante PDF.
     */
    public function show(Receipt $receipt)
    {
        // 1. Rechazo de SUNAT — bloquear impresión para evitar fraudes visuales
        if ($receipt->type !== 'nota' && $receipt->sunat_estado === 'rechazado') {
            return abort(403, 'IMPRESIÓN BLOQUEADA: Este comprobante fue rechazado por SUNAT. Motivo: ' . $receipt->sunat_errors . '. Anúlelo y emita uno nuevo.');
        }

        // 2. Renderizado Propio Total (Cargando relaciones)
        $receipt->load(['stay.room', 'stay.sales.items', 'stay.cashMovements', 'creator']);
        
        $format = request('format', 'a4');
        $view = $format === 'ticket' ? 'receipts.ticket' : 'receipts.pdf';

        $pdf = Pdf::loadView($view, compact('receipt'));
        
        // 3. Ajustar tamaño de papel si es ticketera
        if ($format === 'ticket') {
            // Un ancho de 80mm se traduce aproximádamente a 226 puntos DTP (pt). Alto 1000 o auto.
            $pdf->setPaper(array(0, 0, 226, 1400), 'portrait');
        }

        return $pdf->stream('Comprobante_' . $receipt->formatNumber() . '.pdf');
    }

    /**
     * Anular un comprobante (local + Aurora/SUNAT).
     */
    public function annul(Receipt $receipt)
    {
        if (auth()->user()->role !== 'admin') {
            return back()->with('error', 'Solo un administrador puede anular comprobantes.');
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($receipt) {
            $lockedReceipt = Receipt::where('id', $receipt->id)->lockForUpdate()->first();

            if ($lockedReceipt->status === 'annulled') {
                return back()->with('error', 'El comprobante ya se encuentra anulado.');
            }

            // 1. Si fue enviado a SUNAT, anular también en Aurora
            $sunatMsg = '';
            if ($this->aurora->isConfigured() && $lockedReceipt->sunat_estado === 'aceptado') {
                $result = $this->aurora->anularComprobante($lockedReceipt);

                if ($result['success']) {
                    $lockedReceipt->update([
                        'status' => 'annulled',
                        'sunat_estado' => 'anulado',
                        'sunat_errors' => null,
                    ]);
                    $sunatMsg = ' | SUNAT: ✅ Anulación aceptada';
                } else {
                    // Anulamos localmente aunque SUNAT falle, guardamos el error
                    $lockedReceipt->update([
                        'status' => 'annulled',
                        'sunat_errors' => 'Error al anular en SUNAT: ' . $result['error'],
                    ]);
                    $sunatMsg = ' | SUNAT: ⚠️ ' . $result['error'];
                }
            } else {
                // No fue enviado a SUNAT o Aurora no está configurado
                $lockedReceipt->update(['status' => 'annulled']);
            }

            $this->audit->log('receipt_annulled', 'receipts', $lockedReceipt, null, [
                'number' => $lockedReceipt->formatNumber()
            ]);

            // Alerta persistente
            \App\Models\Alert::create([
                'title' => 'Comprobante Anulado',
                'message' => 'El comprobante ' . $lockedReceipt->formatNumber() . ' fue anulado por ' . auth()->user()->name . '. Verifique si requiere seguimiento fiscal.',
                'severity' => 'warning',
                'module' => 'Finanzas',
                'alertable_type' => Receipt::class,
                'alertable_id' => $lockedReceipt->id,
                'status' => 'active',
            ]);

            return back()->with('success', 'El comprobante ' . $lockedReceipt->formatNumber() . ' ha sido anulado.' . $sunatMsg);
        });

    }
}

