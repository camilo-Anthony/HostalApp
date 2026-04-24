@extends('layouts.app')
@section('title', 'Grupo — ' . ($activeGroupStays->first()?->guest_name ?? $group->code))
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('stays.index') }}" class="text-hostal-muted hover:text-white transition-colors">Estadías</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>{{ $activeGroupStays->first()?->guest_name ?? $group->code }}</span>
</div>
@endsection

@section('actions')
    @if($activeCount > 0)
        <form action="{{ route('stays.group-checkout', $group) }}" method="POST" x-data
              @submit.prevent="$store.confirmModal.show({{ json_encode($groupCheckoutMsg) }}, '{{ __('alerts.checkout.group_title') }}', () => $el.submit())">
            @csrf
            <x-button type="submit" variant="danger" icon="log-out">
                Salida Grupal
            </x-button>
        </form>
    @endif
@endsection

@section('content')

{{-- Banner de Habitaciones Vencidas --}}
@if($overdueCount > 0)
    <div class="mb-6 p-4 rounded-xl bg-hostal-warning/15 border border-hostal-warning/40 flex items-center gap-3 animate-fade-in">
        <div class="w-10 h-10 bg-hostal-warning/20 rounded-full flex items-center justify-center flex-shrink-0">
            <i data-lucide="alarm-clock" class="w-5 h-5 text-hostal-warning"></i>
        </div>
        <div>
            <p class="text-sm font-bold text-hostal-warning">{{ $overdueCount }} habitación{{ $overdueCount > 1 ? 'es' : '' }} con salida vencida</p>
            <p class="text-xs text-hostal-muted mt-0.5">Realice el check-out o extienda la estadía para regularizar.</p>
        </div>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

    {{-- ====== COLUMNA CENTRAL ====== --}}
    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">

        {{-- Tarjeta de Grupo --}}
        <x-card noPadding class="border-hostal-primary shadow-lg">
            <div class="p-6 border-b border-hostal-border flex justify-between items-center bg-hostal-bg">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-hostal-primary border border-hostal-primary rounded-xl flex items-center justify-center">
                        <i data-lucide="users" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-white">{{ $activeGroupStays->first()?->guest_name ?? 'Grupo' }}</h2>
                        <p class="text-sm font-semibold text-hostal-muted mt-0.5">{{ $group->code }}</p>
                    </div>
                </div>

                {{-- Indicador de progreso --}}
                <div class="flex items-center gap-3">
                    @if($allFinished)
                        <x-badge variant="primary">Finalizado</x-badge>
                    @else
                        <div class="flex items-center gap-2">
                            <div class="flex gap-1">
                                @foreach($activeGroupStays as $gs)
                                    <span class="w-2.5 h-2.5 rounded-full {{ match($gs->status) { 'active' => 'bg-hostal-success', 'overdue' => 'bg-hostal-warning animate-pulse', 'finished' => 'bg-hostal-muted', default => 'bg-hostal-border' } }}"></span>
                                @endforeach
                            </div>
                            <span class="text-xs font-bold text-hostal-text">{{ $activeCount }}/{{ $totalRooms }}</span>
                            @if($activeForActions->contains(fn($s) => $s->status === 'overdue'))
                                <x-badge variant="warning">Vencida</x-badge>
                            @else
                                <x-badge variant="success">Activa</x-badge>
                            @endif
                        </div>
                    @endif
                </div>
            </div>

            @php $titular = $activeGroupStays->first(); @endphp
            @if($titular)
                <div class="p-6 grid grid-cols-2 md:grid-cols-4 gap-y-6 gap-x-4">
                    <div class="col-span-2">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Huésped Titular</p>
                        <p class="text-base font-semibold text-white">{{ $titular->guest_name }}</p>
                    </div>
                    <div class="col-span-2">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">DNI/RUC</p>
                        <p class="text-base text-hostal-text">{{ $titular->guest_dni }}</p>
                    </div>

                    <div class="col-span-2 md:col-span-1">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Habitaciones</p>
                        <p class="text-base font-semibold text-white">{{ $totalRooms }}</p>
                    </div>
                    <div class="col-span-2 md:col-span-1">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Teléfono</p>
                        <p class="text-base text-hostal-text">{{ $titular->guest_phone ?? '—' }}</p>
                    </div>
                    <div class="col-span-2 md:col-span-1 border-l pl-4 border-hostal-border">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Entrada</p>
                        <p class="text-sm text-hostal-text font-medium">{{ $titular->check_in_at->format('d M. H:i') }}</p>
                    </div>
                    <div class="col-span-2 md:col-span-1">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Progreso</p>
                        <p class="text-sm text-hostal-text font-medium">{{ $finishedCount }}/{{ $totalRooms }} finalizadas</p>
                    </div>
                </div>
            @endif
        </x-card>

        {{-- KPIs rápidos --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
            <div class="bg-hostal-surface border border-hostal-border rounded-lg p-3">
                <p class="text-xs text-hostal-muted font-semibold uppercase tracking-wider">Habitaciones</p>
                <p class="text-xl font-black text-white mt-1">{{ $totalRooms }}</p>
            </div>
            <div class="bg-hostal-surface border border-hostal-border rounded-lg p-3">
                <p class="text-xs text-hostal-muted font-semibold uppercase tracking-wider">Noches Prom.</p>
                <p class="text-xl font-black text-white mt-1">{{ $avgNights }}</p>
            </div>
            <div class="bg-hostal-surface border border-hostal-border rounded-lg p-3">
                <p class="text-xs text-hostal-muted font-semibold uppercase tracking-wider">Consumido</p>
                <p class="text-xl font-black text-white mt-1">S/ {{ number_format($groupTotalAmount, 2) }}</p>
            </div>
            <div class="bg-hostal-surface border {{ round($groupBalance, 2) > 0 ? 'border-hostal-danger/50' : 'border-hostal-success/50' }} rounded-lg p-3">
                <p class="text-xs font-semibold uppercase tracking-wider {{ round($groupBalance, 2) > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">Balance</p>
                <p class="text-xl font-black mt-1 {{ round($groupBalance, 2) > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">S/ {{ number_format(abs($groupBalance), 2) }}</p>
            </div>
        </div>

        {{-- Tabla de Habitaciones --}}
        <h3 class="text-sm font-bold text-hostal-muted uppercase tracking-wider mt-2 px-2">Habitaciones del Grupo</h3>
        <x-card noPadding>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Habitación</th>
                            <th class="px-5 py-3 font-semibold">Huésped</th>
                            <th class="px-5 py-3 font-semibold">Salida</th>
                            <th class="px-5 py-3 font-semibold text-center">Noches</th>
                            <th class="px-5 py-3 font-semibold text-right">Total</th>
                            <th class="px-5 py-3 font-semibold text-right">Pagado</th>
                            <th class="px-5 py-3 font-semibold text-right">Saldo</th>
                            <th class="px-5 py-3 font-semibold text-center">Estado</th>
                            <th class="px-5 py-3 font-semibold text-right"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-hostal-border">
                        @foreach($activeGroupStays as $gStay)
                            @php
                                $gTotal = $gStay->totalAmount() + $gStay->totalConsumptions();
                                $gPaid = $gStay->totalPaid();
                                $gBal = $gTotal - $gPaid;
                                $statusDot = match($gStay->status) {
                                    'active' => 'bg-hostal-success',
                                    'overdue' => 'bg-hostal-warning animate-pulse',
                                    'finished' => 'bg-hostal-muted',
                                    default => 'bg-hostal-border',
                                };
                                $statusLabel = match($gStay->status) {
                                    'active' => 'Activa',
                                    'overdue' => 'Vencida',
                                    'finished' => 'Finalizada',
                                    default => $gStay->status,
                                };
                            @endphp
                            <tr class="hover:bg-hostal-elevated transition-colors">
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="text-base font-bold text-hostal-text">{{ $gStay->room_number_snapshot }}</span>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-hostal-muted">{{ $gStay->guest_name }}</td>
                               
                                <td class="px-5 py-3 whitespace-nowrap">
                                    @if($gStay->status === 'finished')
                                        <span class="text-hostal-muted font-medium" title="Salida Real">
                                            {{ $gStay->actual_checkout_at?->format('d/m H:i') ?? $gStay->estimated_checkout_at->format('d/m H:i') }}
                                        </span>
                                    @else
                                        <span class="{{ $gStay->isActive() && $gStay->estimated_checkout_at->isPast() ? 'text-hostal-danger font-bold' : 'text-hostal-text' }}" title="Salida Estimada">
                                            {{ $gStay->estimated_checkout_at->format('d/m H:i') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-center text-hostal-text">{{ $gStay->totalNights() }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-right text-white font-semibold">S/ {{ number_format($gTotal, 2) }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-success font-medium">S/ {{ number_format($gPaid, 2) }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-right font-bold {{ round($gBal, 2) > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                                    S/ {{ number_format(abs($gBal), 2) }}
                                    @if(round($gBal, 2) == 0) ✓ @endif
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold">
                                        <span class="w-2 h-2 rounded-full {{ $statusDot }}"></span>
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap text-right">
                                    <a href="{{ route('stays.show', $gStay) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-white hover:bg-hostal-elevated transition-colors" title="Ver Estadía">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-hostal-border bg-hostal-bg">
                        <tr class="font-bold text-sm">
                            <td class="px-5 py-3 text-hostal-text uppercase tracking-wider text-xs" colspan="4">Total Grupo</td>
                            <td class="px-5 py-3 text-right text-white">S/ {{ number_format($groupTotalAmount, 2) }}</td>
                            <td class="px-5 py-3 text-right text-hostal-success">S/ {{ number_format($groupTotalPaid, 2) }}</td>
                            <td class="px-5 py-3 text-right {{ round($groupBalance, 2) > 0 ? 'text-hostal-danger' : 'text-hostal-success' }}">
                                S/ {{ number_format(abs($groupBalance), 2) }}
                            </td>
                            <td colspan="2"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-card>

        {{-- Historial de Pagos del Grupo --}}
        @if($groupPayments->count() > 0)
            <x-card noPadding>
                <div x-data="{ expanded: false }">
                    <button type="button" @click="expanded = !expanded" class="w-full flex justify-between items-center px-5 py-3 text-sm font-semibold text-hostal-muted hover:text-white transition-colors">
                        <span class="flex items-center gap-2"><i data-lucide="receipt" class="w-4 h-4"></i> Historial de Pagos ({{ $groupPayments->count() }})</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="{'rotate-180': expanded}"></i>
                    </button>
                    <div x-show="expanded" x-collapse>
                        <div class="overflow-x-auto border-t border-hostal-border">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                                    <tr>
                                        <th class="px-5 py-2 font-semibold">Fecha</th>
                                        <th class="px-5 py-2 font-semibold">Hab.</th>
                                        <th class="px-5 py-2 font-semibold">Método</th>
                                        <th class="px-5 py-2 font-semibold text-right">Monto</th>
                                        <th class="px-5 py-2 font-semibold">Tipo</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-hostal-border">
                                    @foreach($groupPayments as $mov)
                                        @php
                                            $methodLabels = ['cash' => 'Efectivo', 'transfer' => 'Yape/Transfer.', 'card' => 'Tarjeta'];
                                        @endphp
                                        <tr class="hover:bg-hostal-elevated transition-colors text-xs">
                                            <td class="px-5 py-2 whitespace-nowrap text-hostal-muted">{{ $mov->created_at?->format('d/m H:i') }}</td>
                                            <td class="px-5 py-2 whitespace-nowrap font-bold text-hostal-text">{{ $mov->_room }}</td>
                                            <td class="px-5 py-2 whitespace-nowrap text-hostal-muted">{{ $methodLabels[$mov->method] ?? ucfirst($mov->method) }}</td>
                                            <td class="px-5 py-2 whitespace-nowrap text-right font-semibold {{ $mov->type === 'income' ? 'text-hostal-success' : 'text-hostal-danger' }}">
                                                {{ $mov->type === 'income' ? '+' : '-' }} S/ {{ number_format($mov->amount, 2) }}
                                            </td>
                                            <td class="px-5 py-2 whitespace-nowrap">
                                                @if($mov->category === 'refund')
                                                    <span class="text-hostal-info text-2xs font-semibold">Devolución</span>
                                                @else
                                                    <span class="text-hostal-muted text-2xs font-semibold">Pago</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </x-card>
        @endif
    </div>

    {{-- ====== SIDEBAR ====== --}}
    <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6">

        {{-- Resumen Financiero --}}
        <x-card title="Resumen Grupal">
            <div class="space-y-3">
                @foreach($activeGroupStays as $gStay)
                    <div class="flex justify-between items-center">
                        <span class="text-hostal-muted text-sm">Hab. {{ $gStay->room_number_snapshot }} ({{ $gStay->totalNights() }} noches)</span>
                        <span class="font-semibold text-white">S/ {{ number_format($gStay->totalAmount() + $gStay->totalConsumptions(), 2) }}</span>
                    </div>
                @endforeach

                <div class="flex justify-between items-center border-t border-hostal-border pt-4">
                    <span class="font-bold text-hostal-text">TOTAL CONSUMIDO</span>
                    <span class="text-lg font-black text-white">S/ {{ number_format($groupTotalAmount, 2) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-hostal-success text-sm font-semibold">Pagos Adelantados</span>
                    <span class="font-bold text-hostal-success">- S/ {{ number_format($groupTotalPaid, 2) }}</span>
                </div>

                <div class="flex justify-between items-center bg-hostal-bg p-4 rounded-xl border border-hostal-border mt-3">
                    <span class="text-sm font-bold uppercase tracking-wider {{ $groupBalance > 0 ? 'text-hostal-danger' : ($groupBalance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                        {{ $groupBalance > 0 ? 'Monto Pendiente' : ($groupBalance < 0 ? 'Excedente' : 'Cuenta Saldada') }}
                    </span>
                    <span class="text-2xl font-black {{ $groupBalance > 0 ? 'text-hostal-danger' : ($groupBalance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                        S/ {{ number_format(abs($groupBalance), 2) }}
                    </span>
                </div>
            </div>
        </x-card>

        {{-- Pago Grupal Independiente --}}
        @if($activeCount > 0 && round($groupBalance, 2) != 0)
            <x-card title="{{ $groupBalance > 0 ? 'Abonar Pago al Grupo' : 'Devolver Excedente' }}">
                <form action="{{ route('stays.group-payment', $group) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" required value="{{ number_format(abs($groupBalance), 2, '.', '') }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text {{ $groupBalance < 0 ? 'focus:ring-blue-500/50 focus:border-blue-500' : 'focus:ring-hostal-success/50 focus:border-hostal-success' }} focus:ring-2 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                            <select name="method" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none focus:ring-2 transition-all {{ $groupBalance < 0 ? 'focus:ring-blue-500/50' : 'focus:ring-hostal-success/50' }}">
                                <option value="" selected disabled>— Seleccionar —</option>
                                <option value="cash">Efectivo</option>
                                <option value="transfer">Yape / Transferencia</option>
                                <option value="card">Tarjeta POS</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Referencia (Opcional)</label>
                        <input type="text" name="notes" placeholder="N° OP o Celular Yape"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm">
                    </div>
                    <x-button type="submit" variant="{{ $groupBalance < 0 ? 'primary' : 'success' }}" class="w-full" icon="{{ $groupBalance < 0 ? 'undo-2' : 'wallet' }}">
                        {{ $groupBalance < 0 ? 'REGISTRAR DEVOLUCIÓN' : 'ABONAR PAGO' }}
                    </x-button>
                </form>
            </x-card>
        @endif

        {{-- Extender Grupo --}}
        @if($activeCount > 0)
            <x-card>
                <div x-data="{ expanded: false }">
                    <button type="button" @click="expanded = !expanded" class="w-full flex justify-between items-center text-sm font-semibold text-hostal-muted hover:text-white transition-colors py-1">
                        <span class="flex items-center gap-2"><i data-lucide="calendar-clock" class="w-4 h-4"></i> Extender Grupo ({{ $activeCount }} hab.)</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="{'rotate-180': expanded}"></i>
                    </button>

                    <div x-show="expanded" x-collapse class="pt-4" x-data="{
                        currentValue: '',
                        baseDate: '{{ $currentGroupCheckout?->format('Y-m-d\TH:i') }}',
                        addedNights: 0,
                        groupPrice: {{ $activeGroupStays->sum('price_per_night') }},
                        addDays(dir) {
                            let d = this.currentValue ? new Date(this.currentValue) : new Date(this.baseDate);
                            d.setDate(d.getDate() + dir);
                            let y = d.getFullYear();
                            let m = String(d.getMonth() + 1).padStart(2, '0');
                            let day = String(d.getDate()).padStart(2, '0');
                            let h = String(d.getHours()).padStart(2, '0');
                            let min = String(d.getMinutes()).padStart(2, '0');
                            this.currentValue = `${y}-${m}-${day}T${h}:${min}`;
                            this.$refs.checkoutInput.dispatchEvent(new Event('change'));
                        }
                    }">
                        @php 
                            $currentTotalNights = $titular ? $titular->totalNights() : 0;
                        @endphp
                        <form action="{{ route('stays.group-extend', $group) }}" method="POST" class="space-y-4 bg-hostal-surface p-4 rounded-xl border border-hostal-border" x-ref="extendGroupForm"
                              @submit.prevent="$store.confirmModal.show({{ json_encode($groupExtendMsg) }}, '{{ __('alerts.checkout.group_extend_title') }}', () => $el.submit())">
                            @csrf
                            <div>
                                <div class="flex justify-between items-end mb-1.5">
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider">Nueva Fecha Salida</label>
                                    <div class="flex gap-1.5">
                                        <button type="button" @click="addDays(1)" class="px-2 py-0.5 bg-hostal-bg border border-hostal-border text-hostal-muted rounded-md hover:text-hostal-text hover:bg-hostal-elevated transition-colors text-xs font-medium flex items-center gap-1"><i data-lucide="plus" class="w-3 h-3"></i> 1 Día</button>
                                    </div>
                                </div>
                                <input type="datetime-local" x-ref="checkoutInput" name="new_checkout_at" required x-model="currentValue"
                                    @change="
                                        if(currentValue) {
                                            fetch(`/api/stays/calculate-nights?check_in={{ $titular?->check_in_at->format('Y-m-d\TH:i:s') }}&check_out=${currentValue}`)
                                                .then(r => r.json())
                                                .then(d => addedNights = d.nights ? d.nights - {{ $currentTotalNights }} : 0)
                                                .catch(() => addedNights = 0);
                                        }
                                    "
                                    min="{{ $currentGroupCheckout?->format('Y-m-d\TH:i') }}" 
                                    class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                                <div class="mt-2 text-xs text-hostal-info font-medium" x-show="addedNights > 0" x-cloak>
                                    <i data-lucide="info" class="w-3 h-3 inline"></i> Se agregarán <span x-text="addedNights"></span> noches extra (Add. S/ <span x-text="(addedNights * groupPrice).toFixed(2)"></span>)
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Pago Ext. (S/)</label>
                                    <input type="number" name="payment_amount" step="0.01" min="0" placeholder="0.00" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Motivo</label>
                                    <input type="text" name="reason" placeholder="Opcional" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                                </div>
                            </div>
                            <x-button type="submit" variant="secondary" class="w-full mt-2" icon="check">
                                Confirmar Extensión Grupal
                            </x-button>
                        </form>
                    </div>
                </div>
            </x-card>
        @endif

        {{-- Facturación Grupal --}}
        <x-card title="Comprobante Grupal">
            <div class="space-y-4">
                @if($activeGroupReceipt)
                    <div class="bg-hostal-bg p-4 rounded-xl border border-hostal-primary relative overflow-hidden">
                        <div class="flex flex-col">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-hostal-primary/20 rounded-full flex items-center justify-center text-hostal-primary">
                                        <i data-lucide="file-check-2" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <p class="text-white font-bold">{{ $activeGroupReceipt->formatNumber() }}</p>
                                        <p class="text-xs text-hostal-muted">Total: S/ {{ number_format($activeGroupReceipt->total_amount, 2) }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center mt-2 pt-3 border-t border-hostal-border">
                                @if($activeGroupReceipt->sunat_estado === 'rechazado')
                                    <span class="text-xs text-hostal-danger font-semibold flex items-center gap-1"><i data-lucide="x-circle" class="w-3 h-3"></i> Rechazado</span>
                                @elseif($activeGroupReceipt->sunat_estado === 'aceptado')
                                    <span class="text-xs text-hostal-success font-semibold flex items-center gap-1">
                                        <i data-lucide="check-circle-2" class="w-3 h-3"></i> 
                                        {{ $activeGroupReceipt->type === 'nota' ? 'Válido (Interno)' : 'Aceptado (SUNAT)' }}
                                    </span>
                                @else
                                    <span class="text-xs text-hostal-warning font-semibold flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> Procesando</span>
                                @endif
                                
                                <div class="flex items-center gap-2">
                                    <x-button variant="ghost" class="!px-2 !py-1" title="Ver PDF A4" href="{{ route('receipts.show', $activeGroupReceipt) }}" target="_blank">
                                        <i data-lucide="file-text" class="w-4 h-4"></i>
                                    </x-button>
                                    <x-button variant="ghost" class="!px-2 !py-1 text-hostal-info" title="Imprimir Ticket (80mm)" href="{{ route('receipts.show', ['receipt' => $activeGroupReceipt, 'format' => 'ticket']) }}" target="_blank">
                                        <i data-lucide="printer" class="w-4 h-4"></i>
                                    </x-button>
                                    @if(auth()->user()->role === 'admin')
                                        @php
                                            $annulMsg = $activeGroupReceipt->type === 'nota' ? __('alerts.receipt.annul_note_message') : __('alerts.receipt.annul_message');
                                        @endphp
                                        <form action="{{ route('receipts.annul', $activeGroupReceipt) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show({{ json_encode($annulMsg) }}, '{{ __('alerts.receipt.annul_title') }}', () => $el.submit())">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="text-hostal-muted hover:text-hostal-danger transition-colors p-1" title="Anular Baja">
                                                <i data-lucide="ban" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <p class="text-sm text-hostal-muted">Genere un comprobante electrónico (Boleta/Factura) que incluya todas las habitaciones del grupo.</p>

                    @if(!$allFinished)
                        <div class="p-3 bg-hostal-bg border border-hostal-border rounded-lg flex items-start gap-2.5">
                            <i data-lucide="info" class="w-4 h-4 text-hostal-warning mt-0.5"></i>
                            <p class="text-xs text-hostal-muted leading-relaxed">
                                Debe finalizar el <strong>Check-out de todas las habitaciones</strong> ({{ $finishedCount }}/{{ $totalRooms }}) para emitir el comprobante grupal.
                            </p>
                        </div>
                        <div class="pointer-events-none opacity-50">
                            <x-button type="button" variant="primary" class="w-full" icon="file-text">Generar Comprobante</x-button>
                        </div>
                    @elseif($hasIndividualReceipts)
                        <div class="p-3 bg-hostal-bg border border-hostal-border rounded-lg flex items-start gap-2.5">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-hostal-danger mt-0.5"></i>
                            <p class="text-xs text-hostal-muted leading-relaxed">
                                No se puede emitir. Ya existe un comprobante <strong>individual</strong> en una de las habitaciones de este grupo. Anúlelo primero.
                            </p>
                        </div>
                        <div class="pointer-events-none opacity-50">
                            <x-button type="button" variant="primary" class="w-full" icon="file-text">Generar Comprobante</x-button>
                        </div>
                    @elseif(round($groupBalance, 2) > 0)
                        <div class="p-3 bg-hostal-bg border border-hostal-border rounded-lg flex items-start gap-2.5">
                            <i data-lucide="alert-triangle" class="w-4 h-4 text-hostal-danger mt-0.5"></i>
                            <p class="text-xs text-hostal-muted leading-relaxed">
                                El huésped aún tiene deuda pendiente (S/ {{ number_format($groupBalance, 2) }}).
                            </p>
                        </div>
                        <div class="pointer-events-none opacity-50">
                            <x-button type="button" variant="primary" class="w-full" icon="file-text">Generar Comprobante</x-button>
                        </div>
                    @else
                        <x-button href="{{ route('receipts.create', ['stay_group_id' => $group->id]) }}" variant="primary" class="w-full" icon="file-text">Generar Comprobante Grupal</x-button>
                    @endif
                @endif
            </div>
        </x-card>

    </div>
</div>
@endsection

@if(session('print_receipt_id'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const receiptId = "{{ session('print_receipt_id') }}";
            window.open(`/receipts/${receiptId}?format=ticket`, '_blank');
        });
    </script>
@endif
