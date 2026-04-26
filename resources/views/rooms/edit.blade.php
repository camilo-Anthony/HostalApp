@extends('layouts.app')
@section('title', 'Editar Habitación ' . $room->number)
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('rooms.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Habitaciones</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Editar {{ $room->number }}</span>
</div>
@endsection

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
    
    {{-- Columna Izquierda: Datos de la habitación --}}
    <div class="lg:col-span-7 xl:col-span-8 flex flex-col gap-6">
        <x-card title="Configuración Principal">
            <form action="{{ route('rooms.update', $room) }}" method="POST">
                @csrf @method('PUT')
                
                <div class="mb-6">
                    @include('rooms._form', ['room' => $room])
                </div>

                <div class="flex items-center gap-3 pt-5 border-t border-hostal-border">
                    <x-button type="submit" variant="primary" icon="save">
                        Guardar Cambios
                    </x-button>
                    <x-button href="{{ route('rooms.index') }}" variant="ghost">
                        Cancelar
                    </x-button>
                </div>
            </form>
        </x-card>

        @if(!$room->hasActiveOperations() && auth()->user()->isAdmin())
        <x-card noPadding class="border-hostal-danger">
            <div class="p-5 flex flex-col sm:flex-row gap-4 items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-hostal-danger mb-1">Zona de Peligro</h3>
                    <p class="text-xs text-hostal-muted">Al eliminar esta habitación perderás su historial si no tiene operaciones previas.</p>
                </div>
                <form action="{{ route('rooms.destroy', $room) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.room.delete_message') }}', '{{ __('alerts.room.delete_title') }}', () => $el.submit())">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="danger" icon="trash-2" class="whitespace-nowrap">
                        Eliminar Habitación
                    </x-button>
                </form>
            </div>
        </x-card>
        @endif
    </div>

    {{-- Columna Derecha: Mantenimientos Programados --}}
    <div class="lg:col-span-5 xl:col-span-4 flex flex-col gap-6">
        
        {{-- Registrar Mantenimiento --}}
        <x-card title="Programar Mantenimiento" class="border-hostal-warning">
            <form action="{{ route('rooms.maintenance.store', $room) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_date" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Inicio</label>
                        <input type="date" name="start_date" id="start_date" required value="{{ old('start_date', now()->format('Y-m-d')) }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm focus:ring-2 focus:ring-hostal-warning focus:border-hostal-warning transition-all">
                    </div>
                    <div>
                        <label for="end_date" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Fin <span class="lowercase normal-case font-normal">(opcional)</span></label>
                        <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}"
                               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm focus:ring-2 focus:ring-hostal-warning focus:border-hostal-warning transition-all">
                    </div>
                </div>
                <div>
                    <label for="reason" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Motivo</label>
                    <input type="text" name="reason" id="reason" placeholder="Ej: Reparación de plomería" value="{{ old('reason') }}" maxlength="500"
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-hostal-text text-sm focus:ring-2 focus:ring-hostal-warning focus:border-hostal-warning transition-all">
                </div>
                <div class="pt-2">
                    <x-button type="submit" variant="warning" class="w-full" icon="calendar-plus">
                        Programar
                    </x-button>
                </div>
            </form>
        </x-card>

        {{-- Historial --}}
        <x-card title="Mantenimientos Programados">
            @if($maintenances->isEmpty())
                <div class="flex flex-col items-center justify-center p-6 text-center">
                    <div class="w-12 h-12 bg-hostal-surface rounded-full flex items-center justify-center mb-3">
                        <i data-lucide="check-circle" class="w-6 h-6 text-hostal-muted"></i>
                    </div>
                    <p class="text-sm font-medium text-hostal-muted w-2/3">Historial limpio. No hay fechas bloqueadas.</p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach($maintenances as $m)
                    <div class="flex items-start justify-between p-3 rounded-lg border border-hostal-border bg-hostal-surface hover:bg-hostal-elevated transition-colors group">
                        <div class="flex-1 pr-4">
                            <div class="flex items-center flex-wrap gap-2 mb-1">
                                <span class="text-sm font-bold text-hostal-text">
                                    {{ $m->start_date->format('d/m/Y') }} → {{ $m->end_date ? $m->end_date->format('d/m/Y') : 'Indefinido' }}
                                </span>
                                @if($m->end_date && $m->end_date->isPast())
                                    <x-badge variant="success" class="!px-1.5 !py-0 !text-2xs">Finalizado</x-badge>
                                @elseif($m->start_date->isPast())
                                    <x-badge variant="primary" class="!px-1.5 !py-0 !text-2xs">En curso</x-badge>
                                @else
                                    <x-badge variant="warning" class="!px-1.5 !py-0 !text-2xs">Programado</x-badge>
                                @endif
                            </div>
                            @if($m->reason)
                                <p class="text-xs text-hostal-muted">{{ $m->reason }}</p>
                            @endif
                        </div>
                        <form action="{{ route('rooms.maintenance.destroy', [$room, $m]) }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.room.maintenance_delete_message') }}', '{{ __('alerts.room.maintenance_delete_title') }}', () => $el.submit())">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-hostal-muted hover:text-hostal-danger transition-colors p-1" title="Eliminar">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                </div>
            @endif
        </x-card>

    </div>
</div>
@endsection
