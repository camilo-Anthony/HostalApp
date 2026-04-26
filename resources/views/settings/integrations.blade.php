@extends('layouts.app')
@section('title', 'Integraciones - Configuración')
@section('header', 'Configuración de Integraciones')

@section('content')
<x-card>
    <form action="{{ route('settings.update') }}" method="POST">
        @csrf @method('PATCH')
        <div class="flex justify-between items-start mb-6">
            <h2 class="text-base font-bold text-hostal-text flex items-center gap-2">
                <i data-lucide="plug" class="w-5 h-5 text-hostal-muted"></i> Integraciones y API
            </h2>
            @if(isset($settings['integrations']) && $settings['integrations']->where('key', 'api.global_token')->count() > 0)
            <button type="submit" form="form-regenerate-token" class="text-xs text-hostal-danger hover:saturate-150 transition-colors flex items-center gap-1">
                <i data-lucide="refresh-cw" class="w-3 h-3"></i> Revocar & Regenerar Token
            </button>
            @endif
        </div>
        
        <div class="space-y-5">
            @if(isset($settings['integrations']))
                @foreach($settings['integrations'] as $setting)
                    @if($setting->key === 'api.global_token')
                        <div class="bg-hostal-bg border border-hostal-primary rounded-xl p-5">
                            <label class="block text-xs font-bold text-hostal-primary uppercase tracking-wider mb-2">API Token Centralizada (B2B)</label>
                            <input type="text" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}" readonly
                                   class="w-full bg-hostal-surface border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text font-mono cursor-not-allowed">
                            <p class="text-xs text-hostal-muted mt-2 leading-relaxed">
                                {{ $setting->description }}<br>
                                Añada esto en cabeceras de servidor externo: <code class="text-hostal-primary font-mono text-2xs">Authorization: Bearer THE_TOKEN</code>
                            </p>
                        </div>
                    @else
                        <div>
                            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">{{ ucwords(str_replace(['.', '_'], ' ', $setting->key)) }}</label>
                            <input type="text" name="settings[{{ $setting->key }}]" value="{{ $setting->value }}"
                                   class="w-full max-w-md bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
                            <p class="text-2xs text-hostal-muted mt-1">{{ $setting->description }}</p>
                        </div>
                    @endif
                @endforeach
            @endif
        </div>
        <div class="mt-6 flex justify-end border-t border-hostal-border pt-5">
            <x-button type="submit" variant="primary" icon="save">Guardar Integraciones</x-button>
        </div>
    </form>
</x-card>

@if(isset($settings['integrations']) && $settings['integrations']->where('key', 'api.global_token')->count() > 0)
<form id="form-regenerate-token" action="{{ route('settings.regenerate-token') }}" method="POST" x-data @submit.prevent="$store.confirmModal.show('{{ __('alerts.settings.token_regenerate_message') }}', '{{ __('alerts.settings.token_regenerate_title') }}', () => $el.submit())">
    @csrf @method('PATCH')
</form>
@endif
@endsection
