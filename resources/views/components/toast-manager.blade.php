<div x-data="toastManager()"
     @notify.window="addToast($event.detail)"
     x-on:livewire:navigating.window="toasts = []"
     class="fixed top-4 right-4 z-[100] flex flex-col gap-3 w-full max-w-[320px] pointer-events-none">
     
    <template x-for="toast in toasts" :key="toast.id">
        <div x-show="toast.show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-x-8 scale-95"
             x-transition:enter-end="opacity-100 translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-x-0 scale-100"
             x-transition:leave-end="opacity-0 translate-x-8 scale-95"
             class="p-4 rounded-xl shadow-2xl flex items-start gap-3 pointer-events-auto border relative overflow-hidden"
             :class="{
                 'bg-hostal-success text-hostal-on-success border-hostal-success/50': toast.type === 'success',
                 'bg-hostal-danger text-hostal-on-danger border-hostal-danger/50': toast.type === 'error',
                 'bg-hostal-warning text-hostal-on-warning border-hostal-warning/50': toast.type === 'warning',
                 'bg-hostal-info text-hostal-on-info border-hostal-info/50': toast.type === 'info'
             }">
             
             <!-- Icon -->
             <div class="mt-0.5 flex-shrink-0">
                 <i x-show="toast.type === 'success'" data-lucide="check-circle" class="w-5 h-5"></i>
                 <i x-show="toast.type === 'error'" data-lucide="alert-circle" class="w-5 h-5"></i>
                 <i x-show="toast.type === 'warning'" data-lucide="alert-triangle" class="w-5 h-5"></i>
                 <i x-show="toast.type === 'info'" data-lucide="info" class="w-5 h-5"></i>
             </div>
             
             <!-- Message -->
             <div class="flex-1 min-w-0">
                 <p class="text-sm font-bold leading-tight" x-html="toast.message"></p>
                 <template x-if="toast.errors && toast.errors.length > 0">
                     <ul class="mt-2 list-disc list-inside text-xs space-y-0.5 opacity-90 pl-1">
                         <template x-for="err in toast.errors">
                             <li x-text="err" class="break-words"></li>
                         </template>
                     </ul>
                 </template>
             </div>
             
             <!-- Close Button -->
             <button @click="removeToast(toast.id)" class="opacity-70 hover:opacity-100 transition-opacity flex-shrink-0">
                 <i data-lucide="x" class="w-4 h-4"></i>
             </button>
             
             <!-- Progress Bar -->
             <div class="absolute bottom-0 left-0 h-1 bg-white/30" 
                  x-show="toast.timeout > 0"
                  :style="`width: ${toast.progress}%; transition: width 100ms linear;`">
             </div>
        </div>
    </template>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('toastManager', () => ({
        toasts: [],
        counter: 0,
        
        init() {
            // Fix for bfcache (back button) showing old toasts
            window.addEventListener('pageshow', (event) => {
                if (event.persisted) {
                    this.toasts = [];
                }
            });

            // Load session flashes safely
            @if(session('success'))
                this.addToast({ type: 'success', message: {!! json_encode(session('success')) !!} });
            @endif
            @if(session('error'))
                this.addToast({ type: 'error', message: {!! json_encode(session('error')) !!} });
            @endif
            @if(session('warning'))
                this.addToast({ type: 'warning', message: {!! json_encode(session('warning')) !!} });
            @endif
            @if($errors->any())
                this.addToast({ 
                    type: 'error', 
                    message: 'Por favor corrige los siguientes errores:',
                    errors: @json($errors->all()),
                    timeout: 0 // Don't auto-dismiss form errors
                });
            @endif
        },
        
        addToast(data) {
            const id = ++this.counter;
            const type = data.type || 'info';
            const message = data.message || '';
            const errors = data.errors || [];
            const timeoutMs = data.timeout !== undefined ? data.timeout : 5000;
            
            const toast = {
                id,
                type,
                message,
                errors,
                show: true,
                timeout: timeoutMs,
                progress: 100,
                interval: null
            };
            
            this.toasts.push(toast);
            
            // Re-initialize icons for the new DOM elements
            this.$nextTick(() => {
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
            
            // Auto dismiss logic
            if (timeoutMs > 0) {
                const step = 100;
                const totalSteps = timeoutMs / step;
                let currentStep = 0;
                
                toast.interval = setInterval(() => {
                    currentStep++;
                    toast.progress = 100 - ((currentStep / totalSteps) * 100);
                    
                    if (currentStep >= totalSteps) {
                        this.removeToast(id);
                    }
                }, step);
            }
        },
        
        removeToast(id) {
            const toast = this.toasts.find(t => t.id === id);
            if (toast) {
                toast.show = false;
                if (toast.interval) clearInterval(toast.interval);
                // Wait for the exit animation before fully removing from array
                setTimeout(() => {
                    this.toasts = this.toasts.filter(t => t.id !== id);
                }, 300); 
            }
        }
    }));
});
</script>
