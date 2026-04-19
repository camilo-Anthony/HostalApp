<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Product;
use App\Models\CashRegister;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Exceptions\BusinessException;

class SaleService
{
    public function __construct(
        private CashRegisterService $cashService,
        private AuditService $audit,
    ) {}

    /**
     * Procesa la creación de una venta de tienda (directa o a habitación).
     */
    public function processSale(array $data): Sale
    {
        return DB::transaction(function () use ($data) {
            $activeCash = CashRegister::open()->lockForUpdate()->first();

            if (!$activeCash) {
                throw new BusinessException('No se puede registrar una venta sin caja abierta.');
            }

            $total = 0;
            $itemsData = [];

            foreach ($data['items'] as $item) {
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);

                if (!$product->hasStock()) {
                    throw new BusinessException("El producto \"{$product->name}\" no tiene stock disponible.");
                }

                if ($product->stock !== null && $product->stock < $item['quantity']) {
                    throw new BusinessException("Stock insuficiente de \"{$product->name}\". Disponible: {$product->stock}");
                }

                $subtotal = $product->price * $item['quantity'];
                $total += $subtotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                ];

                // Descontar stock si aplica y generar alertas
                if ($product->stock !== null) {
                    $product->decrement('stock', $item['quantity']);
                    $product->refresh();
                    
                    if ($product->stock <= 5) {
                        $severity = $product->stock === 0 ? 'critical' : 'warning';
                        $title = $product->stock === 0 ? "Stock Agotado" : "Stock Crítico";
                        
                        $existingAlert = \App\Models\Alert::where('alertable_type', Product::class)
                            ->where('alertable_id', $product->id)
                            ->where('status', 'active')
                            ->first();
                            
                        if (!$existingAlert) {
                            \App\Models\Alert::create([
                                'title' => "{$title}: {$product->name}",
                                'message' => "El producto {$product->name} se ha " . ($product->stock === 0 ? "agotado por completo." : "reducido a solo {$product->stock} unidades."),
                                'severity' => $severity,
                                'module' => 'Tienda',
                                'alertable_type' => Product::class,
                                'alertable_id' => $product->id,
                                'status' => 'active',
                            ]);
                        } elseif ($product->stock === 0 && $existingAlert->severity === 'warning') {
                            $existingAlert->update([
                                'title' => "Stock Agotado: {$product->name}",
                                'message' => "El producto {$product->name} se ha agotado por completo.",
                                'severity' => 'critical',
                            ]);
                        }
                    }
                }
            }

            // Crear venta
            $sale = Sale::create([
                'stay_id' => $data['type'] === 'room_charge' ? $data['stay_id'] : null,
                'total' => $total,
                'type' => $data['type'],
                'cash_register_id' => $activeCash->id,
                'created_by' => Auth::id(),
                'created_at' => now(),
            ]);

            foreach ($itemsData as $itemData) {
                $sale->items()->create($itemData);
            }

            // Si es directa registrar ingreso
            if ($data['type'] === 'direct') {
                $this->cashService->registerIncome(
                    $sale,
                    $total,
                    $data['payment_method'] ?? 'cash',
                    null,
                    'Pago de venta directa'
                );
            }

            $this->audit->log('sale_created', 'sales', $sale, null, [
                'type' => $data['type'],
                'total' => $total,
                'items_count' => count($itemsData),
            ]);

            return $sale;
        });
    }
}
