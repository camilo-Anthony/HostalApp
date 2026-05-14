@extends('layouts.app')
@section('title', 'Operaciones - Configuración')
@section('header', 'Configuración de Operaciones')

@section('content')
<x-card>
    <form action="{{ route('settings.update') }}" method="POST">
        @csrf @method('PATCH')
        <h2 class="text-base font-bold text-hostal-text flex items-center gap-2 mb-6">
            <i data-lucide="settings" class="w-5 h-5 text-hostal-muted"></i> Reglas Operativas
        </h2>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @if(isset($settings['operations']))
                @foreach($settings['operations'] as $setting)
                    @if($setting->key === 'room.types')
                        @continue
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">
                            @if($setting->key === 'checkout.time')
                                Hora de Salida Oficial
                            @elseif($setting->key === 'checkin.time')
                                Hora de Entrada Oficial (Check-in)
                            @elseif($setting->key === 'checkin.threshold')
                                Corte de Madrugada (Night Audit)
                            @elseif($setting->key === 'checkout.penalty_time')
                                Límite para Penalidad por Late Check-out
                            @elseif($setting->key === 'reservation.expiration_hours')
                                Expiración de Reserva Impaga (horas)
                            @else
                                {{ ucwords(str_replace(['.', '_'], ' ', $setting->key)) }}
                            @endif
                        </label>
                        @if($setting->type === 'integer')
                            <input type="number" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                        @elseif(str_contains($setting->key, '.time'))
                            <input type="time" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"
                                   class="w-full max-w-[200px] bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                        @else
                            <input type="text" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}" placeholder="Ej: 12:00"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                        @endif
                        <p class="text-2xs text-hostal-muted mt-1">{{ $setting->description }}</p>
                    </div>
                @endforeach
            @endif
        </div>
        <div class="mt-6 flex justify-end border-t border-hostal-border pt-5">
            <x-button type="submit" variant="primary" icon="save">Guardar Operaciones</x-button>
        </div>
    </form>
</x-card>

{{-- Tipos de Habitación --}}
<x-card class="mt-6">
    <h2 class="text-base font-bold text-hostal-text flex items-center gap-2 mb-6">
        <i data-lucide="bed-double" class="w-5 h-5 text-hostal-muted"></i> Tipos de Habitación
    </h2>
    <p class="text-xs text-hostal-muted mb-5">Defina los tipos de habitación que maneja su establecimiento. No se puede eliminar un tipo si hay habitaciones usándolo.</p>

    {{-- Lista de tipos existentes --}}
    <div class="space-y-2 mb-6">
        @foreach($roomTypes as $slug => $label)
            <div class="flex items-center justify-between bg-hostal-bg border border-hostal-border rounded-lg px-4 py-3">
                <div class="flex items-center gap-3">
                    <span class="w-8 h-8 bg-hostal-surface rounded-md flex items-center justify-center">
                        <i data-lucide="bed-double" class="w-4 h-4 text-hostal-primary"></i>
                    </span>
                    <div>
                        <span class="text-sm font-semibold text-hostal-text">{{ $label }}</span>
                        <span class="text-2xs text-hostal-muted ml-2 font-mono">{{ $slug }}</span>
                    </div>
                    @php $roomCount = \App\Models\Room::where('type', $slug)->count(); @endphp
                    @if($roomCount > 0)
                        <x-badge variant="info">{{ $roomCount }} hab.</x-badge>
                    @endif
                </div>
                <div>
                    @if($roomCount === 0)
                        <form action="{{ route('settings.room-types.remove') }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.settings.room_type_delete_message', ['label' => $label]) }}', '{{ __('alerts.settings.room_type_delete_title') }}', () => $el.submit())">
                            @csrf @method('DELETE')
                            <input type="hidden" name="slug" value="{{ $slug }}">
                            <button type="submit" class="w-8 h-8 flex items-center justify-center rounded-md text-hostal-muted hover:text-hostal-danger hover:bg-hostal-danger/10 transition-colors" title="Eliminar tipo">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </form>
                    @else
                        <span class="text-2xs text-hostal-muted" title="En uso — no se puede eliminar">
                            <i data-lucide="lock" class="w-3.5 h-3.5 inline"></i>
                        </span>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Formulario para agregar nuevo tipo --}}
    <form action="{{ route('settings.room-types.add') }}" method="POST" class="border-t border-hostal-border pt-5">
        @csrf
        <h3 class="text-xs font-bold text-hostal-muted uppercase tracking-wider mb-3">Agregar Nuevo Tipo</h3>
        <div class="flex gap-3 items-end">
            <div class="flex-1">
                <label class="block text-2xs text-hostal-muted uppercase tracking-wider mb-1">Identificador (slug)</label>
                <input type="text" name="slug" required pattern="[a-z0-9_]+" placeholder="ej: familiar" title="Solo letras minúsculas, números y guion bajo"
                       class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
            </div>
            <div class="flex-1">
                <label class="block text-2xs text-hostal-muted uppercase tracking-wider mb-1">Nombre para Mostrar</label>
                <input type="text" name="label" required placeholder="ej: Familiar"
                       class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
            </div>
            <x-button type="submit" variant="primary" icon="plus">Agregar</x-button>
        </div>
        <p class="text-2xs text-hostal-muted mt-2">El slug es un identificador interno (ej: <code class="text-hostal-primary">vip</code>, <code class="text-hostal-primary">familiar</code>, <code class="text-hostal-primary">economica</code>). Use solo letras minúsculas y guion bajo.</p>
    </form>
</x-card>
@endsection
