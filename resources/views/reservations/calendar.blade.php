@extends('layouts.app')
@section('title', 'Calendario de Ocupación')
@section('header', 'Calendario Resumen')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ route('reservations.create') }}" variant="primary" icon="plus">
            Nueva Reserva
        </x-button>
    </div>
@endsection

@section('content')
@php
    $days = [];
    $current = $startDate->copy();
    while($current <= $endDate) {
        $days[] = $current->copy();
        $current->addDay();
    }
    $prevMonth = $month->copy()->subMonth()->format('Y-m');
    $nextMonth = $month->copy()->addMonth()->format('Y-m');
    $monthNames = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
    $monthLabel = $monthNames[$month->month - 1] . ' ' . $month->year;
    $colWidth = 56;
    $roomColWidth = 80;
@endphp

<style>
    /* Estilos exclusivos del calendario */
    .cal-wrapper { }
    .cal-header {
        padding: 16px 20px;
        border-bottom: 1px solid var(--color-hostal-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: var(--color-hostal-surface);
    }
    .cal-body {
        display: flex;
        overflow: hidden; /* Marco estático */
    }
    .cal-rooms {
        flex: 0 0 {{ $roomColWidth }}px;
        border-right: 2px solid var(--color-hostal-border);
        background: var(--color-hostal-bg);
        z-index: 2;
    }
    .cal-rooms-header {
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        color: var(--color-hostal-muted);
        border-bottom: 1px solid var(--color-hostal-border);
        background: var(--color-hostal-surface);
    }
    .cal-room-cell {
        height: 52px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: 15px;
        border-bottom: 1px solid var(--color-hostal-border);
        color: var(--color-hostal-text);
    }
    .cal-scroll {
        flex: 1;
        overflow-x: auto;
        overflow-y: hidden;
        min-width: 0;
        cursor: grab;
        -webkit-overflow-scrolling: touch;
        background: var(--color-hostal-bg);
    }
    .cal-scroll:active {
        cursor: grabbing;
    }
    .cal-scroll::-webkit-scrollbar {
        height: 8px;
    }
    .cal-scroll::-webkit-scrollbar-thumb {
        background: var(--color-hostal-border);
        border-radius: 4px;
    }
    .cal-grid {
        display: inline-block;
        width: {{ count($days) * $colWidth }}px;
    }
    .cal-row {
        display: flex;
    }
    .cal-day-header {
        flex: 0 0 {{ $colWidth }}px;
        height: 52px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-size: 11px;
        border-bottom: 1px solid var(--color-hostal-border);
        border-right: 1px solid var(--color-hostal-border);
        background: var(--color-hostal-surface);
    }
    .cal-day-header.today {
        background: color-mix(in srgb, var(--primary) 15%, transparent);
        border-bottom: 2px solid var(--color-hostal-primary);
        color: var(--color-hostal-accent);
    }
    .cal-day-header.sunday {
        color: var(--color-hostal-danger);
    }
    .cal-cell {
        flex: 0 0 {{ $colWidth }}px;
        height: 52px;
        border-bottom: 1px solid var(--color-hostal-border);
        border-right: 1px solid var(--color-hostal-border);
        padding: 4px;
    }
    .cal-cell.today {
        background: color-mix(in srgb, var(--primary) 15%, transparent);
        opacity: 0.6;
    }
    .cal-occupied {
        width: 100%;
        height: 100%;
        background: color-mix(in srgb, var(--danger) 15%, transparent);
        border-left: 4px solid var(--color-hostal-danger);
        border-radius: 4px;
        position: relative;
    }
    /* Estilo rústico de rayado diagonal para bloqueos */
    .cal-occupied::after {
        content: "";
        position: absolute;
        inset: 0;
        background: repeating-linear-gradient(
          -45deg,
          rgba(239, 68, 68, 0.1),
          rgba(239, 68, 68, 0.1) 4px,
          transparent 4px,
          transparent 8px
        );
        border-radius: 4px;
    }
</style>

<x-card noPadding class="cal-wrapper border-hostal-border overflow-hidden">
    {{-- Navegación de Mes --}}
    <div class="cal-header">
        <div class="flex items-center gap-2">
            <x-button href="{{ route('reservations.calendar', ['month' => $prevMonth]) }}" variant="secondary" class="!px-3 !py-1 text-lg">‹</x-button>
            <h3 class="m-0 text-base font-bold text-center min-w-48 tracking-wide text-hostal-text uppercase">{{ $monthLabel }}</h3>
            <x-button href="{{ route('reservations.calendar', ['month' => $nextMonth]) }}" variant="secondary" class="!px-3 !py-1 text-lg">›</x-button>
        </div>
        <x-button href="{{ route('reservations.calendar') }}" variant="secondary">
            <i data-lucide="calendar" class="w-4 h-4 mr-2"></i> Hoy
        </x-button>
    </div>

    {{-- Cuerpo Calendario --}}
    <div class="cal-body">
        {{-- Columna Habitaciones --}}
        <div class="cal-rooms">
            <div class="cal-rooms-header">Hab.</div>
            @foreach($rooms as $room)
                <div class="cal-room-cell">{{ $room->number }}</div>
            @endforeach
        </div>

        {{-- Scrollable Grid --}}
        <div class="cal-scroll" id="calScroll">
            <div class="cal-grid">
                {{-- Fechas --}}
                <div class="cal-row">
                    @foreach($days as $day)
                    <div class="cal-day-header {{ $day->isToday() ? 'today' : '' }} {{ $day->isSunday() ? 'sunday' : '' }}" {{ $day->isToday() ? 'data-today' : '' }}>
                        <span class="font-bold text-sm {{ $day->isToday() ? 'text-hostal-text' : '' }}">{{ $day->format('d') }}</span>
                        <span class="font-semibold text-2xs uppercase tracking-wider {{ $day->isToday() ? 'text-hostal-info' : 'text-hostal-muted' }}">{{ strtoupper(substr($day->locale('es')->dayName, 0, 3)) }}</span>
                    </div>
                    @endforeach
                </div>

                {{-- Celdas --}}
                @foreach($rooms as $room)
                <div class="cal-row">
                    @foreach($days as $day)
                        @php
                            $fromDay = $day->format('Y-m-d');
                            $toDay = $day->copy()->addDay()->format('Y-m-d');
                            $conflict = app(\App\Services\AvailabilityService::class)->hasConflict($room->id, $fromDay, $toDay);
                        @endphp
                    <div class="cal-cell {{ $day->isToday() ? 'today' : '' }}">
                        @if($conflict)
                            <div class="cal-occupied" title="Ocupado / Reservado"></div>
                        @else
                            <div class="w-full h-full hover:bg-hostal-elevated cursor-pointer rounded transition-colors" title="Libre - Crear Reserva" onclick="window.location='{{ route('reservations.create', ['from' => $day->format('Y-m-d'), 'to' => $day->copy()->addDay()->format('Y-m-d')]) }}'"></div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endforeach
            </div>
        </div>
    </div>
</x-card>

{{-- Lógica de arrastrar para scroll --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const el = document.getElementById('calScroll');
        let isDown = false, startX, scrollLeft;

        el.addEventListener('mousedown', (e) => {
            isDown = true;
            el.classList.add('cursor-grabbing');
            startX = e.pageX - el.offsetLeft;
            scrollLeft = el.scrollLeft;
        });
        el.addEventListener('mouseleave', () => { isDown = false; el.classList.remove('cursor-grabbing'); });
        el.addEventListener('mouseup', () => { isDown = false; el.classList.remove('cursor-grabbing'); });
        el.addEventListener('mousemove', (e) => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - el.offsetLeft;
            const walk = (x - startX) * 2; // Multiplicador de velocidad
            el.scrollLeft = scrollLeft - walk;
        });

        // Auto-scroll al día de hoy para que se posicione centrado
        setTimeout(() => {
            const t = el.querySelector('[data-today]');
            if (t) el.scrollLeft = t.offsetLeft - (el.offsetWidth / 2) + 28;
        }, 100);
    });
</script>
@endsection