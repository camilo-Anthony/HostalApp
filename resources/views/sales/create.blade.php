@extends('layouts.app')
@section('title', 'Nueva Venta')
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('sales.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Ventas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Punto de Venta</span>
</div>
@endsection

@section('content')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('salesForm', () => ({
            type: '{{ $selectedStay ? 'room_charge' : 'direct' }}',
            items: [{ product_id: '', quantity: 1, price: 0 }],
            products: @js($products),

            get total() {
                return this.items.reduce((sum, item) => {
                    return sum + (parseFloat(item.price) || 0) * (parseInt(item.quantity) || 1);
                }, 0);
            },

            addItem() {
                this.items.push({ product_id: '', quantity: 1, price: 0 });
            },

            removeItem(index) {
                if (this.items.length > 1) this.items.splice(index, 1);
            },

            selectProduct(index, productId) {
                const product = this.products.find(p => p.id == productId);
                if (product) {
                    this.items[index].price = parseFloat(product.price);
                }
            },

            subtotal(item) {
                return (parseFloat(item.price) || 0) * (parseInt(item.quantity) || 1);
            }
        }));
    });
</script>

<div class="max-w-4xl mx-auto" x-data="salesForm">
    <form action="{{ route('sales.store') }}" method="POST">
        @csrf

        {{-- Tipo de Venta Toggle --}}
        <div class="flex gap-2 p-1.5 bg-hostal-bg rounded-lg w-full max-w-sm mx-auto border border-hostal-border mb-8">
            <button type="button" @click="type = 'direct'"
                    class="flex-1 py-2 text-xs font-semibold rounded-md transition-all duration-300"
                    :class="type === 'direct' ? 'bg-hostal-primary text-white' : 'text-hostal-muted hover:text-hostal-text'">
                💵 Venta Directa
            </button>
            <button type="button" @click="type = 'room_charge'"
                    class="flex-1 py-2 text-xs font-semibold rounded-md transition-all duration-300"
                    :class="type === 'room_charge' ? 'bg-hostal-primary text-white' : 'text-hostal-muted hover:text-hostal-text'">
                Cargo a Habitación
            </button>
        </div>
        <input type="hidden" name="type" :value="type">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            {{-- Columna Principal: Productos --}}
            <div class="lg:col-span-2 flex flex-col gap-6">
                <x-card title="Productos a Vender" noPadding>
                    <div class="p-4 border-b border-hostal-border bg-hostal-surface">
                        <h3 class="font-bold text-sm text-hostal-text uppercase tracking-wider flex items-center gap-2">
                            <i data-lucide="package" class="w-4 h-4 text-hostal-primary"></i> Lista de Artículos
                        </h3>
                    </div>

                    <div class="p-4 space-y-3">
                        <template x-for="(item, index) in items" :key="index">
                            <div class="flex gap-3 items-center bg-hostal-bg border border-hostal-border p-3 rounded-lg">
                                <div class="flex-1">
                                    <label class="block text-2xs text-hostal-muted uppercase tracking-wider mb-1">Producto</label>
                                    <div class="relative">
                                        <select :name="`items[${index}][product_id]`" x-model="item.product_id"
                                                @change="selectProduct(index, $event.target.value)" required
                                                class="w-full bg-hostal-bg border border-hostal-border rounded-md px-3 py-2 text-sm text-hostal-text appearance-none focus:outline-none focus:border-hostal-primary">
                                            <option value="">— Seleccionar —</option>
                                            @foreach($products as $product)
                                                <option value="{{ $product->id }}" {{ $product->stock !== null && $product->stock <= 0 ? 'disabled' : '' }}>
                                                    {{ $product->name }} — S/ {{ number_format($product->price, 2) }}{{ $product->stock !== null ? ' (Stock: '.$product->stock.')' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                                    </div>
                                </div>
                                <div class="w-20">
                                    <label class="block text-2xs text-hostal-muted uppercase tracking-wider mb-1">Cant.</label>
                                    <input type="number" :name="`items[${index}][quantity]`" x-model.number="item.quantity" min="1" required
                                           class="w-full bg-hostal-bg border border-hostal-border rounded-md px-2 py-2 text-sm text-center text-hostal-text focus:outline-none focus:border-hostal-primary">
                                </div>
                                <div class="w-24 text-right">
                                    <label class="block text-2xs text-hostal-muted uppercase tracking-wider mb-1">Subtotal</label>
                                    <span class="text-sm font-bold text-hostal-text" x-text="'S/ ' + subtotal(item).toFixed(2)"></span>
                                </div>
                                <div class="pt-4">
                                    <button type="button" @click="removeItem(index)"
                                            class="w-8 h-8 flex items-center justify-center text-hostal-muted hover:text-hostal-danger transition-colors"
                                            :class="items.length <= 1 ? 'opacity-30 cursor-not-allowed' : ''" :disabled="items.length <= 1">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                        </template>

                        <button type="button" @click="addItem()" class="w-full py-2.5 border border-dashed border-hostal-border rounded-lg text-hostal-muted text-xs font-semibold uppercase tracking-wider hover:text-hostal-text hover:border-hostal-primary transition-colors">
                            <i data-lucide="plus" class="w-3.5 h-3.5 inline mr-1"></i> Agregar Producto
                        </button>
                    </div>
                </x-card>
            </div>

            {{-- Columna Lateral: Configuración y Total --}}
            <div class="flex flex-col gap-6">

                {{-- Cargo a Habitación --}}
                <div x-show="type === 'room_charge'" x-transition x-cloak>
                    <x-card title="Habitación Destino">
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Huésped / Estadía</label>
                        <div class="relative">
                            <select id="stay_id" name="stay_id"
                                    class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text appearance-none focus:outline-none focus:border-hostal-primary">
                                <option value="">— Seleccionar —</option>
                                @foreach($activeStays as $s)
                                    <option value="{{ $s->id }}" {{ $selectedStay && $selectedStay->id === $s->id ? 'selected' : '' }}>
                                        Hab. {{ $s->room?->number }} — {{ $s->guest_name }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                        </div>
                        <p class="text-2xs text-hostal-muted mt-2">El consumo se añadirá a la cuenta del huésped y se cobrará al salida.</p>
                    </x-card>
                </div>

                {{-- Método de Pago (solo directa) --}}
                <div x-show="type === 'direct'" x-transition x-cloak>
                    <x-card title="Cobro Inmediato">
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método de Pago</label>
                        <div class="relative">
                            <select id="payment_method" name="payment_method" required
                                    class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text appearance-none focus:outline-none focus:border-hostal-primary">
                                <option value="" selected disabled>— Seleccionar —</option>
                                <option value="cash">Efectivo</option>
                                <option value="transfer">Yape / Transferencia</option>
                                <option value="digital_wallet">Billetera Digital</option>
                                <option value="card">Tarjeta POS</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                        </div>
                    </x-card>
                </div>

                {{-- Total y Submit --}}
                <x-card noPadding class="border-hostal-primary bg-hostal-primary-soft">
                    <div class="p-5 border-b border-hostal-border">
                        <h3 class="text-xs font-bold text-hostal-primary uppercase tracking-wider">Resumen de Venta</h3>
                    </div>
                    <div class="p-5 text-center">
                        <p class="text-hostal-muted text-xs uppercase tracking-wider mb-1">Total a Cobrar</p>
                        <p class="text-4xl font-black text-hostal-text" x-text="'S/ ' + total.toFixed(2)"></p>
                    </div>
                    <div class="p-5 pt-0">
                        <x-button type="submit" variant="primary" class="w-full py-4 text-sm font-bold tracking-wider" icon="check">
                            CONFIRMAR VENTA
                        </x-button>
                    </div>
                </x-card>
            </div>
        </div>
    </form>
</div>
@endsection
