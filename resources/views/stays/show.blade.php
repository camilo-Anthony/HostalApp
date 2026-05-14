@extends('layouts.app')
@section('title', 'Estadía — Hab. ' . $stay->room_number_snapshot)
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('stays.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Estadías</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Hab. {{ $stay->room_number_snapshot }}</span>
</div>
@endsection

@section('actions')
    @if($stay->isActive())
        @php 
            $nightsReserved = $stay->totalNights();
            $nightsActual = \App\Models\Stay::calculateOperativeNights($stay->check_in_at, now());
            $isEarly = ($nightsActual < $nightsReserved) && ($stay->status !== 'overdue');
            
            $realExpected = ($nightsActual * (float) $stay->price_per_night) + $stay->totalConsumptions();
            $realBalance = $realExpected - $stay->totalPaid();
            $balRounded = round($realBalance, 2);

            $msgKey = $balRounded > 0 ? 'debt' : ($balRounded < 0 ? 'refund' : 'success');
            $msg = __('alerts.checkout.' . $msgKey, [
                'amount' => number_format(abs($realBalance), 2),
                'expected' => number_format($realExpected, 2),
                'paid' => number_format($stay->totalPaid(), 2),
                'room' => $stay->room_number_snapshot
            ]);

            if ($isEarly) {
                $notice = __('alerts.checkout.early_notice', [
                    'actual' => $nightsActual, 
                    'reserved' => $nightsReserved
                ]);
                $msg = $notice . ' ' . $msg;
            }
        @endphp
        <form action="{{ route('stays.checkout', $stay) }}" method="POST" x-data
              @submit.prevent="$store.confirmModal.show('{{ str_replace(["'", "\n", "\r"], ["\'", "\\n", ""], $msg) }}', '{{ __('alerts.checkout.title') }}', () => $el.submit())">
            @csrf
            <x-button type="submit" variant="{{ $balRounded != 0 ? 'warning' : 'danger' }}" icon="log-out">
                Liquidar & Salida
            </x-button>
        </form>
    @endif
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    {{-- Columna Central (Detalles Principales) --}}
    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">
        
        @if($stay->stay_group_id)
            <a href="{{ route('stays.group-show', $stay->group) }}"
               class="flex items-center justify-between p-4 rounded-xl border border-hostal-primary/30 bg-hostal-primary/5 hover:bg-hostal-primary/10 transition-colors shadow-sm group">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-hostal-primary/20 rounded-lg flex items-center justify-center">
                        <i data-lucide="users" class="w-4 h-4 text-hostal-primary"></i>
                    </div>
                    <div>
                        <p class="text-sm font-bold text-hostal-primary">Grupo: {{ $stay->group->code }}</p>
                        <p class="text-xs text-hostal-muted">{{ $stay->group->stays->where('status', '!=', 'cancelled')->count() }} habitaciones vinculadas</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-xs font-semibold text-hostal-muted group-hover:text-hostal-text transition-colors">Ver Panel Grupal</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 text-hostal-muted group-hover:text-hostal-text transition-colors"></i>
                </div>
            </a>
        @endif

        {{-- Stay Card --}}
        <x-card noPadding>
            <div class="p-6 border-b border-hostal-border flex justify-between items-center bg-hostal-bg">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 bg-hostal-primary border border-hostal-primary rounded-xl flex items-center justify-center">
                        <i data-lucide="bed-double" class="w-6 h-6 text-hostal-on-primary"></i>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-hostal-text">Habitación {{ $stay->room_number_snapshot }}</h2>
                        <p class="text-sm font-semibold text-hostal-muted mt-0.5">{{ $stay->room->type ?? 'Habitación' }}</p>
                    </div>
                </div>
                
                @php
                    $badgeMap = ['active' => 'success', 'finished' => 'primary', 'cancelled' => 'danger', 'overdue' => 'warning'];
                    $labelMap = ['active' => 'Activa', 'finished' => 'Finalizada', 'cancelled' => 'Cancelada', 'overdue' => 'Vencida'];
                @endphp
                <x-badge variant="{{ $badgeMap[$stay->status] ?? 'secondary' }}">{{ $labelMap[$stay->status] ?? ucfirst($stay->status) }}</x-badge>
            </div>

            <div class="p-6 grid grid-cols-2 md:grid-cols-4 gap-y-6 gap-x-4">
                <div class="col-span-2">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Huésped Titular</p>
                    <p class="text-base font-semibold text-hostal-text">{{ $stay->guest_name }}</p>
                </div>
                <div class="col-span-2">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">DNI/RUC</p>
                    <p class="text-base text-hostal-text">{{ $stay->guest_dni }}</p>
                </div>
                
                <div class="col-span-2 md:col-span-1">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Costo Noche</p>
                    <p class="text-base font-semibold text-hostal-text">S/ {{ number_format($stay->price_per_night, 2) }}</p>
                </div>
                <div class="col-span-2 md:col-span-1">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Total Noches</p>
                    <p class="text-base text-hostal-text">{{ $stay->totalNights() }}</p>
                </div>
                <div class="col-span-2 md:col-span-1 border-l pl-4 border-hostal-border">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Entrada</p>
                    <p class="text-sm text-hostal-text font-medium">{{ $stay->check_in_at->format('d M. H:i') }}</p>
                </div>
                <div class="col-span-2 md:col-span-1">
                    <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Salida @if($stay->status === 'finished') (Real) @else (Est.) @endif</p>
                    <p class="text-sm font-medium {{ $stay->isActive() && $stay->estimated_checkout_at->isPast() ? 'text-hostal-danger' : 'text-hostal-text' }}">
                        {{ $stay->status === 'finished' ? ($stay->actual_checkout_at?->format('d M. H:i') ?? $stay->estimated_checkout_at->format('d M. H:i')) : $stay->estimated_checkout_at->format('d M. H:i') }}
                    </p>
                </div>

                @if($stay->observations)
                    <div class="col-span-4 mt-2">
                        <p class="text-xs uppercase tracking-wider font-semibold text-hostal-muted mb-1">Observaciones Recepción</p>
                        <p class="text-sm bg-hostal-bg p-3 rounded-lg border border-hostal-border text-hostal-text italic">{{ $stay->observations }}</p>
                    </div>
                @endif
            </div>
        </x-card>

        {{-- Finanzas e Historial Tabs --}}
        <h3 class="text-sm font-bold text-hostal-muted uppercase tracking-wider mt-2 px-2">Registros de Estadía</h3>

        {{-- Consumos de Tienda --}}
        <x-card noPadding>
            <div class="p-4 border-b border-hostal-border flex justify-between items-center bg-hostal-surface">
                <h3 class="font-bold flex items-center gap-2 text-hostal-text"><i data-lucide="store" class="w-4 h-4 text-hostal-primary"></i> Cargas Comerciales (Tienda)</h3>
                @if($stay->isActive())
                    <x-button variant="secondary" class="!px-3 !py-1.5 !text-xs" icon="plus" href="{{ route('sales.create', ['stay_id' => $stay->id]) }}">
                        Cargar Consumo
                    </x-button>
                @endif
            </div>
            
            @php $pendingSales = $stay->sales->where('type', 'room_charge'); @endphp
            @if($pendingSales->count() > 0)
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Fecha</th>
                                <th class="px-4 py-3 font-semibold">Detalle de Productos</th>
                                <th class="px-4 py-3 font-semibold text-right">Total</th>
                                <th class="px-4 py-3 font-semibold">Cajero</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border text-sm">
                            @foreach($pendingSales as $sale)
                                <tr class="hover:bg-hostal-elevated transition-colors">
                                    <td class="px-4 py-3 text-hostal-muted">{{ $sale->created_at->format('d/m H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-col gap-1">
                                            @foreach($sale->items as $item)
                                                <div class="text-sm flex items-center gap-2 text-hostal-text">
                                                    <span class="font-semibold text-hostal-text">x{{ $item->quantity }}</span> {{ $item->product_name_snapshot }} 
                                                    <span class="text-hostal-muted text-xs">(S/ {{ number_format($item->subtotal, 2) }})</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 font-bold text-hostal-text text-right">S/ {{ number_format($sale->total, 2) }}</td>
                                    <td class="px-4 py-3 text-hostal-muted text-xs">{{ $sale->creator?->name ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-hostal-muted text-sm text-center py-8">Habitación sin consumos adicionales.</p>
            @endif
        </x-card>

        {{-- Pagos y Devoluciones --}}
        <x-card noPadding>
            <div class="p-4 border-b border-hostal-border bg-hostal-surface">
                <h3 class="font-bold flex items-center gap-2 text-hostal-text"><i data-lucide="wallet" class="w-4 h-4 text-hostal-info"></i> Historial de Pagos y Devoluciones</h3>
            </div>
            @if($stay->cashMovements->count() > 0)
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Fecha</th>
                                <th class="px-4 py-3 font-semibold">Monto</th>
                                <th class="px-4 py-3 font-semibold">Método</th>
                                <th class="px-4 py-3 font-semibold">Concepto / Ref.</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border text-sm">
                            @foreach($stay->cashMovements as $mov)
                                @php
                                    $isRefund = $mov->type === 'expense';
                                @endphp
                                <tr class="hover:bg-hostal-elevated transition-colors">
                                    <td class="px-4 py-3 text-hostal-muted">{{ $mov->created_at->format('d/m H:i') }}</td>
                                    <td class="px-4 py-3 font-bold {{ $isRefund ? 'text-hostal-danger' : 'text-hostal-success' }}">
                                        {{ $isRefund ? '-' : '+' }} S/ {{ number_format($mov->amount, 2) }}
                                    </td>
                                    <td class="px-4 py-3 capitalize text-hostal-text">{{ str_replace('_', ' ', $mov->method) }}</td>
                                    <td class="px-4 py-3 text-hostal-muted">
                                        @if($isRefund)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-hostal-danger/10 text-hostal-danger mr-1">DEVOLUCIÓN</span>
                                        @endif
                                        {{ $mov->notes ?: ($mov->reference ?: '—') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-hostal-muted text-sm text-center py-8">Aún no se han registrado movimientos.</p>
            @endif
        </x-card>

        {{-- Extensions --}}
        @if($stay->extensions->count() > 0)
            <x-card noPadding>
                <div class="p-4 border-b border-hostal-border bg-hostal-surface">
                    <h3 class="font-bold flex items-center gap-2 text-sm text-hostal-text"><i data-lucide="calendar-clock" class="w-4 h-4 text-hostal-muted"></i> Historial de Modificación de Fechas</h3>
                </div>
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-2 font-semibold">Salida Anterior</th>
                                <th class="px-4 py-2 font-semibold text-hostal-text">Salida Nueva</th>
                                <th class="px-4 py-2 font-semibold">Motivo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border text-sm">
                            @foreach($stay->extensions as $ext)
                                <tr class="hover:bg-hostal-elevated">
                                    <td class="px-4 py-2.5 text-hostal-muted line-through">{{ $ext->previous_checkout_at->format('d/m H:i') }}</td>
                                    <td class="px-4 py-2.5 text-hostal-text font-medium">{{ $ext->new_checkout_at->format('d/m H:i') }}</td>
                                    <td class="px-4 py-2.5 text-hostal-muted text-sm">{{ $ext->reason ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @endif

    </div>

    {{-- Columna Derecha (Acciones Rápidas y Resumen de Cuenta) --}}
    <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6">
        
        {{-- Resumen de Cuenta (Financial Summary) --}}
        <x-card noPadding>
            <div class="p-5 border-b border-hostal-border bg-hostal-surface">
                <h3 class="font-bold text-hostal-text uppercase tracking-wider text-sm flex items-center gap-2">
                    <i data-lucide="receipt" class="w-4 h-4 text-hostal-primary"></i> Liquidación de la Cuenta
                </h3>
            </div>
            
            <div class="p-5 space-y-4 text-base">
                <div class="flex justify-between items-center">
                    <span class="text-hostal-muted text-sm">{{ $stay->totalNights() }} noches × S/ {{ number_format($stay->price_per_night, 2) }}</span>
                    <span class="font-semibold text-hostal-text">S/ {{ number_format($stay->totalAmount(), 2) }}</span>
                </div>
                @if($stay->totalConsumptions() > 0)
                    <div class="flex justify-between items-center">
                        <span class="text-hostal-muted text-sm">Productos Consumidos</span>
                        <span class="font-semibold text-hostal-text">S/ {{ number_format($stay->totalConsumptions(), 2) }}</span>
                    </div>
                @endif
                <div class="flex justify-between items-center border-t border-hostal-border pt-4">
                    <span class="font-bold text-hostal-text">TOTAL CONSUMIDO</span>
                    <span class="text-lg font-black text-hostal-text">S/ {{ number_format($stay->totalAmount() + $stay->totalConsumptions(), 2) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-hostal-success text-sm font-semibold">Total Pagado</span>
                    <span class="font-bold text-hostal-success">- S/ {{ number_format($stay->totalPaid(), 2) }}</span>
                </div>
                
                @php $balance = $stay->balance(); @endphp
                <div class="flex justify-between items-center bg-hostal-bg p-4 rounded-xl border border-hostal-border mt-3">
                    <span class="text-sm font-bold uppercase tracking-wider {{ $balance > 0 ? 'text-hostal-danger' : ($balance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                        {{ $balance > 0 ? 'Monto Pendiente' : ($balance < 0 ? 'Excedente / A Devolver' : 'Cuenta Saldada') }}
                    </span>
                    <span class="text-2xl font-black {{ $balance > 0 ? 'text-hostal-danger' : ($balance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                        S/ {{ number_format(abs($balance), 2) }}
                    </span>
                </div>
            </div>
        </x-card>

        @php 
            // Now we allow payments if the stay is active OR if it's finished but has a balance.
            $canPay = $stay->isActive() || ($stay->status === 'finished' && round($balance, 2) !== 0.00);
        @endphp

        @if($canPay)
            {{-- Registrar Pago o Devolución --}}
            @php
                if ($balance < 0) {
                    $cardTitle = 'Devolver Excedente al Cliente';
                    $btnText = 'REGISTRAR DEVOLUCIÓN';
                    $btnVariant = 'primary';
                    $btnIcon = 'undo-2';
                    $focusColor = 'focus:ring-hostal-primary/50 focus:border-hostal-primary';
                } elseif ($balance > 0) {
                    $cardTitle = 'Añadir Pago a Cuenta';
                    $btnText = 'ABONAR PAGO';
                    $btnVariant = 'success';
                    $btnIcon = 'wallet';
                    $focusColor = 'focus:ring-hostal-success/50 focus:border-hostal-success';
                } else {
                    $cardTitle = 'Registrar Vuelto Pendiente (Saldo a Favor)';
                    $btnText = 'GUARDAR COMO SALDO A FAVOR';
                    $btnVariant = 'warning';
                    $btnIcon = 'alert-triangle';
                    $focusColor = 'focus:ring-hostal-warning/50 focus:border-hostal-warning';
                }
            @endphp

            <x-card title="{{ $cardTitle }}">
                <form action="{{ route('stays.payment', $stay) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" required value="{{ abs($balance) > 0 ? abs($balance) : '' }}" placeholder="0.00"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text {{ $focusColor }} focus:ring-2 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                            <select name="method" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none focus:ring-2 transition-all {{ $focusColor }} items-center">
                                <option value="" selected disabled>— Seleccionar —</option>
                                <option value="cash">Efectivo</option>
                                <option value="transfer">Yape / Transferencia</option>
                                <option value="card">Tarjeta POS</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">
                            {{ $balance < 0 ? 'Notas de Devolución (Opcional)' : ($balance == 0 ? 'Motivo del Vuelto Pendiente' : 'Referencia (Opcional)') }}
                        </label>
                        <input type="text" name="notes" placeholder="{{ $balance < 0 ? 'Ej: Se retiró 1 día antes...' : ($balance == 0 ? 'Ej: Billete de 100, debo 40' : 'N° OP o Celular Yape') }}" {{ $balance == 0 ? 'required' : '' }}
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm">
                    </div>
                    <x-button type="submit" variant="{{ $btnVariant }}" class="w-full" icon="{{ $btnIcon }}">
                        {{ $btnText }}
                    </x-button>
                </form>
            </x-card>
        @endif

        @if($stay->isActive())
            {{-- Extender Estadía --}}
            <x-card>
                <div x-data="{ expanded: false }">
                    <button type="button" @click="expanded = !expanded" class="w-full flex justify-between items-center text-sm font-semibold text-hostal-muted hover:text-hostal-text transition-colors py-1">
                        <span class="flex items-center gap-2"><i data-lucide="calendar-clock" class="w-4 h-4"></i> Extender Estadía</span>
                        <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="{'rotate-180': expanded}"></i>
                    </button>
                    
                    <div x-show="expanded" x-collapse class="pt-4" x-data="{
                        currentValue: '',
                        baseDate: '{{ $stay->estimated_checkout_at->format('Y-m-d\TH:i') }}',
                        addDays(dir) {
                            let d = this.currentValue ? new Date(this.currentValue) : new Date(this.baseDate);
                            d.setDate(d.getDate() + dir);
                            
                            let y = d.getFullYear();
                            let m = String(d.getMonth() + 1).padStart(2, '0');
                            let day = String(d.getDate()).padStart(2, '0');
                            let h = String(d.getHours()).padStart(2, '0');
                            let min = String(d.getMinutes()).padStart(2, '0');
                            
                            this.currentValue = `${y}-${m}-${day}T${h}:${min}`;
                        }
                    }">
                        <form action="{{ route('stays.extend', $stay) }}" method="POST">
                            <x-card padding="p-4" class="space-y-4">
                                @csrf
                                <div>
                                    <div class="flex justify-between items-end mb-1.5">
                                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider">Nueva Fecha Salida</label>
                                        <div class="flex gap-1.5">
                                            <x-button type="button" @click="addDays(1)" variant="secondary" size="sm" icon="plus">1 Día</x-button>
                                        </div>
                                    </div>
                                <input type="datetime-local" name="new_checkout_at" required x-model="currentValue"
                                    min="{{ $stay->estimated_checkout_at->format('Y-m-d\TH:i') }}" 
                                    class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                            </div>
                            <div class="grid grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Pago Ext. (S/)</label>
                                    <input type="number" name="payment_amount" step="0.01" min="0" placeholder="0.00" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                                    <select name="payment_method" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                                        <option value="cash">Efectivo</option>
                                        <option value="transfer">Yape / Trans.</option>
                                        <option value="card">Tarjeta</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Motivo</label>
                                    <input type="text" name="reason" placeholder="Opcional" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text">
                                </div>
                            </div>
                                <x-button type="submit" variant="secondary" class="w-full mt-2" icon="check">
                                    Confirmar Modificación
                                </x-button>
                            </x-card>
                        </form>
                    </div>
                </div>
            </x-card>
        @endif

        {{-- Emisión de Comprobantes SUNAT (Billing) --}}
        <x-card title="Facturación ELECTRÓNICA">
            @if($stay->receipts->where('status', 'issued')->count() > 0)
                <div class="space-y-3 mb-4">
                    @foreach($stay->receipts->where('status', 'issued') as $receipt)
                        <div class="flex flex-col p-3 rounded-lg border {{ $receipt->sunat_estado === 'rechazado' ? 'bg-hostal-danger/10 border-hostal-danger' : 'bg-hostal-bg border-hostal-border' }}">
                            <div class="flex justify-between items-start mb-2">
                                <div>
                                    <span class="block font-bold text-hostal-text">{{ $receipt->formatNumber() }}</span>
                                    <span class="text-xs text-hostal-muted">{{ $receipt->issued_at->format('d/m/Y') }}</span>
                                </div>
                                <span class="font-bold text-hostal-text">S/ {{ number_format($receipt->total_amount, 2) }}</span>
                            </div>
                            
                            <div class="flex justify-between items-center mt-1 pt-2 border-t border-hostal-border">
                                @if($receipt->sunat_estado === 'rechazado')
                                    <span class="text-xs text-hostal-danger font-semibold flex items-center gap-1"><i data-lucide="x-circle" class="w-3 h-3"></i> Rechazado</span>
                                @elseif($receipt->sunat_estado === 'aceptado')
                                    <span class="text-xs text-hostal-success font-semibold flex items-center gap-1">
                                        <i data-lucide="check-circle-2" class="w-3 h-3"></i> 
                                        {{ $receipt->type === 'nota' ? 'Válido (Interno)' : 'Aceptado (SUNAT)' }}
                                    </span>
                                @else
                                    <span class="text-xs text-hostal-warning font-semibold flex items-center gap-1"><i data-lucide="clock" class="w-3 h-3"></i> Procesando</span>
                                @endif
                                
                                <div class="flex items-center gap-1">
                                    <x-button variant="ghost" class="!px-2 !py-1" title="Ver PDF A4" href="{{ route('receipts.show', $receipt) }}" target="_blank">
                                        <i data-lucide="file-text" class="w-4 h-4"></i>
                                    </x-button>
                                    <x-button variant="ghost" class="!px-2 !py-1 text-hostal-info" title="Imprimir Ticket (80mm)" href="{{ route('receipts.show', ['receipt' => $receipt, 'format' => 'ticket']) }}" target="_blank">
                                        <i data-lucide="printer" class="w-4 h-4"></i>
                                    </x-button>
                                    @if(auth()->user()->role === 'admin')
                                        @php
                                            $annulMsg = $receipt->type === 'nota' ? __('alerts.receipt.annul_note_message') : __('alerts.receipt.annul_message');
                                        @endphp
                                        <form action="{{ route('receipts.annul', $receipt) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ str_replace(["'", "\n", "\r"], ["\'", "\\n", ""], $annulMsg) }}', '{{ __('alerts.receipt.annul_title') }}', () => $el.submit())">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="text-hostal-muted hover:text-hostal-danger transition-colors p-1" title="Anular Baja">
                                                <i data-lucide="ban" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($stay->status === 'finished')
                @php
                    $groupReceipts = $stay->group ? $stay->group->receipts : collect();
                    $activeGroupReceipt = $groupReceipts->where('status', 'issued')->first();
                @endphp

                @if($activeGroupReceipt)
                    <div class="p-3 mt-4 bg-hostal-bg border border-hostal-border rounded-lg flex items-start gap-2.5">
                        <i data-lucide="alert-circle" class="w-4 h-4 text-hostal-danger mt-0.5"></i>
                        <p class="text-xs text-hostal-muted leading-relaxed">
                            Esta habitación está facturada en un comprobante <strong>Grupal</strong>. Para emitir de forma individual, primero debe anular el recibo grupal.
                        </p>
                    </div>
                    <div class="pointer-events-none opacity-50 pt-3">
                        <x-button type="button" variant="primary" class="w-full border-t border-hostal-border" icon="file-text">Emitir Comprobante</x-button>
                    </div>
                @else
                    <x-button variant="{{ $stay->receipts->where('status', 'issued')->count() === 0 ? 'primary' : 'secondary' }}" 
                              class="w-full pt-4 border-t border-hostal-border" href="{{ route('receipts.create', ['stay_id' => $stay->id]) }}">
                        <i data-lucide="receipt"></i> Emitir Comprobante (Boleta/Fac)
                    </x-button>
                @endif
            @else
                <x-card padding="p-3" class="text-center">
                    <p class="text-xs text-hostal-muted uppercase tracking-wider font-semibold">Emisión de CPE habilitada al Liquidar y cerrar Salida.</p>
                </x-card>
            @endif
        </x-card>

    </div>
</div>

@if(session('print_receipt_id'))
<script>
    window.onload = function() {
        const receiptId = "{{ session('print_receipt_id') }}";
        const url = "{{ route('receipts.show', ['receipt' => ':id', 'format' => 'ticket']) }}".replace(':id', receiptId);
        window.open(url, '_blank');
    }
</script>
@endif
@endsection