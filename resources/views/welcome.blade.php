<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-950 text-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Software Administrativo Multimoneda • Guía de Instalación</title>
    
    <!-- Fuentes Google -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800,900&display=swap" rel="stylesheet" />

    <!-- Tailwind CSS CDN para renderizado garantizado en cualquier entorno -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="h-full font-sans antialiased bg-slate-950 text-slate-100 flex flex-col justify-between selection:bg-indigo-500 selection:text-white"
      x-data="{
          sistemaActivo: 'windows',
          copiado: null,
          copiarTexto(texto, id) {
              navigator.clipboard.writeText(texto);
              this.copiado = id;
              setTimeout(() => { this.copiado = null; }, 2500);
          }
      }">

    <!-- ENCABEZADO SUPERIOR -->
    <header class="border-b border-slate-800 bg-slate-900/80 backdrop-blur-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-6 py-4 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 bg-gradient-to-br from-indigo-500 to-indigo-700 rounded-xl flex items-center justify-center text-white font-black text-lg shadow-lg shadow-indigo-600/30">
                    ERP
                </div>
                <div>
                    <span class="text-base font-extrabold text-white tracking-tight block">Software Administrativo Multimoneda</span>
                    <span class="text-[11px] text-indigo-400 font-mono font-semibold">Laravel 12 &bull; Livewire 3 &bull; Cumplimiento SENIAT</span>
                </div>
            </div>

            <div class="flex items-center space-x-3">
                @auth
                    @if(auth()->user()->esSuperAdmin())
                        <a href="{{ route('admin.carpetas') }}" 
                           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2">
                            <span>📂</span>
                            <span>Panel Administrativo</span>
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" 
                           class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2">
                            <span>📊</span>
                            <span>Tablero / Dashboard</span>
                        </a>
                    @endif
                    <a href="{{ route('pos') }}" 
                       class="px-4 py-2 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2">
                        <span>🛒</span>
                        <span>Punto de Venta (POS)</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" 
                       class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white rounded-xl text-xs font-bold shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2">
                        <span>🔐</span>
                        <span>INICIAR SESIÓN</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- CUERPO PRINCIPAL -->
    <main class="flex-1 py-12 px-6">
        <div class="max-w-6xl mx-auto space-y-12">
            
            <!-- HERO BANNER -->
            <div class="text-center space-y-4 max-w-3xl mx-auto">
                <span class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 inline-flex items-center space-x-2 shadow-sm">
                    <span>⚡</span>
                    <span>Guía de Instalación y Despliegue Multiplataforma</span>
                </span>
                
                <h1 class="text-3xl sm:text-5xl font-black text-white tracking-tight leading-tight">
                    Software Administrativo, Facturación y Punto de Venta Fiscal
                </h1>
                
                <p class="text-sm sm:text-base text-slate-400 leading-relaxed">
                    Diseñado para ejecutarse de forma ágil y nativa en <strong class="text-white">Windows</strong>, <strong class="text-white">macOS</strong> y <strong class="text-white">Linux</strong>. Cumple con la normativa tributaria del SENIAT (Providencia N° SNAT/2011/00071, IGTF 3%, Libro de Ventas) y liquidación bimoneda (VES / USD / EUR / COP).
                </p>

                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <a href="#guia-instalacion" 
                       class="px-5 py-2.5 bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold rounded-xl border border-slate-700 transition flex items-center space-x-2">
                        <span>💻</span>
                        <span>Instrucciones de Instalación</span>
                    </a>
                    <a href="{{ route('login') }}" 
                       class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-emerald-600/30 transition flex items-center space-x-2">
                        <span>🚀</span>
                        <span>Ingresar al Sistema (Login)</span>
                    </a>
                </div>
            </div>

            <!-- TARJETAS DE CARACTERÍSTICAS PRINCIPALES -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-2.5 shadow-lg">
                    <span class="text-3xl block">🪙</span>
                    <h3 class="text-sm font-bold text-white">Multimoneda & Tasa Oficial</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Control de cotización oficial BCV con protección de solo lectura en el POS y soporte para cuentas bancarias discriminadas (Venezuela, BNC, Zelle, Efectivo USD).
                    </p>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-2.5 shadow-lg">
                    <span class="text-3xl block">⚖️</span>
                    <h3 class="text-sm font-bold text-white">Cumplimiento SENIAT</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Facturas fiscales bajo Providencia 00071, control de alícuotas (General 16%, Reducida 8%, Exento), percepción de IGTF (3%) y generación del Libro de Ventas Fiscal.
                    </p>
                </div>

                <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 space-y-2.5 shadow-lg">
                    <span class="text-3xl block">🏢</span>
                    <h3 class="text-sm font-bold text-white">Identidad & Logotipo del Local</h3>
                    <p class="text-xs text-slate-400 leading-relaxed">
                        Panel independiente para configurar razón social, dueño, RIF, dirección, teléfonos y subir el logotipo del negocio con previsualización en vivo.
                    </p>
                </div>
            </div>

            <!-- SECCIÓN: GUÍA DE INSTALACIÓN POR SISTEMA OPERATIVO -->
            <div id="guia-instalacion" class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-2xl space-y-6">
                
                <div class="border-b border-slate-800 pb-5 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-white flex items-center space-x-2.5">
                            <span>🛠️</span>
                            <span>Instrucciones de Instalación por Sistema Operativo</span>
                        </h2>
                        <p class="text-xs text-slate-400 mt-1">Seleccione su sistema operativo para ver los pasos de instalación y puesta en marcha</p>
                    </div>

                    <!-- SELECTOR DE PESTAÑAS (WINDOWS / MAC / LINUX) -->
                    <div class="flex items-center p-1 bg-slate-950 rounded-xl border border-slate-800 text-xs font-bold">
                        <button type="button" 
                                @click="sistemaActivo = 'windows'"
                                :class="sistemaActivo === 'windows' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white'"
                                class="px-4 py-2 rounded-lg transition flex items-center space-x-2">
                            <span>🪟</span>
                            <span>Windows</span>
                        </button>
                        <button type="button" 
                                @click="sistemaActivo = 'mac'"
                                :class="sistemaActivo === 'mac' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white'"
                                class="px-4 py-2 rounded-lg transition flex items-center space-x-2">
                            <span>🍎</span>
                            <span>macOS</span>
                        </button>
                        <button type="button" 
                                @click="sistemaActivo = 'linux'"
                                :class="sistemaActivo === 'linux' ? 'bg-indigo-600 text-white shadow' : 'text-slate-400 hover:text-white'"
                                class="px-4 py-2 rounded-lg transition flex items-center space-x-2">
                            <span>🐧</span>
                            <span>Linux</span>
                        </button>
                    </div>
                </div>

                <!-- 1. GUÍA PARA WINDOWS -->
                <div x-show="sistemaActivo === 'windows'" x-cloak class="space-y-6">
                    <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800 space-y-3">
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">Método 1: Instalación Rápida con 1 Clic (Recomendado)</span>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            El proyecto incluye scripts por lotes (<code class="text-amber-400 font-mono">.bat</code>) preparados para automatizar la configuración en Windows:
                        </p>
                        <ol class="list-decimal list-inside text-xs text-slate-400 space-y-1.5 pl-2">
                            <li>Abra la carpeta del proyecto en el Explorador de Archivos de Windows.</li>
                            <li>Haga doble clic en el archivo <strong class="text-white font-mono bg-slate-900 px-2 py-0.5 rounded border border-slate-800">instalar_windows.bat</strong>. El script creará el archivo <code class="text-indigo-300 font-mono">.env</code>, instalará dependencias, generará la clave de cifrado y ejecutará las migraciones.</li>
                            <li>Para abrir y usar el software, haga doble clic en <strong class="text-white font-mono bg-slate-900 px-2 py-0.5 rounded border border-slate-800">iniciar_windows.bat</strong>. Se abrirá automáticamente su navegador en <span class="text-emerald-400 font-mono">http://127.0.0.1:8000</span>.</li>
                        </ol>
                    </div>

                    <div class="space-y-3">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Método 2: Entorno Recomendado para Windows (Laragon)</span>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Si no tiene PHP ni MySQL en Windows, la opción más rápida y estable es <strong>Laragon</strong> (incluye PHP 8.2+, MySQL y Composer en 1 solo instalador sin configuraciones complejas):
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 space-y-1">
                                <strong class="text-white block">1. Descargar Laragon</strong>
                                <span class="text-slate-400 block text-[11px]">Descargue la versión Full desde <a href="https://laragon.org/download/" target="_blank" class="text-indigo-400 hover:underline">laragon.org</a>.</span>
                            </div>
                            <div class="p-4 bg-slate-950 rounded-xl border border-slate-800 space-y-1">
                                <strong class="text-white block">2. Iniciar Servicios</strong>
                                <span class="text-slate-400 block text-[11px]">Abra Laragon y haga clic en <em>"Start All"</em> para encender Apache/Nginx y MySQL.</span>
                            </div>
                        </div>
                    </div>

                    <!-- Comandos manuales Windows PowerShell / CMD -->
                    <div class="space-y-2">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Comandos Manuales por Consola (CMD / PowerShell):</span>
                        <div class="relative bg-slate-950 p-4 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400 overflow-x-auto space-y-1">
                            <p>composer install</p>
                            <p>copy .env.example .env</p>
                            <p>php artisan key:generate</p>
                            <p>php artisan migrate --seed</p>
                            <p>php artisan storage:link</p>
                            <p>php artisan serve</p>
                            <button type="button" 
                                    @click="copiarTexto('composer install\ncopy .env.example .env\nphp artisan key:generate\nphp artisan migrate --seed\nphp artisan storage:link\nphp artisan serve', 'win_cmd')"
                                    class="absolute top-3 right-3 px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700 transition">
                                <span x-text="copiado === 'win_cmd' ? '✓ Copiado' : 'Copiar Comandos'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 2. GUÍA PARA MACOS -->
                <div x-show="sistemaActivo === 'mac'" x-cloak class="space-y-6">
                    <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800 space-y-3">
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">Método 1: Script Automatizado para macOS</span>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Abra la aplicación <strong>Terminal</strong> en su Mac, navegue a la carpeta del proyecto y ejecute:
                        </p>
                        <div class="relative bg-slate-900 p-3.5 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400">
                            <span>bash instalar_linux_mac.sh</span>
                            <button type="button" 
                                    @click="copiarTexto('bash instalar_linux_mac.sh', 'mac_sh')"
                                    class="absolute top-2.5 right-2.5 px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'mac_sh' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Requisitos Previos con Homebrew (Apple Silicon M1/M2/M3 e Intel):</span>
                        <div class="relative bg-slate-950 p-4 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400 overflow-x-auto space-y-1">
                            <p><span class="text-slate-500"># Instalar PHP y extensiones necesarias:</span></p>
                            <p>brew install php composer mysql</p>
                            <p>brew services start mysql</p>
                            <button type="button" 
                                    @click="copiarTexto('brew install php composer mysql && brew services start mysql', 'mac_brew')"
                                    class="absolute top-3 right-3 px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'mac_brew' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    <!-- Comandos manuales Mac -->
                    <div class="space-y-2">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Paso a Paso Manual en macOS:</span>
                        <div class="relative bg-slate-950 p-4 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400 overflow-x-auto space-y-1">
                            <p>composer install</p>
                            <p>cp .env.example .env</p>
                            <p>php artisan key:generate</p>
                            <p>php artisan migrate --seed</p>
                            <p>php artisan storage:link</p>
                            <p>php artisan serve</p>
                            <button type="button" 
                                    @click="copiarTexto('composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed && php artisan storage:link && php artisan serve', 'mac_manual')"
                                    class="absolute top-3 right-3 px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'mac_manual' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- 3. GUÍA PARA LINUX -->
                <div x-show="sistemaActivo === 'linux'" x-cloak class="space-y-6">
                    <div class="bg-slate-950 p-5 rounded-2xl border border-slate-800 space-y-3">
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider block">Método 1: Script Automatizado para Linux</span>
                        <p class="text-xs text-slate-300 leading-relaxed">
                            Abra su terminal en la carpeta del proyecto y ejecute el script instalador:
                        </p>
                        <div class="relative bg-slate-900 p-3.5 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400">
                            <span>bash instalar_linux_mac.sh</span>
                            <button type="button" 
                                    @click="copiarTexto('bash instalar_linux_mac.sh', 'linux_sh')"
                                    class="absolute top-2.5 right-2.5 px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'linux_sh' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Instalación de Paquetes en Ubuntu / Debian / Mint:</span>
                        <div class="relative bg-slate-950 p-4 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400 overflow-x-auto space-y-1">
                            <p>sudo apt update</p>
                            <p>sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-bcmath composer mysql-server</p>
                            <p>sudo systemctl start mysql</p>
                            <button type="button" 
                                    @click="copiarTexto('sudo apt update && sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-bcmath composer mysql-server && sudo systemctl start mysql', 'linux_apt')"
                                    class="absolute top-3 right-3 px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'linux_apt' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider block">Puesta en Marcha Manual:</span>
                        <div class="relative bg-slate-950 p-4 rounded-xl border border-slate-800 font-mono text-xs text-emerald-400 overflow-x-auto space-y-1">
                            <p>composer install</p>
                            <p>cp .env.example .env</p>
                            <p>php artisan key:generate</p>
                            <p>php artisan migrate --seed</p>
                            <p>php artisan storage:link</p>
                            <p>php artisan serve</p>
                            <button type="button" 
                                    @click="copiarTexto('composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed && php artisan storage:link && php artisan serve', 'linux_manual')"
                                    class="absolute top-3 right-3 px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 text-[10px] font-sans font-bold rounded-lg border border-slate-700">
                                <span x-text="copiado === 'linux_manual' ? '✓ Copiado' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- DATOS DE ACCESO POR DEFECTO -->
                <div class="pt-6 border-t border-slate-800">
                    <div class="bg-gradient-to-r from-indigo-950/60 to-slate-950 border border-indigo-900/60 rounded-2xl p-5 flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400 flex items-center space-x-1.5">
                                <span>🔑</span>
                                <span>Credenciales de Acceso Administrador (Generadas por Seeder)</span>
                            </span>
                            <p class="text-xs text-slate-300">
                                Utilice estas credenciales tras ejecutar las migraciones iniciales para entrar al sistema:
                            </p>
                            <div class="flex flex-wrap items-center gap-4 pt-1 font-mono text-xs">
                                <span class="bg-slate-900 px-3 py-1 rounded-lg border border-slate-800 text-white">
                                    Usuario: <strong class="text-emerald-400">admin@admin.com</strong>
                                </span>
                                <span class="bg-slate-900 px-3 py-1 rounded-lg border border-slate-800 text-white">
                                    Contraseña: <strong class="text-amber-400">admin123</strong>
                                </span>
                            </div>
                        </div>

                        <a href="{{ route('login') }}" 
                           class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center space-x-2">
                            <span>🚀</span>
                            <span>Ir a Pantalla de Login</span>
                        </a>
                    </div>
                </div>

            </div>

        </div>
    </main>

    <!-- PIE DE PÁGINA -->
    <footer class="border-t border-slate-800 bg-slate-900 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-6 flex flex-wrap items-center justify-between gap-4">
            <span>&copy; {{ date('Y') }} Software Administrativo Multimoneda • Estilo Saint Enterprise / A2</span>
            <span>Compatible con Windows 10/11, macOS y Linux &bull; PHP 8.2+ &bull; MySQL</span>
        </div>
    </footer>

</body>
</html>
