@extends('layouts.app')
@section('title', 'Historial de Cajas')
@section('header', 'Historial de Cajas Diarias')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('cash-register.index') }}" variant="primary" icon="arrow-left">
            Retornar a Caja Actual
        </x-button>
    </div>
@endsection

@section('content')
<x-card noPadding class="border-hostal-border">
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">ID</th>
                    <th class="px-5 py-4 font-semibold">Periodo (Apertura - Cierre)</th>
                    <th class="px-5 py-4 font-semibold">Responsables (Apertura / Cierre)</th>
                    <th class="px-5 py-4 font-semibold text-right">Inicial</th>
                    <th class="px-5 py-4 font-semibold text-right">Esperado</th>
                    <th class="px-5 py-4 font-semibold text-right">Real Físico</th>
                    <th class="px-5 py-4 font-semibold text-right">Descuadre</th>
                    <th class="px-5 py-4 font-semibold text-center">Detalle</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($registers as $reg)
                <tr class="hover:bg-hostal-elevated transition-colors group">
                    <td class="px-5 py-3 whitespace-nowrap">
                        <span class="text-hostal-muted font-bold">#{{ $reg->id }}</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-text">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-sm"><i data-lucide="sun" class="w-3 h-3 text-hostal-warning inline mr-1"></i> {{ $reg->opened_at->format('d/m/Y H:i') }}</span>
                            <span class="text-sm"><i data-lucide="moon" class="w-3 h-3 text-hostal-info inline mr-1"></i> {{ $reg->closed_at?->format('d/m/Y H:i') ?? 'En Curso...' }}</span>
                        </div>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex flex-col gap-0.5">
                            <span class="text-sm text-hostal-text">{{ $reg->openedByUser?->name ?? '—' }} (Ap)</span>
                            <span class="text-sm text-hostal-muted">{{ $reg->closedByUser?->name ?? '—' }} (Ci)</span>
                        </div>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-text font-medium">
                        S/ {{ number_format($reg->opening_amount, 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-text font-bold">
                        S/ {{ number_format($reg->expected_amount, 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-text font-bold">
                        S/ {{ number_format($reg->actual_amount, 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        @php $diff = (float)$reg->difference; @endphp
                        @if($diff > 0)
                            <div class="flex flex-col items-end">
                                <span class="text-hostal-success font-bold">+S/ {{ number_format($diff, 2) }}</span>
                                <span class="text-2xs text-hostal-muted uppercase">Sobrante</span>
                            </div>
                        @elseif($diff < 0)
                            <div class="flex flex-col items-end">
                                <span class="text-hostal-danger font-bold">-S/ {{ number_format(abs($diff), 2) }}</span>
                                <span class="text-2xs text-hostal-muted uppercase">Faltante</span>
                            </div>
                        @else
                            <div class="flex flex-col items-end justify-center h-full">
                                <span class="text-hostal-success font-bold"><i data-lucide="check" class="w-4 h-4 inline"></i> Exacto</span>
                            </div>
                        @endif
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-center">
                        <a href="{{ route('cash-register.show', $reg) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center text-hostal-muted">
                        <div class="flex flex-col items-center justify-center">
                            <i data-lucide="history" class="w-8 h-8 text-hostal-border mb-3"></i>
                            <p>No hay registros históricos de cajas cerradas.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($registers->hasPages())
<div class="mt-4">
    {{ $registers->links() }}
</div>
@endif
@endsection
