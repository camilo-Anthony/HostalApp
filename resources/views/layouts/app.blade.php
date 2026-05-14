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
            <div class="flex-1 overflow-y-auto p-4 md:p-6 bg-transparent">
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

        // Global SPA interceptor for all links
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (!link || !window.Livewire) return;
            
            // Only intercept local links without target attributes or wire:navigate already set
            if (link.href && 
                link.href.startsWith(window.location.origin) && 
                !link.hasAttribute('target') && 
                !link.hasAttribute('download') &&
                !link.hasAttribute('wire:navigate') &&
                !link.hasAttribute('wire:navigate.hover') &&
                !link.href.includes('#')) 
            {
                e.preventDefault();
                Livewire.navigate(link.href);
            }
        });

        // Global SPA Form Interceptor (PJAX-style)
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.tagName === 'FORM' && form.method.toUpperCase() === 'POST' && !form.hasAttribute('data-no-ajax') && !form.hasAttribute('target')) {
                // Ignore auth forms
                if (form.action.includes('/logout') || form.action.includes('/login')) return;
                
                e.preventDefault();
                
                const btn = form.querySelector('button[type="submit"]');
                if (btn) {
                    btn.style.opacity = '0.5';
                    btn.style.pointerEvents = 'none';
                    const originalText = btn.innerHTML;
                    btn.innerHTML = '<i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i> Procesando...';
                    initIcons();
                }

                fetch(form.action, {
                    method: form.method,
                    body: new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).then(res => {
                    window.history.pushState({}, '', res.url);
                    return res.text();
                }).then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    
                    const currentMain = document.querySelector('main');
                    const newMain = doc.querySelector('main');
                    
                    if (currentMain && newMain) {
                        currentMain.innerHTML = newMain.innerHTML;
                        
                        // Handle Flashes via meta tags
                        ['success', 'error', 'warning'].forEach(type => {
                            const meta = doc.querySelector(`meta[name="flash-${type}"]`);
                            if (meta) window.dispatchEvent(new CustomEvent('notify', { detail: { type: type, message: meta.content } }));
                        });
                        
                        const errMeta = doc.querySelector('meta[name="flash-errors"]');
                        if (errMeta) {
                            window.dispatchEvent(new CustomEvent('notify', { detail: { type: 'error', message: 'Por favor corrige los siguientes errores:', errors: JSON.parse(errMeta.content), timeout: 0 } }));
                        }
                        
                        // Update CSRF token if present
                        const newCsrf = doc.querySelector('meta[name="csrf-token"]');
                        const oldCsrf = document.querySelector('meta[name="csrf-token"]');
                        if (newCsrf && oldCsrf) oldCsrf.content = newCsrf.content;
                        
                        initIcons();
                    } else {
                        window.location.reload();
                    }
                }).catch(() => {
                    window.location.reload();
                });
            }
        });

        document.addEventListener("DOMContentLoaded", initIcons);
    </script>

    @livewireScripts
    @stack('scripts')
</body>
</html>
