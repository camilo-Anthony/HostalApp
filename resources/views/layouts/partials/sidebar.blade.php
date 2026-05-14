<!-- Sidebar -->
<aside 
    class="bg-hostal-bodybg md:bg-transparent flex flex-col md:relative fixed inset-y-0 left-0 z-50 h-full transition-[width,transform] duration-300 ease-in-out border-r border-hostal-border md:border-none"
    :class="{
        'w-64 translate-x-0': mobileMenuOpen,
        '-translate-x-full md:translate-x-0': !mobileMenuOpen,
        'md:w-56': !sidebarCollapsed,
        'md:w-16': sidebarCollapsed
    }"
>
    <!-- Sidebar Header -->
    <div class="px-4 py-4 md:py-3 mb-2 flex items-center md:gap-3 justify-between md:justify-start border-b border-hostal-border">
        <div class="flex items-center gap-3 w-full" :class="{'md:justify-center': sidebarCollapsed}">
            @php
                $sysLogo = \App\Models\Setting::getValue('business.logo');
                $sysName = \App\Models\Setting::getValue('business.name') ?: 'HostalApp';
                $sysInitial = $sysName ? strtoupper(substr($sysName, 0, 1)) : 'H';
            @endphp
            
            @if($sysLogo)
                <img src="{{ asset($sysLogo) }}" alt="Logo" class="w-8 h-8 flex-shrink-0 rounded object-contain bg-hostal-surface">
            @else
                <div class="w-8 h-8 flex-shrink-0 bg-hostal-primary text-hostal-on-primary rounded flex items-center justify-center font-extrabold text-sm">
                    {{ $sysInitial }}
                </div>
            @endif
            
            <span class="font-bold text-base truncate transition-opacity flex-1" x-show="!sidebarCollapsed || mobileMenuOpen">
                {{ $sysName }}
            </span>
            
            <!-- Theme Toggle -->
            <button @click="toggleTheme()" class="text-hostal-muted hover:text-hostal-text p-1.5 rounded-md hover:bg-hostal-elevated/50 transition-colors flex-shrink-0" x-show="!sidebarCollapsed || mobileMenuOpen" title="Cambiar Tema">
                <span x-show="theme === 'light'"><i data-lucide="moon" class="w-4 h-4"></i></span>
                <span x-show="theme === 'dark'"><i data-lucide="sun" class="w-4 h-4"></i></span>
            </button>
        </div>
        <!-- Close Mobile Menu Button -->
        <button @click="mobileMenuOpen = false" class="md:hidden text-hostal-muted hover:text-hostal-text">
            <i data-lucide="x" class="w-5 h-5"></i>
        </button>
    </div>

    <!-- Sidebar Navigation -->
    <nav id="sidebar-nav" class="flex-1 px-3 overflow-y-auto pb-4 space-y-1">
        @php
            $isAdmin = auth()->check() && auth()->user()->isAdmin();
            $navItems = [
                ['route' => 'dashboard', 'url' => route('dashboard'), 'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
                
                ['header' => 'Recepción'],
                ['route' => 'rooms.*', 'url' => route('rooms.index'), 'icon' => 'bed-double', 'label' => 'Habitaciones'],
                ['route' => 'stays.*', 'url' => route('stays.index'), 'icon' => 'user-check', 'label' => 'Estadías en Curso'],
                ['route' => 'reservations.*', 'url' => route('reservations.index'), 'icon' => 'calendar-check', 'label' => 'Reservas'],
                
                ['header' => 'Tienda y Finanzas'],
                ['route' => 'cash-register.*', 'url' => route('cash-register.index'), 'icon' => 'wallet', 'label' => 'Caja Diaria'],

                ['route' => 'sales.*', 'url' => route('sales.index'), 'icon' => 'shopping-cart', 'label' => 'Ventas POS'],
                ['route' => 'products.*', 'url' => route('products.index'), 'icon' => 'package', 'label' => 'Insumos'],
                ['route' => 'receipts.*', 'url' => route('receipts.index'), 'icon' => 'receipt', 'label' => 'Comprobantes'],
                
                ['header' => 'Administración', 'admin' => true],
                ['route' => 'users.*', 'url' => route('users.index'), 'icon' => 'users', 'label' => 'Usuarios', 'admin' => true],
                ['route' => 'alerts.*', 'url' => route('alerts.index'), 'icon' => 'bell', 'label' => 'Alertas', 'admin' => true],
                ['route' => 'audit.*', 'url' => route('audit.index'), 'icon' => 'shield', 'label' => 'Auditoria', 'admin' => true],
                
                ['header' => 'Ajustes', 'admin' => true],
                ['route' => 'settings.business', 'url' => route('settings.business'), 'icon' => 'building', 'label' => 'Negocio', 'admin' => true],
                ['route' => 'settings.operations', 'url' => route('settings.operations'), 'icon' => 'sliders-horizontal', 'label' => 'Operaciones', 'admin' => true],
                ['route' => 'settings.integrations', 'url' => route('settings.integrations'), 'icon' => 'plug', 'label' => 'Integraciones', 'admin' => true],
            ];
        @endphp

        @foreach($navItems as $item)
            @if(isset($item['admin']) && $item['admin'] && !$isAdmin)
                @continue
            @endif

            @if(isset($item['header']))
                <div class="px-3 pb-1 pt-4 text-2xs font-bold text-hostal-muted uppercase tracking-wider transition-opacity" x-show="!sidebarCollapsed || mobileMenuOpen">
                    {{ $item['header'] }}
                </div>
            @else
                @php
                    $isActive = request()->routeIs($item['route']);
                @endphp
                <a href="{{ $item['url'] }}" wire:navigate.hover 
                   x-on:mouseenter="if(sidebarCollapsed && !mobileMenuOpen) $dispatch('show-tooltip', { text: '{{ $item['label'] }}', rect: $el.getBoundingClientRect() })" 
                   x-on:mouseleave="$dispatch('hide-tooltip')"
                   class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap {{ $isActive ? 'bg-hostal-primary/10 text-hostal-primary font-bold shadow-sm' : 'text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated' }}"
                   :class="{'justify-center px-0': sidebarCollapsed && !mobileMenuOpen}">
                    <i data-lucide="{{ $item['icon'] }}" class="w-5 h-5 flex-shrink-0"></i>
                    <span class="transition-opacity" x-show="!sidebarCollapsed || mobileMenuOpen">{{ $item['label'] }}</span>
                </a>
            @endif
        @endforeach
    </nav>

    <!-- Sidebar Footer -->
    @auth
    <div class="p-3 mt-auto border-t border-hostal-border">
        <div class="flex items-center gap-3" :class="{'justify-center': sidebarCollapsed && !mobileMenuOpen}">
            <div class="w-8 h-8 flex-shrink-0 rounded-full bg-hostal-primary/10 text-hostal-primary flex items-center justify-center font-bold text-sm border border-hostal-primary/20 cursor-default"
                 x-on:mouseenter="if(sidebarCollapsed && !mobileMenuOpen) $dispatch('show-tooltip', { text: '{{ auth()->user()->name }}', rect: $el.getBoundingClientRect() })" 
                 x-on:mouseleave="$dispatch('hide-tooltip')">
                {{ substr(auth()->user()->name, 0, 1) }}
            </div>
            <div class="flex-1 min-w-0 truncate" x-show="!sidebarCollapsed || mobileMenuOpen">
                <span class="text-sm font-semibold text-hostal-text block truncate leading-tight">{{ auth()->user()->name }}</span>
                <span class="text-2xs text-hostal-muted uppercase tracking-wider">{{ auth()->user()->role }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0 flex-shrink-0" x-show="!sidebarCollapsed || mobileMenuOpen">
                @csrf
                <button type="submit" class="text-hostal-muted hover:text-hostal-danger p-1.5 rounded-md hover:bg-hostal-danger/10 transition-colors" title="Cerrar Sesion">
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                </button>
            </form>
        </div>
    </div>
    @endauth
</aside>
