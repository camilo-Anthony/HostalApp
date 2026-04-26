<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'HostalApp')</title>
    
    <!-- Theme Init Script (Prevent Flicker) -->
    <script>
        (function() {
            try {
                var theme = localStorage.getItem('theme');
                if (theme === 'light') {
                    document.documentElement.classList.add('light');
                }
            } catch (e) {}
        })();
    </script>

    <!-- Lucide Icons - pinned version for stability -->
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>


    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body 
    class="bg-hostal-bodybg text-hostal-text antialiased h-dvh flex flex-col p-0 md:p-3 overflow-hidden"
    x-data="{ 
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true', 
        mobileMenuOpen: false,
        theme: localStorage.getItem('theme') || 'dark',
        toggleTheme() {
            const html = document.documentElement;
            html.classList.add('disable-transitions');
            this.theme = this.theme === 'light' ? 'dark' : 'light';
            localStorage.setItem('theme', this.theme);
            if (this.theme === 'light') {
                html.classList.add('light');
            } else {
                html.classList.remove('light');
            }
            html.offsetHeight; /* force repaint */
            html.classList.remove('disable-transitions');
        }
    }"
    x-init="
        $watch('sidebarCollapsed', val => localStorage.setItem('sidebarCollapsed', val));
        if (localStorage.getItem('sidebarCollapsed') === null && window.innerWidth < 1024) sidebarCollapsed = true;
    "
