@extends('layouts.app')
@section('title', 'Dashboard')
@section('header', 'Dashboard General')

@section('actions')
    @if(!$activeCash)
        <x-button variant="primary" href="{{ route('cash-register.index') }}" icon="wallet">
            Abrir Caja
        </x-button>
    @else
        <x-button variant="primary" href="{{ route('stays.create') }}" icon="log-in">
            Nuevo Registro
        </x-button>
        <x-button variant="secondary" href="{{ route('reservations.create') }}" icon="calendar-plus" class="hidden md:flex">
            Nueva Reserva
        </x-button>
    @endif
@endsection

@section('content')
@php
    $typeMap = \App\Models\Setting::getRoomTypes();
@endphp

<!-- Metricas Principales -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">

    {{-- 1. Huéspedes Activos --}}
    <x-stat-card label="Huéspedes Activos" value="{{ $activeStaysCount }}"
        trend="{{ $occupancyRate }}%" trendType="{{ $occupancyRate >= 50 ? 'up' : 'down' }}">
        <span>{{ $roomStats['occupied'] }}/{{ $roomStats['total'] }} habitaciones</span>
    </x-stat-card>

    {{-- 2. Habitaciones Libres --}}
    <x-stat-card label="Habitaciones Libres" value="{{ $roomStats['available'] }}">
        @if($roomStats['available'] > 0)
            <div class="flex flex-wrap gap-x-2 w-full">
                @foreach($availableByType as $type => $count)
                    <span>{{ $typeMap[$type] ?? $type }} <strong class="text-hostal-text">{{ $count }}</strong></span>
                @endforeach
            </div>
        @else
            <span class="text-hostal-danger font-semibold">Sin disponibilidad</span>
        @endif
    </x-stat-card>

    {{-- 3. Cobros Pendientes --}}
    <x-stat-card label="Pendiente de Cobro" 
        value="S/ {{ number_format($pendingBalance + $totalSettlementsToCollect, 0) }}"
        trend="{{ $pendingBalance + $totalSettlementsToCollect > 0 ? 'Total' : '' }}" 
        trendType="{{ $pendingBalance + $totalSettlementsToCollect > 0 ? 'down' : 'up' }}">
        <div class="flex justify-between w-full">
            <span class="text-hostal-muted">Inc. {{ $settlementsPending->filter(fn($s) => $s->balance() > 0)->count() }} cerradas</span>
            @if($overdueStays->count() > 0)
                <span class="text-hostal-warning font-semibold">⚠ {{ $overdueStays->count() }} vencidas</span>
            @else
                <span class="text-hostal-success">Todo al día</span>
            @endif
        </div>
    </x-stat-card>

    {{-- 4. Llegadas Hoy --}}
    <x-stat-card label="Agenda del Día" value="{{ $todayReservations + $todayExpectedCheckouts }}">
        <div class="flex justify-between w-full">
            <span class="text-hostal-success">↑{{ $todayReservations }} llegadas</span>
            <span class="text-hostal-danger">↓{{ $todayExpectedCheckouts }} salidas</span>
        </div>
    </x-stat-card>
</div>

<!-- Gráficos y RevPAR -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Gráfico de Ocupación -->
    <div class="lg:col-span-2">
        <x-card title="Ocupación Últimos 7 Días" class="h-full">
            <div class="relative h-64 w-full">
                <canvas id="occupancyChart"></canvas>
            </div>
        </x-card>
    </div>

    <!-- RevPAR -->
    <div class="flex flex-col gap-4">
        <x-card title="RevPAR (Ingreso por Hab.)" class="h-full flex flex-col justify-center text-center">
            <div class="mb-4">
                <p class="text-xs text-hostal-muted uppercase tracking-widest font-bold mb-1">Hoy</p>
                <p class="text-3xl font-black text-hostal-primary">S/ {{ number_format($todayRevPAR, 2) }}</p>
            </div>
            <div class="pt-4 border-t border-hostal-border">
                <p class="text-xs text-hostal-muted uppercase tracking-widest font-bold mb-1">Este Mes (Prom.)</p>
                <p class="text-xl font-bold text-hostal-text">S/ {{ number_format($monthRevPAR, 2) }}</p>
            </div>
            <p class="text-[10px] text-hostal-muted mt-4 italic">El RevPAR mide el rendimiento financiero de cada habitación disponible en el hostal.</p>
        </x-card>
    </div>
