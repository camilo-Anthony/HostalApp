<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private AuditService $audit,
    ) {}

    /**
     * Catálogo de productos.
     */
    public function index(Request $request)
    {
        $query = Product::query();

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') $query->active();
            if ($request->status === 'inactive') $query->where('is_active', false);
        }

        $products = $query->orderBy('name')->paginate(30);

        return view('products.index', compact('products'));
    }

    /**
     * Guardar producto nuevo.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0.01',
            'stock' => 'nullable|integer|min:0',
        ]);

        $product = Product::create($data);

        $this->audit->log('created', 'products', $product);

        return redirect()->route('products.index')->with('success', 'Producto "' . $product->name . '" creado.');
    }

    /**
     * Actualizar producto.
     */
    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'category' => 'nullable|string|max:100',
            'price' => 'required|numeric|min:0.01',
            'stock' => 'nullable|integer|min:0',
        ]);

        $old = $product->toArray();
        $product->update($data);

        $this->audit->log('updated', 'products', $product, $old, $data);

        return redirect()->route('products.index')->with('success', 'Producto actualizado.');
    }

    /**
     * Activar/Desactivar producto.
     */
    public function toggleActive(Product $product)
    {
        $product->update(['is_active' => !$product->is_active]);

        return redirect()->route('products.index')
            ->with('success', $product->is_active ? 'Producto activado.' : 'Producto desactivado.');
    }
}
