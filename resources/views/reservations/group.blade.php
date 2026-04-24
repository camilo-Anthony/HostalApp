@extends('layouts.app')
@section('title', 'Reserva Grupal — ' . ($titular?->client_name ?? $group->code))
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('reservations.index') }}" class="text-hostal-muted hover:text-white transition-colors">Reservas</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>{{ $titular?->client_name ?? $group->code }}</span>
</div>
@endsection

@section('actions')
    <div class="flex items-center gap-3">
        @if($activeCount > 0)
            <x-button variant="secondary" icon="calendar-days" @click="$dispatch('open-modal', 'modal-shift-dates')">
                Modificar Fechas
            </x-button>
        @endif
        @if($activeCount > 0 && !$activeReservations->contains(fn($r) => $r->totalPaid() > 0))
            <form action="{{ route('reservations.group-cancel', $group) }}" method="POST" x-data
                  @submit.prevent="$store.confirmModal.show({{ json_encode(str_replace(':count', $activeCount, __('alerts.reservation.group_cancel_message'))) }}, '{{ __('alerts.reservation.group_cancel_title') }}', () => $el.submit())">
                @csrf
                <x-button type="submit" variant="danger" icon="x-circle">
                    Cancelar Grupo
                </x-button>
            </form>
        @endif
    </div>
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
                        <i data-lucide="calendar-check" class="w-6 h-6 text-white"></i>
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
                <x-button variant="primary" icon="plus" class="!py-1.5 !px-3 text-xs" @click="$dispatch('open-modal', 'modal-add-room')">
                    Añadir Habitación
                </x-button>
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
                                <a href="{{ route('reservations.show', $res) }}" class="font-bold text-hostal-text hover:text-hostal-primary transition-colors">
                                    {{ $res->room_number_snapshot }}
                                </a>
                            </td>
                            <td class="px-5 py-4 text-hostal-muted {{ $res->check_in_date->isToday() ? '!text-hostal-success font-bold' : '' }}">
                                {{ $res->check_in_date->format('d/m/Y') }}
                                @if($res->check_in_date->isToday())
                                    <span class="text-2xs uppercase bg-hostal-success-soft text-hostal-success px-1 py-0.5 rounded ml-1">Hoy</span>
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
                                <a href="{{ route('reservations.show', $res) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-white hover:bg-hostal-primary transition-colors" title="Ver Detalle">
                                    <i data-lucide="eye" class="w-4 h-4"></i>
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
                <button type="button" @click="showPayments = !showPayments" class="w-full p-4 flex justify-between items-center text-sm font-semibold text-hostal-muted hover:text-white transition-colors">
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
        @if($activeCount > 0 && $groupBalance > 0)
            <x-card title="Abonar Pago al Grupo">
                <form action="{{ route('reservations.group-payment', $group) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" max="{{ $groupBalance }}" required
                                   value="{{ number_format($groupBalance, 2, '.', '') }}"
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

        {{-- Check-in Grupal --}}
        @if($activeCount > 0)
            <x-card class="{{ $canConvert ? 'border-hostal-success bg-hostal-success-soft' : 'border-hostal-border' }}">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2 mb-4">
                    <i data-lucide="log-in" class="w-5 h-5 {{ $canConvert ? 'text-hostal-success' : 'text-hostal-muted' }}"></i>
                    Check-in Grupal
                </h3>

                @if(count($blockedRooms) > 0)
                    <div class="bg-hostal-danger-soft border border-hostal-danger p-3 rounded-lg mb-4">
                        <p class="text-xs text-hostal-danger m-0">
                            <strong>🚫 Bloqueado:</strong> Habitación{{ count($blockedRooms) > 1 ? 'es' : '' }}
                            {{ implode(', ', $blockedRooms) }} en <strong>Mantenimiento</strong>.
                        </p>
                    </div>
                @endif

                @if($canConvert && count($blockedRooms) === 0)
                    <p class="text-hostal-muted text-xs mb-4">
                        Se registrará la entrada de {{ $activeCount }} habitación{{ $activeCount > 1 ? 'es' : '' }} y se creará un grupo de estadías.
                    </p>
                    <form action="{{ route('reservations.group-convert', $group) }}" method="POST" x-data
                          @submit.prevent="$store.confirmModal.show({{ json_encode(str_replace(':count', $activeCount, __('alerts.reservation.group_convert_message'))) }}, '{{ __('alerts.reservation.group_convert_title') }}', () => $el.submit())">
                        @csrf
                        <x-button type="submit" variant="success" class="w-full" icon="log-in">
                            REGISTRAR ENTRADA GRUPAL
                        </x-button>
                    </form>
                @elseif(!$canConvert)
                    <p class="text-hostal-muted text-xs">
                        Se habilitará cuando llegue la fecha de entrada de todas las habitaciones del grupo.
                    </p>
                @endif
            </x-card>
        @endif

        {{-- Estado del Grupo (si todo está convertido) --}}
        @if($convertedCount > 0 && $activeCount === 0)
            <x-card class="border-hostal-success/30">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-hostal-success/20 rounded-full flex items-center justify-center">
                        <i data-lucide="check-circle-2" class="w-5 h-5 text-hostal-success"></i>
                    </div>
                    <div>
                        <p class="font-bold text-hostal-success text-sm">Todas las reservas fueron convertidas</p>
                        <p class="text-xs text-hostal-muted mt-0.5">Los huéspedes ya tienen estadías activas.</p>
                    </div>
                </div>
            </x-card>
        @endif

    </div>
