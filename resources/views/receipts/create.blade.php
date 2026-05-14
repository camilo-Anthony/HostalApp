@extends('layouts.app')
@section('title', 'Generar Comprobante — ' . ($stay ? 'Hab. ' . $stay->room_number_snapshot : 'Grupo ' . $group->code))
@section('header')
<div class="flex items-center gap-2">
    @if($stay)
        <a href="{{ route('stays.show', $stay) }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Estadía</a>
    @else
        <a href="{{ route('stays.group-show', $group) }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Grupo</a>
    @endif
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Emitir CPE {{ $stay ? 'Individual' : 'Grupal' }}</span>
</div>
@endsection

@section('content')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('receiptsForm', () => ({
            receiptType: 'boleta',
            docStatus: 'idle',
            docMessage: '',
            clientName: '{{ addslashes(old('client_name', $titular->guest_name)) }}',
            clientDocument: '{{ old('client_document', $titular->guest_dni) }}',
            clientAddress: '{{ old('client_address') }}',

            async searchDocument() {
                let cleanDoc = this.clientDocument.replace(/\D/g, '');
                this.clientDocument = cleanDoc;

                if (cleanDoc.length !== 8 && cleanDoc.length !== 11) {
                    this.docStatus = 'error';
                    this.docMessage = 'Requiere 8 (DNI) o 11 (RUC) dígitos.';
                    return;
                }

                // Auto-switch type
                if (cleanDoc.length === 11) this.receiptType = 'factura';
                else this.receiptType = 'boleta';

                this.docStatus = 'loading';
                this.docMessage = 'Buscando en servidor...';

                const type = cleanDoc.length === 8 ? 'dni' : 'ruc';
                try {
                    const res = await fetch(`/search-document/${type}/${cleanDoc}`);
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.clientName = data.name;
                        if (data.address) this.clientAddress = data.address;
                        this.docStatus = 'success';
                        this.docMessage = '✓ Encontrado Oficialmente';
                    } else {
                        this.docStatus = 'error';
                        this.docMessage = 'Error: ' + (data.message || 'No encontrado');
                    }
                } catch(err) {
                    this.docStatus = 'error';
                    this.docMessage = 'Error de servidor.';
                }
            }
        }));
    });
</script>

