@extends('layouts.app')
@section('title', 'Reservas Vigentes')
@section('header', 'Reservas Vigentes')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('reservations.calendar') }}" variant="secondary" icon="calendar-days">
            Ver Calendario
        </x-button>
        <x-button href="{{ route('reservations.create') }}" variant="primary" icon="plus">
            Nueva Reserva
        </x-button>
    </div>
@endsection

@section('content')
<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">Habitación</th>
                    <th class="px-5 py-4 font-semibold">Cliente</th>
                    <th class="px-5 py-4 font-semibold">Entrada</th>
                    <th class="px-5 py-4 font-semibold">Salida</th>
                    <th class="px-5 py-4 font-semibold text-center">Noches</th>
                    <th class="px-5 py-4 font-semibold text-right">Total</th>
                    <th class="px-5 py-4 font-semibold text-right">Adelanto</th>
                    <th class="px-5 py-4 font-semibold text-center">Estado</th>
                    <th class="px-5 py-4 font-semibold text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($reservations as $res)
                <tr class="hover:bg-hostal-elevated transition-colors group">
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold text-hostal-text drop-">{{ $res->room_number_snapshot }}</span>
                            @if($res->reservation_group_id)
                                <x-badge variant="primary" class="!px-1 !py-0 !text-[9px] uppercase tracking-tighter">GRUPAL</x-badge>
                            @endif
                        </div>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <span class="font-medium text-hostal-muted group-hover:text-hostal-text transition-colors">{{ $res->client_name }}</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap {{ $res->check_in_date->isToday() ? 'text-hostal-success font-bold' : 'text-hostal-muted' }}">
                        {{ $res->check_in_date->format('d/m/Y') }}
                        @if($res->check_in_date->isToday()) <span class="text-2xs uppercase bg-hostal-success-soft text-hostal-success px-1 py-0.5 rounded ml-1">Hoy</span> @endif
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-muted">
                        {{ $res->check_out_date->format('d/m/Y') }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-center text-hostal-text">
                        {{ $res->nights() }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-text font-medium">
                        S/ {{ number_format($res->total, 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        @if($res->totalPaid() > 0)
                            <span class="text-hostal-success font-medium">S/ {{ number_format($res->totalPaid(), 2) }}</span>
                        @else
                            <span class="text-hostal-muted">S/ 0.00</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-center">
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
                        <x-badge variant="{{ $badgeMap[$res->status] ?? 'secondary' }}">{{ $labelMap[$res->status] ?? ucfirst($res->status) }}</x-badge>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        <div class="flex items-center justify-end gap-1">
                            @if($res->reservation_group_id)
                                <a href="{{ route('reservations.group-show', $res->reservation_group_id) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-primary-soft border border-hostal-primary/30 text-hostal-primary hover:text-white hover:bg-hostal-primary transition-colors" title="Ver Grupo">
                                    <i data-lucide="users" class="w-4 h-4"></i>
                                </a>
                            @endif
                            <a href="{{ route('reservations.show', $res) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors" title="Ver Detalle">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="px-5 py-12 text-center text-hostal-muted">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-hostal-surface flex items-center justify-center mb-3">
                                <i data-lucide="calendar-x" class="w-6 h-6 text-hostal-muted"></i>
                            </div>
                            <p>No hay reservas vigentes registradas. Puedes crear una nueva reserva o consultar el historial.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($reservations->hasPages())
<div class="mt-4">
    {{ $reservations->links() }}
</div>
@endif
@endsection
