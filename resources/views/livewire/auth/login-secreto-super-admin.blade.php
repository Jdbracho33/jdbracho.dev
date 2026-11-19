<div class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-6 font-mono selection:bg-emerald-500 selection:text-black">
    
    <div class="w-full max-w-md bg-slate-900 border-2 border-emerald-500/40 rounded-3xl p-8 shadow-2xl shadow-emerald-950/50 space-y-6 animate-in fade-in zoom-in-95 duration-200">
        
        <!-- Encabezado de la Terminal Secreta -->
        <div class="text-center space-y-2 border-b border-slate-800 pb-5">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-3xl shadow-inner">
                💻
            </div>
            <h1 class="text-base font-black tracking-wider text-emerald-400 uppercase">
                Terminal Maestra de Seguridad
            </h1>
            <p class="text-[11px] text-slate-400 font-sans">
                Acceso exclusivo para el <strong class="text-white">Super Administrador (Usuario0)</strong>
            </p>
            <span class="inline-block px-2.5 py-0.5 rounded text-[9px] font-bold bg-amber-500/10 text-amber-400 border border-amber-500/20">
                🔒 MÓDULO OCULTO POR CÓDIGO DE NAVEGADOR
            </span>
        </div>

        <form wire:submit="autenticarSuperAdmin" class="space-y-4 text-xs font-mono">
            
            <div>
                <label class="block text-slate-300 font-semibold mb-1">
                    Identificador de Usuario0:
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-2.5 text-emerald-500 font-bold">&gt;</span>
                    <input type="text" 
                           wire:model="usuario" 
                           placeholder="Usuario0 ó Usuario0@usuario0.com" 
                           class="w-full bg-slate-950 border border-slate-700 rounded-xl pl-8 pr-4 py-2.5 text-xs text-emerald-400 font-bold focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>
                @error('usuario') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
            </div>

            <div>
                <label class="block text-slate-300 font-semibold mb-1">
                    Contraseña Maestra (Usuario0):
                </label>
                <div class="relative">
                    <span class="absolute left-3.5 top-2.5 text-emerald-500 font-bold">&gt;</span>
                    <input type="password" 
                           wire:model="password" 
                           placeholder="••••••••" 
                           class="w-full bg-slate-950 border border-slate-700 rounded-xl pl-8 pr-4 py-2.5 text-xs text-white focus:ring-2 focus:ring-emerald-500 focus:border-transparent">
                </div>
                @error('password') <span class="text-rose-400 text-[10px] block mt-1">{{ $message }}</span> @enderror
            </div>

            <div class="pt-2">
                <button type="submit" 
                        class="w-full py-3 bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 text-black font-black rounded-xl text-xs shadow-lg shadow-emerald-600/30 transition flex items-center justify-center space-x-2">
                    <span wire:loading.remove>ACCEDER COMO SUPER ADMINISTRADOR</span>
                    <span wire:loading class="flex items-center space-x-2">
                        <span>Autenticando credenciales maestras...</span>
                    </span>
                </button>
            </div>

        </form>

        <div class="p-3 bg-slate-950 rounded-xl border border-slate-800 text-[10px] text-slate-500 text-center font-sans">
            Para volver a la tienda normal: <a href="{{ route('login') }}" class="text-indigo-400 hover:underline">Ir al Login Comercial</a>
        </div>

    </div>

</div>
