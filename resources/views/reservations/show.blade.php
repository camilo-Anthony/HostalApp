@extends('layouts.app')
@section('title', 'Reserva — Hab. ' . $reservation->room_number_snapshot)
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('reservations.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Reservas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Reserva Hab. {{ $reservation->room_number_snapshot }}</span>
</div>
@endsection

@section('actions')
    @if(in_array($reservation->status, ['pending', 'confirmed']))
        <button type="button" onclick="document.getElementById('edit-reservation-modal').classList.remove('hidden')" class="px-4 py-2 bg-hostal-primary-soft text-hostal-primary hover:saturate-150 rounded-lg flex items-center gap-2 transition-colors border border-hostal-primary text-sm font-bold">
            <i data-lucide="edit-3" class="w-4 h-4"></i> Editar Fechas
        </button>

        <form action="{{ route('reservations.cancel', $reservation) }}" method="POST"
              x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.reservation.cancel_message') }}', '{{ __('alerts.reservation.cancel_title') }}', () => $el.submit())">
            @csrf @method('DELETE')
            <x-button type="submit" variant="danger" icon="x-circle">
                Cancelar Reserva
            </x-button>
        </form>
    @endif
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start relative">
    
    {{-- Modal Editable --}}
    <div id="edit-reservation-modal" class="hidden fixed inset-0 z-50 bg-hostal-bg/95 flex items-center justify-center p-4 shadow-2xl">
        <div class="bg-hostal-surface border border-hostal-border sm:w-full sm:max-w-md rounded-2xl shadow-2xl overflow-hidden">
            <div class="p-5 border-b border-hostal-border flex justify-between items-center bg-hostal-surface">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2">
                    <i data-lucide="calendar" class="w-4 h-4 text-hostal-primary"></i> Modificar Reserva
                </h3>
                <button type="button" onclick="document.getElementById('edit-reservation-modal').classList.add('hidden')" class="text-hostal-muted hover:text-hostal-text">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <form action="{{ route('reservations.update', $reservation) }}" method="POST" class="p-6 space-y-4">
                @csrf @method('PUT')
                <input type="hidden" name="room_id" value="{{ $reservation->room_id }}">
                
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nueva Fecha Entrada</label>
                    <input type="date" name="check_in_date" required value="{{ $reservation->check_in_date->format('Y-m-d') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50">
                </div>
                
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nueva Fecha Salida</label>
                    <input type="date" name="check_out_date" required value="{{ $reservation->check_out_date->format('Y-m-d') }}"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:ring-2 focus:ring-hostal-primary transition-all">
                </div>

                <div class="bg-hostal-info-soft border border-hostal-info p-3 rounded-lg flex items-start gap-2">
                    <i data-lucide="info" class="w-4 h-4 text-hostal-info shrink-0 mt-0.5"></i>
                    <p class="text-xs text-hostal-text m-0">
                        El sistema recalculará el costo total. Si el nuevo total es menor a lo que ya adelantó el huésped, el sistema bloqueará la edición hasta que se resuelva por caja. Se mantendrá la misma habitación.
                    </p>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="document.getElementById('edit-reservation-modal').classList.add('hidden')" class="px-4 py-2 text-sm text-hostal-text hover:text-hostal-text transition-colors">Cancelar</button>
                    <x-button type="submit" variant="primary">Guardar Cambios</x-button>
                </div>
            </form>
        </div>
    </div>
    
    {{-- Columna Central (Detalles Principales) --}}
    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">
        
        @if($reservation->reservation_group_id)
            <x-card noPadding class="border-hostal-primary/30 bg-hostal-primary/5 shadow-md">
                <div class="p-4 border-b border-hostal-primary/20 flex justify-between items-center bg-hostal-bg/50">
                    <h3 class="font-bold text-sm text-hostal-primary uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="users" class="w-4 h-4 text-hostal-primary"></i> Reserva Grupal: {{ $reservation->group->code }}
                    </h3>
                    <div class="flex items-center gap-2">
                        <span class="text-2xs font-semibold text-hostal-muted uppercase bg-hostal-bg px-2 py-1 rounded border border-hostal-border">
                            {{ $reservation->group->reservations->where('status', '!=', 'cancelled')->count() }} Habitaciones
                        </span>
                        <a href="{{ route('reservations.group-show', $reservation->group) }}" class="text-2xs font-bold text-hostal-primary bg-hostal-primary-soft px-2 py-1 rounded border border-hostal-primary/30 hover:bg-hostal-primary hover:text-white transition-colors">
                            Ver Grupo →
                        </a>
                    </div>
                </div>
                <div class="p-4">
                    <p class="text-xs text-hostal-muted mb-3 flex items-center gap-2">
                        <i data-lucide="info" class="w-3.5 h-3.5 text-hostal-primary"></i>
                        Esta habitación está bloqueada como parte de una reserva múltiple. Otras habitaciones vinculadas:
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($reservation->group->reservations->sortBy('room_number_snapshot') as $gRes)
                            @if($gRes->id !== $reservation->id)
                                <a href="{{ route('reservations.show', $gRes) }}" 
                                   class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-hostal-bg border border-hostal-border text-sm hover:border-hostal-primary hover:text-hostal-text transition-all group shadow-sm">
                                    <span class="font-bold text-hostal-text group-hover:text-hostal-text">{{ $gRes->room_number_snapshot }}</span>
                                    <span class="text-xs text-hostal-muted group-hover:text-hostal-text/80 truncate max-w-[120px]">{{ $gRes->client_name }}</span>
                                    <i data-lucide="arrow-right" class="w-3.5 h-3.5 opacity-0 group-hover:opacity-100 transition-opacity"></i>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            </x-card>
        @endif

        {{-- Card Info Reserva --}}
        <x-card noPadding class="border-hostal-primary/20   ">
            <div class="p-6 border-b border-hostal-border flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-hostal-info-soft border border-hostal-info rounded-xl flex items-center justify-center">
                        <i data-lucide="calendar-check" class="w-6 h-6 text-hostal-info"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-hostal-text">Habitación {{ $reservation->room_number_snapshot }}</h2>
                        <p class="text-sm font-semibold text-hostal-muted mt-0.5">Detalles de la Reserva</p>
                    </div>
                </div>
                
                @php
                    $badgeMap = [
                        'pending' => 'warning',
                        'confirmed' => 'primary',
                        'completed' => 'success',
                        'cancelled' => 'danger'
                    ];
                    $labelMap = [
                        'pending' => 'Pendiente',
                        'confirmed' => 'Confirmada',
                        'completed' => 'Completada',
                        'cancelled' => 'Cancelada'
                    ];
                @endphp
                <x-badge variant="{{ $badgeMap[$reservation->status] ?? 'secondary' }}">{{ $labelMap[$reservation->status] ?? ucfirst($reservation->status) }}</x-badge>
            </div>

            <div class="p-6 grid grid-cols-2 lg:grid-cols-4 gap-y-6 gap-x-4">
                <div class="col-span-2">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Cliente / Titular</p>
                    <p class="text-base font-semibold text-hostal-text">{{ $reservation->client_name }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">DNI / Doc.</p>
                    <p class="text-base text-hostal-text">{{ $reservation->client_dni }}</p>
                </div>
                
                <div class="col-span-2 lg:col-span-1 border-l pl-4 border-hostal-border">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Entrada</p>
                    <p class="text-sm text-hostal-success font-bold">{{ $reservation->check_in_date->format('d/m/Y') }}</p>
                </div>
                <div class="col-span-2 lg:col-span-1">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Salida</p>
                    <p class="text-sm text-hostal-text font-medium">{{ $reservation->check_out_date->format('d/m/Y') }}</p>
                </div>
                <div class="col-span-2 lg:col-span-1 border-l pl-4 border-hostal-border">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Noches</p>
                    <p class="text-sm font-medium text-hostal-text">{{ $reservation->nights() }}</p>
                </div>
                
                @if($reservation->client_phone)
                <div class="col-span-2 lg:col-span-1">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Teléfono</p>
                    <p class="text-sm text-hostal-text">{{ $reservation->client_phone }}</p>
                </div>
                @endif
            </div>
        </x-card>

        {{-- Pagos --}}
        <h3 class="text-sm font-bold text-hostal-muted uppercase tracking-wider mt-2 px-2">Adelantos y Pagos</h3>
        <x-card noPadding>
            @if($reservation->cashMovements->count() > 0)
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Fecha</th>
                                <th class="px-4 py-3 font-semibold">Monto</th>
                                <th class="px-4 py-3 font-semibold">Método</th>
                                <th class="px-4 py-3 font-semibold">Referencia</th>
                                <th class="px-4 py-3 font-semibold">Registrado Por</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border text-sm">
                            @foreach($reservation->cashMovements as $payment)
                                <tr class="hover:bg-hostal-elevated transition-colors">
                                    <td class="px-4 py-3 text-hostal-muted">{{ $payment->created_at->format('d/m H:i') }}</td>
                                    <td class="px-4 py-3 font-bold text-hostal-success">S/ {{ number_format($payment->amount, 2) }}</td>
                                    <td class="px-4 py-3 capitalize text-hostal-text">{{ str_replace('_', ' ', $payment->method) }}</td>
                                    <td class="px-4 py-3 text-hostal-muted">{{ $payment->reference ?? '—' }}</td>
                                    <td class="px-4 py-3 text-hostal-muted text-xs">{{ $payment->creator?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-hostal-muted text-sm text-center py-8">Sin pagos ni adelantos registrados.</p>
            @endif
        </x-card>

    </div>

    {{-- Columna Derecha (Acciones y Finanzas) --}}
    <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6">
        
        {{-- Convert to Stay (Entrada) --}}
        @if(in_array($reservation->status, ['pending', 'confirmed']) && now()->startOfDay()->gte($reservation->check_in_date))
        <x-card class="border-hostal-success relative overflow-hidden bg-hostal-success-soft">
            <div class="absolute inset-x-0 top-0 h-1 bg-hostal-success"></div>
            <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2 mb-4">
                <i data-lucide="log-in" class="w-5 h-5 text-hostal-success"></i> Confirmar Llegada
            </h3>
            
            @if($reservation->room && $reservation->room->status === 'cleaning')
            <div class="bg-hostal-warning-soft border border-hostal-warning p-3 rounded-lg mb-4">
                <p class="text-xs text-hostal-warning m-0">
                    <strong>Atención:</strong> Habitación {{ $reservation->room->number }} en <strong>Limpieza</strong>. Si continuas, pasará a Ocupada.
                </p>
            </div>
            @endif

            @if($reservation->room && $reservation->room->status === 'maintenance')
            <div class="bg-hostal-danger-soft border border-hostal-danger p-3 rounded-lg mb-4">
                <p class="text-xs text-hostal-danger m-0">
                    <strong>🚫 Bloqueado:</strong> Habitación {{ $reservation->room->number }} en <strong>Mantenimiento</strong>.
                </p>
            </div>
            @endif

            <p class="text-hostal-muted text-xs mb-4">
                @if($reservation->check_in_date->isSameDay(now()))
                    Hoy es la fecha programada. Ingresa al huésped formalmente.
                @else
                    Reserva retasada (pasada por {{ now()->diffInDays($reservation->check_in_date) }} días).
                @endif
            </p>
            <form action="{{ route('reservations.convert', $reservation) }}" method="POST">
                @csrf
                <x-button type="submit" variant="success" class="w-full" :disabled="$reservation->room && $reservation->room->status === 'maintenance'">
                    REGISTRAR ENTRADA
                </x-button>
            </form>
        </x-card>
        @elseif(in_array($reservation->status, ['pending', 'confirmed']))
        <x-card class="border-hostal-border">
            <h3 class="font-bold text-hostal-muted uppercase tracking-wider text-sm flex items-center gap-2 mb-2">
                <i data-lucide="clock" class="w-4 h-4 text-hostal-muted"></i> Esperando Llegada
            </h3>
            <p class="text-hostal-muted text-xs">
                Se habilitará cuando llegue el día ({{ $reservation->check_in_date->diffForHumans() }}).
            </p>
        </x-card>
        @endif

        {{-- Resumen Financiero --}}
        <x-card noPadding class="border-hostal-primary">
            <div class="p-5 border-b border-hostal-border bg-hostal-surface">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2">
                    <i data-lucide="calculator" class="w-4 h-4 text-hostal-primary"></i> Estado de Pagos
                </h3>
            </div>
            
            <div class="p-5 space-y-4 text-base">
                <div class="flex justify-between items-center">
                    <span class="text-hostal-muted text-sm">Total ({{ $reservation->nights() }} noches)</span>
                    <span class="font-bold text-hostal-text">S/ {{ number_format($reservation->total, 2) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-hostal-success text-sm font-semibold">Adelantos Abonados</span>
                    <span class="font-bold text-hostal-success">- S/ {{ number_format($reservation->totalPaid(), 2) }}</span>
                </div>
                
                @php $balance = $reservation->total - $reservation->totalPaid(); @endphp
                <div class="flex justify-between items-center bg-hostal-bg p-4 rounded-xl border border-hostal-border mt-3">
                    <span class="text-sm font-bold uppercase tracking-wider {{ $balance > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                        {{ $balance > 0 ? 'Falta Pagar' : 'Saldado' }}
                    </span>
                    <span class="text-xl font-black {{ $balance > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                        S/ {{ number_format(abs($balance), 2) }}
                    </span>
                </div>
            </div>
        </x-card>

        {{-- Add Payment --}}
        @if(in_array($reservation->status, ['pending', 'confirmed']) && $balance > 0)
        <x-card title="Añadir Adelanto (Garantía)">
            <form action="{{ route('reservations.payment', $reservation) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                        <input type="number" name="amount" step="0.01" min="0.01" max="{{ $balance }}" required
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                        <select name="method" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none">
                            <option value="" selected disabled>— Seleccionar —</option>
                            <option value="transfer">Yape / Transferencia</option>
                            <option value="cash">Efectivo</option>
                            <option value="card">Tarjeta POS</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Referencia</label>
                    <input type="text" name="reference" placeholder="N° OP"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm">
                </div>
                <x-button type="submit" variant="secondary" class="w-full border border-hostal-border" icon="wallet">
                    Registrar Adelanto
                </x-button>
            </form>
        </x-card>
        @endif
    </div>
</div>
@endsection
