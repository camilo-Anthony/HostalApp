@extends('layouts.app')
@section('title', 'Historial de Estadías')
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('stays.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Estadías</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Historial</span>
</div>
@endsection

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('stays.index') }}" variant="secondary" icon="arrow-left">
            Volver a Estadías Activas
        </x-button>
    </div>
@endsection

@section('content')
<div x-data="stayHistorySearch">
<div class="mb-6 bg-hostal-surface border border-hostal-border rounded-xl p-4 shadow-sm" x-cloak>
    <form action="{{ route('stays.history') }}" method="GET" class="flex flex-col sm:flex-row gap-4 items-end" @submit.prevent>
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
        
        <div>
            <x-button type="button" @click="resetFilters" variant="secondary" class="h-[38px] !px-4" x-show="searchQuery">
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
                    <th class="px-5 py-4 font-semibold">Entrada</th>
                    <th class="px-5 py-4 font-semibold">Salida</th>
                    <th class="px-5 py-4 font-semibold text-center">Noches</th>
                    <th class="px-5 py-4 font-semibold text-right">Total</th>
                    <th class="px-5 py-4 font-semibold text-right">Pagado</th>
                    <th class="px-5 py-4 font-semibold text-right">Acciones</th>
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
                        {{ $stay->check_in_at->format('d/m/Y') }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-hostal-muted">
                        {{ $stay->actual_checkout_at?->format('d/m/Y') ?? '—' }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-center text-hostal-text">
                        {{ $stay->totalNights() }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        S/ {{ number_format($stay->totalAmount(), 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right text-hostal-success font-medium">
                        S/ {{ number_format($stay->totalPaid(), 2) }}
                    </td>
                    <td class="px-5 py-3 whitespace-nowrap text-right">
                        <a href="{{ route('stays.show', $stay) }}" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-5 py-12 text-center text-hostal-muted">
                        <div class="flex flex-col items-center justify-center">
                            <div class="w-12 h-12 rounded-full bg-hostal-surface border border-hostal-border flex items-center justify-center mb-3">
                                <i data-lucide="history" class="w-6 h-6 text-hostal-muted"></i>
                            </div>
                            <p>El historial de estadías finalizadas está vacío.</p>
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
    Alpine.data('stayHistorySearch', () => ({
        searchQuery: '{{ request('search', '') }}',
        isLoading: false,
        
        async updateTable() {
            this.isLoading = true;
            const params = new URLSearchParams();
            if(this.searchQuery) params.set('search', this.searchQuery);
            
            const url = `{{ route('stays.history') }}?${params.toString()}`;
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
            this.updateTable();
        }
    }));
});
</script>
@endsection