<div class="max-w-3xl mx-auto" x-data="receiptsForm">
    {{-- Pre-visualización --}}
    <x-card class="mb-6 text-center bg-hostal-bg border-hostal-primary shadow-lg shadow-hostal-primary/5">
        <h2 class="text-base font-bold text-hostal-text flex items-center justify-center gap-2 mb-1">
            <i data-lucide="file-text" class="w-5 h-5 text-hostal-primary"></i> Pre-visualización del Comprobante {{ $stay ? 'Individual' : 'Grupal' }}
        </h2>
        <p class="text-hostal-muted text-sm mb-6">Estadías finalizadas registradas a {{ $titular->guest_name }}</p>
        
        <div class="flex justify-around items-center flex-wrap gap-5 py-6 border-t border-b border-hostal-border">
            <div>
                <p class="text-2xs text-hostal-muted uppercase tracking-wider mb-1">@if($stay) Noches (Hab. {{ $stay->room_number_snapshot }}) @else Noches (Total Grupo) @endif</p>
                <div class="text-3xl font-black text-hostal-text">@if($stay) {{ $stay->totalNights() }} @else {{ $group->stays->where('status', '!=', 'cancelled')->sum(fn($s) => $s->totalNights()) }} @endif</div>
                <div class="text-hostal-muted text-xs">S/ {{ number_format($stay ? $stay->totalAmount() : $group->stays->where('status', '!=', 'cancelled')->sum(fn($s) => $s->totalAmount()), 2) }}</div>
            </div>
            <div class="text-2xl text-hostal-border">+</div>
            <div>
                <p class="text-2xs text-hostal-muted uppercase tracking-wider mb-1">Consumos (Tienda)</p>
                <div class="text-3xl font-black text-hostal-text">S/ {{ number_format($stay ? $stay->totalConsumptions() : $group->stays->where('status', '!=', 'cancelled')->sum(fn($s) => $s->totalConsumptions()), 2) }}</div>
            </div>
            <div class="text-2xl text-hostal-border">=</div>
            <div>
                <p class="text-2xs text-hostal-muted uppercase tracking-wider mb-1">Total CPE</p>
                <div class="text-4xl font-black text-hostal-primary">S/ {{ number_format($expectedTotal, 2) }}</div>
                @if($expectedTotal > 0)
                <div class="text-hostal-muted text-2xs">IGV incl. (S/ {{ number_format(\App\Models\Receipt::calculateIgv($expectedTotal), 2) }})</div>
                @endif
            </div>
        </div>
        
        @php $balance = $expectedTotal - $totalPayments; @endphp
        @if(abs($balance) > 0.1)
        <div class="bg-hostal-danger/10 border border-hostal-danger p-3 rounded-lg mt-5 text-left">
            <p class="text-xs text-hostal-danger font-bold">
                <i data-lucide="alert-triangle" class="w-3.5 h-3.5 inline"></i> Advertencia: El pago no coincide con el total
            </p>
            <p class="text-xs text-hostal-muted mt-1">Se esperaba S/ {{ number_format($expectedTotal, 2) }}, pagos registrados: S/ {{ number_format($totalPayments, 2) }}.</p>
        </div>
        @endif
    </x-card>

    {{-- Formulario --}}
    <x-card title="Datos del Cliente para el CPE">
        <form action="{{ route('receipts.store') }}" method="POST" class="space-y-4">
            @csrf
            @if(!$auroraConfigured)
            <div class="bg-hostal-warning/15 border border-hostal-warning/40 p-4 rounded-xl flex items-start gap-3 mb-6 shadow-sm">
                <i data-lucide="shield-alert" class="w-5 h-5 text-hostal-warning shrink-0"></i>
                <div>
                    <p class="text-sm font-bold text-hostal-warning uppercase tracking-wide">Servicio SUNAT no disponible</p>
                    <p class="text-xs text-hostal-muted mt-1 leading-relaxed">
                        El sistema no tiene configurada la conexión (API Token) con Aurora/SUNAT. 
                        <strong>Solo puede emitir Notas de Venta Internas.</strong> Las Boletas y Facturas han sido bloqueadas para proteger tu correlatividad fiscal.
                    </p>
                </div>
            </div>
            @endif

            @if($stay)
                <input type="hidden" name="stay_id" value="{{ $stay->id }}">
            @else
                <input type="hidden" name="stay_group_id" value="{{ $group->id }}">
            @endif
            <input type="hidden" name="total_amount" value="{{ $expectedTotal }}">

            <div>
                <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Tipo de Comprobante</label>
                <div class="relative">
                    <select name="type" x-model="receiptType"
                            class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text appearance-none focus:outline-none focus:border-hostal-primary shadow-sm">
                        <option value="boleta" {{ !$auroraConfigured ? 'disabled' : '' }}>Boleta de Venta (B001) {{ !$auroraConfigured ? '[BLOQUEADO]' : '' }}</option>
                        <option value="factura" {{ !$auroraConfigured ? 'disabled' : '' }}>Factura Electrónica (F001) {{ !$auroraConfigured ? '[BLOQUEADO]' : '' }}</option>
                        <option value="nota" {{ !$auroraConfigured ? 'selected' : '' }}>Nota de Venta Interna (N001)</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">
                    <span x-text="receiptType === 'factura' ? 'RUC' : (receiptType === 'nota' ? 'DNI / Doc (Opcional)' : 'DNI')"></span>
                </label>
                <div class="flex gap-2">
                    <input type="text" name="client_document" x-model="clientDocument" maxlength="11"
                           :placeholder="receiptType === 'factura' ? 'Ej: 20601030013' : 'Ej: 46027897'"
                           :required="receiptType === 'factura'"
                           @input="docStatus = 'idle'; docMessage = ''; clientDocument = $event.target.value.replace(/\D/g, '')"
                           class="flex-1 bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                    <x-button type="button" variant="primary" @click="searchDocument()" class="!px-4" x-show="receiptType !== 'nota'">
                        <i data-lucide="search" class="w-4 h-4" x-show="docStatus !== 'loading'"></i>
                        <i data-lucide="loader-2" class="w-4 h-4 animate-spin" x-show="docStatus === 'loading'" x-cloak></i>
                    </x-button>
                </div>
                <p class="text-xs font-semibold mt-1"
                   :class="{
                       'text-hostal-info': docStatus === 'loading',
                       'text-hostal-success': docStatus === 'success',
                       'text-hostal-danger': docStatus === 'error',
                       'text-transparent': docStatus === 'idle'
                   }" x-text="docMessage || '.'"></p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">
                    <span x-text="receiptType === 'factura' ? 'Razón Social' : 'Nombre Completo'"></span> 
                    <span class="text-hostal-danger" x-show="receiptType !== 'nota'">*</span>
                </label>
                <input type="text" name="client_name" x-model="clientName" required
                       class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary transition-colors"
                       :class="{'bg-hostal-success/10 border-hostal-success': docStatus === 'success'}">
            </div>

            <div x-show="receiptType === 'factura'" x-transition x-cloak>
                <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Dirección Fiscal <span class="text-hostal-danger">*</span></label>
                <input type="text" name="client_address" x-model="clientAddress" :required="receiptType === 'factura'"
                       class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
            </div>

            <div class="flex gap-3 mt-6 pt-4 border-t border-hostal-border">
                <x-button href="{{ $stay ? route('stays.show', $stay) : route('stays.group-show', $group) }}" variant="secondary">Cancelar</x-button>
                <x-button type="submit" variant="primary" class="flex-1" icon="check-circle">
                    Emitir Comprobante Definitivo
                </x-button>
            </div>
            <p class="text-hostal-muted text-2xs text-center">Una vez emitido no podrá ser modificado. Solo anulado.</p>
        </form>
    </x-card>
</div>
@endsection
