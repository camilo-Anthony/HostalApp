@extends('layouts.app')
@section('title', 'Negocio - Configuración')
@section('header', 'Configuración de Negocio')

@section('content')
<x-card>
    <form action="{{ route('settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf @method('PATCH')
        <div class="flex justify-between items-start mb-6">
            <h2 class="text-base font-bold text-hostal-text flex items-center gap-2">
                <i data-lucide="building" class="w-5 h-5 text-hostal-muted"></i> Información del Negocio
            </h2>
            @if(isset($settings['business']) && $settings['business']->where('key', 'business.logo')->first()?->value)
            <button type="submit" form="form-remove-logo" class="text-xs text-hostal-danger hover:saturate-150 transition-colors flex items-center gap-1">
                <i data-lucide="trash" class="w-3 h-3"></i> Eliminar Logo
            </button>
            @endif
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @if(isset($settings['business']))
                @foreach($settings['business'] as $setting)
                    @if($setting->key === 'business.logo')
                        <div class="col-span-full pb-5 mb-5 border-b border-hostal-border">
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-2">Logotipo</label>
                            <div class="flex items-center gap-5">
                                <div class="w-20 h-20 bg-hostal-bg border border-hostal-border rounded-xl flex items-center justify-center overflow-hidden">
                                    @if($setting->value)
                                        <img src="{{ asset($setting->value) }}" alt="Logo" class="max-w-full max-h-full object-contain">
                                    @else
                                        <i data-lucide="image" class="w-8 h-8 text-hostal-muted"></i>
                                    @endif
                                </div>
                                <div class="flex-1">
                                    <input type="file" name="logo" accept="image/*"
                                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:text-xs file:bg-hostal-surface file:text-hostal-text">
                                    <p class="text-2xs text-hostal-muted mt-1">{{ $setting->description }}</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">{{ ucwords(str_replace(['.', '_'], ' ', $setting->key)) }}</label>
                            <input type="text" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"
                                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                            <p class="text-2xs text-hostal-muted mt-1">{{ $setting->description }}</p>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>
        <div class="mt-6 flex justify-end border-t border-hostal-border pt-5">
            <x-button type="submit" variant="primary" icon="save">Guardar Negocio</x-button>
        </div>
    </form>
</x-card>

@if(isset($settings['business']) && $settings['business']->where('key', 'business.logo')->first()?->value)
<form id="form-remove-logo" action="{{ route('settings.remove-logo') }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.settings.logo_delete_message') }}', '{{ __('alerts.settings.logo_delete_title') }}', () => $el.submit())">
    @csrf @method('DELETE')
</form>
@endif
@endsection
