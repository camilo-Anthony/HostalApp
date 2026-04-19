@props(['variant' => 'default', 'icon' => null])

@php
    $baseClasses = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-2xs md:text-xs font-bold uppercase tracking-wider border ';
    
    $variants = [
        'default' => 'bg-hostal-elevated text-hostal-muted border-hostal-border',
        'primary' => 'bg-hostal-primary text-white border-hostal-primary',
        'success' => 'bg-hostal-success text-white border-hostal-success',
        'danger' => 'bg-hostal-danger text-white border-hostal-danger',
        'warning' => 'bg-hostal-warning text-white border-hostal-warning',
        'info' => 'bg-hostal-info text-white border-hostal-info',
    ];

    $classes = $baseClasses . ($variants[$variant] ?? $variants['default']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i data-lucide="{{ $icon }}" class="w-3 h-3 flex-shrink-0"></i>
    @endif
    {{ $slot }}
</span>
