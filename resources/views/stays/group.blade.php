@extends('layouts.app')
@section('title', 'Grupo — ' . ($activeGroupStays->first()?->guest_name ?? $group->code))
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('stays.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Estadías</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>{{ $activeGroupStays->first()?->guest_name ?? $group->code }}</span>
</div>
@endsection

@section('actions')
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

        {{-- Encabezado compacto del grupo --}}
        @php $titular = $activeGroupStays->first(); @endphp
        <x-card noPadding>
            <div class="p-5 flex justify-between items-center">
                <div class="flex items-center gap-4">
                    <div class="w-11 h-11 bg-hostal-primary border border-hostal-primary rounded-xl flex items-center justify-center">
                        <i data-lucide="users" class="w-5 h-5 text-hostal-on-primary"></i>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold text-hostal-text">{{ $titular?->guest_name ?? 'Grupo' }}</h2>
                        <div class="flex items-center gap-3 mt-0.5 text-xs text-hostal-muted">
                            <span>{{ $group->code }}</span>
                            <span>·</span>
                            <span>DNI: {{ $titular?->guest_dni }}</span>
                            @if($titular?->guest_phone)
                                <span>·</span>
                                <span>Tel: {{ $titular->guest_phone }}</span>
                            @endif
                            <span>·</span>
                            <span>Entrada: {{ $titular?->check_in_at?->format('d/m H:i') }}</span>
                        </div>
                    </div>
                </div>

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
                            <span class="text-xs font-bold text-hostal-text">{{ $finishedCount }}/{{ $totalRooms }}</span>
                            @if($activeForActions->contains(fn($s) => $s->status === 'overdue'))
                                <x-badge variant="warning">Vencida</x-badge>
                            @else
                                <x-badge variant="success">Activa</x-badge>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </x-card>

        {{-- Tabla de Habitaciones --}}
        <x-card noPadding>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Hab.</th>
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
                                <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-text font-semibold">S/ {{ number_format($gTotal, 2) }}</td>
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
                                    <a href="{{ route('stays.show', $gStay) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors" title="Ver Estadía">
                                        <i data-lucide="eye" class="w-4 h-4"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-hostal-border bg-hostal-bg">
                        <tr class="font-bold text-sm">
                            <td class="px-5 py-3 text-hostal-text uppercase tracking-wider text-xs" colspan="3">Total Grupo</td>
                            <td class="px-5 py-3 text-right text-hostal-text">S/ {{ number_format($groupTotalAmount, 2) }}</td>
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
                    <button type="button" @click="expanded = !expanded" class="w-full flex justify-between items-center px-5 py-3 text-sm font-semibold text-hostal-muted hover:text-hostal-text transition-colors">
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

        {{-- Balance del Grupo (único bloque financiero) --}}
        <div class="flex justify-between items-center bg-hostal-surface p-5 rounded-xl border border-hostal-border">
            <span class="text-sm font-bold uppercase tracking-wider {{ $groupBalance > 0 ? 'text-hostal-danger' : ($groupBalance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                {{ $groupBalance > 0 ? 'Deuda Pendiente' : ($groupBalance < 0 ? 'Excedente / A Devolver' : 'Cuenta Saldada') }}
            </span>
            <span class="text-2xl font-black {{ $groupBalance > 0 ? 'text-hostal-danger' : ($groupBalance < 0 ? 'text-hostal-info' : 'text-hostal-success') }}">
                S/ {{ number_format(abs($groupBalance), 2) }}
            </span>
        </div>

        {{-- Pago Grupal / Devolución --}}
        @php $canPayGroup = ($activeCount > 0 || $allFinished) && round($groupBalance, 2) != 0; @endphp
        @if($canPayGroup)
            @php
                $isRefund = $groupBalance < 0;
            @endphp
            <x-card title="{{ $isRefund ? 'Devolver Excedente' : 'Abonar Pago al Grupo' }}">
                <form action="{{ route('stays.group-payment', $group) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Monto (S/)</label>
                            <input type="number" name="amount" step="0.01" min="0.01" required value="{{ number_format(abs($groupBalance), 2, '.', '') }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text {{ $isRefund ? 'focus:ring-hostal-primary/50 focus:border-hostal-primary' : 'focus:ring-hostal-success/50 focus:border-hostal-success' }} focus:ring-2 transition-all">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Método</label>
                            <select name="method" required class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text appearance-none focus:ring-2 transition-all {{ $isRefund ? 'focus:ring-hostal-primary/50' : 'focus:ring-hostal-success/50' }}">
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
                    <x-button type="submit" variant="{{ $isRefund ? 'primary' : 'success' }}" class="w-full" icon="{{ $isRefund ? 'undo-2' : 'wallet' }}">
                        {{ $isRefund ? 'REGISTRAR DEVOLUCIÓN' : 'ABONAR PAGO' }}
                    </x-button>
                </form>
            </x-card>
        @endif

        {{-- Comprobante Grupal --}}
        <x-card noPadding>
            @if($activeGroupReceipt)
                <div class="p-4">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 bg-hostal-primary/20 rounded-lg flex items-center justify-center text-hostal-primary">
                                <i data-lucide="file-check-2" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <p class="text-hostal-text font-bold text-sm">{{ $activeGroupReceipt->formatNumber() }}</p>
                                <p class="text-xs text-hostal-muted">S/ {{ number_format($activeGroupReceipt->total_amount, 2) }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            @if($activeGroupReceipt->sunat_estado === 'rechazado')
                                <span class="text-xs text-hostal-danger font-semibold mr-2"><i data-lucide="x-circle" class="w-3 h-3 inline"></i></span>
                            @elseif($activeGroupReceipt->sunat_estado === 'aceptado')
                                <span class="text-xs text-hostal-success font-semibold mr-2"><i data-lucide="check-circle-2" class="w-3 h-3 inline"></i></span>
                            @else
                                <span class="text-xs text-hostal-warning font-semibold mr-2"><i data-lucide="clock" class="w-3 h-3 inline"></i></span>
                            @endif
                            <x-button variant="ghost" class="!px-2 !py-1" title="Ver PDF" href="{{ route('receipts.show', $activeGroupReceipt) }}" target="_blank">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                            </x-button>
                            <x-button variant="ghost" class="!px-2 !py-1 text-hostal-info" title="Imprimir Ticket" href="{{ route('receipts.show', ['receipt' => $activeGroupReceipt, 'format' => 'ticket']) }}" target="_blank">
                                <i data-lucide="printer" class="w-4 h-4"></i>
                            </x-button>
                            @if(auth()->user()->role === 'admin')
                                @php
                                    $annulMsg = $activeGroupReceipt->type === 'nota' ? __('alerts.receipt.annul_note_message') : __('alerts.receipt.annul_message');
                                @endphp
                                <form action="{{ route('receipts.annul', $activeGroupReceipt) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show({{ json_encode($annulMsg) }}, '{{ __('alerts.receipt.annul_title') }}', () => $el.submit())">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-hostal-muted hover:text-hostal-danger transition-colors p-1" title="Anular">
                                        <i data-lucide="ban" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                @php
                    $canEmit = $allFinished && !$hasIndividualReceipts && round($groupBalance, 2) <= 0;
                    $blockReason = !$allFinished 
                        ? "Checkout pendiente ({$finishedCount}/{$totalRooms})" 
                        : ($hasIndividualReceipts 
                            ? 'Anule comprobante individual primero' 
                            : (round($groupBalance, 2) > 0 
                                ? 'Deuda pendiente S/ ' . number_format($groupBalance, 2) 
                                : null));
                @endphp
                <div class="p-4 space-y-2">
                    <div class="{{ $canEmit ? '' : 'pointer-events-none opacity-40' }}">
                        @if($canEmit)
                            <x-button href="{{ route('receipts.create', ['stay_group_id' => $group->id]) }}" variant="primary" class="w-full" icon="file-text">Generar Comprobante Grupal</x-button>
                        @else
                            <x-button type="button" variant="secondary" class="w-full" icon="file-text">Generar Comprobante Grupal</x-button>
                        @endif
                    </div>
                    @if($blockReason)
                        <p class="text-[11px] text-hostal-muted text-center">{{ $blockReason }}</p>
                    @endif
                </div>
            @endif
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
