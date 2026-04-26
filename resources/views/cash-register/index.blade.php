@extends('layouts.app')
@section('title', 'Caja Diaria')
@section('header', 'Caja Diaria y Movimientos')

@section('actions')
    @if($activeCash)
        <div class="flex items-center gap-3">
            <x-badge variant="success" class="flex gap-2 items-center">
                <i data-lucide="unlock" class="w-3.5 h-3.5"></i> Abierta: {{ $activeCash->opened_at->format('d/m H:i') }}
            </x-badge>
            <x-button variant="secondary" href="{{ route('cash-register.history') }}" icon="history">
                Historial de Cortes
            </x-button>
        </div>
    @else
        <x-button variant="secondary" href="{{ route('cash-register.history') }}" icon="history">
            Historial de Cortes
        </x-button>
    @endif
@endsection

@section('content')
@if($activeCash)
    {{-- === CAJA ACTIVA === --}}
    
    {{-- Resumen de Saldos --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <x-card class="border-hostal-border text-center flex flex-col items-center justify-center py-6">
            <p class="text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2">Fondo Apertura</p>
            <p class="text-2xl font-bold text-hostal-text">S/ {{ number_format($activeCash->opening_amount, 2) }}</p>
        </x-card>
        
        <x-card class="border-hostal-success text-center flex flex-col items-center justify-center py-6">
            <p class="text-xs font-semibold text-hostal-success uppercase tracking-wider mb-2">Ingresos (+)</p>
            <p class="text-2xl font-bold text-hostal-success">S/ {{ number_format($activeCash->totalIncome(), 2) }}</p>
        </x-card>
        
        <x-card class="border-hostal-danger text-center flex flex-col items-center justify-center py-6">
            <p class="text-xs font-semibold text-hostal-danger uppercase tracking-wider mb-2">Egresos (-)</p>
            <p class="text-2xl font-bold text-hostal-danger">S/ {{ number_format($activeCash->totalExpenses(), 2) }}</p>
        </x-card>
        
        <x-card class="border-hostal-primary text-center flex flex-col items-center justify-center py-6 bg-hostal-primary-soft shadow-lg relative overflow-hidden">
            @if($totalSettlementsToRefund > 0)
                <div class="absolute top-0 right-0 bg-hostal-warning text-white text-[10px] font-bold px-2 py-0.5 rounded-bl-lg animate-pulse">
                    Vueltos Pend: S/ {{ number_format($totalSettlementsToRefund, 2) }}
                </div>
            @endif
            <p class="text-xs font-semibold text-hostal-primary uppercase tracking-wider mb-2">Total en Caja</p>
            <p class="text-2xl font-black text-hostal-text">S/ {{ number_format($activeCash->calculateExpected() + $totalSettlementsToRefund, 2) }}</p>
            <p class="text-[10px] text-hostal-muted mt-1 italic">Incluye S/ {{ number_format($totalSettlementsToRefund, 2) }} de terceros</p>
        </x-card>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        {{-- Sidebar: Liquidaciones y Accesos Rápidos --}}
        <div class="lg:col-span-4 flex flex-col gap-6">
            
            {{-- Liquidaciones Pendientes (Finished with Balance) --}}
            @if($settlementsPending->count() > 0)
            <x-card noPadding class="border-hostal-warning border-2">
                <div class="p-4 border-b border-hostal-warning bg-hostal-warning-soft">
                    <h2 class="text-sm font-bold text-hostal-warning uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="alert-circle" class="w-4 h-4"></i> Liquidaciones Pendientes
                    </h2>
                </div>
                <div class="divide-y divide-hostal-border overflow-y-auto max-h-[40vh]">
                    @foreach($settlementsPending as $s)
                    <div class="p-3 hover:bg-hostal-elevated transition-colors">
                        <div class="flex justify-between items-start mb-1">
                            <span class="text-xs font-bold text-hostal-text">Hab. {{ $s->room_number_snapshot }}</span>
                            <span class="text-xs font-bold {{ $s->balance() < 0 ? 'text-hostal-info' : 'text-hostal-danger' }}">
                                {{ $s->balance() < 0 ? 'Devolver: ' : 'Cobrar: ' }} S/ {{ number_format(abs($s->balance()), 2) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-[10px] text-hostal-muted truncate">{{ $s->guest_name }}</span>
                            <a href="{{ route('stays.show', $s) }}" class="text-[10px] text-hostal-primary font-bold hover:underline">Resolver →</a>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="p-3 bg-hostal-bg border-t border-hostal-border">
                    <p class="text-[10px] text-hostal-muted italic text-center">
                        Estas cuentas ya no están en "Ocupadas" pero tienen saldos que descuadran tu caja física.
                    </p>
                </div>
            </x-card>
            @endif

            {{-- Registrar Egreso General --}}
            <x-card noPadding class="border-hostal-border">
                <div class="p-4 border-b border-hostal-border flex items-center justify-between bg-hostal-surface">
                    <h2 class="text-sm font-bold text-hostal-text uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="arrow-down-circle" class="w-4 h-4 text-hostal-success"></i> Ingresos Registrados
                        <span class="text-hostal-muted font-normal">({{ $activeCash->incomes->count() }})</span>
                    </h2>
                </div>
                
                @if($activeCash->incomes->count() > 0)
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Hora</th>
                                <th class="px-4 py-3 font-semibold">Origen / Referencia</th>
                                <th class="px-4 py-3 font-semibold text-right">Monto</th>
                                <th class="px-4 py-3 font-semibold text-center">Método</th>
                                <th class="px-4 py-3 font-semibold">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border">
                            @foreach($activeCash->incomes->sortByDesc('created_at') as $payment)
                            <tr class="hover:bg-hostal-elevated transition-colors">
                                <td class="px-4 py-3 text-hostal-muted">{{ $payment->created_at->format('H:i') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        @if($payment->payable_type === 'App\\Models\\Stay')
                                            <span class="text-2xs font-bold px-1.5 py-0.5 rounded bg-hostal-primary-soft text-hostal-primary">ESTADÍA</span>
                                            <span class="text-hostal-text">{{ $payment->payable?->guest_name ?? 'N/A' }}</span>
                                        @elseif($payment->payable_type === 'App\\Models\\Reservation')
                                            <span class="text-2xs font-bold px-1.5 py-0.5 rounded bg-hostal-info-soft text-hostal-info">RESERVA</span>
                                            <span class="text-hostal-text">{{ $payment->payable?->client_name ?? 'N/A' }}</span>
                                        @elseif($payment->payable_type === 'App\\Models\\Sale')
                                            <span class="text-2xs font-bold px-1.5 py-0.5 rounded bg-hostal-success-soft text-hostal-success">TIENDA</span>
                                            <span class="text-hostal-text">Venta #{{ $payment->payable_id }}</span>
                                        @else
                                            <span class="text-hostal-muted">{{ class_basename($payment->payable_type) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 font-bold text-hostal-success text-right">+ S/ {{ number_format($payment->amount, 2) }}</td>
                                <td class="px-4 py-3 text-center text-xs text-hostal-text capitalize">{{ str_replace('_', ' ', $payment->method) }}</td>
                                <td class="px-4 py-3 text-hostal-muted text-xs flex items-center gap-1">
                                    <i data-lucide="user" class="w-3 h-3"></i> {{ $payment->creator?->name ?? 'Sistema' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="py-8 text-center bg-hostal-bg">
                    <p class="text-hostal-muted text-sm">Sin ingresos monetarios en este turno.</p>
                </div>
                @endif
            </x-card>

            {{-- Egresos --}}
            <x-card noPadding class="border-hostal-border">
                <div class="p-4 border-b border-hostal-border flex items-center justify-between bg-hostal-surface">
                    <h2 class="text-sm font-bold text-hostal-text uppercase tracking-wider flex items-center gap-2">
                        <i data-lucide="arrow-up-circle" class="w-4 h-4 text-hostal-danger"></i> Gastos y Egresos
                        <span class="text-hostal-muted font-normal">({{ $activeCash->expenses->count() }})</span>
                    </h2>
                </div>
                
                @if($activeCash->expenses->count() > 0)
                <div class="overflow-x-auto overflow-y-auto max-h-[45vh]">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="sticky top-0 z-10 bg-hostal-bg border-b border-hostal-border text-xs uppercase text-hostal-muted">
                            <tr>
                                <th class="px-4 py-3 font-semibold">Hora</th>
                                <th class="px-4 py-3 font-semibold">Descripción del Gasto</th>
                                <th class="px-4 py-3 font-semibold text-center">Tipo</th>
                                <th class="px-4 py-3 font-semibold text-right">Monto</th>
                                <th class="px-4 py-3 font-semibold">Usuario</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-hostal-border">
                            @foreach($activeCash->expenses->sortByDesc('created_at') as $expense)
                            <tr class="hover:bg-hostal-elevated transition-colors">
                                <td class="px-4 py-3 text-hostal-muted">{{ $expense->created_at->format('H:i') }}</td>
                                <td class="px-4 py-3 text-hostal-text">{{ $expense->description }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="text-2xs uppercase font-bold px-1.5 py-0.5 rounded bg-hostal-surface text-hostal-text border border-hostal-border">
                                        {{ $expense->category }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 font-bold text-hostal-danger text-right">- S/ {{ number_format($expense->amount, 2) }}</td>
                                <td class="px-4 py-3 text-hostal-muted text-xs flex items-center gap-1">
                                    <i data-lucide="user" class="w-3 h-3"></i> {{ $expense->creator?->name ?? 'Sistema' }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <div class="py-12 text-center bg-hostal-surface border-t border-hostal-border rounded-b-xl">
                    <p class="text-hostal-muted text-sm italic">No se han registrado salidas de dinero.</p>
                </div>
                @endif
            </x-card>
        </div>

        {{-- Panel Lateral: Cierre de Caja y Metadata --}}
        <div class="lg:col-span-4 flex flex-col gap-6">
            
            {{-- Tarjeta de Cierre --}}
            <x-card class="border-hostal-danger bg-hostal-danger-soft">
                <h3 class="text-sm font-bold text-hostal-danger uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i data-lucide="lock" class="w-4 h-4"></i> Liquidar Saldo y Cerrar Caja
                </h3>
                <p class="text-hostal-muted text-xs mb-5 leading-relaxed">
                    Cuente el dinero físico del cajón. Ingrese el monto que está dejando. El sistema documentará automáticamente cualquier sobrante o faltante.
                </p>

                <div class="bg-hostal-bg rounded-xl border border-hostal-border p-4 mb-5 flex flex-col gap-2">
                    <div class="flex justify-between text-sm">
                        <span class="text-hostal-muted text-xs">Apertura Base</span>
                        <span class="font-medium text-hostal-text">S/ {{ number_format($activeCash->opening_amount, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-hostal-success text-xs">+ Ingresos Registrados</span>
                        <span class="font-medium inline-block text-hostal-success">S/ {{ number_format($activeCash->totalIncome(), 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-hostal-danger text-xs">- Gastos y Retiros</span>
                        <span class="font-medium inline-block text-hostal-danger">S/ {{ number_format($activeCash->totalExpenses(), 2) }}</span>
                    </div>
                    <div class="w-full h-px bg-hostal-border my-1"></div>
                    <div class="flex justify-between items-center text-sm">
                        <strong class="text-hostal-text text-xs uppercase tracking-wider">Sistema Espera</strong>
                        <strong class="text-lg text-hostal-primary font-black">S/ {{ number_format($activeCash->calculateExpected(), 2) }}</strong>
                    </div>
                </div>

                <form action="{{ route('cash-register.close') }}" method="POST"
                      x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.cash_register.close_message') }}', '{{ __('alerts.cash_register.close_title') }}', () => $el.submit())">
                    @csrf
                    <div class="form-group mb-4">
                        <label for="actual_amount" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Físico a Rendir (S/)</label>
                        <input type="number" id="actual_amount" name="actual_amount" step="0.01" min="0" required
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-8 text-3xl font-black text-center text-hostal-text focus:outline-none focus:border-hostal-danger focus:ring-2 focus:ring-hostal-danger transition-colors"
                               placeholder="0.00">
                    </div>
                    <div class="form-group mb-5">
                        <label for="closing_notes" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Observaciones Finales</label>
                        <textarea id="closing_notes" name="closing_notes" rows="2" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text focus:outline-none focus:border-hostal-danger focus:ring-2 focus:ring-hostal-danger transition-colors resize-none" placeholder="Justifique descuadres u otros detalles..."></textarea>
                    </div>
                    
                    <x-button type="submit" variant="danger" class="w-full py-3" icon="lock">
                        PROCEDER AL CIERRE ABSOLUTO
                    </x-button>
                </form>
            </x-card>

            {{-- Metadata --}}
            <x-card class="bg-hostal-bg">
                <h3 class="text-xs font-bold text-hostal-muted uppercase tracking-wider mb-3">Información de Sesión</h3>
                <div class="flex flex-col gap-2 text-sm">
                    <div class="flex justify-between border-b border-hostal-border pb-2">
                        <span class="text-hostal-muted">Operador de Turno</span>
                        <span class="text-hostal-text">{{ $activeCash->openedByUser?->name }}</span>
                    </div>
                    <div class="flex justify-between border-b border-hostal-border pb-2">
                        <span class="text-hostal-muted">Fecha Emisión Inicial</span>
                        <span class="text-hostal-text">{{ $activeCash->opened_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-hostal-muted">Tiempo Transcurrido</span>
                        <span class="text-hostal-text font-medium">{{ $activeCash->opened_at->diffForHumans(now(), true) }}</span>
                    </div>
                </div>
            </x-card>
            
        </div>
    </div>

@else
    {{-- === NO HAY CAJA ABIERTA === --}}
    <div class="min-h-[60vh] flex flex-col items-center justify-center p-4">
        <x-card class="max-w-md w-full border-hostal-border p-8 border-t-4 border-t-hostal-primary text-center">
            
            <div class="w-20 h-20 mx-auto bg-hostal-surface border-2 border-hostal-border rounded-full flex items-center justify-center mb-6">
                <i data-lucide="lock" class="w-8 h-8 text-hostal-muted"></i>
            </div>
            
            <h2 class="text-xl font-bold text-hostal-text mb-2">Turno Administrativo Cerrado</h2>
            <p class="text-sm text-hostal-muted leading-relaxed mb-8">
                Inicie apertura con un monto base físico en el cajón monetario para validar y auditar las operaciones de pagos, estadías, ventas de bar y otros registros.
            </p>

            <form action="{{ route('cash-register.open') }}" method="POST" class="w-full">
                @csrf
                <div class="mb-6 text-left">
                    <label for="opening_amount" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2 text-center">Monto Base Inicial (S/)</label>
                    <input type="number" id="opening_amount" name="opening_amount" step="0.01" min="0" value="0.00" required
                           class="w-full bg-hostal-bg border border-hostal-border rounded-xl px-4 py-8 text-4xl font-black text-center text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary transition-colors">
                </div>
                <x-button type="submit" variant="primary" class="w-full py-4 text-sm font-bold tracking-wider" icon="unlock">
                    DESBLOQUEAR Y ABRIR TURNO
                </x-button>
            </form>
            
        </x-card>
    </div>
@endif
@endsection
