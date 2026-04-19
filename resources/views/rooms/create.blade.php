@extends('layouts.app')
@section('title', 'Nueva Habitación')
@section('header', 'Nueva Habitación')

@section('content')
<div class="max-w-2xl mx-auto">
    <x-card title="Detalles de Habitación">
        <form action="{{ route('rooms.store') }}" method="POST">
            @csrf
            
            <div class="mb-6">
                @include('rooms._form')
            </div>

            <div class="flex items-center gap-3 pt-5 border-t border-hostal-border mt-4">
                <x-button type="submit" variant="primary">
                    Crear Habitación
                </x-button>
                <x-button href="{{ route('rooms.index') }}" variant="ghost">
                    Cancelar
                </x-button>
            </div>
        </form>
    </x-card>
</div>
@endsection
