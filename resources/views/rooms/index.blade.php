@extends('layouts.app')
@section('title', 'Habitaciones')
@section('header', 'Estado de Habitaciones')

@section('actions')
    @if(auth()->user()->isAdmin())
        <x-button variant="primary" icon="plus" href="{{ route('rooms.create') }}">
            Nueva Habitación
        </x-button>
    @endif
@endsection

@section('content')

@php
    $typeMap = \App\Models\Setting::getRoomTypes();
    $statuses = [
        'available'   => ['label' => 'Disponibles',    'border' => 'border-hostal-success', 'dot' => 'bg-hostal-success'],
        'occupied'    => ['label' => 'Ocupadas',        'border' => 'border-hostal-primary', 'dot' => 'bg-hostal-primary'],
        'cleaning'    => ['label' => 'En Limpieza',     'border' => 'border-hostal-warning', 'dot' => 'bg-hostal-warning'],
        'maintenance' => ['label' => 'Mantenimiento',   'border' => 'border-hostal-danger',  'dot' => 'bg-hostal-danger'],
    ];
@endphp
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
    @foreach($statuses as $status => $ui)
        @php
            $filtered = $rooms->where('status', $status);
            $count = $filtered->count();
            $byType = $filtered->groupBy('type');
        @endphp
        <div class="bg-hostal-surface border {{ $ui['border'] }} rounded-lg p-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-hostal-muted uppercase tracking-wider font-semibold">{{ $ui['label'] }}</span>
                <span class="w-2 h-2 rounded-full {{ $ui['dot'] }}"></span>
            </div>
            <span class="text-xl font-extrabold text-hostal-text">{{ $count }}</span>
            @if($count > 0)
                <div class="flex flex-wrap gap-x-3 gap-y-0.5 mt-1.5">
                    @foreach($byType as $type => $group)
                        <span class="text-xs text-hostal-muted">{{ $typeMap[$type] ?? $type }} <span class="font-bold text-hostal-text">{{ $group->count() }}</span></span>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5 auto-rows-fr">
    @foreach($rooms as $room)
        @php
            $href = null;
            if ($room->status === 'available') {
                $href = route('stays.create', ['room_id' => $room->id]);
            } elseif ($room->status === 'occupied' && $room->activeStay) {
                $href = route('stays.show', $room->activeStay->id);
            }
            
            $statusMap = [
                'available'   => ['bg' => 'bg-hostal-surface', 'border' => 'border-hostal-success', 'text' => 'text-hostal-success', 'label' => 'Disponible', 'variant' => 'success'],
                'occupied'    => ['bg' => 'bg-hostal-surface', 'border' => 'border-hostal-primary', 'text' => 'text-hostal-primary', 'label' => 'Ocupada', 'variant' => 'primary'],
                'cleaning'    => ['bg' => 'bg-hostal-surface', 'border' => 'border-hostal-warning', 'text' => 'text-hostal-warning', 'label' => 'Limpieza', 'variant' => 'warning'],
                'maintenance' => ['bg' => 'bg-hostal-surface', 'border' => 'border-hostal-danger', 'text' => 'text-hostal-danger', 'label' => 'Mantenimiento', 'variant' => 'danger']
            ];
            $ui = $statusMap[$room->status] ?? $statusMap['maintenance'];
            
            $typeMap = \App\Models\Setting::getRoomTypes();
        @endphp

        <div class="bg-hostal-surface border {{ $ui['border'] }} rounded-[14px] p-5 flex flex-col relative overflow-hidden group transition-all duration-300 {{ $href ? 'cursor-pointer hover:-translate-y-1 hover: hover:border-hostal-border hover:bg-hostal-surface' : '' }}"
            @if($href) onclick="window.location='{{ $href }}'" @endif>
            

            <div class="flex justify-between items-start mb-4">
                <span class="text-[34px] leading-none font-black text-hostal-text tracking-tight">{{ $room->number }}</span>
                <x-badge variant="{{ $ui['variant'] }}">{{ $ui['label'] }}</x-badge>
            </div>

            <div class="flex flex-col gap-2 mb-6 flex-1">
                <div class="flex items-center gap-2 text-xs font-semibold text-hostal-muted uppercase tracking-wider">
                    <i data-lucide="bed-double" class="w-4 h-4 text-hostal-muted"></i>
                    <span>{{ $typeMap[$room->type] ?? $room->type }}</span>
                    <span class="text-hostal-elevated">·</span>
                    <span>Piso {{ $room->floor }}</span>
                </div>
                <div class="text-sm font-semibold text-hostal-text mt-1">
                    S/ {{ number_format($room->price_per_night, 2) }} <span class="text-hostal-muted text-xs font-normal lowercase">/ noche</span>
                </div>
            </div>

            <div class="mt-auto space-y-2 z-10" onclick="event.stopPropagation()">
                @if($room->status === 'cleaning')
                    <form action="{{ route('rooms.status', $room) }}" method="POST" class="w-full">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="available">
                        <x-button type="submit" variant="warning" class="w-full !px-3 !py-2 !text-xs">
                            Limpieza Terminada
                        </x-button>
                    </form>
                @elseif($room->status === 'maintenance')
                    <form action="{{ route('rooms.status', $room) }}" method="POST" class="w-full">
                        @csrf @method('PATCH')
                        <input type="hidden" name="status" value="available">
                        <x-button type="submit" variant="danger" class="w-full !px-3 !py-2 !text-xs">
                            Finalizar Mantenimiento
                        </x-button>
                    </form>
                @endif

                @if(auth()->user()->isAdmin())
                    <x-button href="{{ route('rooms.edit', $room) }}" variant="secondary" class="w-full !px-3 !py-1.5 !text-xs opacity-0 group-hover:opacity-100 transition-opacity" icon="pencil">
                        Editar Configuración
                    </x-button>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endsection
