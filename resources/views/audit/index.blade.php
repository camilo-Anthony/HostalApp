@extends('layouts.app')
@section('title', 'Auditoría')
@section('header', 'Registro de Auditoría del Sistema')

@section('content')
{{-- Filtros --}}
<x-card class="mb-6">
    <form action="{{ route('audit.index') }}" method="GET" class="flex gap-3 items-end flex-wrap">
        <div class="flex-1 min-w-[150px]">
            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Módulo</label>
            <div class="relative">
                <select name="module" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                    <option value="">Todos los módulos</option>
                    @foreach($modules as $mod)
                        <option value="{{ $mod }}" {{ request('module') === $mod ? 'selected' : '' }}>{{ ucfirst($mod) }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
            </div>
        </div>
        <div class="flex-1 min-w-[150px]">
            <label class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Usuario</label>
            <div class="relative">
                <select name="user_id" class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2 text-sm text-hostal-text appearance-none">
                    <option value="">Todos los usuarios</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
            </div>
        </div>
        <x-button type="submit" variant="secondary" icon="search" class="h-[38px]">Filtrar</x-button>
        @if(request()->hasAny(['module', 'user_id']))
            <a href="{{ route('audit.index') }}" class="text-xs text-hostal-muted hover:text-hostal-text transition-colors px-2 py-2">Limpiar</a>
        @endif
    </form>
</x-card>

{{-- Tabla --}}
<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">Fecha</th>
                    <th class="px-5 py-4 font-semibold">Usuario</th>
                    <th class="px-5 py-4 font-semibold text-center">Acción</th>
                    <th class="px-5 py-4 font-semibold">Módulo</th>
                    <th class="px-5 py-4 font-semibold">Detalles</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($logs as $log)
                <tr class="hover:bg-hostal-elevated transition-colors">
                    <td class="px-5 py-3 text-hostal-muted whitespace-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                    <td class="px-5 py-3 text-hostal-text font-medium">{{ $log->user?->name ?? 'Sistema' }}</td>
                    @php
                        $actionMap = [
                            'created' => ['Creó Registro', 'bg-hostal-primary-soft text-hostal-primary'],
                            'updated' => ['Actualizó', 'bg-hostal-info-soft text-hostal-info'],
                            'toggled_active' => ['Cambió Estado', 'bg-hostal-surface text-hostal-text border border-hostal-border'],
                            'receipt_issued' => ['Emitió CPE', 'bg-hostal-primary-soft text-hostal-primary'],
                            'receipt_annulled' => ['Anuló CPE', 'bg-hostal-danger-soft text-hostal-danger'],
                            'payment_registered' => ['Registró Pago', 'bg-hostal-success-soft text-hostal-success'],
                            'sale_created' => ['Registró Venta', 'bg-hostal-primary-soft text-hostal-primary'],
                            'check_in' => ['Entrada', 'bg-hostal-success-soft text-hostal-success'],
                            'check_out' => ['Salida', 'bg-hostal-danger-soft text-hostal-danger'],
                            'extend_stay' => ['Extendió Estadía', 'bg-hostal-info-soft text-hostal-info'],
                            'cash_opened' => ['Abrió Caja', 'bg-hostal-success-soft text-hostal-success'],
                            'cash_closed' => ['Cerró Caja', 'bg-hostal-danger-soft text-hostal-danger'],
                        ];
                        $act = strtolower($log->action);
                        $label = $actionMap[$act][0] ?? strtoupper($act);
                        $badgeClass = $actionMap[$act][1] ?? 'bg-hostal-surface text-hostal-text border border-hostal-border';
                    @endphp
                    <td class="px-5 py-3 text-center">
                        <span class="text-2xs uppercase font-bold px-2 py-0.5 rounded {{ $badgeClass }}">{{ $label }}</span>
                    </td>
                    <td class="px-5 py-3 text-hostal-text capitalize">{{ $log->module }}</td>
                    <td class="px-5 py-3 text-xs max-w-[350px] whitespace-normal leading-relaxed">
                        @if($log->new_values)
                            @foreach($log->new_values as $k => $v)
                                @if(!in_array($k, ['created_at', 'updated_at', 'password']))
                                    <span class="text-hostal-muted">{{ str_replace('_', ' ', ucfirst($k)) }}:</span>
                                    <strong class="text-hostal-text">
                                        @if(is_bool($v)) {{ $v ? 'Sí' : 'No' }}
                                        @else {{ is_array($v) ? 'Datos múltiples' : $v }}
                                        @endif
                                    </strong><br>
                                @endif
                            @endforeach
                        @else
                            <span class="text-hostal-muted">—</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-5 py-12 text-center text-hostal-muted">
                        <i data-lucide="shield" class="w-8 h-8 text-hostal-border mb-3 mx-auto block"></i>
                        No hay registros de auditoría.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>

@if($logs->hasPages())
<div class="mt-4">{{ $logs->withQueryString()->links() }}</div>
@endif
@endsection
