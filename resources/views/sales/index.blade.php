@extends('layouts.app')
@section('title', 'Ventas')
@section('header', 'Registro de Ventas')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('products.index') }}" variant="secondary" icon="package">
            Catálogo
        </x-button>
        <x-button href="{{ route('sales.create') }}" variant="primary" icon="shopping-cart">
            Nueva Venta
        </x-button>
    </div>
@endsection

@section('content')
{{-- Resumen --}}
<div class="grid grid-cols-2 gap-4 mb-6">
    <x-card class="border-hostal-success text-center flex flex-col items-center justify-center py-5 shadow-lg">
        <p class="text-xs font-semibold text-hostal-success uppercase tracking-wider mb-2">Ventas Hoy</p>
        <p class="text-2xl font-black text-hostal-success">S/ {{ number_format($totalToday, 2) }}</p>
    </x-card>
    <x-card class="border-hostal-border text-center flex flex-col items-center justify-center py-5">
        <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2">Total Registros</p>
        <p class="text-2xl font-black text-hostal-text">{{ $sales->total() }}</p>
    </x-card>
</div>

{{-- Tabla --}}
<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">#</th>
                    <th class="px-5 py-4 font-semibold">Fecha</th>
                    <th class="px-5 py-4 font-semibold text-center">Tipo</th>
                    <th class="px-5 py-4 font-semibold">Productos</th>
                    <th class="px-5 py-4 font-semibold text-right">Total</th>
                    <th class="px-5 py-4 font-semibold">Vinculado a</th>
                    <th class="px-5 py-4 font-semibold">Cajero</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($sales as $sale)
                <tr class="hover:bg-hostal-elevated transition-colors">
                    <td class="px-5 py-3 text-hostal-muted font-bold">#{{ $sale->id }}</td>
                    <td class="px-5 py-3 text-hostal-muted whitespace-nowrap">{{ $sale->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3 text-center">
                        @if($sale->type === 'direct')
                            <span class="text-2xs font-bold px-2 py-0.5 rounded bg-hostal-primary-soft text-hostal-primary uppercase">Directa</span>
                        @else
                            <span class="text-2xs font-bold px-2 py-0.5 rounded bg-hostal-info-soft text-hostal-info uppercase">Cargo Hab.</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-hostal-text max-w-[250px]">
                        @foreach($sale->items as $item)
                            <span class="text-sm">{{ $item->product_name_snapshot }} <span class="text-hostal-muted">×{{ $item->quantity }}</span></span>@if(!$loop->last)<span class="text-hostal-border mx-1">·</span>@endif
                        @endforeach
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-hostal-text whitespace-nowrap">S/ {{ number_format($sale->total, 2) }}</td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        @if($sale->stay)
                            <a href="{{ route('stays.show', $sale->stay) }}" class="text-hostal-primary hover:text-hostal-text transition-colors text-sm font-medium">
                                Hab. {{ $sale->stay->room_number_snapshot }}
                            </a>
                        @else
                            <span class="text-hostal-muted">—</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-hostal-muted text-xs">{{ $sale->creator?->name ?? '—' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-hostal-muted">
                        <div class="flex flex-col items-center justify-center">
                            <i data-lucide="shopping-cart" class="w-8 h-8 text-hostal-border mb-3"></i>
                            <p>Sin ventas registradas.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($sales->hasPages())
<div class="mt-4">{{ $sales->withQueryString()->links() }}</div>
@endif
@endsection
