@extends('layouts.app')
@section('title', 'Egresos')
@section('header', 'Registro de Egresos')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    
    {{-- Columna Principal --}}
    <div class="lg:col-span-8 flex flex-col gap-6">

        {{-- Resumen --}}
        <div class="grid grid-cols-2 gap-4">
            <x-card class="border-hostal-danger text-center flex flex-col items-center justify-center py-5 shadow-lg">
                <p class="text-xs font-semibold text-hostal-danger uppercase tracking-wider mb-2">Egresos Hoy</p>
                <p class="text-2xl font-black text-hostal-danger">S/ {{ number_format($totalToday, 2) }}</p>
            </x-card>
            <x-card class="border-hostal-border text-center flex flex-col items-center justify-center py-5">
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2">Egresos del Mes</p>
                <p class="text-2xl font-black text-hostal-text">S/ {{ number_format($totalMonth, 2) }}</p>
            </x-card>
        </div>

        {{-- Filtros --}}
        <x-card>
            <form action="{{ route('expenses.index') }}" method="GET" class="flex gap-3 items-end flex-wrap">
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Categoría</label>
                    <div class="relative">
                        <select name="category" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                            <option value="">Todas</option>
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" {{ request('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                    </div>
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Desde</label>
                    <input type="date" name="from" value="{{ request('from') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                </div>
                <div class="flex-1 min-w-[120px]">
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Hasta</label>
                    <input type="date" name="to" value="{{ request('to') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                </div>
                <x-button type="submit" variant="secondary" icon="search" class="h-[38px]">Filtrar</x-button>
                @if(request()->hasAny(['category', 'from', 'to']))
                    <a href="{{ route('expenses.index') }}" class="text-xs text-hostal-muted hover:text-white transition-colors px-2 py-2">Limpiar</a>
                @endif
            </form>
        </x-card>

        {{-- Tabla --}}
        <x-card noPadding>
            <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
                <table class="w-full text-left border-collapse">
                    <thead class="sticky top-0 z-10">
                        <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                            <th class="px-5 py-4 font-semibold">Fecha</th>
                            <th class="px-5 py-4 font-semibold">Descripción</th>
                            <th class="px-5 py-4 font-semibold text-center">Categoría</th>
                            <th class="px-5 py-4 font-semibold">Método</th>
                            <th class="px-5 py-4 font-semibold text-right">Monto</th>
                            <th class="px-5 py-4 font-semibold">Registrado por</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border text-sm">
                        @forelse($expenses as $expense)
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-5 py-3 text-hostal-muted whitespace-nowrap">{{ $expense->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 text-white">
                                {{ $expense->description }}
                                @if($expense->notes)
                                    <p class="text-xs text-hostal-muted mt-0.5">{{ $expense->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="text-2xs uppercase font-bold px-2 py-0.5 rounded bg-hostal-surface text-hostal-text border border-hostal-border">
                                    {{ $categories[$expense->category] ?? ucfirst($expense->category) }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-hostal-text capitalize text-xs">{{ str_replace('_', ' ', $expense->method) }}</td>
                            <td class="px-5 py-3 text-right font-bold text-hostal-danger whitespace-nowrap">- S/ {{ number_format($expense->amount, 2) }}</td>
                            <td class="px-5 py-3 text-hostal-muted text-xs">{{ $expense->creator?->name ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-hostal-muted">
                                <i data-lucide="trending-down" class="w-8 h-8 text-hostal-border mb-3 mx-auto block"></i>
                                Sin egresos registrados.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        @if($expenses->hasPages())
        <div class="mt-2">{{ $expenses->withQueryString()->links() }}</div>
        @endif
    </div>

    {{-- Sidebar: Registrar Egreso --}}
    <div class="lg:col-span-4">
        <x-card class="border-hostal-danger shadow-xl">
            <h3 class="text-sm font-bold text-hostal-danger uppercase tracking-wider mb-4 flex items-center gap-2">
                <i data-lucide="trending-down" class="w-4 h-4"></i> Registrar Egreso
            </h3>

            @php $activeCash = \App\Models\CashRegister::open()->first(); @endphp
            @if(!$activeCash)
            <div class="bg-hostal-warning-soft border border-hostal-warning p-3 rounded-lg mb-4">
                <p class="text-xs text-hostal-warning font-semibold m-0">
                    Sin caja abierta. El egreso se registrara pero no quedara vinculado a ningun cierre.
                </p>
            </div>
            @endif

            <form action="{{ route('expenses.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                    <input type="number" name="amount" step="0.01" min="0.01" required value="{{ old('amount') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-danger">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Descripción</label>
                    <input type="text" name="description" required placeholder="Ej: Compra de jabones" value="{{ old('description') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-danger">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Categoría</label>
                    <div class="relative">
                        <select name="category" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" {{ old('category') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método de Pago</label>
                    <div class="relative">
                        <select name="method" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                            <option value="cash">Efectivo</option>
                            <option value="transfer">Transferencia</option>
                            <option value="digital_wallet">Billetera Digital</option>
                            <option value="card">Tarjeta</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Referencia / N° Comprobante</label>
                    <input type="text" name="reference" placeholder="N° Boleta, factura..." value="{{ old('reference') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-danger">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Notas</label>
                    <textarea name="notes" rows="2" placeholder="Observaciones opcionales..."
                              class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-danger resize-none">{{ old('notes') }}</textarea>
                </div>
                <x-button type="submit" variant="danger" class="w-full" icon="trending-down">
                    Registrar Egreso
                </x-button>
            </form>
        </x-card>
    </div>
</div>
@endsection
