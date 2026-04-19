@props(['variant' => 'primary', 'type' => 'button', 'icon' => null, 'href' => null])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 px-3 md:px-4 py-2 text-xs md:text-sm font-semibold rounded-md md:rounded-lg transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-hostal-bg ';
    
    $variants = [
        'primary' => 'bg-hostal-primary text-white hover:saturate-150 border border-transparent shadow-sm',
        'secondary' => 'bg-hostal-surface text-hostal-text hover:bg-hostal-elevated border border-hostal-border shadow-sm',
        'danger' => 'bg-hostal-danger text-white hover:saturate-110 border border-hostal-danger shadow-sm',
        'success' => 'bg-hostal-success text-white hover:saturate-110 border border-hostal-success shadow-sm',
        'ghost' => 'bg-transparent text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated border border-transparent',
    ];
    
    $classes = $baseClasses . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if($icon)
            <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
        @endif
        {{ $slot }}
    </button>
@endif
