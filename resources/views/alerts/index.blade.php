@extends('layouts.app')
@section('title', 'Alertas')
@section('header', 'Centro de Alertas del Sistema')

@section('content')
<div class="flex flex-col gap-6">

    {{-- Financial Settlements Pending --}}
    @if(isset($settlementsPending) && $settlementsPending->count() > 0)
    <x-card noPadding class="border-hostal-warning border-2 shadow-lg shadow-hostal-warning/10">
        <div class="p-4 border-b border-hostal-warning bg-hostal-warning-soft">
            <h2 class="text-sm font-bold text-hostal-warning uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="calculator" class="w-4 h-4"></i> Saldos por Liquidar Post-Checkout ({{ $settlementsPending->count() }})
            </h2>
        </div>
        <div class="divide-y divide-hostal-border overflow-y-auto max-h-[40vh]">
            @foreach($settlementsPending as $s)
            <div class="p-4 flex items-start justify-between gap-4 hover:bg-hostal-elevated transition-colors">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <x-badge variant="{{ $s->balance() < 0 ? 'info' : 'danger' }}">
                            {{ $s->balance() < 0 ? 'REEMBOLSO' : 'COBRO PENDIENTE' }}
                        </x-badge>
                        <span class="text-hostal-muted text-xs">Módulo Caja</span>
                        <span class="text-hostal-warning text-xs font-semibold">Cerrado {{ $s->actual_checkout_at?->diffForHumans() }}</span>
                    </div>
                    <p class="font-medium text-hostal-text text-sm">Habitación {{ $s->room_number_snapshot }} — Huésped: {{ $s->guest_name }}</p>
                    <p class="text-hostal-muted text-xs mt-0.5">
                        {{ $s->balance() < 0 
                            ? 'Falta devolver S/ ' . number_format(abs($s->balance()), 2) . ' al cliente (posible falta de sensillo en turno anterior).' 
                            : 'El cliente se retiró debiendo S/ ' . number_format($s->balance(), 2) . '.' }}
                    </p>
                </div>
                <x-button href="{{ route('stays.show', $s) }}" variant="secondary" class="shrink-0 !text-xs !px-3 !py-1.5" icon="dollar-sign">
                    Saldar
                </x-button>
            </div>
            @endforeach
        </div>
        <div class="p-3 bg-hostal-bg border-t border-hostal-border">
            <p class="text-2xs text-hostal-muted italic text-center">
                Estos montos distorsionan tu "Monto Esperado" de caja. liquídalos para cuadrar el turno.
            </p>
        </div>
    </x-card>
    @endif

    {{-- Overdue Stays --}}
    @if(isset($overdueStays) && $overdueStays->count() > 0)
    <x-card noPadding class="border-hostal-danger shadow-lg shadow-hostal-danger/10">
        <div class="p-4 border-b border-hostal-border bg-hostal-danger-soft">
            <h2 class="text-sm font-bold text-hostal-danger uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="alert-triangle" class="w-4 h-4"></i> Salidas Vencidas Bloqueantes ({{ $overdueStays->count() }})
            </h2>
        </div>
        <div class="divide-y divide-hostal-border overflow-y-auto max-h-[40vh]">
            @foreach($overdueStays as $stay)
            <div class="p-4 flex items-start justify-between gap-4 hover:bg-hostal-elevated transition-colors">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <x-badge variant="danger">CRÍTICO</x-badge>
                        <span class="text-hostal-muted text-xs">Módulo Estadías</span>
                        <span class="text-hostal-danger text-xs font-semibold">Venció {{ \Carbon\Carbon::parse($stay->estimated_checkout_at)->diffForHumans() }}</span>
                    </div>
                    <p class="font-medium text-hostal-text text-sm">Habitación {{ $stay->room_number_snapshot }} — Huésped: {{ $stay->guest_name }}</p>
                    <p class="text-hostal-muted text-xs mt-0.5">Superó su fecha/hora estimada de salida. Realice Salida o registre una Extensión.</p>
                </div>
                <x-button href="{{ route('stays.show', $stay) }}" variant="danger" class="shrink-0 !text-xs !px-3 !py-1.5" icon="arrow-right">
                    Resolver
                </x-button>
            </div>
            @endforeach
        </div>
    </x-card>
    @endif

    {{-- Overdue Cleaning --}}
    @if(isset($overdueCleaning) && $overdueCleaning->count() > 0)
    <x-card noPadding class="border-hostal-warning shadow-lg shadow-hostal-warning/10">
        <div class="p-4 border-b border-hostal-border bg-hostal-warning-soft">
            <h2 class="text-sm font-bold text-hostal-warning uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="paintbrush" class="w-4 h-4"></i> Limpieza Atrasada ({{ $overdueCleaning->count() }})
            </h2>
        </div>
        <div class="divide-y divide-hostal-border overflow-y-auto max-h-[40vh]">
            @foreach($overdueCleaning as $room)
            <div class="p-4 flex items-start justify-between gap-4 hover:bg-hostal-elevated transition-colors">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <x-badge variant="warning">WARNING</x-badge>
                        <span class="text-hostal-muted text-xs">Módulo Habitaciones</span>
                        <span class="text-hostal-warning text-xs font-semibold">Hace {{ \Carbon\Carbon::parse($room->updated_at)->diffForHumans() }}</span>
                    </div>
                    <p class="font-medium text-hostal-text text-sm">Habitación {{ $room->number }} ({{ $room->type }})</p>
                    <p class="text-hostal-muted text-xs mt-0.5">Tiempo excesivo en estado de {{ $room->status === 'cleaning' ? 'Limpieza' : 'Mantenimiento' }}. Verifique operatividad.</p>
                </div>
                <x-button href="{{ route('rooms.index') }}" variant="secondary" class="shrink-0 !text-xs !px-3 !py-1.5" icon="arrow-right">
                    Revisar Panel
                </x-button>
            </div>
            @endforeach
        </div>
    </x-card>
    @endif

    {{-- Ghost Reservations --}}
    @if(isset($ghostReservations) && $ghostReservations->count() > 0)
    <x-card noPadding class="border-hostal-danger shadow-lg shadow-hostal-danger/10">
        <div class="p-4 border-b border-hostal-border bg-hostal-danger-soft">
            <h2 class="text-sm font-bold text-hostal-danger uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="ghost" class="w-4 h-4"></i> Reservas "No-Show" Fantasmas ({{ $ghostReservations->count() }})
            </h2>
        </div>
        <div class="divide-y divide-hostal-border overflow-y-auto max-h-[40vh]">
            @foreach($ghostReservations as $reservation)
            <div class="p-4 flex items-start justify-between gap-4 hover:bg-hostal-elevated transition-colors">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <x-badge variant="danger">CRÍTICO</x-badge>
                        <span class="text-hostal-muted text-xs">Módulo Reservas</span>
                        <span class="text-hostal-danger text-xs font-semibold">Entrada era: {{ \Carbon\Carbon::parse($reservation->check_in_date)->format('d/m/Y') }}</span>
                    </div>
                    <p class="font-medium text-hostal-text text-sm">Habitación {{ $reservation->room->number ?? '—' }} — A nombre de: {{ $reservation->client_name }}</p>
                    <p class="text-hostal-muted text-xs mt-0.5">El huésped nunca se presentó. Cancele para liberar habitación en el calendario.</p>
                </div>
                <form action="{{ route('reservations.cancel', $reservation) }}" method="POST">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="danger" class="shrink-0 !text-xs !px-3 !py-1.5" icon="x">
                        Cancelar Reserva
                    </x-button>
                </form>
            </div>
            @endforeach
        </div>
    </x-card>
    @endif

    {{-- Active Alerts --}}
    <x-card noPadding>
        <div class="p-4 border-b border-hostal-border bg-hostal-surface">
            <h2 class="text-sm font-bold text-hostal-text uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="bell" class="w-4 h-4 text-hostal-primary"></i> Alertas de Eventos ({{ $activeAlerts->count() }})
            </h2>
        </div>
        @if($activeAlerts->count() > 0)
        <div class="divide-y divide-hostal-border overflow-y-auto max-h-[45vh]">
            @foreach($activeAlerts as $alert)
            <div class="p-4 flex items-start justify-between gap-4 hover:bg-hostal-elevated transition-colors">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        @if($alert->severity === 'critical')
                            <x-badge variant="danger">{{ strtoupper($alert->severity) }}</x-badge>
                        @elseif($alert->severity === 'warning')
                            <x-badge variant="warning">{{ strtoupper($alert->severity) }}</x-badge>
                        @else
                            <x-badge variant="primary">{{ strtoupper($alert->severity) }}</x-badge>
                        @endif
                        <span class="text-hostal-muted text-xs">{{ $alert->module }}</span>
                        <span class="text-hostal-muted text-xs">{{ $alert->created_at->diffForHumans() }}</span>
                    </div>
                    <p class="font-medium text-hostal-text text-sm">{{ $alert->title }}</p>
                    <p class="text-hostal-muted text-xs mt-0.5">{{ $alert->message }}</p>
                </div>
                <div class="flex gap-1 shrink-0">
                    <form action="{{ route('alerts.attend', $alert) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-primary-soft text-hostal-primary hover:bg-hostal-elevated transition-colors" title="Atendida">
                            <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                    </form>
                    <form action="{{ route('alerts.dismiss', $alert) }}" method="POST">
                        @csrf @method('PATCH')
                        <button type="submit" class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-surface text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors border border-hostal-border" title="Descartar">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="py-16 text-center">
            <i data-lucide="check-circle" class="w-12 h-12 text-hostal-success mx-auto mb-4 opacity-50"></i>
            <p class="text-hostal-muted text-sm font-medium italic">Sin alertas activas. Todo en orden.</p>
        </div>
        @endif
    </x-card>

    {{-- Attended Alerts --}}
    @if($attendedAlerts->count() > 0)
    <x-card noPadding>
        <div class="p-4 border-b border-hostal-border bg-hostal-bg">
            <h2 class="text-sm font-bold text-hostal-muted uppercase tracking-wider flex items-center gap-2">
                <i data-lucide="check-circle" class="w-4 h-4"></i> Alertas Atendidas (recientes)
            </h2>
        </div>
        <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Fecha</th>
                        <th class="px-5 py-3 font-semibold text-center">Severidad</th>
                        <th class="px-5 py-3 font-semibold">Alerta</th>
                        <th class="px-5 py-3 font-semibold">Atendida por</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-hostal-border">
                    @foreach($attendedAlerts as $alert)
                    <tr class="opacity-40 hover:opacity-100 hover:bg-hostal-elevated transition-all">
                        <td class="px-5 py-3 text-hostal-muted whitespace-nowrap">{{ $alert->attended_at?->format('d/m H:i') }}</td>
                        <td class="px-5 py-3 text-center">
                            <span class="text-2xs uppercase font-bold px-1.5 py-0.5 rounded bg-hostal-surface text-hostal-text border border-hostal-border">{{ strtoupper($alert->severity) }}</span>
                        </td>
                        <td class="px-5 py-3 text-hostal-text">{{ $alert->title }}</td>
                        <td class="px-5 py-3 text-hostal-muted text-xs">{{ $alert->attendedByUser?->name ?? '—' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-card>
    @endif
</div>
@endsection
