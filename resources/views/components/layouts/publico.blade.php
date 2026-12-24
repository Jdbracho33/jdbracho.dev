@props([
    'titulo' => null,
    'descripcion' => null,
    'imagenOg' => null,
])

@php
    $config = \App\Models\ConfiguracionSitio::obtener();
    $tituloFinal = $titulo
        ? $titulo.' · '.$config->nombre_marca
        : ($config->seo_titulo_defecto ?: $config->nombre_marca);
    $descripcionFinal = $descripcion ?: ($config->seo_descripcion_defecto ?: $config->descripcion_corta);
    $usuario = auth()->user();

    $colorMarca = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $config->color_primario)
        ? $config->color_primario
        : '#4f46e5';

    $carpetasMenu = collect();
    $paginasMenu = collect();
    if (class_exists(\App\Models\Carpeta::class)) {
        try {
            $menuPublico = app(\App\Services\ServicioCachePlataforma::class)->obtenerMenuPublico($usuario);
            $carpetasMenu = $menuPublico['carpetas'];
            $paginasMenu = $menuPublico['paginas'];
        } catch (\Throwable) {
            $carpetasMenu = collect();
            $paginasMenu = collect();
        }
    }

    $enlacesNav = [
        ['etiqueta' => 'Portafolio', 'ruta' => route('portafolio.index'), 'activo' => request()->routeIs('portafolio.*')],
        ['etiqueta' => 'Programas', 'ruta' => route('programas.index'), 'activo' => request()->routeIs('programas.*')],
        ['etiqueta' => 'Cursos', 'ruta' => route('cursos.index'), 'activo' => request()->routeIs('cursos.*') || request()->routeIs('aula.*')],
        ['etiqueta' => 'Blog', 'ruta' => route('blog.index'), 'activo' => request()->routeIs('blog.*')],
        ['etiqueta' => 'Canal', 'ruta' => route('canal.index'), 'activo' => request()->routeIs('canal.*')],
    ];
    if ($config->donacionesHabilitadas()) {
        $enlacesNav[] = ['etiqueta' => 'Donar', 'ruta' => route('pagos.donar'), 'activo' => request()->routeIs('pagos.donar')];
    }
@endphp

