@props(['variant' => 'default', 'icon' => null])

@php
    $baseClasses = 'inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-2xs md:text-xs font-bold uppercase tracking-wider border ';
    
    $variants = [
        'default' => 'bg-hostal-elevated text-hostal-muted border-hostal-border',
        'primary' => 'bg-hostal-primary text-hostal-on-primary border-hostal-primary',
        'accent' => 'bg-hostal-accent text-hostal-on-accent border-hostal-accent',
        'success' => 'bg-hostal-success text-hostal-on-success border-hostal-success',
        'danger' => 'bg-hostal-danger text-hostal-on-danger border-hostal-danger',
        'warning' => 'bg-hostal-warning text-hostal-on-warning border-hostal-warning',
        'info' => 'bg-hostal-info text-hostal-on-info border-hostal-info',
    ];

    $classes = $baseClasses . ($variants[$variant] ?? $variants['default']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <i data-lucide="{{ $icon }}" class="w-3 h-3 flex-shrink-0"></i>
    @endif
    {{ $slot }}
</span>
