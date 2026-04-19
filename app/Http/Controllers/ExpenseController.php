<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ExpenseController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private \App\Services\CashRegisterService $cashService
    ) {}

    /**
     * Lista de egresos.
     */
    public function index(Request $request)
    {
        $query = \App\Models\CashMovement::where('type', 'expense')->with(['creator', 'cashRegister']);

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('from')) {
            $query->where('created_at', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->where('created_at', '<=', $request->to . ' 23:59:59');
        }

        $expenses = $query->latest('created_at')->paginate(25);

        // Totales para el resumen
        $totalToday = \App\Models\CashMovement::where('type', 'expense')->whereDate('created_at', today())->sum('amount');
        $totalMonth = \App\Models\CashMovement::where('type', 'expense')->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->sum('amount');

        $categories = [
            'maintenance' => 'Mantenimiento',
            'cleaning' => 'Limpieza',
            'services' => 'Servicios',
            'purchases' => 'Compras',
            'admin' => 'Administración',
            'other' => 'Otros',
        ];

        return view('expenses.index', compact('expenses', 'totalToday', 'totalMonth', 'categories'));
    }

    /**
     * Registrar un egreso.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'description' => 'required|string|max:300',
            'category' => 'required|string|in:maintenance,cleaning,services,purchases,admin,other',
            'method' => 'required|string',
            'reference' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
        ]);

        $expense = $this->cashService->registerExpense(
            amount: $data['amount'],
            description: $data['description'],
            category: $data['category'],
            method: $data['method'],
            reference: $data['reference'],
            notes: $data['notes']
        );

        $this->audit->log('expense_registered', 'expenses', $expense, null, [
            'amount' => $data['amount'],
            'category' => $data['category'],
            'description' => $data['description'],
        ]);

        return redirect()->route('expenses.index')->with('success', 'Egreso registrado: S/ ' . number_format($data['amount'], 2) . ' — ' . $data['description']);
    }
}
