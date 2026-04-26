@extends('layouts.app')
@section('title', 'Editar Usuario')
@section('header')
<div class="flex items-center gap-2">
    <a href="{{ route('users.index') }}" class="text-hostal-muted hover:text-hostal-text transition-colors">Usuarios</a>
    <i data-lucide="chevron-right" class="w-4 h-4 text-hostal-muted"></i>
    <span>Editar: {{ $user->name }}</span>
</div>
@endsection

@section('content')
<div class="max-w-lg mx-auto">
    <x-card title="Editar Credenciales">
        <form action="{{ route('users.update', $user) }}" method="POST">
            @csrf @method('PUT')
            @include('users._form', ['user' => $user])
            <div class="flex gap-3 mt-6 pt-4 border-t border-hostal-border">
                <x-button type="submit" variant="primary" class="flex-1" icon="save">Guardar Cambios</x-button>
                <x-button href="{{ route('users.index') }}" variant="secondary">Cancelar</x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
