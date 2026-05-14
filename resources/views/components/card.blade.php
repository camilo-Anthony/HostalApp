@props(['title' => false, 'padding' => 'p-4 md:p-6', 'noPadding' => false])

<div {{ $attributes->merge(['class' => 'bg-hostal-surface border border-hostal-border shadow-sm rounded-lg md:rounded-xl overflow-clip flex flex-col transition-shadow duration-300']) }}>
    @if ($title || isset($headerActions))
        <div class="px-4 md:px-5 py-3 md:py-4 border-b border-hostal-border flex flex-col sm:flex-row justify-between items-start sm:items-center bg-hostal-bg gap-3">
            @if($title)
                <h3 class="text-sm font-bold text-hostal-text">{{ $title }}</h3>
            @endif
            @isset($headerActions)
                <div class="flex items-center gap-2 w-full sm:w-auto overflow-x-auto pb-1 sm:pb-0">
                    {{ $headerActions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $noPadding ? '' : $padding }} flex-1 relative">
        {{ $slot }}
    </div>
    
    @isset($footer)
        <div class="px-4 md:px-5 py-3 border-t border-hostal-border bg-hostal-surface text-xs text-hostal-muted flex items-center justify-between">
            {{ $footer }}
        </div>
    @endisset
</div>
