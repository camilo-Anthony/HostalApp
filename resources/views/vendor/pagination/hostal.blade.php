@if ($paginator->hasPages())
    <nav class="flex flex-col sm:flex-row items-center justify-between gap-4 w-full">
        <!-- Pagination Meta Text -->
        <div class="text-sm text-hostal-muted order-2 sm:order-1">
            Mostrando del <span class="font-semibold text-hostal-text">{{ $paginator->firstItem() }}</span> al <span class="font-semibold text-hostal-text">{{ $paginator->lastItem() }}</span> de <span class="font-semibold text-hostal-text">{{ $paginator->total() }}</span> resultados
        </div>

        <!-- Pagination Controls -->
        <div class="flex items-center gap-1 order-1 sm:order-2">
            {{-- Previous Page Link --}}
            @if ($paginator->onFirstPage())
                <span class="px-2 py-1.5 rounded-md border border-hostal-border bg-hostal-bg text-hostal-muted opacity-50 cursor-not-allowed text-sm font-medium flex items-center justify-center">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="px-2 py-1.5 rounded-md border border-hostal-border bg-hostal-surface text-hostal-text hover:bg-hostal-elevated transition-colors text-sm font-medium flex items-center justify-center" title="Anterior">
                    <i data-lucide="chevron-left" class="w-4 h-4"></i>
                </a>
            @endif

            {{-- Pagination Elements --}}
            @foreach ($elements as $element)
                {{-- "Three Dots" Separator --}}
                @if (is_string($element))
                    <span class="px-3 py-1.5 rounded-md border border-hostal-border bg-hostal-bg text-hostal-muted cursor-default text-sm font-medium select-none">
                        {{ $element }}
                    </span>
                @endif

                {{-- Array Of Links --}}
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="px-3 py-1.5 rounded-md border border-hostal-primary bg-hostal-primary/20 text-hostal-primary text-sm font-bold shadow-sm select-none">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="px-3 py-1.5 rounded-md border border-hostal-border bg-hostal-surface text-hostal-text hover:bg-hostal-elevated transition-colors text-sm font-medium">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            {{-- Next Page Link --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="px-2 py-1.5 rounded-md border border-hostal-border bg-hostal-surface text-hostal-text hover:bg-hostal-elevated transition-colors text-sm font-medium flex items-center justify-center" title="Siguiente">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </a>
            @else
                <span class="px-2 py-1.5 rounded-md border border-hostal-border bg-hostal-bg text-hostal-muted opacity-50 cursor-not-allowed text-sm font-medium flex items-center justify-center">
                    <i data-lucide="chevron-right" class="w-4 h-4"></i>
                </span>
            @endif
        </div>
    </nav>
@endif
