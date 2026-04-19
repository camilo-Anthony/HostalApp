<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HostalApp</title>
    @vite(['resources/css/app.css'])
    <script>
        (function() {
            try {
                if (localStorage.getItem('theme') === 'light') {
                    document.documentElement.classList.add('light');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="bg-hostal-bodybg text-hostal-text antialiased min-h-screen flex items-center justify-center p-4 transition-colors duration-300">

    <div class="w-full max-w-sm md:max-w-md">
        
        <!-- Logo Area -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 bg-hostal-primary text-white rounded-xl font-black text-xl mb-4">
                H
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-hostal-text mb-1">HostalApp</h1>
            <p class="text-hostal-muted text-sm font-medium">Panel Administrativo</p>
        </div>

        <!-- Card Login -->
        <div class="bg-hostal-surface border border-hostal-border sm:rounded-2xl p-6 md:p-8 rounded-xl relative overflow-hidden transition-colors duration-300">
            <!-- Accent effect -->
            <div class="absolute top-0 left-0 w-full h-1 bg-hostal-primary"></div>

            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                
                <div>
                    <label for="username" class="block text-sm font-semibold text-hostal-muted mb-1.5">Usuario asignado</label>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required autofocus 
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-3 text-hostal-text text-base focus:outline-none focus:ring-2 focus:ring-hostal-primary/50 focus:border-hostal-primary transition-all placeholder:text-hostal-elevated"
                           placeholder="ej: admin, r.perez">
                    @error('username')
                        <p class="text-hostal-danger text-xs font-semibold mt-2">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-hostal-muted mb-1.5">Contraseña de acceso</label>
                    <input type="password" id="password" name="password" required 
                           class="w-full bg-hostal-bg border border-hostal-border rounded-lg px-4 py-3 text-hostal-text text-base focus:outline-none focus:ring-2 focus:ring-hostal-primary/50 focus:border-hostal-primary transition-all placeholder:text-hostal-elevated"
                           placeholder="••••••••">
                </div>

                <div class="flex items-center pt-1">
                    <input id="remember" type="checkbox" name="remember" class="w-4 h-4 rounded border border-hostal-border bg-hostal-bg text-hostal-primary focus:ring-hostal-primary focus:ring-offset-hostal-surface cursor-pointer">
                    <label for="remember" class="ml-2 block text-sm text-hostal-muted select-none cursor-pointer hover:text-hostal-text transition-colors">
                        Mantener mi turno abierto
                    </label>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full bg-hostal-primary hover:bg-blue-600 text-white font-bold py-3.5 px-4 rounded-lg transition-all active:scale-[0.98] focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-hostal-surface focus:ring-hostal-primary text-base">
                        Ingresar a la Plataforma
                    </button>
                </div>
            </form>
        </div>

    </div>

</body>
</html>
