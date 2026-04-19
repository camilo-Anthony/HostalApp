<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label for="number" class="block text-sm font-semibold text-hostal-muted mb-1.5">Número de Habitación</label>
            <input type="text" id="number" name="number" value="{{ old('number', $room->number ?? '') }}" required autofocus
                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary focus:border-hostal-primary transition-all">
            @error('number') <p class="text-hostal-danger text-xs font-semibold mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="type" class="block text-sm font-semibold text-hostal-muted mb-1.5">Tipo</label>
            <div class="relative">
                <select id="type" name="type" required
                        class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text appearance-none focus:outline-none focus:ring-2 focus:ring-hostal-primary focus:border-hostal-primary transition-all">
                    @foreach($roomTypes as $value => $label)
                        <option value="{{ $value }}" {{ old('type', $room->type ?? '') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-hostal-muted">
                    <i data-lucide="chevron-down" class="w-4 h-4"></i>
                </div>
            </div>
            @error('type') <p class="text-hostal-danger text-xs font-semibold mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="price_per_night" class="block text-sm font-semibold text-hostal-muted mb-1.5">Precio por Noche (S/)</label>
            <div class="relative">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-hostal-muted">
                    <span class="text-sm">S/</span>
                </div>
                <input type="number" id="price_per_night" name="price_per_night" step="0.01" min="0" value="{{ old('price_per_night', $room->price_per_night ?? '') }}" required
                       class="w-full bg-hostal-bg border border-hostal-border rounded-lg pl-10 pr-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary focus:border-hostal-primary transition-all">
            </div>
            @error('price_per_night') <p class="text-hostal-danger text-xs font-semibold mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="floor" class="block text-sm font-semibold text-hostal-muted mb-1.5">Piso o Ubicación</label>
            <input type="text" id="floor" name="floor" value="{{ old('floor', $room->floor ?? '1') }}" placeholder="Ej: 1, 2, PB, Anexo" required
                   class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-2.5 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary focus:border-hostal-primary transition-all">
            @error('floor') <p class="text-hostal-danger text-xs font-semibold mt-1">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-hostal-muted mb-1.5">Descripción (opcional)</label>
        <textarea id="description" name="description" rows="3"
                  class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-3 text-hostal-text focus:outline-none focus:ring-2 focus:ring-hostal-primary focus:border-hostal-primary transition-all">{{ old('description', $room->description ?? '') }}</textarea>
        @error('description') <p class="text-hostal-danger text-xs font-semibold mt-1">{{ $message }}</p> @enderror
    </div>
</div>
