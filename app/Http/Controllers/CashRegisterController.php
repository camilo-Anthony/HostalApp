<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CashRegisterController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /**
     * Vista principal: Caja activa o formulario de apertura.
     */
    public function index()
    {
        $activeCash = CashRegister::open()->first();

        if ($activeCash) {
            $activeCash->load(['openedByUser', 'incomes.movable', 'incomes.creator', 'expenses.creator']);
            // Recalcular monto esperado en tiempo real
            $activeCash->expected_amount = $activeCash->calculateExpected();
            $activeCash->save();
        }

        // Liquidaciones Pendientes (Estadías finalizadas con balance != 0)
        $settlementsPending = \App\Models\Stay::where('status', 'finished')->with(['sales', 'cashMovements'])->get()->filter(fn($s) => round($s->balance(), 2) !== 0.00);
        $totalSettlementsToRefund = $settlementsPending->filter(fn($s) => $s->balance() < 0)->sum(fn($s) => abs($s->balance()));
        $totalSettlementsToCollect = $settlementsPending->filter(fn($s) => $s->balance() > 0)->sum(fn($s) => $s->balance());

        return view('cash-register.index', compact('activeCash', 'settlementsPending', 'totalSettlementsToRefund', 'totalSettlementsToCollect'));
    }

    /**
     * Abrir una nueva caja.
     */
    public function open(Request $request)
    {
        $data = $request->validate([
            'opening_amount' => 'required|numeric|min:0',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            // Bloqueo Selectivo: Verificamos bajo candado pesimista que ninguna caja esté abierta
            if (CashRegister::where('status', 'open')->lockForUpdate()->exists()) {
                return back()->with('error', 'Ya existe una caja abierta. Ciérrela antes de abrir una nueva.');
            }

            $cash = CashRegister::create([
                'opening_amount' => $data['opening_amount'],
                'opened_at' => now(),
                'status' => 'open',
                'opened_by' => Auth::id(),
            ]);

            $this->audit->log('cash_opened', 'cash_registers', $cash, null, [
                'opening_amount' => $data['opening_amount'],
            ]);

            return redirect()->route('cash-register.index')->with('success', 'Caja abierta correctamente con S/ ' . number_format($data['opening_amount'], 2));
        });
    }

    /**
     * Cerrar la caja activa.
     */
    public function close(Request $request)
    {
        $data = $request->validate([
            'actual_amount' => 'required|numeric|min:0',
            'closing_notes' => 'nullable|string|max:500',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($data) {
            // Bloqueo Crítico: Asegura que nadie pueda insertar ingresos mientras se hacen los cálculos finales
            $cash = CashRegister::open()->lockForUpdate()->firstOrFail();

            $expected = $cash->calculateExpected();
            $difference = $data['actual_amount'] - $expected;

            $cash->update([
                'expected_amount' => $expected,
                'actual_amount' => $data['actual_amount'],
                'difference' => $difference,
                'closed_at' => now(),
                'status' => 'closed',
                'closing_notes' => $data['closing_notes'],
                'closed_by' => Auth::id(),
            ]);

            $this->audit->log('cash_closed', 'cash_registers', $cash, null, [
                'expected' => $expected,
                'actual' => $data['actual_amount'],
                'difference' => $difference,
            ]);

            // Disparar Alerta Persistente si hay descuadre
            if (round($difference, 2) !== 0.00) {
                $severity = $difference < 0 ? 'critical' : 'warning';
                $typeStr = $difference < 0 ? 'Faltante' : 'Sobrante';
                
                \App\Models\Alert::create([
                    'title' => "Descuadre de Caja ({$typeStr})",
                    'message' => "La caja #{$cash->id} fue cerrada por " . Auth::user()->name . " con un {$typeStr} de S/ " . number_format(abs($difference), 2) . ". Esperado: S/ " . number_format($expected, 2) . ", Declarado: S/ " . number_format($data['actual_amount'], 2),
                    'severity' => $severity,
                    'module' => 'Finanzas',
                    'alertable_type' => CashRegister::class,
                    'alertable_id' => $cash->id,
                    'status' => 'active',
                ]);
            }

            $msg = 'Caja cerrada correctamente.';
            if ($difference > 0) {
                $msg .= ' Sobrante de S/ ' . number_format($difference, 2) . '.';
            } elseif ($difference < 0) {
                $msg .= ' Faltante de S/ ' . number_format(abs($difference), 2) . '.';
            } else {
                $msg .= ' Cuadre exacto ✓';
            }

            return redirect()->route('cash-register.index')->with('success', $msg);
        });
    }

    /**
     * Historial de cajas cerradas.
     */
    public function history()
    {
        $registers = CashRegister::where('status', 'closed')
            ->with(['openedByUser', 'closedByUser'])
            ->latest('closed_at')
            ->paginate(20);

        return view('cash-register.history', compact('registers'));
    }

    /**
     * Detalle de una caja cerrada específica.
     */
    public function show(CashRegister $cashRegister)
    {
        $cashRegister->load(['openedByUser', 'closedByUser', 'incomes.movable', 'incomes.creator', 'expenses.creator']);

        return view('cash-register.show', compact('cashRegister'));
    }

    /**
     * Reporte consolidado de caja diaria (Para impresión).
     */
    public function report(CashRegister $cashRegister)
    {
        $cashRegister->load(['openedByUser', 'closedByUser']);
        
        $incomesByMethod = $cashRegister->incomes()
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        $expensesByMethod = $cashRegister->expenses()
            ->selectRaw('method, SUM(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method');

        $totalIncomes = $incomesByMethod->sum();
        $totalExpenses = $expensesByMethod->sum();

        return view('cash-register.report', compact('cashRegister', 'incomesByMethod', 'expensesByMethod', 'totalIncomes', 'totalExpenses'));
    }
}
