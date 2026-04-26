@extends('layouts.app')
@section('title', 'Catálogo de Productos')
@section('header', 'Inventario de Insumos')

@section('actions')
    <x-button href="{{ route('sales.create') }}" variant="primary" icon="shopping-cart">
        Nueva Venta
    </x-button>
@endsection

@section('content')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('productsForm', () => ({
            editing: false,
            editId: null,
            editName: '',
            editCategory: '',
            editPrice: '',
            editStock: '',

            startEdit(id, name, category, price, stock) {
                this.editing = true;
                this.editId = id;
                this.editName = name;
                this.editCategory = category || '';
                this.editPrice = price;
                this.editStock = stock === null ? '' : stock;
                this.$nextTick(() => this.$refs.editName?.focus());
            },

            cancelEdit() {
                this.editing = false;
            }
        }));
    });
</script>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start" x-data="productsForm">
    {{-- Tabla de Productos --}}
    <div class="lg:col-span-8">
        <x-card noPadding>
            <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 z-10">
                        <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                            <th class="px-5 py-4 font-semibold">Producto</th>
                            <th class="px-5 py-4 font-semibold">Categoría</th>
                            <th class="px-5 py-4 font-semibold text-right">Precio</th>
                            <th class="px-5 py-4 font-semibold text-center">Stock</th>
                            <th class="px-5 py-4 font-semibold text-center">Estado</th>
                            <th class="px-5 py-4 font-semibold text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border text-sm">
                        @forelse($products as $product)
                        <tr class="hover:bg-hostal-elevated transition-colors {{ !$product->is_active ? 'opacity-40' : '' }}">
                            <td class="px-5 py-3 font-medium text-hostal-text">{{ $product->name }}</td>
                            <td class="px-5 py-3 text-hostal-muted capitalize">{{ $product->category ?? '—' }}</td>
                            <td class="px-5 py-3 text-right font-bold text-hostal-text">S/ {{ number_format($product->price, 2) }}</td>
                            <td class="px-5 py-3 text-center">
                                @if($product->stock === null)
                                    <span class="text-hostal-muted text-lg">∞</span>
                                @elseif($product->stock <= 0)
                                    <span class="text-hostal-danger font-bold text-xs uppercase">Agotado</span>
                                @elseif($product->stock <= 5)
                                    <span class="text-hostal-warning font-bold">{{ $product->stock }}</span>
                                @else
                                    <span class="text-hostal-text">{{ $product->stock }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-center">
                                <x-badge variant="{{ $product->is_active ? 'success' : 'danger' }}">{{ $product->is_active ? 'Activo' : 'Inactivo' }}</x-badge>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <div class="flex gap-1 justify-end">
                                    <button type="button"
                                            @click="startEdit({{ $product->id }}, '{{ addslashes($product->name) }}', '{{ addslashes($product->category) }}', {{ $product->price }}, {{ $product->stock ?? 'null' }})"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors">
                                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <form action="{{ route('products.toggle', $product) }}" method="POST"
                                          x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.product.toggle_message', ['action' => $product->is_active ? __('alerts.product.deactivate') : __('alerts.product.activate')]) }}', '{{ __('alerts.product.toggle_title') }}', () => $el.submit())">
                                        @csrf @method('PATCH')
                                        <button type="submit"
                                                class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-{{ $product->is_active ? 'danger' : 'success' }} hover:bg-hostal-elevated transition-colors">
                                            <i data-lucide="{{ $product->is_active ? 'eye-off' : 'eye' }}" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-hostal-muted">
                                <i data-lucide="package" class="w-8 h-8 text-hostal-border mb-3 mx-auto block"></i>
                                Sin productos registrados. Añade uno desde el formulario lateral.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
        @if($products->hasPages())
        <div class="mt-4">{{ $products->links() }}</div>
        @endif
    </div>

    {{-- Sidebar: Crear / Editar --}}
    <div class="lg:col-span-4 flex flex-col gap-6">

        {{-- Crear Producto --}}
        <div x-show="!editing" x-transition>
            <x-card title="Nuevo Producto">
                <form action="{{ route('products.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nombre</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Ej: Coca Cola 500ml"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Categoría</label>
                        <div class="relative">
                            <select name="category" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                                <option value="">Sin categoría</option>
                                <option value="bebidas">Bebidas</option>
                                <option value="snacks">Snacks</option>
                                <option value="higiene">Artículos de Higiene</option>
                                <option value="servicios">Servicios Extra</option>
                                <option value="otros">Otros</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Precio (S/)</label>
                        <input type="number" name="price" step="0.01" min="0.01" required value="{{ old('price') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Stock <span class="font-normal text-hostal-muted">(vacío = ∞)</span></label>
                        <input type="number" name="stock" min="0" value="{{ old('stock') }}" placeholder="∞"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <x-button type="submit" variant="primary" class="w-full" icon="plus">
                        Crear Producto
                    </x-button>
                </form>
            </x-card>
        </div>

        {{-- Editar Producto --}}
        <div x-show="editing" x-transition x-cloak>
            <x-card class="border-hostal-primary shadow-xl">
                <h3 class="text-sm font-bold text-hostal-primary uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i data-lucide="pencil" class="w-4 h-4"></i> Editar Producto
                </h3>
                <form :action="'/products/' + editId" method="POST" class="space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nombre</label>
                        <input type="text" name="name" x-model="editName" x-ref="editName" required
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Categoría</label>
                        <div class="relative">
                            <select name="category" x-model="editCategory" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                                <option value="">Sin categoría</option>
                                <option value="bebidas">Bebidas</option>
                                <option value="snacks">Snacks</option>
                                <option value="higiene">Artículos de Higiene</option>
                                <option value="servicios">Servicios Extra</option>
                                <option value="otros">Otros</option>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Precio (S/)</label>
                        <input type="number" name="price" step="0.01" min="0.01" x-model="editPrice" required
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Stock</label>
                        <input type="number" name="stock" min="0" x-model="editStock" placeholder="∞"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    </div>
                    <x-button type="submit" variant="primary" class="w-full" icon="save">
                        Guardar Cambios
                    </x-button>
                    <button type="button" @click="cancelEdit()" class="w-full text-center text-xs text-hostal-muted hover:text-hostal-text transition-colors py-2">
                        Cancelar Edición
                    </button>
                </form>
            </x-card>
        </div>
    </div>
</div>
@endsection
