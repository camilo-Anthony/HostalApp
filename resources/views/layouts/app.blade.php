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

    <!-- Lucide Icons CDN -->
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <!-- Flash Messages (for SPA Form Interceptor) -->
    @if(session('success')) <meta name="flash-success" content="{{ session('success') }}"> @endif
    @if(session('error')) <meta name="flash-error" content="{{ session('error') }}"> @endif
    @if(session('warning')) <meta name="flash-warning" content="{{ session('warning') }}"> @endif
    @if($errors->any()) <meta name="flash-errors" content="{{ json_encode($errors->all()) }}"> @endif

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
        @include('layouts.partials.sidebar')

        <!-- Main Workspace (Framed Container) -->
        <main class="flex-1 bg-hostal-bg md:rounded-xl md:border border-hostal-border md:shadow-lg flex flex-col overflow-hidden relative transition-all duration-300 min-w-0">
            
            <!-- Topbar -->
            @include('layouts.partials.header')

            <!-- Main Content Area -->
            <div class="flex-1 overflow-y-auto p-4 md:p-6 bg-transparent text-sm">
                @yield('content')
            </div>

        </main>
    </div>

    <!-- Global Components -->
    <x-toast-manager />
    <x-global-confirm />
    <x-tooltip-manager />

    <!-- Initialize Lucide Icons & Persist Sidebar Scroll -->
    <script>
        function initIcons() {
            if (window.lucide) {
                window.lucide.createIcons();
            }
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
