@extends('layouts.app')
@section('title', 'Reporte de Caja #' . $cashRegister->id)

@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('cash-register.history') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Historial de Cajas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Reporte de Caja #{{ $cashRegister->id }}</span>
</div>
@endsection

@section('actions')
    <div class="flex items-center gap-3">
        <x-button variant="secondary" href="{{ route('cash-register.show', $cashRegister) }}" icon="arrow-left">
            Volver al Detalle
        </x-button>
        <x-button variant="primary" icon="printer" onclick="window.print()">
            Imprimir Reporte
        </x-button>
    </div>
@endsection

@section('content')
@php
    $methodLabels = [
        'cash' => 'Efectivo',
        'transfer' => 'Transferencia / Yape',
        'digital_wallet' => 'Billetera Digital',
        'card' => 'Tarjeta POS',
    ];
    $diff = (float) $cashRegister->difference;
    $sysName = \App\Models\Setting::getValue('business.name') ?: 'HostalApp';
@endphp

{{-- Contenedor imprimible --}}
<div id="printable-report" class="max-w-3xl mx-auto">

    {{-- Cabecera del Reporte --}}
    <x-card class="border-hostal-border mb-6">
        <div class="text-center mb-6">
            <h1 class="text-xl font-black text-hostal-text uppercase tracking-widest">{{ $sysName }}</h1>
            <p class="text-sm text-hostal-muted mt-1">Reporte Consolidado de Caja Diaria</p>
            <div class="mt-3 inline-flex items-center gap-2 bg-hostal-bg px-4 py-1.5 rounded-full border border-hostal-border">
                <i data-lucide="hash" class="w-3.5 h-3.5 text-hostal-muted"></i>
                <span class="text-sm font-bold text-hostal-text">Turno #{{ $cashRegister->id }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-4 text-sm">
            <div class="bg-hostal-bg p-3 rounded-lg border border-hostal-border">
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1">Apertura</p>
                <p class="font-semibold text-hostal-text">{{ $cashRegister->openedByUser?->name ?? '—' }}</p>
                <p class="text-hostal-muted">{{ $cashRegister->opened_at->format('d/m/Y H:i') }}</p>
            </div>
            <div class="bg-hostal-bg p-3 rounded-lg border border-hostal-border">
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1">Cierre</p>
                <p class="font-semibold text-hostal-text">{{ $cashRegister->closedByUser?->name ?? '—' }}</p>
                <p class="text-hostal-muted">{{ $cashRegister->closed_at?->format('d/m/Y H:i') ?? 'Aún abierta' }}</p>
            </div>
        </div>
    </x-card>

    {{-- Cuadre Financiero --}}
    <x-card title="Cuadre Financiero" class="mb-6">
        <div class="space-y-3">
            <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border">
                <span class="text-hostal-muted">Base de Apertura</span>
                <span class="font-bold text-hostal-text">S/ {{ number_format($cashRegister->opening_amount, 2) }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border">
                <span class="text-hostal-success flex items-center gap-2">
                    <i data-lucide="arrow-down-circle" class="w-4 h-4"></i> Total Ingresos
                </span>
                <span class="font-bold text-hostal-success">+ S/ {{ number_format($totalIncomes, 2) }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border">
                <span class="text-hostal-danger flex items-center gap-2">
                    <i data-lucide="arrow-up-circle" class="w-4 h-4"></i> Total Egresos
                </span>
                <span class="font-bold text-hostal-danger">- S/ {{ number_format($totalExpenses, 2) }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border">
                <span class="text-hostal-primary font-semibold">Monto Esperado en Caja</span>
                <span class="font-black text-hostal-primary text-lg">S/ {{ number_format($cashRegister->expected_amount, 2) }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border">
                <span class="text-hostal-text font-semibold">Monto Físico Declarado</span>
                <span class="font-black text-hostal-text text-lg">S/ {{ number_format($cashRegister->actual_amount, 2) }}</span>
            </div>
            <div class="flex justify-between items-center text-sm py-3 rounded-lg px-3 {{ $diff >= 0 ? 'bg-hostal-success/10' : 'bg-hostal-danger/10' }}">
                <span class="font-bold {{ $diff >= 0 ? 'text-hostal-success' : 'text-hostal-danger' }}">
                    {{ $diff >= 0 ? '✓ CUADRE / SOBRANTE' : '✗ FALTANTE / DESCUADRE' }}
                </span>
                <span class="font-black text-xl {{ $diff >= 0 ? 'text-hostal-success' : 'text-hostal-danger' }}">
                    {{ $diff > 0 ? '+' : '' }}S/ {{ number_format($diff, 2) }}
                </span>
            </div>
        </div>
    </x-card>

    {{-- Desglose por Método de Pago --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
        {{-- Ingresos por Método --}}
        <x-card title="Ingresos por Método">
            @if($incomesByMethod->count() > 0)
                <div class="space-y-3">
                    @foreach($incomesByMethod as $method => $total)
                    <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border last:border-0">
                        <span class="flex items-center gap-2 text-hostal-muted">
                            @switch($method)
                                @case('cash')
                                    <i data-lucide="banknote" class="w-4 h-4 text-hostal-success"></i>
                                    @break
                                @case('transfer')
                                    <i data-lucide="smartphone" class="w-4 h-4 text-hostal-info"></i>
                                    @break
                                @case('card')
                                    <i data-lucide="credit-card" class="w-4 h-4 text-hostal-primary"></i>
                                    @break
                                @default
                                    <i data-lucide="wallet" class="w-4 h-4 text-hostal-muted"></i>
                            @endswitch
                            {{ $methodLabels[$method] ?? ucfirst($method) }}
                        </span>
                        <span class="font-bold text-hostal-success">S/ {{ number_format($total, 2) }}</span>
                    </div>
                    @endforeach
                    <div class="flex justify-between items-center text-sm pt-2 mt-2 border-t-2 border-hostal-border">
                        <span class="font-bold text-hostal-text">TOTAL INGRESOS</span>
                        <span class="font-black text-hostal-success">S/ {{ number_format($totalIncomes, 2) }}</span>
                    </div>
                </div>
            @else
                <p class="text-sm text-hostal-muted italic text-center py-4">Sin ingresos registrados.</p>
            @endif
        </x-card>

        {{-- Egresos por Método --}}
        <x-card title="Egresos por Método">
            @if($expensesByMethod->count() > 0)
                <div class="space-y-3">
                    @foreach($expensesByMethod as $method => $total)
                    <div class="flex justify-between items-center text-sm py-2 border-b border-hostal-border last:border-0">
                        <span class="flex items-center gap-2 text-hostal-muted">
                            @switch($method)
                                @case('cash')
                                    <i data-lucide="banknote" class="w-4 h-4 text-hostal-danger"></i>
                                    @break
                                @case('transfer')
                                    <i data-lucide="smartphone" class="w-4 h-4 text-hostal-info"></i>
                                    @break
                                @default
                                    <i data-lucide="wallet" class="w-4 h-4 text-hostal-muted"></i>
                            @endswitch
                            {{ $methodLabels[$method] ?? ucfirst($method) }}
                        </span>
                        <span class="font-bold text-hostal-danger">S/ {{ number_format($total, 2) }}</span>
                    </div>
                    @endforeach
                    <div class="flex justify-between items-center text-sm pt-2 mt-2 border-t-2 border-hostal-border">
                        <span class="font-bold text-hostal-text">TOTAL EGRESOS</span>
                        <span class="font-black text-hostal-danger">S/ {{ number_format($totalExpenses, 2) }}</span>
                    </div>
                </div>
            @else
                <p class="text-sm text-hostal-muted italic text-center py-4">Sin egresos registrados.</p>
            @endif
        </x-card>
    </div>

    {{-- Observaciones --}}
    @if($cashRegister->closing_notes)
    <x-card title="Observaciones del Cajero" class="mb-6">
        <p class="text-sm text-hostal-text leading-relaxed">{{ $cashRegister->closing_notes }}</p>
    </x-card>
    @endif

    {{-- Pie del Reporte --}}
    <div class="text-center text-xs text-hostal-muted py-6 border-t border-hostal-border">
        <p>Reporte generado el {{ now()->format('d/m/Y H:i:s') }} — {{ $sysName }}</p>
        <p class="mt-1">Este documento es un consolidado interno para control administrativo.</p>
    </div>

</div>

{{-- Estilos de Impresión --}}
<style>
    @media print {
        body * { visibility: hidden; }
        #printable-report, #printable-report * { visibility: visible; }
        #printable-report { 
            position: absolute; left: 0; top: 0; width: 100%;
            padding: 20px;
        }
        /* Forzar colores en impresión */
        .text-hostal-success { color: #22c55e !important; }
        .text-hostal-danger { color: #ef4444 !important; }
        .text-hostal-primary { color: #3b82f6 !important; }
        .bg-hostal-success\/10 { background-color: rgba(34,197,94,0.1) !important; }
        .bg-hostal-danger\/10 { background-color: rgba(239,68,68,0.1) !important; }
    }
</style>
@endsection
