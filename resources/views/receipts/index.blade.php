@extends('layouts.app')
@section('title', 'Comprobantes Emitidos')
@section('header', 'Comprobantes Electrónicos (CPE)')

@section('content')
{{-- Filtro --}}
<x-card class="mb-6">
    <form action="{{ route('receipts.index') }}" method="GET" class="flex gap-4 items-end">
        <div class="flex-1 max-w-[200px]">
            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Tipo de CPE</label>
            <div class="relative">
                <select name="type" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                    <option value="">Todos los Tipos</option>
                    <option value="boleta" {{ request('type') === 'boleta' ? 'selected' : '' }}>Boleta</option>
                    <option value="factura" {{ request('type') === 'factura' ? 'selected' : '' }}>Factura</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
            </div>
        </div>
        <x-button type="submit" variant="secondary" icon="search" class="h-[38px]">Filtrar</x-button>
        @if(request('type'))
            <a href="{{ route('receipts.index') }}" class="text-xs text-hostal-muted hover:text-hostal-text transition-colors px-2 py-2">Limpiar</a>
        @endif
    </form>
</x-card>

{{-- Tabla --}}
<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">Fecha</th>
                    <th class="px-5 py-4 font-semibold">Comprobante</th>
                    <th class="px-5 py-4 font-semibold">Cliente</th>
                    <th class="px-5 py-4 font-semibold text-right">Total</th>
                    <th class="px-5 py-4 font-semibold text-center">Estado</th>
                    <th class="px-5 py-4 font-semibold text-center">SUNAT</th>
                    <th class="px-5 py-4 font-semibold text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($receipts as $receipt)
                <tr class="hover:bg-hostal-elevated transition-colors {{ $receipt->status === 'annulled' ? 'opacity-40' : '' }}">
                    <td class="px-5 py-3 text-hostal-muted whitespace-nowrap">{{ $receipt->issued_at->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3">
                        <span class="font-bold text-hostal-text block">{{ $receipt->formatNumber() }}</span>
                        <span class="text-2xs text-hostal-muted uppercase">{{ ucfirst($receipt->type) }}</span>
                    </td>
                    <td class="px-5 py-3">
                        <span class="font-medium text-hostal-text">{{ $receipt->client_name }}</span>
                        @if($receipt->client_document)
                            <span class="text-xs text-hostal-muted block">Doc: {{ $receipt->client_document }}</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-hostal-text">S/ {{ number_format($receipt->total_amount, 2) }}</td>
                    <td class="px-5 py-3 text-center">
                        @if($receipt->status === 'issued')
                            <x-badge variant="primary">EMITIDO</x-badge>
                        @else
                            <x-badge variant="danger">ANULADO</x-badge>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-center text-xs">
                        @if($receipt->sunat_estado === 'aceptado')
                            <span class="font-bold text-hostal-success">{{ $receipt->type === 'nota' ? 'Válido' : 'Aceptado' }}</span>
                        @elseif($receipt->sunat_estado === 'rechazado')
                            <span class="font-bold text-hostal-danger" title="{{ $receipt->sunat_errors }}">Rechazado</span>
                        @elseif($receipt->sunat_estado === 'anulado')
                            <span class="font-bold text-hostal-muted">Anulado</span>
                        @else
                            <span class="font-bold text-hostal-warning">Pendiente</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-right">
                        <div class="flex gap-1 justify-end flex-wrap">
                            @if($receipt->sunat_pdf_url && $receipt->sunat_estado === 'aceptado')
                                <a href="{{ $receipt->sunat_pdf_url }}" target="_blank" title="Ver en Aurora"
                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-primary-soft text-hostal-primary text-2xs font-bold hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="cloud" class="w-3 h-3"></i> Nube
                                </a>
                            @elseif($receipt->sunat_estado === 'rechazado')
                                <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-danger-soft text-hostal-danger text-2xs font-bold opacity-50 cursor-not-allowed">
                                    <i data-lucide="alert-triangle" class="w-3 h-3"></i> Falla
                                </span>
                            @endif

                            @if($receipt->sunat_estado !== 'rechazado')
                                <a href="{{ route('receipts.show', ['receipt' => $receipt->id, 'format' => 'a4']) }}" target="_blank" title="Formato A4"
                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-surface text-hostal-text text-2xs font-bold border border-hostal-border hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="file-text" class="w-3 h-3"></i> A4
                                </a>
                                <a href="{{ route('receipts.show', ['receipt' => $receipt->id, 'format' => 'ticket']) }}" target="_blank" title="Formato Ticket"
                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-surface text-hostal-text text-2xs font-bold border border-hostal-border hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="receipt" class="w-3 h-3"></i> Ticket
                                </a>
                            @endif

                            @if($receipt->sunat_xml_url && $receipt->sunat_estado === 'aceptado')
                                <a href="{{ $receipt->sunat_xml_url }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-surface text-hostal-text text-2xs font-bold border border-hostal-border hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="code" class="w-3 h-3"></i> XML
                                </a>
                            @endif

                            @if($receipt->status === 'issued' && auth()->user()->role === 'admin')
                            @php
                                $annulMsg = $receipt->type === 'nota' ? __('alerts.receipt.annul_note_message') : __('alerts.receipt.annul_message');
                            @endphp
                            <form action="{{ route('receipts.annul', $receipt) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ str_replace("'", "\'", $annulMsg) }}', '{{ __('alerts.receipt.annul_title') }}', () => $el.submit())">
                                @csrf @method('PATCH')
                                <button type="submit" class="inline-flex items-center gap-1 px-2 py-1 rounded-md bg-hostal-danger-soft text-hostal-danger text-2xs font-bold border border-hostal-danger hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="ban" class="w-3 h-3"></i> Anular
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-12 text-center text-hostal-muted">
                        <i data-lucide="file-text" class="w-8 h-8 text-hostal-border mb-3 mx-auto block"></i>
                        No hay comprobantes emitidos en el sistema.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($receipts->hasPages())
<div class="mt-4">{{ $receipts->withQueryString()->links() }}</div>
@endif
@endsection
