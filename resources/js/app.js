import './bootstrap';
import './hostal';
import Chart from 'chart.js/auto';

window.Chart = Chart;

document.addEventListener('alpine:init', () => {
    Alpine.store('confirmModal', {
        open: false,
        title: '',
        message: '',
        onConfirm: null,
        show(message, title = '', callback) {
            this.message = message;
            this.title = title || 'Confirmación';
            this.onConfirm = callback;
            this.open = true;
            // Asegurar renderizado de lucide si aplica
            setTimeout(() => { if(window.lucide) window.lucide.createIcons(); }, 50);
        },
        confirm() {
            if (this.onConfirm) this.onConfirm();
            this.open = false;
        },
        cancel() {
            this.open = false;
            this.onConfirm = null;
        }
    });
});
