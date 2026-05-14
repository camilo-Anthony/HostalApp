@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'icon' => null, 'href' => null])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 font-semibold transition-all duration-200 disabled:opacity-50 disabled:cursor-not-allowed whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-hostal-bg ';
    
    $sizes = [
        'md' => 'px-3 md:px-4 py-2 text-xs md:text-sm rounded-md md:rounded-lg',
        'sm' => 'px-2.5 py-1.5 text-xs rounded-md',
        'xs' => 'px-2 py-1 text-[10px] uppercase tracking-wider rounded-md',
        'icon' => 'w-8 h-8 rounded-md p-0 text-xs',
    ];

    $variants = [
        'primary' => 'bg-hostal-primary text-hostal-on-primary hover:saturate-150 border border-transparent shadow-sm',
        'accent' => 'bg-hostal-accent text-hostal-on-accent hover:saturate-150 border border-transparent shadow-sm',
        'secondary' => 'bg-hostal-surface text-hostal-text hover:bg-hostal-elevated border border-hostal-border shadow-sm',
        'danger' => 'bg-hostal-danger text-hostal-on-danger hover:saturate-110 border border-hostal-danger shadow-sm',
        'success' => 'bg-hostal-success text-hostal-on-success hover:saturate-110 border border-hostal-success shadow-sm',
        'ghost' => 'bg-transparent text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated border border-transparent',
    ];
    
    $classes = $baseClasses . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->has('target') ? '' : 'wire:navigate' }} {{ $attributes->merge(['class' => $classes]) }}>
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