</div>

<!-- Layout Principal (2 Columnas) -->
<div class="flex flex-col lg:flex-row gap-6">

    <!-- COLUMNA IZQUIERDA -->
    <div class="w-full lg:w-2/3 flex flex-col gap-6">
        
        <!-- Salidas Vencidas -->
        @if($overdueStays->count() > 0)
        <x-card title="Salidas Vencidas ({{ $overdueStays->count() }})" noPadding class="border-hostal-danger">
            <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                <table class="w-full text-left text-sm text-hostal-text">
                    <thead class="sticky top-0 z-10 bg-hostal-surface text-xs uppercase text-hostal-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Hab.</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Huésped</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Retraso</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($overdueStays as $stay)
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-5 py-4 font-bold text-hostal-text">{{ $stay->room_number_snapshot }}</td>
                            <td class="px-5 py-4">{{ $stay->guest_name }}</td>
                            <td class="px-5 py-4 text-hostal-danger font-semibold">{{ $stay->estimated_checkout_at->diffForHumans(now(), true) }}</td>
                            <td class="px-5 py-4 text-right">
                                <x-button variant="ghost" href="{{ route('stays.show', $stay) }}">Gestionar</x-button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
        @endif

        <!-- Liquidaciones Pendientes (Post-Checkout) -->
        @if($settlementsPending->count() > 0)
        <x-card title="Liquidaciones Post-Salida ({{ $settlementsPending->count() }})" noPadding class="border-hostal-warning border-2 shadow-lg shadow-hostal-warning/10">
            <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                <table class="w-full text-left text-sm text-hostal-text">
                    <thead class="sticky top-0 z-10 bg-hostal-surface text-xs uppercase text-hostal-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border uppercase">Hab.</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Huésped</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Estado Cuenta</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($settlementsPending as $s)
                        @php $b = $s->balance(); @endphp
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-5 py-4 font-bold text-hostal-text">{{ $s->room_number_snapshot }}</td>
                            <td class="px-5 py-4">{{ $s->guest_name }}</td>
                            <td class="px-5 py-4 font-semibold {{ $b < 0 ? 'text-hostal-info' : 'text-hostal-danger' }}">
                                {{ $b < 0 ? 'REEMBOLSO: S/' : 'DEUDA: S/' }} {{ number_format(abs($b), 2) }}
                            </td>
                            <td class="px-5 py-4 text-right">
                                <x-button variant="warning" class="!px-3 !py-1 !text-xs !bg-hostal-warning/20 !text-hostal-warning border border-hostal-warning/30 hover:!bg-hostal-warning hover:!text-white" href="{{ route('stays.show', $s) }}">Liquidar</x-button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-3 bg-hostal-bg border-t border-hostal-border">
                <p class="text-[10px] text-hostal-muted italic text-center">
                    Cuentas de estadías cerradas pero con saldos pendientes de regularizar en caja.
                </p>
            </div>
        </x-card>
        @endif

        <!-- Próximas Reservas -->
        @if($upcomingReservations->count() > 0)
        <x-card title="Próximas Reservas" noPadding>
            <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                <table class="w-full text-left text-sm text-hostal-text">
                    <thead class="sticky top-0 z-10 bg-hostal-surface text-xs uppercase text-hostal-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Hab.</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Cliente</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Llegada</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border">Estado</th>
                            <th class="px-5 py-3 font-semibold pb-2 border-b border-hostal-border"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($upcomingReservations as $res)
                        <tr class="hover:bg-hostal-elevated transition-colors">
                            <td class="px-5 py-3 font-bold">{{ $res->room_number_snapshot }}</td>
                            <td class="px-5 py-3">{{ $res->client_name }}</td>
                            <td class="px-5 py-3 text-hostal-muted">
                                @if($res->check_in_date->isToday())
                                    <span class="text-hostal-success font-semibold">Hoy</span>
                                @else
                                    {{ $res->check_in_date->format('d/m') }}
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @php
                                    $map = ['pending' => 'warning', 'confirmed' => 'primary', 'cancelled' => 'danger'];
                                    $var = $map[$res->status] ?? 'default';
                                @endphp
                                <x-badge variant="{{ $var }}">{{ $res->status }}</x-badge>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <x-button variant="ghost" href="{{ route('reservations.show', $res) }}">Ver</x-button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
        @endif

    </div>

    <!-- COLUMNA DERECHA -->
    <div class="w-full lg:w-1/3 flex flex-col gap-6">

        <!-- Caja Diaria Widget -->
        <x-card title="Turno de Caja">
            @if($activeCash)
                <div class="flex items-center gap-2 mb-4 text-sm font-semibold text-hostal-success">
                    <span class="w-2 h-2 rounded-full bg-hostal-success"></span>
                    Abierta desde las {{ $activeCash->opened_at->format('H:i') }}
                </div>
                
                <div class="space-y-3 mb-6">
                    <div class="flex justify-between text-sm text-hostal-muted">
                        <span>Apertura</span>
                        <span class="font-medium text-hostal-text">S/ {{ number_format($activeCash->opening_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm text-hostal-muted">
                        <span>Ingresos</span>
                        <span class="font-medium text-hostal-success">S/ {{ number_format($activeCash->totalIncome(), 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm text-hostal-muted">
                        <span>Egresos</span>
                        <span class="font-medium text-hostal-danger">S/ {{ number_format($activeCash->totalExpenses(), 2) }}</span>
                    </div>
                    <div class="pt-3 mt-3 border-t border-hostal-border flex justify-between items-center">
                        <span class="text-xs uppercase font-bold tracking-wider text-hostal-muted">Esperado en Caja</span>
                        <span class="text-xl font-black text-hostal-primary">S/ {{ number_format($activeCash->calculateExpected(), 2) }}</span>
                    </div>
                </div>
                <x-button variant="secondary" href="{{ route('cash-register.index') }}" class="w-full">Gestionar Caja</x-button>
            @else
                <div class="flex justify-center py-6">
                    <span class="text-hostal-muted text-sm">No hay una caja abierta para operar.</span>
                </div>
                <x-button variant="primary" href="{{ route('cash-register.index') }}" class="w-full">Abrir Caja Ahora</x-button>
            @endif
        </x-card>

        <!-- Ingresos por método -->
        @if($incomeByMethod->count() > 0)
        <x-card title="Ingresos de Hoy">
            @php
                $methodLabels = ['cash' => 'Efectivo', 'transfer' => 'Transf.', 'digital_wallet' => 'Billetera', 'card' => 'Tarjeta'];
                $maxIncome = $incomeByMethod->max() ?: 1;
            @endphp
            <div class="space-y-4">
                @foreach($incomeByMethod as $method => $total)
                <div>
                    <div class="flex justify-between text-sm mb-1.5">
                        <span class="text-hostal-muted">{{ $methodLabels[$method] ?? ucfirst($method) }}</span>
                        <span class="font-semibold">S/ {{ number_format($total, 2) }}</span>
                    </div>
                    <div class="w-full h-1.5 bg-hostal-bg rounded-full overflow-hidden">
                        <div class="h-full bg-hostal-primary rounded-full" style="width: {{ ($total / $maxIncome) * 100 }}%"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </x-card>
        @endif

    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('occupancyChart');
    if (ctx && window.Chart) {
        const data = @json($occupancyHistory);
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.map(d => d.date),
                datasets: [{
                    label: '% de Ocupación',
                    data: data.map(d => d.rate),
                    borderColor: '#3b82f6',
                    backgroundColor: 'rgba(59, 130, 246, 0.1)',
                    borderWidth: 2.5,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#3b82f6',
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleColor: '#fff',
                        bodyColor: '#94a3b8',
                        borderColor: '#334155',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function(context) {
                                return context.parsed.y + '% ocupación';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: 'rgba(51, 65, 85, 0.3)' },
                        ticks: {
                            color: '#64748b',
                            callback: function(value) { return value + '%'; }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b' }
                    }
                }
            }
        });
    }
});
</script>
@endpush