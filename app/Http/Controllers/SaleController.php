<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Product;
use App\Models\Stay;
use App\Models\CashRegister;
use App\Services\CashRegisterService;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SaleController extends Controller
{
    public function __construct(
        private \App\Services\SaleService $saleService
    ) {}

    public function index(Request $request)
    {
        $query = Sale::with(['items', 'stay', 'creator']);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $sales = $query->latest('created_at')->paginate(25);
        $totalToday = Sale::whereDate('created_at', today())->sum('total');

        return view('sales.index', compact('sales', 'totalToday'));
    }

    public function create(Request $request)
    {
        $products = Product::active()->orderBy('name')->get();
        $activeStays = Stay::active()->with('room')->get();
        $selectedStay = $request->filled('stay_id') ? Stay::find($request->stay_id) : null;

        return view('sales.create', compact('products', 'activeStays', 'selectedStay'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type' => 'required|in:direct,room_charge',
            'stay_id' => [
                'nullable',
                'required_if:type,room_charge',
                \Illuminate\Validation\Rule::exists('stays', 'id')->where(function ($query) {
                    $query->where('status', 'active');
                }),
            ],
            'payment_method' => 'nullable|required_if:type,direct|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            $sale = $this->saleService->processSale($data);

            if ($data['type'] === 'room_charge') {
                return redirect()->route('stays.show', $data['stay_id'])
                    ->with('success', 'Consumo de S/ ' . number_format($sale->total, 2) . ' cargado a la habitación.');
            }

            return redirect()->route('sales.index')
                ->with('success', 'Venta registrada: S/ ' . number_format($sale->total, 2));

        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }
}
