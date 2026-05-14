<div x-data="{
    visible: false,
    text: '',
    top: 0,
    left: 0,
    show(e) {
        this.text = e.detail.text;
        const rect = e.detail.rect;
        // Posición a la derecha del elemento (por defecto)
        this.top = rect.top + (rect.height / 2) - 12;
        this.left = rect.right + 12;
        this.visible = true;
    },
    hide() {
        this.visible = false;
    }
}"
x-on:show-tooltip.window="show($event)"
x-on:hide-tooltip.window="hide()"
>
    <!-- Global Tooltip UI -->
    <div x-show="visible" 
         x-transition.opacity.duration.150ms
         :style="`top: ${top}px; left: ${left}px`"
         class="fixed px-3 py-1.5 bg-hostal-text text-hostal-bg text-xs font-bold rounded-md shadow-xl z-[100] whitespace-nowrap pointer-events-none flex items-center" 
         style="display: none;">
        <div class="absolute -left-1 w-2 h-2 bg-hostal-text transform rotate-45"></div>
        <span x-text="text"></span>
    </div>
</div>
