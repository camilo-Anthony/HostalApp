@props(['label', 'value', 'trend' => null, 'trendType' => 'up', 'trendText' => ''])

<div {{ $attributes->merge(['class' => 'bg-hostal-surface border border-hostal-border rounded-xl p-4 md:p-5 flex flex-col justify-between ']) }}>
    <div class="text-2xs md:text-xs text-hostal-muted uppercase tracking-wider font-semibold mb-2 truncate">
        {{ $label }}
    </div>
    
    <div class="text-2xl md:text-3xl font-extrabold text-hostal-text mb-1 flex items-center justify-between">
        <span class="truncate pr-2">{{ $value }}</span>
        
        @if ($trend)
            @if ($trendType === 'up')
                <span class="text-2xs md:text-xs text-hostal-success bg-hostal-success-soft px-1.5 py-0.5 rounded flex items-center gap-1 font-bold whitespace-nowrap">
                    <i data-lucide="trending-up" class="w-3 h-3"></i> {{ $trend }}
                </span>
            @elseif ($trendType === 'down')
                <span class="text-2xs md:text-xs text-hostal-danger bg-hostal-danger-soft px-1.5 py-0.5 rounded flex items-center gap-1 font-bold whitespace-nowrap">
                    <i data-lucide="trending-down" class="w-3 h-3"></i> {{ $trend }}
                </span>
            @endif
        @endif
    </div>
    
    <div class="text-xs md:text-xs text-hostal-muted truncate min-h-[16px]">
        @if ($trendText)
            {{ $trendText }}
        @else
            {{ $slot }}
        @endif
    </div>
</div>
