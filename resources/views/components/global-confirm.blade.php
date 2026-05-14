<!-- Global Confirm Modal -->
<div x-data x-show="$store.confirmModal.open" style="display: none;" class="fixed inset-0 z-[100] flex items-center justify-center">
    <!-- Backdrop Blur -->
    <div class="fixed inset-0 bg-hostal-bodybg/80 backdrop-blur-sm transition-opacity" 
         x-show="$store.confirmModal.open" 
         x-transition.opacity 
         @click="$store.confirmModal.cancel()"></div>
    
    <!-- Modal Dialog -->
    <div class="relative bg-hostal-surface border border-hostal-border p-6 rounded-2xl shadow-2xl max-w-sm w-full mx-4" 
         x-show="$store.confirmModal.open" 
         x-transition:enter="transition ease-out duration-300" 
         x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
         x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
         x-transition:leave="transition ease-in duration-200" 
         x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
         x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
        
        <div class="flex gap-4 items-start mb-6">
            <div class="flex-shrink-0 w-12 h-12 rounded-full bg-hostal-warning/20 flex items-center justify-center text-hostal-warning">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
            </div>
            <div class="mt-1">
                <h3 class="text-lg font-bold text-hostal-text mb-2 leading-none" x-text="$store.confirmModal.title"></h3>
                <p class="text-sm text-hostal-muted leading-relaxed whitespace-pre-line" x-text="$store.confirmModal.message"></p>
            </div>
        </div>
        
        <div class="flex gap-3 justify-end items-center">
            <button type="button" 
                    class="px-5 py-2.5 font-semibold text-hostal-muted hover:text-hostal-text rounded-xl text-sm transition-colors" 
                    @click="$store.confirmModal.cancel()">
                Cancelar
            </button>
            <button type="button" 
                    class="px-5 py-2.5 bg-hostal-primary text-hostal-on-primary font-bold rounded-xl text-sm hover:bg-hostal-primary/90 transition-all shadow-lg shadow-hostal-primary/20 active:scale-95" 
                    @click="$store.confirmModal.confirm()">
                Continuar
            </button>
        </div>
    </div>
</div>
