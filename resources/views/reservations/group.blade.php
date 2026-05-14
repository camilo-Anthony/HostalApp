@extends('layouts.app')
@section('title', 'Reserva Grupal — ' . ($titular?->client_name ?? $group->code))
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('reservations.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Reservas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>{{ $titular?->client_name ?? $group->code }}</span>
</div>
@endsection

@section('actions')
@endsection

@section('content')

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

    {{-- ====== COLUMNA CENTRAL ====== --}}
    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">

        {{-- Tarjeta de Grupo --}}
        <x-card noPadding class="border-hostal-primary shadow-lg">
            <div class="p-6 border-b border-hostal-border flex justify-between items-center bg-hostal-bg">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-hostal-info border border-hostal-info rounded-xl flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-6 h-6 text-hostal-on-info"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-hostal-text">{{ $titular?->client_name ?? 'Grupo' }}</h2>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-1">
                            <span class="text-xs text-hostal-muted flex items-center gap-1">
                                <i data-lucide="hash" class="w-3 h-3"></i> <span class="font-mono">{{ $group->code }}</span>
                            </span>
                            @if($titular)
                                <span class="text-xs text-hostal-muted flex items-center gap-1">
                                    <i data-lucide="phone" class="w-3 h-3"></i> {{ $titular->client_phone ?? 'Sin teléfono' }}
                                </span>
                                <span class="text-xs text-hostal-muted flex items-center gap-1">
                                    <i data-lucide="credit-card" class="w-3 h-3"></i> {{ $titular->client_dni ?? 'Sin DNI' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <x-stat-card label="Habitaciones" value="{{ $totalRooms }}">
                @if($cancelledCount > 0)
                    <span class="text-hostal-danger text-xs">{{ $cancelledCount }} cancelada{{ $cancelledCount > 1 ? 's' : '' }}</span>
                @endif
            </x-stat-card>
            <x-stat-card label="Noches Prom." value="{{ $avgNights }}"></x-stat-card>
            <x-stat-card label="Costo Total" value="S/ {{ number_format($groupTotal, 0) }}"></x-stat-card>
            <x-stat-card label="Balance" value="S/ {{ number_format($groupBalance, 0) }}"
                trend="{{ $groupBalance > 0 ? 'Pendiente' : 'Saldado' }}"
                trendType="{{ $groupBalance > 0 ? 'down' : 'up' }}">
            </x-stat-card>
        </div>

        {{-- Tabla de Habitaciones --}}
        <x-card noPadding>
            <div class="p-4 border-b border-hostal-border flex justify-between items-center bg-hostal-surface">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2">
                    <i data-lucide="bed-double" class="w-4 h-4 text-hostal-primary"></i> Habitaciones del Grupo
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-hostal-text">
                    <thead class="bg-hostal-bg text-xs uppercase text-hostal-muted border-b border-hostal-border">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Hab.</th>
                            <th class="px-5 py-3 font-semibold">Entrada</th>
                            <th class="px-5 py-3 font-semibold">Salida</th>
                            <th class="px-5 py-3 font-semibold text-center">Noches</th>
                            <th class="px-5 py-3 font-semibold text-right">Precio/N</th>
                            <th class="px-5 py-3 font-semibold text-right">Total</th>
                            <th class="px-5 py-3 font-semibold text-right">Pagado</th>
                            <th class="px-5 py-3 font-semibold text-center">Estado</th>
                            <th class="px-5 py-3 font-semibold text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($reservations as $res)
                        @php
                            $badgeMap = ['pending' => 'warning', 'confirmed' => 'primary', 'completed' => 'success', 'cancelled' => 'danger', 'converted' => 'secondary'];
                            $labelMap = ['pending' => 'Pendiente', 'confirmed' => 'Confirmada', 'completed' => 'Completada', 'cancelled' => 'Cancelada', 'converted' => 'Convertida'];
                        @endphp
                        <tr class="hover:bg-hostal-elevated transition-colors {{ $res->status === 'cancelled' ? 'opacity-50' : '' }}">
                            <td class="px-5 py-4">
                                <span class="font-bold text-hostal-text">
                                    {{ $res->room_number_snapshot }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-hostal-muted {{ $res->check_in_date->isToday() ? '!text-hostal-success font-bold' : '' }}">
                                {{ $res->check_in_date->format('d/m/Y') }}
                                @if($res->check_in_date->isToday())
                                    <span class="text-2xs uppercase bg-hostal-success/10 text-hostal-success px-1 py-0.5 rounded ml-1">Hoy</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-hostal-muted">{{ $res->check_out_date->format('d/m/Y') }}</td>
                            <td class="px-5 py-4 text-center">{{ $res->nights() }}</td>
                            <td class="px-5 py-4 text-right text-hostal-muted">S/ {{ number_format($res->price_per_night, 2) }}</td>
                            <td class="px-5 py-4 text-right font-medium">S/ {{ number_format($res->total, 2) }}</td>
                            <td class="px-5 py-4 text-right {{ $res->totalPaid() > 0 ? 'text-hostal-success font-medium' : 'text-hostal-muted' }}">
                                S/ {{ number_format($res->totalPaid(), 2) }}
                            </td>
                            <td class="px-5 py-4 text-center">
                                <x-badge variant="{{ $badgeMap[$res->status] ?? 'secondary' }}">{{ $labelMap[$res->status] ?? ucfirst($res->status) }}</x-badge>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('reservations.show', $res) }}" class="inline-flex items-center justify-center px-3 py-1.5 bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-on-primary hover:bg-hostal-primary rounded-md text-xs font-medium transition-colors">
                                    Ver Detalle
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-hostal-bg border-t-2 border-hostal-border">
                        <tr class="text-sm font-bold">
                            <td class="px-5 py-3" colspan="5">TOTAL GRUPO</td>
                            <td class="px-5 py-3 text-right">S/ {{ number_format($groupTotal, 2) }}</td>
                            <td class="px-5 py-3 text-right text-hostal-success">S/ {{ number_format($groupPaid, 2) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        {{-- Historial de Pagos --}}
        @if($groupPayments->count() > 0)
        <x-card noPadding>
            <div x-data="{ showPayments: false }">
                <button type="button" @click="showPayments = !showPayments" class="w-full p-4 flex justify-between items-center text-sm font-semibold text-hostal-muted hover:text-hostal-text transition-colors">
                    <span class="flex items-center gap-2"><i data-lucide="history" class="w-4 h-4"></i> Historial de Pagos ({{ $groupPayments->count() }})</span>
                    <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="{'rotate-180': showPayments}"></i>
                </button>
                <div x-show="showPayments" x-collapse>
                    <table class="w-full text-left text-sm border-t border-hostal-border">
                        <thead class="bg-hostal-bg text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-2 font-semibold">Fecha</th>
                                <th class="px-4 py-2 font-semibold text-right">Monto</th>
                                <th class="px-4 py-2 font-semibold">Método</th>
                                <th class="px-4 py-2 font-semibold">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border">
                            @foreach($groupPayments as $p)
                            <tr class="hover:bg-hostal-elevated transition-colors">
                                <td class="px-4 py-2 text-hostal-muted">{{ $p->created_at->format('d/m H:i') }}</td>
                                <td class="px-4 py-2 text-right font-bold {{ $p->type === 'income' ? 'text-hostal-success' : 'text-hostal-danger' }}">
                                    {{ $p->type === 'income' ? '+' : '-' }} S/ {{ number_format($p->amount, 2) }}
                                </td>
                                <td class="px-4 py-2 text-hostal-muted capitalize">{{ str_replace('_', ' ', $p->method) }}</td>
                                <td class="px-4 py-2 text-hostal-muted text-xs">{{ $p->creator?->name ?? 'Sistema' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </x-card>
        @endif

    </div>

    {{-- ====== COLUMNA DERECHA (Acciones) ====== --}}
    <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6">

        {{-- Resumen Financiero --}}
        <x-card noPadding class="border-hostal-primary">
            <div class="p-5 border-b border-hostal-border bg-hostal-surface">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2">
                    <i data-lucide="calculator" class="w-4 h-4 text-hostal-primary"></i> Resumen Financiero
                </h3>
            </div>
            <div class="p-5 space-y-3 text-sm">
                <div class="flex justify-between">
                    <span class="text-hostal-muted">Costo Total</span>
                    <span class="font-bold text-hostal-text">S/ {{ number_format($groupTotal, 2) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-hostal-success font-semibold">Adelantos Abonados</span>
                    <span class="font-bold text-hostal-success">- S/ {{ number_format($groupPaid, 2) }}</span>
                </div>
                <div class="flex justify-between items-center bg-hostal-bg p-4 rounded-xl border border-hostal-border mt-3">
                    <span class="text-sm font-bold uppercase tracking-wider {{ $groupBalance > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                        {{ $groupBalance > 0 ? 'Falta Pagar' : ($groupBalance < 0 ? 'Excedente' : 'Saldado') }}
                    </span>
                    <span class="text-xl font-black {{ $groupBalance > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                        S/ {{ number_format(abs($groupBalance), 2) }}
                    </span>
                </div>
            </div>
        </x-card>

        {{-- Pago Grupal --}}
        @if($totalExpectedAmount > 0 && $totalDebt > 0)
            <x-card title="Abonar Pago al Grupo">
                <form action="{{ route('reservations.group-payment', $group) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" max="{{ $totalDebt }}" required
                                   value="{{ number_format($totalDebt, 2, '.', '') }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-success/50 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                            <select name="method" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none focus:ring-2 focus:ring-hostal-success/50 transition-all">
                                <option value="" selected disabled>— Seleccionar —</option>
                                <option value="transfer">Yape / Transferencia</option>
                                <option value="cash">Efectivo</option>
                                <option value="card">Tarjeta POS</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Referencia (Opcional)</label>
                        <input type="text" name="notes" placeholder="N° OP o Celular Yape"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm">
                    </div>
                    <x-button type="submit" variant="success" class="w-full" icon="wallet">
                        ABONAR PAGO
                    </x-button>
                </form>
            </x-card>
        @endif
    </div>
</div>
@endsection
