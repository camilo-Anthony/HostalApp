@extends('layouts.app')
@section('title', 'Estadías Activas')
@section('header', 'Estadías Activas')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('stays.create') }}" variant="primary" icon="log-in">
            Nuevo Registro
        </x-button>
        <x-button href="{{ route('stays.history') }}" variant="secondary" icon="history">
            Historial
        </x-button>
    </div>
@endsection

@section('content')
<div x-data="staySearch">
<div class="mb-6 bg-hostal-surface border border-hostal-border rounded-xl p-4 shadow-sm" x-cloak>
    <form action="{{ route('stays.index') }}" method="GET" class="flex flex-col sm:flex-row gap-4 items-end" @submit.prevent>
        <div class="flex-1 w-full relative">
            <label for="search" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Buscador</label>
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-hostal-muted">
                    <i data-lucide="search" class="w-4 h-4" x-show="!isLoading"></i>
                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin text-hostal-primary" x-show="isLoading" x-cloak></i>
                </div>
                <input type="text" id="search" name="search" x-model="searchQuery" @input.debounce.400ms="updateTable" placeholder="DNI, Huésped o N° Hab..."
                       class="w-full pl-10 pr-4 py-2 bg-hostal-bg border border-hostal-border rounded-lg text-hostal-text text-sm focus:outline-none focus:ring-2 focus:ring-hostal-primary/50">
            </div>
        </div>
        
        <div class="w-full sm:w-48">
            <label for="status" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Estado</label>
            <div class="relative">
                <select id="status" name="status" x-model="status" @change="updateTable" class="w-full pl-3 pr-8 py-2 bg-hostal-bg border border-hostal-border rounded-lg text-hostal-text text-sm focus:outline-none focus:ring-2 focus:ring-hostal-primary/50 appearance-none">
                    <option value="">Activas y Vencidas</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Solo Activas</option>
                    <option value="overdue" {{ request('status') == 'overdue' ? 'selected' : '' }}>Solo Vencidas</option>
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-hostal-muted"><i data-lucide="chevron-down" class="w-4 h-4"></i></div>
            </div>
        </div>

        <div>
            <x-button type="button" @click="resetFilters" variant="secondary" class="h-[38px] !px-4" x-show="searchQuery || status !== ''">
                Limpiar
            </x-button>
        </div>
    </form>
</div>

<div id="table-dynamic-container" x-ref="tableContainer" :class="{'opacity-50 transition-opacity': isLoading}">

<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">Habitación</th>
                    <th class="px-5 py-4 font-semibold">Huésped</th>
                    <th class="px-5 py-4 font-semibold">DNI/Doc</th>
                    <th class="px-5 py-4 font-semibold">Entrada</th>
                    <th class="px-5 py-4 font-semibold">Salida (Est.)</th>
                    <th class="px-5 py-4 font-semibold">Precio</th>
                    <th class="px-5 py-4 font-semibold">Pagado</th>
                    <th class="px-5 py-4 font-semibold">Balance</th>
                    <th class="px-5 py-4 font-semibold text-center">Estado</th>
                    <th class="px-5 py-4 font-semibold text-right">Acción</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($stays as $stay)
                <tr class="hover:bg-hostal-elevated transition-colors group">
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="text-base font-bold text-hostal-text drop-">{{ $stay->room_number_snapshot }}</span>
                            @if($stay->stay_group_id)
                                <x-badge variant="primary" class="!px-1 !py-0 !text-[9px] uppercase tracking-tighter">GRUPAL</x-badge>
                            @endif
                        </div>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <span class="font-medium text-hostal-muted group-hover:text-hostal-text transition-colors">{{ $stay->guest_name }}</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-muted">
                        {{ $stay->guest_dni }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-muted">
                        {{ $stay->check_in_at->format('d/m H:i') }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        <div class="flex items-center gap-2">
                            <span class="text-hostal-text">{{ $stay->estimated_checkout_at->format('d/m H:i') }}</span>
                            @if($stay->isActive() && $stay->estimated_checkout_at->isPast())
                                <x-badge variant="danger" class="!px-1.5 !py-0 !text-2xs">VENCIDA</x-badge>
                            @endif
                        </div>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        S/ {{ number_format($stay->price_per_night, 2) }} <span class="text-xs text-hostal-muted">/n</span>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-success font-medium">
                        S/ {{ number_format($stay->totalPaid(), 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap">
                        @php $balance = $stay->balance(); @endphp
                        @if($balance > 0)
                            <span class="text-hostal-danger font-semibold">
                                S/ {{ number_format($balance, 2) }} <span class="text-xs text-hostal-danger">(debe)</span>
                            </span>
                        @else
                            <span class="text-hostal-success font-semibold">OK</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-center">
                        @php
                            $badgeMap = [
                                'active' => 'success',
                                'finished' => 'primary',
                                'cancelled' => 'danger',
                                'overdue' => 'warning'
                            ];
                            $var = $badgeMap[$stay->status] ?? 'secondary';
                            $labelMap = [
                                'active' => 'Activa',
                                'finished' => 'Finalizada',
                                'cancelled' => 'Cancelada',
                                'overdue' => 'Vencida'
                            ];
                        @endphp
                        <x-badge variant="{{ $var }}">{{ $labelMap[$stay->status] ?? ucfirst($stay->status) }}</x-badge>
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        <div class="flex items-center justify-end gap-1.5">
                            @if($stay->stay_group_id)
                                <a href="{{ route('stays.group-show', $stay->group) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-primary/10 border border-hostal-primary/30 text-hostal-primary hover:bg-hostal-primary/20 transition-colors" title="Panel Grupal">
                                    <i data-lucide="users" class="w-4 h-4"></i>
                                </a>
                            @endif
                            <a href="{{ route('stays.show', $stay) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors" title="Ver Estadía">
                                <i data-lucide="eye" class="w-4 h-4"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="px-5 py-12 text-center text-hostal-muted">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-hostal-surface border border-hostal-border flex items-center justify-center mb-3">
                                <i data-lucide="users" class="w-6 h-6 text-hostal-muted"></i>
                            </div>
                            <p>No hay estadías activas en el momento.</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($stays->hasPages())
<div class="mt-4">
    {{ $stays->links() }}
</div>
@endif
</div> <!-- End dynamic container -->
</div> <!-- End x-data -->

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('staySearch', () => ({
        searchQuery: '{{ request('search', '') }}',
        status: '{{ request('status', '') }}',
        isLoading: false,
        
        async updateTable() {
            this.isLoading = true;
            const params = new URLSearchParams();
            if(this.searchQuery) params.set('search', this.searchQuery);
            if(this.status) params.set('status', this.status);
            
            const url = `{{ route('stays.index') }}?${params.toString()}`;
            window.history.pushState({}, '', url);
            
            try {
                const res = await fetch(url);
                const html = await res.text();
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newTable = doc.querySelector('#table-dynamic-container').innerHTML;
                this.$refs.tableContainer.innerHTML = newTable;
                if (window.lucide) window.lucide.createIcons();
            } catch (e) {
                console.error("Error al actualizar la tabla", e);
            }
            this.isLoading = false;
        },
        
        resetFilters() {
            this.searchQuery = '';
            this.status = '';
            this.updateTable();
        }
    }));
});
</script>
@endsection
