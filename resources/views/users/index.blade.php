@extends('layouts.app')
@section('title', 'Usuarios')
@section('header', 'Administración de Personal')

@section('actions')
    <div class="flex gap-2">
        <x-button href="{{ request()->has('show_all') ? route('users.index') : route('users.index', ['show_all' => 1]) }}" variant="secondary" icon="users">
            {{ request()->has('show_all') ? 'Ocultar Inactivos' : 'Ver Todos' }}
        </x-button>
        <x-button href="{{ route('users.create') }}" variant="primary" icon="plus">
            Nuevo Usuario
        </x-button>
    </div>
@endsection

@section('content')
<x-card noPadding>
    <div class="overflow-x-auto overflow-y-auto max-h-[65vh]">
        <table class="w-full text-left border-collapse">
            <thead class="sticky top-0 z-10">
                <tr class="bg-hostal-bg border-b border-hostal-border text-xs uppercase tracking-wider text-hostal-muted">
                    <th class="px-5 py-4 font-semibold">Nombre</th>
                    <th class="px-5 py-4 font-semibold">Usuario</th>
                    <th class="px-5 py-4 font-semibold text-center">Rol</th>
                    <th class="px-5 py-4 font-semibold text-center">Estado</th>
                    <th class="px-5 py-4 font-semibold">Último Acceso</th>
                    <th class="px-5 py-4 font-semibold text-right">Acciones</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-hostal-border text-sm">
                @forelse($users as $user)
                <tr class="hover:bg-hostal-elevated transition-colors">
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-hostal-primary-soft border border-hostal-primary flex items-center justify-center text-xs font-bold text-hostal-primary">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <span class="font-medium text-hostal-text">{{ $user->name }}</span>
                                @if($user->is_protected)
                                    <span class="text-2xs bg-hostal-warning-soft text-hostal-warning px-1.5 py-0.5 rounded font-bold ml-2 uppercase">Protegido</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3 text-hostal-muted font-mono text-sm">{{ $user->username }}</td>
                    <td class="px-5 py-3 text-center">
                        @if($user->role === 'admin')
                            <span class="text-2xs font-bold px-2 py-0.5 rounded bg-hostal-info-soft text-hostal-info uppercase">Admin</span>
                        @else
                            <span class="text-2xs font-bold px-2 py-0.5 rounded bg-hostal-primary-soft text-hostal-primary uppercase">Recepción</span>
                        @endif
                    </td>
                    <td class="px-5 py-3 text-center">
                        <x-badge variant="{{ $user->is_active ? 'success' : 'danger' }}">{{ $user->is_active ? 'Activo' : 'Inactivo' }}</x-badge>
                    </td>
                    <td class="px-5 py-3 text-hostal-muted text-xs">
                        {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Nunca' }}
                    </td>
                    <td class="px-5 py-3 text-right">
                        <div class="flex gap-1 justify-end">
                            <a href="{{ route('users.edit', $user) }}"
                               class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated transition-colors">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </a>
                            @if(!$user->is_protected)
                            <form action="{{ route('users.toggle-active', $user) }}" method="POST">
                                @csrf @method('PATCH')
                                <button type="submit"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-md bg-hostal-surface border border-hostal-border text-hostal-muted hover:text-hostal-{{ $user->is_active ? 'danger' : 'success' }} hover:bg-hostal-elevated transition-colors">
                                    <i data-lucide="{{ $user->is_active ? 'user-x' : 'user-check' }}" class="w-3.5 h-3.5"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-5 py-12 text-center text-hostal-muted">
                        <i data-lucide="users" class="w-8 h-8 text-hostal-border mb-3 mx-auto block"></i>
                        Sin usuarios registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-card>
@endsection