>
    <div class="flex flex-1 gap-0 md:gap-3 h-full relative">
        
        <!-- Mobile Sidebar Overlay -->
        <div 
            x-show="mobileMenuOpen" 
            x-transition.opacity 
            class="fixed inset-0 bg-hostal-bodybg z-40 md:hidden"
            @click="mobileMenuOpen = false"
            style="display: none;"
        ></div>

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
            <div class="px-4 py-4 md:py-3 mb-2 flex items-center md:gap-3 justify-between md:justify-start">
                <div class="flex items-center gap-3 w-full" :class="{'md:justify-center': sidebarCollapsed}">
                    @php
                        $sysLogo = \App\Models\Setting::getValue('business.logo');
                        $sysName = \App\Models\Setting::getValue('business.name') ?: 'HostalApp';
                        $sysInitial = $sysName ? strtoupper(substr($sysName, 0, 1)) : 'H';
                    @endphp
                    
                    @if($sysLogo)
                        <img src="{{ asset($sysLogo) }}" alt="Logo" class="w-8 h-8 flex-shrink-0 rounded object-contain bg-white">
                    @else
                        <div class="w-8 h-8 flex-shrink-0 bg-hostal-primary text-white rounded flex items-center justify-center font-extrabold text-sm">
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
            <nav id="sidebar-nav" class="flex-1 px-3 overflow-x-hidden overflow-y-auto pb-4 space-y-1">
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
                        <a href="{{ $item['url'] }}" wire:navigate.hover class="flex items-center gap-3 px-3 py-2 rounded-md text-sm font-medium transition-colors whitespace-nowrap {{ $isActive ? 'bg-hostal-primary text-white' : 'text-hostal-muted hover:text-hostal-text hover:bg-hostal-elevated' }}"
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
                    <div class="w-8 h-8 flex-shrink-0 rounded-full bg-hostal-primary-soft text-hostal-primary flex items-center justify-center font-bold text-sm border border-hostal-primary/20">
                        {{ substr(auth()->user()->name, 0, 1) }}
                    </div>
                    <div class="flex-1 min-w-0 truncate" x-show="!sidebarCollapsed || mobileMenuOpen">
                        <span class="text-sm font-semibold text-hostal-text block truncate leading-tight">{{ auth()->user()->name }}</span>
                        <span class="text-2xs text-hostal-muted uppercase tracking-wider">{{ auth()->user()->role }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="m-0 flex-shrink-0" x-show="!sidebarCollapsed || mobileMenuOpen">
                        @csrf
                        <button type="submit" class="text-hostal-muted hover:text-hostal-danger p-1.5 rounded-md hover:bg-hostal-danger-soft transition-colors" title="Cerrar Sesion">
                            <i data-lucide="log-out" class="w-4 h-4"></i>
                        </button>
                    </form>
                </div>
            </div>
            @endauth
        </aside>

        <!-- Main Workspace (Framed Container) -->
        <main class="flex-1 bg-hostal-bg md:rounded-xl md:border border-hostal-border flex flex-col overflow-hidden relative transition-all duration-300 min-w-0">
            
            <!-- Topbar -->
            <header class="px-4 md:px-6 py-4 border-b border-hostal-border flex items-center justify-between bg-hostal-bg">
                <div class="flex items-center gap-3">
                    <!-- Mobile Menu Toggle -->
                    <button @click="mobileMenuOpen = true" class="md:hidden text-hostal-muted hover:text-hostal-text">
                        <i data-lucide="menu" class="w-5 h-5"></i>
                    </button>
                    <!-- Desktop Sidebar Toggle -->
                    <button @click="sidebarCollapsed = !sidebarCollapsed" class="hidden md:flex items-center justify-center border border-hostal-border rounded-md text-hostal-muted w-8 h-8 hover:bg-hostal-elevated/50 hover:text-hostal-text transition-colors">
                        <i data-lucide="chevron-left" class="w-4 h-4 transition-transform duration-300" :class="{'rotate-180': sidebarCollapsed}"></i>
                    </button>
                    
                    <h1 class="text-base font-semibold text-hostal-text">@yield('header', 'Dashboard')</h1>
                </div>

                <div class="flex items-center gap-3">
                    @yield('actions')
                </div>
            </header>

            <!-- Main Content Area -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6 bg-transparent">
                {{-- Global Flash Messages (Auto-dismissing Solid) --}}
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" 
                         x-transition:leave="transition ease-in duration-500" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="mb-6 p-4 rounded-xl bg-hostal-success text-white flex items-center justify-between gap-3 animate-fade-in shadow-xl">
                        <div class="flex items-center gap-3">
                            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0"></i>
                            <span class="text-sm font-bold">{{ session('success') }}</span>
                        </div>
                        <button @click="show = false" class="text-hostal-text/70 hover:text-hostal-text transition-colors">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 10000)" 
                         x-transition:leave="transition ease-in duration-500" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="mb-6 p-4 rounded-xl bg-hostal-danger text-white flex items-center justify-between gap-3 animate-fade-in shadow-xl">
                        <div class="flex items-center gap-3">
                            <i data-lucide="alert-circle" class="w-5 h-5 flex-shrink-0"></i>
                            <span class="text-sm font-bold">{{ session('error') }}</span>
                        </div>
                        <button @click="show = false" class="text-hostal-text/70 hover:text-hostal-text transition-colors">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @if(session('warning'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 10000)" 
                         x-transition:leave="transition ease-in duration-500" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="mb-6 p-4 rounded-xl bg-hostal-warning text-white flex items-center justify-between gap-3 animate-fade-in shadow-xl">
                        <div class="flex items-center gap-3">
                            <i data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0"></i>
                            <span class="text-sm font-bold">{{ session('warning') }}</span>
                        </div>
                        <button @click="show = false" class="text-hostal-text/70 hover:text-hostal-text transition-colors">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @if($errors->any())
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:leave="transition ease-in duration-500" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                         class="mb-6 p-4 rounded-xl bg-hostal-danger text-white flex items-center justify-between gap-3 animate-fade-in shadow-xl">
                        <div class="flex items-center gap-3 w-full">
                            <i data-lucide="alert-octagon" class="w-5 h-5 flex-shrink-0 mt-0.5 self-start"></i>
                            <div class="flex-1">
                                <span class="text-sm font-bold block mb-1">Por favor corrige los siguientes errores:</span>
                                <ul class="list-disc list-inside text-xs space-y-0.5 opacity-90">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button @click="show = false" class="text-hostal-text/70 hover:text-hostal-text transition-colors self-start mt-0.5">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif

                @yield('content')
            </div>

        </main>
    </div>

    <!-- Global Confirm Modal -->
    <x-global-confirm />

    <!-- Initialize Lucide Icons & Persist Sidebar Scroll -->
    <script>
        function initIcons() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }

        // Save sidebar scroll before Livewire swaps the page
        document.addEventListener("livewire:navigate", () => {
            const nav = document.getElementById('sidebar-nav');
            if (nav) sessionStorage.setItem('sidebarScroll', nav.scrollTop);
        });

        // After navigation completes: restore icons + scroll + theme
        document.addEventListener("livewire:navigated", () => {
            initIcons();
            
            // Re-enforce theme since wire:navigate resets the document HTML classes
            if (localStorage.getItem('theme') === 'light') {
                document.documentElement.classList.add('light');
            } else {
                document.documentElement.classList.remove('light');
            }
            
            const nav = document.getElementById('sidebar-nav');
            const saved = sessionStorage.getItem('sidebarScroll');
            if (nav && saved) {
                nav.scrollTop = parseInt(saved);
            }
        });

        document.addEventListener("DOMContentLoaded", initIcons);
    </script>
    @livewireScripts
    @stack('scripts')
</body>
</html>
