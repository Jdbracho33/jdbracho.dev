<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'ERP & POS Multimoneda - Saint / A2' }}</title>
    
    <!-- Script de Apariencia Temprana (Previene parpadeo / FOUC de tema y tamaño de letra) -->
    <script>
        (function() {
            window.aplicarPreferenciasVisuales = function() {
                try {
                    const tema = localStorage.getItem('erp_tema') || 'sistema';
                    const tamano = localStorage.getItem('erp_tamano_letra') || 'md';
                    const contraste = localStorage.getItem('erp_contraste') || 'normal';
                    const densidad = localStorage.getItem('erp_densidad') || 'normal';
                    const animaciones = localStorage.getItem('erp_animaciones') || 'activas';

                    let esOscuro = tema === 'oscuro';
                    if (tema === 'sistema') {
                        esOscuro = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                    }

                    const html = document.documentElement;
                    html.setAttribute('data-theme', esOscuro ? 'dark' : 'light');
                    html.setAttribute('data-font-size', tamano);
                    html.setAttribute('data-contrast', contraste);
                    html.setAttribute('data-density', densidad);
                    html.setAttribute('data-animations', animaciones);

                    if (esOscuro) {
                        html.classList.add('dark');
                        html.classList.remove('light');
                    } else {
                        html.classList.add('light');
                        html.classList.remove('dark');
                    }
                } catch (e) {
                    // Silencioso
                }
            };

            window.aplicarPreferenciasVisuales();

            // Escuchar cambios de tema del sistema operativo en vivo
            if (window.matchMedia) {
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function() {
                    const temaActual = localStorage.getItem('erp_tema') || 'sistema';
                    if (temaActual === 'sistema') {
                        window.aplicarPreferenciasVisuales();
                    }
                });
            }

            // Re-aplicar cuando Livewire navegue entre rutas con wire:navigate
            document.addEventListener('livewire:navigated', function() {
                window.aplicarPreferenciasVisuales();
            });
        })();
    </script>

    <!-- Tailwind CSS CDN para renderizado inmediato -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Reglas de Estilo para Apariencia, Accesibilidad y Escala Tipográfica -->
    <style id="estilos-apariencia-global">
        /* 1. ESCALA DE TAMAÑO DE FUENTE DINÁMICA */
        html[data-font-size="sm"] { font-size: 14px !important; }
        html[data-font-size="md"] { font-size: 16px !important; }
        html[data-font-size="lg"] { font-size: 18px !important; }
        html[data-font-size="xl"] { font-size: 20px !important; }

        /* 2. ADAPTACIÓN MODO CLARO (LIGHT THEME) */
        html[data-theme="light"] {
            color-scheme: light;
        }
        html[data-theme="light"] body {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        html[data-theme="light"] .bg-slate-950 {
            background-color: #f8fafc !important;
            color: #0f172a !important;
        }
        html[data-theme="light"] .bg-slate-900 {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border-color: #e2e8f0 !important;
        }
        html[data-theme="light"] .bg-slate-900\/90,
        html[data-theme="light"] .bg-slate-900\/95,
        html[data-theme="light"] .bg-slate-900\/80 {
            background-color: #ffffff !important;
            border-color: #e2e8f0 !important;
        }
        html[data-theme="light"] .bg-slate-800,
        html[data-theme="light"] .bg-slate-800\/80,
        html[data-theme="light"] .bg-slate-800\/90 {
            background-color: #f1f5f9 !important;
            color: #1e293b !important;
            border-color: #cbd5e1 !important;
        }
        html[data-theme="light"] .bg-slate-950\/70,
        html[data-theme="light"] .bg-slate-950\/80,
        html[data-theme="light"] .bg-slate-950\/60 {
            background-color: #f8fafc !important;
            border-color: #e2e8f0 !important;
        }
        html[data-theme="light"] .border-slate-800,
        html[data-theme="light"] .border-slate-800\/80,
        html[data-theme="light"] .border-slate-800\/60 {
            border-color: #e2e8f0 !important;
        }
        html[data-theme="light"] .border-slate-700,
        html[data-theme="light"] .border-slate-700\/60 {
            border-color: #cbd5e1 !important;
        }
        html[data-theme="light"] .text-white {
            color: #0f172a !important;
        }
        html[data-theme="light"] .text-slate-100 {
            color: #0f172a !important;
        }
        html[data-theme="light"] .text-slate-200 {
            color: #1e293b !important;
        }
        html[data-theme="light"] .text-slate-300 {
            color: #334155 !important;
        }
        html[data-theme="light"] .text-slate-400 {
            color: #64748b !important;
        }
        html[data-theme="light"] input:not([type="checkbox"]):not([type="radio"]),
        html[data-theme="light"] select,
        html[data-theme="light"] textarea {
            background-color: #ffffff !important;
            color: #0f172a !important;
            border-color: #cbd5e1 !important;
        }

        /* 3. ADAPTACIÓN MODO OSCURO (DARK THEME) EN POS Y VISTAS CLARAS */
        html[data-theme="dark"] {
            color-scheme: dark;
        }
        html[data-theme="dark"] body {
            background-color: #020617 !important;
            color: #f8fafc !important;
        }
        html[data-theme="dark"] .bg-slate-100 {
            background-color: #020617 !important;
            color: #f8fafc !important;
        }
        html[data-theme="dark"] .bg-white {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border-color: #1e293b !important;
        }
        html[data-theme="dark"] .text-slate-800 {
            color: #f1f5f9 !important;
        }
        html[data-theme="dark"] .text-slate-900 {
            color: #ffffff !important;
        }
        html[data-theme="dark"] .text-slate-700 {
            color: #cbd5e1 !important;
        }
        html[data-theme="dark"] .text-slate-600 {
            color: #94a3b8 !important;
        }
        html[data-theme="dark"] .border-slate-200,
        html[data-theme="dark"] .border-slate-100 {
            border-color: #1e293b !important;
        }
        html[data-theme="dark"] .border-slate-300 {
            border-color: #334155 !important;
        }
        html[data-theme="dark"] .bg-slate-50 {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }
        html[data-theme="dark"] .divide-slate-100 > :not([hidden]) ~ :not([hidden]) {
            border-color: #1e293b !important;
        }

        /* 4. MODO ALTO CONTRASTE */
        html[data-contrast="high"] * {
            font-weight: 500 !important;
        }
        html[data-contrast="high"] button,
        html[data-contrast="high"] input,
        html[data-contrast="high"] select {
            border-width: 2px !important;
        }
        html[data-contrast="high"] .text-slate-400,
        html[data-contrast="high"] .text-slate-500 {
            color: #cbd5e1 !important;
        }

        /* 5. DENSIDAD COMPACTA */
        html[data-density="compact"] td, 
        html[data-density="compact"] th {
            padding-top: 0.35rem !important;
            padding-bottom: 0.35rem !important;
        }
        html[data-density="compact"] nav a {
            padding-top: 0.35rem !important;
            padding-bottom: 0.35rem !important;
        }

        /* 6. REDUCCIÓN DE ANIMACIONES */
        html[data-animations="reducidas"] *,
        html[data-animations="reducidas"] *::before,
        html[data-animations="reducidas"] *::after {
            animation-duration: 0.001ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.001ms !important;
        }

        /* 7. PRESERVACIÓN DE IMPRESIÓN FISCAL (SIEMPRE FONDO BLANCO Y TEXTO NEGRO) */
        @media print {
            html, body, #seccion-impresion-pos, #seccion-impresion-cierre {
                background: #ffffff !important;
                color: #000000 !important;
                filter: none !important;
            }
        }
    </style>
    
    @livewireStyles
