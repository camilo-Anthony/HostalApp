@extends('layouts.app')
@section('title', 'Caja #' . $cashRegister->id . ' — Detalle')

@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('cash-register.history') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Historial de Cajas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Corte de Caja #{{ $cashRegister->id }}</span>
</div>
@endsection

@section('actions')
    <div class="flex items-center gap-3">
        <x-badge variant="{{ $cashRegister->status === 'closed' ? 'secondary' : 'success' }}">
            {{ $cashRegister->status === 'closed' ? 'CERRADA' : 'ACTIVA' }}
        </x-badge>
        @if($cashRegister->status === 'closed')
            <x-button variant="primary" href="{{ route('cash-register.report', $cashRegister) }}" icon="file-bar-chart">
                Reporte
            </x-button>
        @endif
        <x-button variant="secondary" href="{{ route('cash-register.history') }}" icon="arrow-left">
            Volver al Historial
        </x-button>
    </div>
@endsection

@section('content')
<div class="flex flex-col gap-6">

    {{-- Info Header --}}
    <x-card noPadding class="border-hostal-border bg-hostal-bg">
        <div class="p-6 grid grid-cols-2 lg:grid-cols-4 gap-6">
            <div>
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1">Apertura</p>
                <p class="text-sm font-semibold text-hostal-text">{{ $cashRegister->openedByUser?->name ?? '—' }}</p>
                <p class="text-sm text-hostal-muted">{{ $cashRegister->opened_at->format('d/m/Y H:i') }}</p>
            </div>
            <div>
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1">Cierre</p>
                <p class="text-sm font-semibold text-hostal-text">{{ $cashRegister->closedByUser?->name ?? '—' }}</p>
                <p class="text-sm text-hostal-muted">{{ $cashRegister->closed_at?->format('d/m/Y H:i') ?? '—' }}</p>
            </div>
            <div class="lg:col-span-2 border-t lg:border-t-0 lg:border-l border-hostal-border pt-4 lg:pt-0 lg:pl-6">
                <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1">Observaciones Críticas de Cierre</p>
                <p class="text-sm text-hostal-text {{ !$cashRegister->closing_notes ? 'italic text-hostal-muted' : '' }}">
                    {{ $cashRegister->closing_notes ?: 'Cierre sin observaciones del cajero.' }}
                </p>
            </div>
        </div>
    </x-card>

    {{-- Resumen Financiero --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <x-card class="border-hostal-border text-center flex flex-col items-center justify-center py-5">
            <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2">Base Fija</p>
            <p class="text-xl font-bold text-hostal-text">S/ {{ number_format($cashRegister->opening_amount, 2) }}</p>
        </x-card>
        
        <x-card class="border-hostal-primary text-center flex flex-col items-center justify-center py-5 bg-hostal-primary-soft shadow-lg">
            <p class="text-xs font-semibold text-hostal-primary uppercase tracking-wider mb-2">Monto Sistémico</p>
            <p class="text-xl font-bold text-hostal-text">S/ {{ number_format($cashRegister->expected_amount, 2) }}</p>
        </x-card>
        
        <x-card class="border-hostal-border text-center flex flex-col items-center justify-center py-5">
            <p class="text-xs font-semibold text-hostal-text uppercase tracking-wider mb-2">Físico Registrado</p>
            <p class="text-xl font-bold text-hostal-text">S/ {{ number_format($cashRegister->actual_amount, 2) }}</p>
        </x-card>
        
        @php $diff = (float)$cashRegister->difference; @endphp
        <x-card class="{{ $diff >= 0 ? 'border-hostal-success' : 'border-hostal-danger' }} text-center flex flex-col items-center justify-center py-5">
            <p class="text-xs font-semibold {{ $diff >= 0 ? 'text-hostal-success' : 'text-hostal-danger' }} uppercase tracking-wider mb-2">Descuadre / Diferencia</p>
            <p class="text-2xl font-black {{ $diff >= 0 ? 'text-hostal-success' : 'text-hostal-danger' }}">
                {{ $diff > 0 ? '+' : '' }}S/ {{ number_format($diff, 2) }}
            </p>
        </x-card>
    </div>

    {{-- Movimientos Detallados --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        {{-- Ingresos --}}
        <x-card noPadding class="border-hostal-border">
            <div class="p-4 border-b border-hostal-border flex justify-between items-center bg-hostal-bg">
                <h2 class="text-sm font-bold text-hostal-text uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="arrow-down-circle" class="w-4 h-4 text-hostal-success"></i> Ingresos
                    <span class="text-hostal-muted font-normal">({{ $cashRegister->incomes->count() }})</span>
                </h2>
                <span class="font-black text-hostal-success text-sm">+ S/ {{ number_format($cashRegister->totalIncome(), 2) }}</span>
            </div>
            
            @if($cashRegister->incomes->count() > 0)
            <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Hora</th>
                            <th class="px-4 py-3 font-semibold">Origen</th>
                            <th class="px-4 py-3 font-semibold text-right">Monto</th>
                            <th class="px-4 py-3 font-semibold">User</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($cashRegister->incomes->sortBy('created_at') as $payment)
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-4 py-3 text-hostal-muted">{{ $payment->created_at->format('H:i') }}</td>
                            <td class="px-4 py-3 text-hostal-text truncate max-w-[200px]">
                                @if($payment->payable_type === 'App\\Models\\Stay')
                                    <span class="text-2xs bg-hostal-info-soft text-hostal-info px-1 py-0.5 rounded font-bold mr-1">EST</span>
                                    {{ $payment->payable?->guest_name ?? 'N/A' }}
                                @elseif($payment->payable_type === 'App\\Models\\Reservation')
                                    <span class="text-2xs bg-hostal-primary-soft text-hostal-primary px-1 py-0.5 rounded font-bold mr-1">RES</span>
                                    {{ $payment->payable?->client_name ?? 'N/A' }}
                                @else
                                    <span class="text-2xs bg-hostal-success-soft text-hostal-success px-1 py-0.5 rounded font-bold mr-1">VTA</span>
                                    Venta #{{ $payment->payable_id }}
                                @endif
                                <div class="text-2xs text-hostal-muted mt-0.5 capitalize">{{ str_replace('_', ' ', $payment->method) }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-hostal-success">+ S/ {{ number_format($payment->amount, 2) }}</td>
                            <td class="px-4 py-3 text-hostal-muted text-xs">{{ $payment->creator?->name ?? 'Sistema' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="py-12 text-center bg-hostal-surface rounded-b-xl border-t border-hostal-border">
                <p class="text-hostal-muted text-sm italic">Sin ingresos monetarios.</p>
            </div>
            @endif
        </x-card>

        {{-- Egresos --}}
        <x-card noPadding class="border-hostal-border">
            <div class="p-4 border-b border-hostal-border flex justify-between items-center bg-hostal-bg">
                <h2 class="text-sm font-bold text-hostal-text uppercase tracking-wider flex items-center gap-2">
                    <i data-lucide="arrow-up-circle" class="w-4 h-4 text-hostal-danger"></i> Egresos
                    <span class="text-hostal-muted font-normal">({{ $cashRegister->expenses->count() }})</span>
                </h2>
                <span class="font-black text-hostal-danger text-sm">- S/ {{ number_format($cashRegister->totalExpenses(), 2) }}</span>
            </div>
            
            @if($cashRegister->expenses->count() > 0)
            <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Hora</th>
                            <th class="px-4 py-3 font-semibold">Detalle Salida</th>
                            <th class="px-4 py-3 font-semibold text-right">Monto</th>
                            <th class="px-4 py-3 font-semibold">User</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($cashRegister->expenses->sortBy('created_at') as $expense)
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-4 py-3 text-hostal-muted">{{ $expense->created_at->format('H:i') }}</td>
                            <td class="px-4 py-3 text-hostal-text break-words max-w-[200px]">
                                <span class="text-2xs bg-hostal-surface text-hostal-text px-1 py-0.5 rounded font-bold mr-1 uppercase border border-hostal-border">{{ $expense->category }}</span>
                                {{ $expense->description }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-hostal-danger">- S/ {{ number_format($expense->amount, 2) }}</td>
                            <td class="px-4 py-3 text-hostal-muted text-xs">{{ $expense->creator?->name ?? 'Sistema' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
             <div class="py-12 text-center bg-hostal-surface rounded-b-xl border-t border-hostal-border">
                <p class="text-hostal-muted text-sm italic">Sin registro de retiros.</p>
            </div>
            @endif
        </x-card>
    </div>
</div>
@endsection