<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $descripcionFinal }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:locale" content="es_ES">
    <meta property="og:site_name" content="{{ $config->nombre_marca }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $tituloFinal }}">
    <meta property="og:description" content="{{ $descripcionFinal }}">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $tituloFinal }}">
    <meta name="twitter:description" content="{{ $descripcionFinal }}">
    @php
        $imagenOgFinal = null;
        if (is_string($imagenOg) && trim($imagenOg) !== '') {
            $imgTrim = trim($imagenOg);
            if (! str_starts_with($imgTrim, '//') && ! str_starts_with($imgTrim, '/\\') && ! str_starts_with($imgTrim, '#')) {
                $imagenOgFinal = preg_match('/^https?:\/\//i', $imgTrim)
                    ? $imgTrim
                    : (str_starts_with($imgTrim, '/') ? url($imgTrim) : asset('storage/'.ltrim($imgTrim, '/')));
            }
        } else {
            $ogSitio = $config->urlSeoImagenOg();
            if (is_string($ogSitio) && $ogSitio !== '') {
                $imagenOgFinal = str_starts_with($ogSitio, '/') ? url($ogSitio) : $ogSitio;
            }
        }
    @endphp
    @if($imagenOgFinal)
        <meta property="og:image" content="{{ $imagenOgFinal }}">
        <meta name="twitter:image" content="{{ $imagenOgFinal }}">
    @endif
    @if($config->urlFaviconVersionada())
        <link rel="icon" href="{{ $config->urlFaviconVersionada() }}">
        <link rel="shortcut icon" href="{{ $config->urlFaviconVersionada() }}">
        <link rel="apple-touch-icon" href="{{ $config->urlFaviconVersionada() }}">
    @endif
    <title>{{ $tituloFinal }}</title>

    <script>
        (function () {
            window.aplicarTemaPlataforma = function () {
                try {
                    const tema = localStorage.getItem('plataforma_tema') || 'sistema';
                    const esOscuro = tema === 'dark' || (tema === 'sistema' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
                    const html = document.documentElement;
                    html.classList.toggle('dark', esOscuro);
                    html.setAttribute('data-theme', esOscuro ? 'dark' : 'light');
                } catch (e) {}
            };
            window.aplicarTemaPlataforma();
            if (!window.__plataformaTemaListeners) {
                window.__plataformaTemaListeners = true;
                if (window.matchMedia) {
                    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
                        try {
                            if ((localStorage.getItem('plataforma_tema') || 'sistema') === 'sistema') {
                                window.aplicarTemaPlataforma();
                            }
                        } catch (e) {}
                    });
                }
                document.addEventListener('livewire:navigated', window.aplicarTemaPlataforma);
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>:root { --color-marca: {{ $colorMarca }}; }</style>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 font-sans antialiased selection:bg-indigo-600 selection:text-white"
      x-data="{
          menuMovil: false,
          tema: (() => { try { return localStorage.getItem('plataforma_tema') || 'sistema'; } catch (e) { return 'sistema'; } })(),
          toastMensaje: null,
          toastTipo: 'info',
          toastTimer: null,
          manejarAlerta(e) {
              const d = Array.isArray(e.detail) ? e.detail[0] : (e.detail || {});
              this.mostrarToast(d.mensaje || 'Operación completada.', d.tipo || 'info');
          },
          alternarTema() {
              const actualOscuro = document.documentElement.classList.contains('dark');
              this.tema = actualOscuro ? 'light' : 'dark';
              try { localStorage.setItem('plataforma_tema', this.tema); } catch (e) {}
              window.aplicarTemaPlataforma();
          },
          mostrarToast(mensaje, tipo = 'info') {
              if (this.toastTimer) clearTimeout(this.toastTimer);
              this.toastMensaje = mensaje;
              this.toastTipo = tipo;
              this.toastTimer = setTimeout(() => { this.toastMensaje = null; }, 4000);
          },
          destroy() {
              if (this.toastTimer) clearTimeout(this.toastTimer);
          }
      }"
      @alerta.window="manejarAlerta($event)"
      @keydown.escape.window="menuMovil = false">

    {{-- Toast global Alpine --}}
    <div x-show="toastMensaje"
         x-cloak
         x-transition
         :role="toastTipo === 'error' ? 'alert' : 'status'"
         :aria-live="toastTipo === 'error' ? 'assertive' : 'polite'"
         class="print:hidden fixed top-4 right-4 z-50 max-w-sm px-4 py-3 rounded-xl shadow-2xl border text-xs font-semibold text-white flex items-center gap-2.5 backdrop-blur-md"
         :class="{
            'bg-emerald-600/95 border-emerald-500': toastTipo === 'success',
            'bg-rose-600/95 border-rose-500': toastTipo === 'error',
            'bg-amber-600/95 border-amber-500': toastTipo === 'warning',
            'bg-indigo-600/95 border-indigo-500': toastTipo === 'info'
         }">
        <span x-text="toastMensaje"></span>
        <button type="button" @click="toastMensaje = ''" aria-label="Cerrar notificación" class="ml-1 opacity-80 hover:opacity-100 text-sm leading-none cursor-pointer">&times;</button>
    </div>

    {{-- Navbar Sticky Responsivo (estilo CodersFree / Flux UI) --}}
    <header class="print:hidden sticky top-0 z-40 border-b border-slate-200/80 dark:border-slate-800/80 bg-white/85 dark:bg-slate-950/85 backdrop-blur-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="h-16 flex items-center justify-between gap-3">

                {{-- Marca / Logo --}}
                <div class="flex items-center gap-6 min-w-0">
                    <a href="{{ route('inicio') }}" class="flex items-center gap-2.5 shrink-0 group">
                        @if($config->urlLogoClaro() || $config->urlLogoOscuro())
                            @php
                                $logoClaroHeader = $config->urlLogoClaro() ?? $config->urlLogoOscuro();
                                $logoOscuroHeader = $config->urlLogoOscuro() ?? $config->urlLogoClaro();
                            @endphp
                            <img src="{{ $logoClaroHeader }}" alt="{{ $config->nombre_marca }}" class="h-8 w-auto dark:hidden object-contain">
                            <img src="{{ $logoOscuroHeader }}" alt="{{ $config->nombre_marca }}" class="h-8 w-auto hidden dark:block object-contain">
                        @else
                            <span class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-black text-sm flex items-center justify-center shadow-md shadow-indigo-600/25 group-hover:scale-105 transition">
                                {{ mb_strtoupper(mb_substr($config->nombre_marca, 0, 2)) }}
                            </span>
                        @endif
                        <div class="leading-tight">
                            <span class="block text-sm sm:text-base font-extrabold tracking-tight text-slate-900 dark:text-white truncate max-w-[150px] sm:max-w-none">
                                {{ $config->nombre_marca }}
                            </span>
                            <span class="hidden xl:block text-[10px] font-medium text-slate-500 dark:text-slate-400 truncate max-w-[200px]">
                                {{ $config->eslogan }}
                            </span>
                        </div>
                    </a>

                    {{-- Enlaces principales desktop --}}
                    <nav class="hidden lg:flex items-center gap-1" aria-label="Navegación principal">
                        @foreach($enlacesNav as $enlace)
                            <a href="{{ $enlace['ruta'] }}"
                               class="px-3 py-2 rounded-lg text-sm font-medium transition {{ $enlace['activo'] ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 font-semibold' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800/70' }}">
                                {{ $enlace['etiqueta'] }}
                            </a>
                        @endforeach

                        @if($carpetasMenu->isNotEmpty() || $paginasMenu->isNotEmpty())
                            <div class="relative" x-data="{ abierto: false }" @keydown.escape.window="abierto = false">
                                <button type="button"
                                        @click="abierto = !abierto"
                                        aria-haspopup="true"
                                        :aria-expanded="abierto.toString()"
                                        class="px-3 py-2 rounded-lg text-sm font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800/70 inline-flex items-center gap-1 cursor-pointer">
                                    <span>Explorar</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="abierto" x-cloak @click.outside="abierto = false"
                                     class="absolute left-0 mt-2 w-56 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl py-1.5 z-50">
                                    @foreach($carpetasMenu as $carpeta)
                                        <a href="{{ url('/'.$carpeta->ruta_completa) }}"
                                           class="block px-3.5 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            {{ $carpeta->nombre }}
                                        </a>
                                    @endforeach
                                    @if($carpetasMenu->isNotEmpty() && $paginasMenu->isNotEmpty())
                                        <div class="my-1 border-t border-slate-100 dark:border-slate-800"></div>
                                    @endif
                                    @foreach($paginasMenu as $pagMenu)
                                        <a href="{{ url('/'.$pagMenu->ruta_completa) }}"
                                           class="block px-3.5 py-2 text-sm text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                                            {{ $pagMenu->titulo }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </nav>
                </div>

                {{-- Acciones derecha: Buscador, Tema Claro/Oscuro, Cuenta --}}
                <div class="flex items-center gap-2">
                    {{-- Buscador global rápido --}}
                    <form action="{{ route('buscar') }}" method="GET" class="hidden md:flex items-center relative">
                        <input type="search"
                               name="q"
                               value="{{ is_scalar(request()->query('q')) ? (string) request()->query('q') : '' }}"
                               aria-label="Buscar cursos, blog y programas"
                               placeholder="Buscar cursos, blog, apps..."
                               class="w-44 xl:w-56 pl-8 pr-3 py-1.5 text-xs rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-200 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/50 focus:border-indigo-500 transition">
                        <svg class="w-3.5 h-3.5 text-slate-400 absolute left-2.5 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.25 5.25a7.5 7.5 0 0011.4 11.4z"/>
                        </svg>
                    </form>

                    @if($usuario && $usuario->esSuperAdminActivo())
                        <a href="{{ route('admin.notas-privadas') }}"
                           title="Bloc de Notas Privado (cifrado)"
                           aria-label="Abrir Bloc de Notas Privado"
                           class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-semibold transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span class="hidden sm:inline">Notas</span>
                        </a>
                    @endif

                    {{-- Botón Tema Claro/Oscuro --}}
                    <button type="button"
                            @click="alternarTema()"
                            class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                            title="Cambiar entre modo claro y oscuro"
                            aria-label="Cambiar tema">
                        <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                        </svg>
                        <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                        </svg>
                    </button>

                    {{-- Cuenta / Autenticación --}}
                    @auth
                        <div class="relative hidden sm:block" x-data="{ menuCuenta: false }" @keydown.escape.window="menuCuenta = false">
                            <button type="button"
                                    @click="menuCuenta = !menuCuenta"
                                    aria-haspopup="true"
                                    :aria-expanded="menuCuenta.toString()"
                                    class="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                <span class="w-7 h-7 rounded-lg bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white text-[11px] font-bold flex items-center justify-center">
                                    {{ $usuario->iniciales() }}
                                </span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200 max-w-[110px] truncate">
                                    {{ $usuario->nombre }}
                                </span>
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div x-show="menuCuenta" x-cloak @click.outside="menuCuenta = false"
                                 class="absolute right-0 mt-2 w-56 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl py-2 z-50">
                                <div class="px-3.5 py-2 border-b border-slate-100 dark:border-slate-800">
                                    <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $usuario->nombre }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400 truncate">{{ $usuario->email }}</p>
                                </div>
                                @if($usuario->puedeAccederAdmin())
                                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-slate-50 dark:hover:bg-slate-800">
                                        <span>Panel Administrativo</span>
                                    </a>
                                @endif
                                <a href="{{ route('cuenta.perfil') }}" class="flex items-center gap-2 px-3.5 py-2 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                                    <span>Mi Cuenta y Perfil</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}" class="border-t border-slate-100 dark:border-slate-800 mt-1 pt-1">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-3.5 py-2 text-xs font-medium text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 cursor-pointer">
                                        Cerrar sesión
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="hidden sm:flex items-center gap-2">
                            <a href="{{ route('login') }}"
                               class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                                Ingresar
                            </a>
                            @if($config->registro_publico_habilitado)
                                <a href="{{ route('registro') }}"
                                   class="px-4 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-500 text-white shadow-sm shadow-indigo-600/25 transition">
                                    Crear cuenta
                                </a>
                            @endif
                        </div>
                    @endauth

                    {{-- Botón Hamburguesa Móvil --}}
                    <button type="button"
                            @click="menuMovil = !menuMovil"
                            :aria-expanded="menuMovil.toString()"
                            class="lg:hidden p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                            aria-label="Abrir menú móvil">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Menú Móvil Desplegable --}}
        <div x-show="menuMovil" x-cloak x-transition class="lg:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 px-4 py-4 space-y-3">
            <form action="{{ route('buscar') }}" method="GET" class="relative">
                <input type="search" name="q" value="{{ is_scalar(request()->query('q')) ? (string) request()->query('q') : '' }}" aria-label="Buscar en toda la plataforma" placeholder="Buscar en toda la plataforma..."
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-slate-100">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 105.25 5.25a7.5 7.5 0 0011.4 11.4z"/>
                </svg>
            </form>

            <div class="grid grid-cols-1 gap-1">
                @foreach($enlacesNav as $enlace)
                    <a href="{{ $enlace['ruta'] }}"
                       class="px-3 py-2 rounded-xl text-sm font-medium {{ $enlace['activo'] ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300 font-semibold' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $enlace['etiqueta'] }}
                    </a>
                @endforeach
                @foreach($carpetasMenu as $carpeta)
                    <a href="{{ url('/'.$carpeta->ruta_completa) }}"
                       class="px-3 py-2 rounded-xl text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        {{ $carpeta->nombre }}
                    </a>
                @endforeach
                @foreach($paginasMenu as $pagMenu)
                    <a href="{{ url('/'.$pagMenu->ruta_completa) }}"
                       class="px-3 py-2 rounded-xl text-sm font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800">
                        {{ $pagMenu->titulo }}
                    </a>
                @endforeach
            </div>

            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex flex-col gap-2">
                @auth
                    @if($usuario->puedeAccederAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="w-full text-center px-4 py-2 rounded-xl text-sm font-bold bg-indigo-600 text-white">
                            Panel Administrativo
                        </a>
                    @endif
                    <a href="{{ route('cuenta.perfil') }}" class="w-full text-center px-4 py-2 rounded-xl text-sm font-semibold bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100">
                        Mi Cuenta ({{ $usuario->nombre }})
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full px-4 py-2 rounded-xl text-sm font-semibold text-rose-600 dark:text-rose-400 border border-rose-200 dark:border-rose-900/50 cursor-pointer">
                            Cerrar sesión
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="w-full text-center px-4 py-2 rounded-xl text-sm font-semibold border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-slate-100">
                        Iniciar sesión
                    </a>
                    @if($config->registro_publico_habilitado)
                        <a href="{{ route('registro') }}" class="w-full text-center px-4 py-2 rounded-xl text-sm font-bold bg-indigo-600 text-white">
                            Crear cuenta gratuita
                        </a>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    {{-- Contenido Principal --}}
    <main class="flex-1">
        {{ $slot }}
    </main>

    {{-- Footer Profesional --}}
    <footer class="print:hidden border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 mt-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="space-y-3 lg:col-span-2">
                    <div class="flex items-center gap-2.5">
                        @if($config->urlLogoClaro() || $config->urlLogoOscuro())
                            @php
                                $logoClaroFooter = $config->urlLogoClaro() ?? $config->urlLogoOscuro();
                                $logoOscuroFooter = $config->urlLogoOscuro() ?? $config->urlLogoClaro();
                            @endphp
                            <img src="{{ $logoClaroFooter }}" alt="{{ $config->nombre_marca }}" class="h-7 w-auto dark:hidden object-contain">
                            <img src="{{ $logoOscuroFooter }}" alt="{{ $config->nombre_marca }}" class="h-7 w-auto hidden dark:block object-contain">
                        @else
                            <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-black text-xs flex items-center justify-center">
                                {{ mb_strtoupper(mb_substr($config->nombre_marca, 0, 2)) }}
                            </span>
                        @endif
                        <span class="text-base font-extrabold text-slate-900 dark:text-white">{{ $config->nombre_marca }}</span>
                    </div>
                    <p class="text-sm text-slate-600 dark:text-slate-400 max-w-md leading-relaxed">
                        {{ $config->descripcion_corta ?: $config->eslogan }}
                    </p>
                    @if($config->mostrar_referencia_bs && (float) $config->tasa_referencia_bs > 0)
                        <p class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-medium bg-emerald-50 dark:bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/20">
                            <span>Referencia: 1 {{ $config->moneda_referencia }} = Bs. {{ number_format((float) $config->tasa_referencia_bs, 2, ',', '.') }}</span>
                        </p>
                    @endif
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white mb-3">Plataforma</h3>
                    <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('portafolio.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Portafolio y Servicios</a></li>
                        <li><a href="{{ route('programas.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Hub de Programas</a></li>
                        <li><a href="{{ route('cursos.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Academia de Cursos LMS</a></li>
                        <li><a href="{{ route('blog.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Blog Técnico</a></li>
                        <li><a href="{{ route('canal.index') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Canal y Comunidad</a></li>
                        @if($config->donacionesHabilitadas())
                            <li><a href="{{ route('pagos.donar') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition">Apoyar / Donar</a></li>
                        @endif
                    </ul>
                </div>

                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white mb-3">Contacto y Redes</h3>
                    @php
                        $itemsContactoRedes = collect($config->contactosYRedes())->filter(static fn (array $it): bool => $it['href'] !== null);
                        $canalesDirectos = $itemsContactoRedes->where('categoria', 'contacto')->values();
                        $redesSociales = $itemsContactoRedes->where('categoria', 'red')->values();
                    @endphp
                    @if($itemsContactoRedes->isNotEmpty())
                        <ul class="space-y-2 text-sm text-slate-600 dark:text-slate-400">
                            @foreach($canalesDirectos as $canal)
                                <li>
                                    <a href="{{ $canal['href'] }}"
                                       @if($canal['es_externo']) target="_blank" rel="noopener noreferrer" @endif
                                       class="{{ $canal['color_hover'] }} transition">
                                        {{ $canal['etiqueta'] }}@if($canal['tipo'] === 'telefono' && $canal['etiqueta'] !== $canal['valor']): {{ $canal['valor'] }}@endif
                                    </a>
                                </li>
                            @endforeach
                            @if($redesSociales->isNotEmpty())
                                <li class="flex flex-wrap gap-2 pt-2">
                                    @foreach($redesSociales as $red)
                                        <a href="{{ $red['href'] }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 {{ $red['color_hover'] }} transition">
                                            {{ $red['etiqueta'] }}
                                        </a>
                                    @endforeach
                                </li>
                            @endif
                        </ul>
                    @else
                        <p class="text-xs text-slate-500 dark:text-slate-400">Sin medios de contacto publicados.</p>
                    @endif
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
                <p>&copy; {{ now()->year }} {{ $config->nombre_marca }}. Todos los derechos reservados.</p>
                <p>Construido con Laravel 12, Livewire 3 y Tailwind CSS v4.</p>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
