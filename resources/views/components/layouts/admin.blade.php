@props([
    'titulo' => 'Panel Administrativo',
    'moduloActivo' => 'dashboard',
])

@php
    $config = \App\Models\ConfiguracionSitio::obtener();
    $colorMarca = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $config->color_primario)
        ? $config->color_primario
        : '#4f46e5';
    $usuario = auth()->user();
    $usuario?->loadMissing('roles');

    $menuSecciones = [
        [
            'seccion' => 'Principal',
            'items' => [
                [
                    'clave' => 'dashboard',
                    'titulo' => 'Dashboard',
                    'subtitulo' => 'KPIs y actividad',
                    'ruta' => route('admin.dashboard'),
                    'visible' => $usuario && $usuario->puedeAccederAdmin(),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>',
                ],
                [
                    'clave' => 'explorador',
                    'titulo' => 'Carpetas y Páginas',
                    'subtitulo' => 'CMS jerárquico',
                    'ruta' => route('admin.explorador'),
                    'visible' => $usuario && $usuario->tienePermiso('explorador.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/>',
                ],
            ],
        ],
        [
            'seccion' => 'Plataforma y Contenido',
            'items' => [
                [
                    'clave' => 'portafolio',
                    'titulo' => 'Portafolio',
                    'subtitulo' => 'Proyectos y servicios',
                    'ruta' => route('admin.portafolio'),
                    'visible' => $usuario && $usuario->tienePermiso('portafolio.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
                ],
                [
                    'clave' => 'programas',
                    'titulo' => 'Programas y Versiones',
                    'subtitulo' => 'Hub y licencias',
                    'ruta' => route('admin.programas'),
                    'visible' => $usuario && $usuario->tienePermiso('programas.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>',
                ],
                [
                    'clave' => 'cursos',
                    'titulo' => 'Academia / Cursos',
                    'subtitulo' => 'LMS y certificados',
                    'ruta' => route('admin.cursos'),
                    'visible' => $usuario && $usuario->tienePermiso('cursos.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>',
                ],
                [
                    'clave' => 'blog',
                    'titulo' => 'Blog Técnico',
                    'subtitulo' => 'Artículos y comentarios',
                    'ruta' => route('admin.blog'),
                    'visible' => $usuario && $usuario->tienePermiso('blog.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>',
                ],
                [
                    'clave' => 'canal',
                    'titulo' => 'Canal y Comunidad',
                    'subtitulo' => 'Videos y anuncios',
                    'ruta' => route('admin.canal'),
                    'visible' => $usuario && $usuario->tienePermiso('canal.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
                ],
            ],
        ],
        [
            'seccion' => 'Gobernanza',
            'items' => [
                [
                    'clave' => 'usuarios',
                    'titulo' => 'Usuarios y Roles',
                    'subtitulo' => 'RBAC y accesos',
                    'ruta' => route('admin.usuarios'),
                    'visible' => $usuario && $usuario->tienePermiso('usuarios.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                ],
                [
                    'clave' => 'auditoria',
                    'titulo' => 'Bitácora Auditoría',
                    'subtitulo' => 'Trazabilidad admin',
                    'ruta' => route('admin.auditoria'),
                    'visible' => $usuario && $usuario->tienePermiso('usuarios.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
                ],
                [
                    'clave' => 'comunicaciones',
                    'titulo' => 'Comunicaciones',
                    'subtitulo' => 'Correos masivos',
                    'ruta' => route('admin.comunicaciones'),
                    'visible' => $usuario && $usuario->esSuperAdminActivo(),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
                ],
                [
                    'clave' => 'notas_privadas',
                    'titulo' => 'Bloc de Notas',
                    'subtitulo' => 'Privado y cifrado',
                    'ruta' => route('admin.notas-privadas'),
                    'visible' => $usuario && $usuario->esSuperAdminActivo(),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>',
                ],
                [
                    'clave' => 'pagos',
                    'titulo' => 'Pagos y Donaciones',
                    'subtitulo' => 'PayPal y tarjetas',
                    'ruta' => route('admin.pagos'),
                    'visible' => $usuario && $usuario->tienePermiso('configuracion.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>',
                ],
                [
                    'clave' => 'configuracion',
                    'titulo' => 'Configuración',
                    'subtitulo' => 'Marca, SEO y USD/Bs.',
                    'ruta' => route('admin.configuracion'),
                    'visible' => $usuario && $usuario->tienePermiso('configuracion.ver'),
                    'icono' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
                ],
            ],
        ],
    ];
@endphp

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} · Admin · {{ $config->nombre_marca }}</title>
    @if($config->urlFaviconVersionada())
        <link rel="icon" href="{{ $config->urlFaviconVersionada() }}">
        <link rel="shortcut icon" href="{{ $config->urlFaviconVersionada() }}">
        <link rel="apple-touch-icon" href="{{ $config->urlFaviconVersionada() }}">
    @endif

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
<body class="h-screen overflow-hidden print:h-auto print:overflow-visible bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100 font-sans antialiased"
      x-data="{
          colapsado: (() => { try { return localStorage.getItem('admin_sidebar_colapsado') === '1'; } catch (e) { return false; } })(),
          drawerMovil: false,
          toastMensaje: null,
          toastTipo: 'info',
          toastTimer: null,
          manejarAlerta(e) {
              const d = Array.isArray(e.detail) ? e.detail[0] : (e.detail || {});
              this.mostrarToast(d.mensaje || 'Cambios guardados correctamente.', d.tipo || 'success');
          },
          alternarColapso() {
              this.colapsado = !this.colapsado;
              try { localStorage.setItem('admin_sidebar_colapsado', this.colapsado ? '1' : '0'); } catch (e) {}
          },
          alternarTema() {
              const actualOscuro = document.documentElement.classList.contains('dark');
              try { localStorage.setItem('plataforma_tema', actualOscuro ? 'light' : 'dark'); } catch (e) {}
              window.aplicarTemaPlataforma();
          },
          mostrarToast(mensaje, tipo = 'success') {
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
      @keydown.escape.window="drawerMovil = false">

    {{-- Toast Global Alpine --}}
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

    <div class="h-screen flex overflow-hidden print:h-auto print:block print:overflow-visible">
        {{-- Backdrop móvil --}}
        <div x-show="drawerMovil"
             x-cloak
             x-transition.opacity
             @click="drawerMovil = false"
             class="print:hidden fixed inset-0 bg-slate-950/70 backdrop-blur-xs z-40 lg:hidden"></div>

        {{-- Sidebar Colapsable Estilo Laravel 12 / Flux UI --}}
        <aside :class="{
                   'w-64': !colapsado || drawerMovil,
                   'lg:w-20': colapsado && !drawerMovil,
                   'translate-x-0': drawerMovil,
                   '-translate-x-full lg:translate-x-0': !drawerMovil
               }"
               class="print:hidden fixed lg:static inset-y-0 left-0 z-50 bg-white dark:bg-slate-900 border-r border-slate-200 dark:border-slate-800 flex flex-col justify-between transition-all duration-200 shrink-0">

            {{-- Cabecera Sidebar --}}
            <div class="h-16 px-3 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between gap-2">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0" x-show="!colapsado || drawerMovil" x-cloak>
                    @if($config->urlLogoClaro() || $config->urlLogoOscuro())
                        @php
                            $logoClaroAdmin = $config->urlLogoClaro() ?? $config->urlLogoOscuro();
                            $logoOscuroAdmin = $config->urlLogoOscuro() ?? $config->urlLogoClaro();
                        @endphp
                        <img src="{{ $logoClaroAdmin }}" alt="{{ $config->nombre_marca }}" class="h-8 w-auto dark:hidden object-contain shrink-0">
                        <img src="{{ $logoOscuroAdmin }}" alt="{{ $config->nombre_marca }}" class="h-8 w-auto hidden dark:block object-contain shrink-0">
                    @else
                        <span class="w-8 h-8 rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white font-black text-xs flex items-center justify-center shrink-0 shadow-md shadow-indigo-600/25">
                            {{ mb_strtoupper(mb_substr($config->nombre_marca, 0, 2)) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <span class="block text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $config->nombre_marca }}</span>
                        <span class="block text-[10px] font-semibold text-indigo-600 dark:text-indigo-400">Panel Admin</span>
                    </div>
                </a>

                <div x-show="colapsado && !drawerMovil" x-cloak class="hidden lg:flex w-full justify-center">
                    <button type="button" @click="alternarColapso()" class="w-9 h-9 rounded-xl bg-indigo-600 text-white font-black text-xs flex items-center justify-center cursor-pointer" title="Expandir menú" aria-label="Expandir menú">
                        {{ mb_strtoupper(mb_substr($config->nombre_marca, 0, 2)) }}
                    </button>
                </div>

                <button type="button"
                        @click="alternarColapso()"
                        x-show="!colapsado"
                        class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                        title="Colapsar barra lateral"
                        aria-label="Colapsar barra lateral">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                </button>

                <button type="button"
                        @click="drawerMovil = false"
                        class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                        aria-label="Cerrar menú">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Navegación Sidebar --}}
            <nav class="flex-1 overflow-y-auto px-2.5 py-4 space-y-5">
                @foreach($menuSecciones as $bloque)
                    @php
                        $visibles = collect($bloque['items'])->filter(fn ($i) => $i['visible']);
                    @endphp
                    @if($visibles->isNotEmpty())
                        <div class="space-y-1">
                            <p x-show="!colapsado || drawerMovil" x-cloak class="px-2.5 text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                {{ $bloque['seccion'] }}
                            </p>
                            @foreach($visibles as $item)
                                @php $activo = ($moduloActivo === $item['clave']); @endphp
                                <a href="{{ $item['ruta'] }}"
                                   @click="drawerMovil = false"
                                   :title="colapsado && !drawerMovil ? '{{ $item['titulo'] }}' : ''"
                                   :class="colapsado && !drawerMovil ? 'justify-center px-2' : 'px-2.5 gap-2.5'"
                                   class="flex items-center py-2 rounded-xl text-xs font-semibold transition {{ $activo ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-600/25' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800/80 hover:text-slate-900 dark:hover:text-white' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $item['icono'] !!}</svg>
                                    <div x-show="!colapsado || drawerMovil" x-cloak class="min-w-0 flex-1 flex items-center justify-between gap-2">
                                        <span class="truncate">{{ $item['titulo'] }}</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
            </nav>

            {{-- Pie Sidebar: Sitio público + Usuario --}}
            <div class="p-3 border-t border-slate-200 dark:border-slate-800 space-y-2 bg-slate-50/70 dark:bg-slate-950/40">
                <a href="{{ route('inicio') }}"
                   :class="colapsado && !drawerMovil ? 'justify-center px-2' : 'px-2.5 gap-2'"
                   class="flex items-center py-2 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-200/60 dark:hover:bg-slate-800 transition"
                   title="Ver sitio público">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    <span x-show="!colapsado || drawerMovil" x-cloak>Ver Sitio Público</span>
                </a>

                @if($usuario)
                    <div class="flex items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-2 min-w-0" x-show="!colapsado || drawerMovil" x-cloak>
                            <span class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-600 to-emerald-500 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                {{ $usuario->iniciales() }}
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $usuario->nombre }}</p>
                                <p class="text-[10px] font-medium text-emerald-600 dark:text-emerald-400 truncate">{{ $usuario->roles->first()?->nombre ?? 'Usuario' }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" :class="colapsado && !drawerMovil ? 'mx-auto' : ''">
                            @csrf
                            <button type="submit"
                                    title="Cerrar sesión"
                                    aria-label="Cerrar sesión"
                                    class="p-2 rounded-lg text-slate-500 hover:text-rose-600 dark:text-slate-400 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                </svg>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        </aside>

        {{-- Área Principal --}}
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden print:overflow-visible">
            {{-- Topbar Sticky --}}
            <header class="print:hidden h-16 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 flex items-center justify-between gap-4 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button"
                            @click="drawerMovil = true"
                            :aria-expanded="drawerMovil.toString()"
                            class="lg:hidden p-2 rounded-xl border border-slate-200 dark:border-slate-800 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer"
                            aria-label="Abrir navegación">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white truncate">
                        {{ $titulo }}
                    </h1>
                </div>

                <div class="flex items-center gap-2">
                    @if($usuario && $usuario->esSuperAdminActivo())
                        <a href="{{ route('admin.notas-privadas') }}"
                           title="Bloc de Notas Privado (cifrado)"
                           aria-label="Abrir Bloc de Notas Privado"
                           class="inline-flex items-center gap-1.5 px-2.5 py-2 rounded-xl border text-xs font-semibold transition {{ $moduloActivo === 'notas_privadas' ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm shadow-indigo-600/25' : 'border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                            <span class="hidden sm:inline">Notas</span>
                        </a>
                    @endif

                    <button type="button"
                            @click="alternarTema()"
                            class="p-2 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer"
                            title="Cambiar tema claro/oscuro"
                            aria-label="Cambiar tema claro u oscuro">
                        <svg class="w-4 h-4 hidden dark:block text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <svg class="w-4 h-4 block dark:hidden text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                    </button>

                    <a href="{{ route('cuenta.perfil') }}"
                       class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-800 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition">
                        <span>Mi Perfil</span>
                    </a>
                </div>
            </header>

            {{-- Contenido Scrollable --}}
            <main class="flex-1 overflow-y-auto print:overflow-visible p-4 sm:p-6 lg:p-8 print:p-0">
                <div class="max-w-7xl mx-auto">
                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