</head>
<body class="bg-slate-100 font-sans antialiased">
    @auth
    <!-- CENTRO DE NOTIFICACIONES PERSISTENTE GLOBAL (ALPINE.JS + LOCALSTORAGE) -->
    <div x-data="{
            abierto: false,
            alertas: [],
            toastActual: null,
            tipoToast: 'info',
            get noLeidas() {
                return this.alertas.filter(a => !a.leida).length;
            },
            init() {
                try {
                    const guardadas = localStorage.getItem('erp_historial_alertas');
                    if (guardadas) {
                        this.alertas = JSON.parse(guardadas);
                    }
                } catch(e) {
                    this.alertas = [];
                }

                window.addEventListener('alerta', (e) => {
                    const detalle = Array.isArray(e.detail) ? e.detail[0] : (e.detail || {});
                    const mensaje = detalle.mensaje || 'Nueva notificación del sistema';
                    const tipo = detalle.tipo || 'info';
                    this.agregarAlerta(mensaje, tipo);
                });
            },
            agregarAlerta(mensaje, tipo) {
                const ahora = new Date();
                const horaStr = ahora.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                const nuevaAlerta = {
                    id: Date.now() + Math.random(),
                    mensaje: mensaje,
                    tipo: tipo,
                    hora: horaStr,
                    leida: false
                };

                this.alertas.unshift(nuevaAlerta);
                if (this.alertas.length > 20) {
                    this.alertas = this.alertas.slice(0, 20);
                }
                this.guardar();

                // Mostrar Toast momentáneo
                this.toastActual = mensaje;
                this.tipoToast = tipo;
                setTimeout(() => {
                    if (this.toastActual === mensaje) {
                        this.toastActual = null;
                    }
                }, 4000);
            },
            marcarTodasLeidas() {
                this.alertas.forEach(a => a.leida = true);
                this.guardar();
            },
            limpiarHistorial() {
                this.alertas = [];
                this.guardar();
            },
            guardar() {
                try {
                    localStorage.setItem('erp_historial_alertas', JSON.stringify(this.alertas));
                } catch(e) {}
            }
         }" 
         class="fixed top-3 right-4 z-50 no-print text-xs font-sans">
        
        <!-- Toast de Notificación Rápida Global -->
        <div x-show="toastActual" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 transform translate-y-2"
             x-transition:enter-end="opacity-100 transform translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed top-4 right-16 z-50 max-w-sm px-4 py-2.5 rounded-xl shadow-2xl text-white font-medium flex items-center space-x-2.5 border backdrop-blur-md"
             :class="{
                'bg-emerald-600/95 border-emerald-500 shadow-emerald-600/20': tipoToast === 'success',
                'bg-rose-600/95 border-rose-500 shadow-rose-600/20': tipoToast === 'error',
                'bg-amber-600/95 border-amber-500 shadow-amber-600/20': tipoToast === 'warning',
                'bg-indigo-600/95 border-indigo-500 shadow-indigo-600/20': tipoToast === 'info'
             }"
             style="display: none;">
            <span class="text-sm">🔔</span>
            <span x-text="toastActual" class="text-xs"></span>
        </div>

        <!-- Botón Campana con Contador -->
        <div class="relative">
            <button type="button" 
                    @click="abierto = !abierto; if(abierto) marcarTodasLeidas();"
                    class="relative p-2 rounded-xl bg-slate-900/90 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-700/80 shadow-lg backdrop-blur-md transition flex items-center justify-center cursor-pointer"
                    title="Centro de Notificaciones y Alertas">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                </svg>
                <template x-if="noLeidas > 0">
                    <span class="absolute -top-1 -right-1 bg-rose-500 text-white rounded-full text-[9px] font-black px-1.5 py-0.2 animate-pulse shadow-md"
                          x-text="noLeidas"></span>
                </template>
            </button>

            <!-- Dropdown del Historial de Alertas -->
            <div x-show="abierto" 
                 @click.outside="abierto = false"
                 @keydown.escape.window="abierto = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="absolute right-0 mt-2 w-80 sm:w-96 bg-slate-900 border border-slate-800 rounded-2xl shadow-2xl overflow-hidden backdrop-blur-xl z-50"
                 style="display: none;">
                
                <!-- Encabezado Dropdown -->
                <div class="px-4 py-3 bg-slate-950/80 border-b border-slate-800 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm">🔔</span>
                        <h4 class="font-bold text-white text-xs">Centro de Notificaciones</h4>
                        <span class="px-1.5 py-0.5 rounded-full bg-slate-800 text-slate-400 text-[10px] font-mono" x-text="alertas.length"></span>
                    </div>
                    <div class="flex items-center space-x-2">
                        <button type="button" 
                                @click="limpiarHistorial()" 
                                x-show="alertas.length > 0"
                                class="text-[10px] text-slate-400 hover:text-rose-400 transition underline cursor-pointer">
                            Limpiar
                        </button>
                        <button type="button" 
                                @click="abierto = false" 
                                class="text-slate-400 hover:text-white p-0.5 rounded text-sm font-bold">
                            &times;
                        </button>
                    </div>
                </div>

                <!-- Lista de Notificaciones -->
                <div class="max-h-80 overflow-y-auto divide-y divide-slate-800/80">
                    <template x-if="alertas.length === 0">
                        <div class="p-6 text-center text-slate-500 space-y-1">
                            <span class="text-2xl block mb-1">📭</span>
                            <p class="font-medium text-slate-400">Sin notificaciones recientes</p>
                            <p class="text-[10px]">Las alertas operativas del sistema se registrarán aquí automáticamente.</p>
                        </div>
                    </template>

                    <template x-for="alerta in alertas" :key="alerta.id">
                        <div class="p-3 hover:bg-slate-800/50 transition flex items-start space-x-2.5">
                            <span class="text-xs mt-0.5 flex-shrink-0"
                                  :class="{
                                      'text-emerald-400': alerta.tipo === 'success',
                                      'text-rose-400': alerta.tipo === 'error',
                                      'text-amber-400': alerta.tipo === 'warning',
                                      'text-indigo-400': alerta.tipo === 'info'
                                  }"
                                  x-text="alerta.tipo === 'success' ? '✔' : (alerta.tipo === 'error' ? '✖' : (alerta.tipo === 'warning' ? '⚠' : 'ℹ'))">
                            </span>
                            <div class="flex-1 min-w-0">
                                <p class="text-slate-200 text-xs leading-snug break-words" x-text="alerta.mensaje"></p>
                                <span class="text-[10px] text-slate-500 font-mono mt-1 block" x-text="alerta.hora"></span>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Pie Dropdown -->
                <div class="px-4 py-2 bg-slate-950/60 border-t border-slate-800 text-center text-[10px] text-slate-500">
                    Últimas 20 alertas guardadas en este navegador
                </div>
            </div>
        </div>
    </div>
    @endauth

    {{ $slot }}

    @auth
        <livewire:componentes.autorizacion-supervisor-modal />
    @endauth

    @livewireScripts
</body>
</html>
