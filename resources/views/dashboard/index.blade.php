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
        <x-button variant="accent" href="{{ route('reservations.create') }}" icon="calendar-plus" class="hidden md:flex">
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

    {{-- 1. Huéspedes Activos (simplificado) --}}
    <x-stat-card label="Huéspedes Activos" value="{{ $activeStaysCount }}">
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

    {{-- 3. Cobros Pendientes (simplificado: solo activos) --}}
    <x-stat-card label="Pendiente de Cobro" value="S/ {{ number_format($pendingBalance, 0) }}">
        @if($overdueStays->count() > 0)
            <span class="text-hostal-warning font-semibold">{{ $overdueStays->count() }} vencidas</span>
        @else
            <span class="text-hostal-success">Todo al día</span>
        @endif
    </x-stat-card>

    {{-- 4. Agenda del Día --}}
    <x-stat-card label="Agenda del Día" value="{{ $todayReservations + $todayExpectedCheckouts }}">
        <div class="flex justify-between w-full">
            <span class="text-hostal-success">↑{{ $todayReservations }} llegadas</span>
            <span class="text-hostal-danger">↓{{ $todayExpectedCheckouts }} salidas</span>
        </div>
    </x-stat-card>
</div>

<!-- Layout Principal (2 Columnas) -->
<div class="flex flex-col lg:flex-row gap-6">

    <!-- COLUMNA IZQUIERDA -->
    <div class="w-full lg:w-2/3 flex flex-col gap-6">
        
        <!-- Salidas Vencidas -->
        <x-card title="Salidas Vencidas ({{ $overdueStays->count() }})" noPadding class="{{ $overdueStays->count() > 0 ? 'border-hostal-danger' : '' }}">
            @if($overdueStays->count() > 0)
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
            @else
            <div class="p-6 text-center text-hostal-muted text-sm">
                No hay salidas vencidas.
            </div>
            @endif
        </x-card>

        <!-- Liquidaciones Pendientes (Post-Checkout) -->
        <x-card title="Liquidaciones Post-Salida ({{ $settlementsPending->count() }})" noPadding class="{{ $settlementsPending->count() > 0 ? 'border-hostal-warning border-2 shadow-lg shadow-hostal-warning/10' : '' }}">
            @if($settlementsPending->count() > 0)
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
                                <x-button variant="warning" class="!px-3 !py-1 !text-xs !bg-hostal-warning/20 !text-hostal-warning border border-hostal-warning/30 hover:!bg-hostal-warning hover:!text-hostal-on-warning" href="{{ route('stays.show', $s) }}">Liquidar</x-button>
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
            @else
            <div class="p-6 text-center text-hostal-muted text-sm">
                No hay liquidaciones pendientes.
            </div>
            @endif
        </x-card>

        <!-- Próximas Reservas -->
        <x-card title="Próximas Reservas" noPadding>
            @if($upcomingReservations->count() > 0)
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
            @else
            <div class="p-6 text-center text-hostal-muted text-sm">
                No hay reservas próximas.
            </div>
            @endif
        </x-card>

    </div>

    <!-- COLUMNA DERECHA -->
    <div class="w-full lg:w-1/3 flex flex-col gap-6">

        <!-- Atención Requerida (Centro de Control) -->
        <x-card title="Atención Requerida">
            @php
                $hasAlerts = $lowStockProducts->count() > 0 || $activeAlerts->count() > 0 || $cleaningRooms->count() > 0;
            @endphp
            
            @if($hasAlerts)
                <div class="space-y-3">
                    @if($cleaningRooms->count() > 0)
                        <div class="flex items-start gap-3 p-3 rounded-lg border border-hostal-border bg-hostal-surface hover:bg-hostal-elevated transition-colors">
                            <div class="pt-0.5 text-hostal-muted">
                                <i data-lucide="spray-can" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-medium text-hostal-text">Limpieza Pendiente</h4>
                                <p class="text-xs text-hostal-muted mt-0.5">{{ $cleaningRooms->count() }} hab. requieren confirmación de limpieza.</p>
                                <a href="{{ route('rooms.index') }}" class="text-xs font-medium text-hostal-text hover:text-hostal-primary transition-colors mt-1.5 inline-flex items-center gap-1">Gestionar <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
                            </div>
                        </div>
                    @endif

                    @if($lowStockProducts->count() > 0)
                        <div class="flex items-start gap-3 p-3 rounded-lg border border-hostal-border bg-hostal-surface hover:bg-hostal-elevated transition-colors">
                            <div class="pt-0.5 text-hostal-muted">
                                <i data-lucide="package" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-medium text-hostal-text">Stock Bajo</h4>
                                <p class="text-xs text-hostal-muted mt-0.5">{{ $lowStockProducts->count() }} productos están por agotarse (≤ 5 unds).</p>
                                <a href="{{ route('products.index') }}" class="text-xs font-medium text-hostal-text hover:text-hostal-primary transition-colors mt-1.5 inline-flex items-center gap-1">Ver Inventario <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
                            </div>
                        </div>
                    @endif

                    @if($activeAlerts->count() > 0)
                        <div class="flex items-start gap-3 p-3 rounded-lg border border-hostal-border bg-hostal-surface hover:bg-hostal-elevated transition-colors">
                            <div class="pt-0.5 text-hostal-muted">
                                <i data-lucide="bell" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <h4 class="text-sm font-medium text-hostal-text">Alertas del Sistema</h4>
                                <p class="text-xs text-hostal-muted mt-0.5">Tienes {{ $activeAlerts->count() }} alertas pendientes de revisión.</p>
                                <a href="{{ route('alerts.index') }}" class="text-xs font-medium text-hostal-text hover:text-hostal-primary transition-colors mt-1.5 inline-flex items-center gap-1">Revisar <i data-lucide="arrow-right" class="w-3 h-3"></i></a>
                            </div>
                        </div>
                    @endif
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <div class="w-10 h-10 rounded-full bg-hostal-elevated flex items-center justify-center text-hostal-muted mb-3">
                        <i data-lucide="check" class="w-5 h-5"></i>
                    </div>
                    <h4 class="text-sm font-medium text-hostal-text">Todo al día</h4>
                    <p class="text-xs text-hostal-muted mt-1">La operación fluye con normalidad.</p>
                </div>
            @endif
        </x-card>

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
        <x-card title="Ingresos de Hoy">
            @if($incomeByMethod->count() > 0)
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
            @else
            <div class="py-4 text-center text-hostal-muted text-sm">
                No hay ingresos registrados hoy.
            </div>
            @endif
        </x-card>

    </div>
</div>

@endsection