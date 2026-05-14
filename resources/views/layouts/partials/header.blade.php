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

    {{-- Reloj en Vivo (centrado) --}}
    <div x-data="{
            now: '',
            update() {
                const d = new Date();
                const dias = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
                const meses = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
                const dia = dias[d.getDay()];
                const dd = String(d.getDate()).padStart(2,'0');
                const mes = meses[d.getMonth()];
                const h24 = d.getHours();
                const ampm = h24 >= 12 ? 'PM' : 'AM';
                const hh = String(h24 % 12 || 12).padStart(2,'0');
                const mm = String(d.getMinutes()).padStart(2,'0');
                const ss = String(d.getSeconds()).padStart(2,'0');
                this.now = dia + ' ' + dd + ' ' + mes + ' · ' + hh + ':' + mm + ':' + ss + ' ' + ampm;
            }
         }"
         x-init="update(); setInterval(() => update(), 1000)"
         class="absolute left-1/2 -translate-x-1/2 hidden md:flex items-center gap-1.5 text-sm text-hostal-muted font-medium tabular-nums">
        <i data-lucide="clock" class="w-4 h-4 opacity-50"></i>
        <span x-text="now"></span>
    </div>

    <div class="flex items-center gap-3">
        @yield('actions')
    </div>
</header>
