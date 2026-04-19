<div class="space-y-4">
    <div>
        <label for="name" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Nombre Completo</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name ?? '') }}" required
               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
        @error('name') <p class="text-hostal-danger text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="username" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Usuario (login)</label>
        <input type="text" id="username" name="username" value="{{ old('username', $user->username ?? '') }}" required
               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text font-mono focus:outline-none focus:border-hostal-primary">
        @error('username') <p class="text-hostal-danger text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">
            Contraseña {{ isset($user) ? '(dejar vacío para no cambiar)' : '' }}
        </label>
        <input type="password" id="password" name="password" {{ isset($user) ? '' : 'required' }}
               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
        @error('password') <p class="text-hostal-danger text-xs mt-1">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Confirmar Contraseña</label>
        <input type="password" id="password_confirmation" name="password_confirmation"
               class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text focus:outline-none focus:border-hostal-primary">
    </div>

    <div>
        <label for="role" class="block text-xs font-semibold text-hostal-muted uppercase tracking-wider mb-1.5">Rol del Sistema</label>
        <div class="relative">
            <select id="role" name="role" required {{ isset($user) && $user->is_protected ? 'disabled' : '' }}
                    class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-3 py-2.5 text-sm text-hostal-text appearance-none focus:outline-none focus:border-hostal-primary">
                <option value="receptionist" {{ old('role', $user->role ?? '') === 'receptionist' ? 'selected' : '' }}>Recepcionista</option>
                <option value="admin" {{ old('role', $user->role ?? '') === 'admin' ? 'selected' : '' }}>Administrador</option>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-hostal-muted"><i data-lucide="chevron-down" class="w-3 h-3"></i></div>
        </div>
        @error('role') <p class="text-hostal-danger text-xs mt-1">{{ $message }}</p> @enderror
    </div>
</div>