</div>

{{-- Modals --}}
@if($activeCount > 0)
    {{-- Modal: Modificar Fechas --}}
    <div x-data="{ open: false }" @open-modal.window="if ($event.detail === 'modal-shift-dates') open = true" x-show="open" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center">
        <div class="fixed inset-0 bg-hostal-bodybg/80 backdrop-blur-sm transition-opacity" @click="open = false" x-show="open" x-transition.opacity></div>
        <div class="relative bg-hostal-surface border border-hostal-border p-6 rounded-2xl shadow-2xl max-w-lg w-full mx-4"
             x-show="open" 
             x-transition:enter="transition ease-out duration-300" 
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
             x-transition:leave="transition ease-in duration-200" 
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            <h3 class="text-xl font-bold text-white mb-4">Modificar Fechas del Grupo</h3>
            <form action="{{ route('reservations.group-shift-dates', $group) }}" method="POST" class="space-y-4">
                @csrf
                <div class="bg-hostal-warning-soft border border-hostal-warning p-3 rounded-lg mb-4">
                    <p class="text-xs text-hostal-warning-text m-0 flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="w-4 h-4 mt-0.5 shrink-0"></i>
                        Las nuevas fechas se aplicarán exactamente igual a <strong>TODAS</strong> las habitaciones activas del grupo. El costo total se recalculará.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nueva Entrada</label>
                        <input type="date" name="check_in_date" required 
                               value="{{ $activeReservations->min('check_in_date')?->format('Y-m-d') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nueva Salida</label>
                        <input type="date" name="check_out_date" required 
                               value="{{ $activeReservations->max('check_out_date')?->format('Y-m-d') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                    </div>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <x-button type="button" variant="secondary" @click="open = false">Cancelar</x-button>
                    <x-button type="submit" variant="primary" icon="save">Guardar Cambios</x-button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Añadir Habitación --}}
    <div x-data="{ open: false }" @open-modal.window="if ($event.detail === 'modal-add-room') open = true" x-show="open" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center">
        <div class="fixed inset-0 bg-hostal-bodybg/80 backdrop-blur-sm transition-opacity" @click="open = false" x-show="open" x-transition.opacity></div>
        <div class="relative bg-hostal-surface border border-hostal-border p-6 rounded-2xl shadow-2xl max-w-lg w-full mx-4"
             x-show="open" 
             x-transition:enter="transition ease-out duration-300" 
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
             x-transition:leave="transition ease-in duration-200" 
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            <h3 class="text-xl font-bold text-white mb-4">Añadir Habitación al Grupo</h3>
            <form action="{{ route('reservations.group-add-room', $group) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Habitación</label>
                    <select name="room_id" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none focus:ring-2 focus:ring-hostal-primary/50 transition-all" x-data @change="$el.form.price_per_night.value = $el.options[$el.selectedIndex].dataset.price">
                        <option value="" selected disabled>— Seleccionar Habitación —</option>
                        @foreach($allRooms as $room)
                            <option value="{{ $room->id }}" data-price="{{ $room->price_per_night }}" {{ $room->status !== 'available' ? 'disabled' : '' }}>
                                Hab. {{ $room->number }} - {{ $room->type }} ({{ $room->status === 'available' ? 'S/ '.$room->price_per_night : 'No disp.' }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Fecha Entrada</label>
                        <input type="date" name="check_in_date" required 
                               value="{{ $activeReservations->min('check_in_date')?->format('Y-m-d') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Fecha Salida</label>
                        <input type="date" name="check_out_date" required 
                               value="{{ $activeReservations->max('check_out_date')?->format('Y-m-d') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Precio por Noche (S/)</label>
                    <input type="number" name="price_per_night" step="0.01" min="0" required
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text focus:ring-2 focus:ring-hostal-primary/50 transition-all">
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <x-button type="button" variant="secondary" @click="open = false">Cancelar</x-button>
                    <x-button type="submit" variant="primary" icon="plus">Añadir Habitación</x-button>
                </div>
            </form>
        </div>
    </div>
@endif

@endsection
