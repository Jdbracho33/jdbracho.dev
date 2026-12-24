<div class="space-y-6">
    {{-- Banner Ejecutivo --}}
    <div class="rounded-3xl bg-gradient-to-r from-indigo-600 via-indigo-700 to-violet-700 p-6 sm:p-8 text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div class="space-y-2">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-[11px] font-bold bg-white/15 border border-white/20">
                <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                <span>Plataforma Integral · CMS + Portafolio + Programas + LMS + Blog + Canal</span>
            </span>
            <h2 class="text-2xl sm:text-3xl font-black tracking-tight">Bienvenido, {{ auth()->user()->nombre }}</h2>
            <p class="text-sm text-indigo-100 max-w-2xl">
                Todos los módulos de <strong>{{ $config->nombre_marca }}</strong> están activos y conectados en un solo ecosistema.
            </p>
        </div>

        <div class="flex flex-wrap gap-2.5 shrink-0">
            @if(auth()->user()->tienePermiso('explorador.ver'))
                <a href="{{ route('admin.explorador') }}"
                   class="px-4 py-2.5 rounded-xl bg-white text-indigo-700 hover:bg-indigo-50 text-xs font-extrabold transition">
                    Explorador CMS
                </a>
            @endif
            @if(auth()->user()->tienePermiso('cursos.ver'))
                <a href="{{ route('admin.cursos') }}"
                   class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/20 text-xs font-bold transition">
                    Academia LMS
                </a>
            @endif
            @if(auth()->user()->esSuperAdmin())
                <a href="{{ route('admin.cursos', ['pestana' => 'certificados']) }}"
                   class="px-4 py-2.5 rounded-xl bg-emerald-400/20 hover:bg-emerald-400/30 text-white border border-emerald-300/35 text-xs font-bold transition">
                    Vista previa Certificados
                </a>
            @endif
            @if(auth()->user()->tienePermiso('blog.ver'))
                <a href="{{ route('admin.blog') }}"
                   class="px-4 py-2.5 rounded-xl bg-white/15 hover:bg-white/25 text-white border border-white/20 text-xs font-bold transition">
                    Blog Técnico
                </a>
            @endif
        </div>
    </div>

    {{-- KPIs Reales --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-ui.tarjeta-kpi
            etiqueta="Academia LMS"
            :valor="$kpis['total_cursos'].' cursos'"
            :detalle="$kpis['total_inscripciones'].' inscripciones · '.$kpis['total_certificados'].' certificados UUID'"
            color="violet" />

        <x-ui.tarjeta-kpi
            etiqueta="Blog & Canal"
            :valor="$kpis['total_articulos'].' / '.$kpis['total_canal']"
            detalle="Artículos técnicos y publicaciones del canal"
            color="sky" />

        <x-ui.tarjeta-kpi
            etiqueta="Programas & Descargas"
            :valor="$kpis['total_programas'].' / '.number_format($kpis['total_descargas'])"
            :detalle="$kpis['solicitudes_pendientes'].' solicitudes de licencia pendientes'"
            color="emerald" />

        <x-ui.tarjeta-kpi
            etiqueta="CMS & Usuarios"
            :valor="$kpis['total_paginas'].' pág. / '.$kpis['total_usuarios'].' usr'"
            :detalle="$kpis['total_carpetas'].' carpetas · '.$kpis['total_proyectos'].' proyectos'"
            color="indigo" />
    </div>

    {{-- Distribución por Roles + Últimos Usuarios --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Distribución por Roles</h3>
                <x-ui.badge color="indigo">RBAC</x-ui.badge>
            </div>
            <div class="space-y-3">
                @foreach($rolesConConteo as $rol)
                    <div wire:key="rol-kpi-{{ $rol->id }}" class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200/80 dark:border-slate-800 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ $rol->nombre }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $rol->permisos_count }} permisos asignados</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 text-xs font-black">
                            {{ $rol->usuarios_count }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-2 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Últimos Usuarios Registrados</h3>
                @if(auth()->user()->tienePermiso('usuarios.ver'))
                    <a href="{{ route('admin.usuarios') }}" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">Ver todos →</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="text-[11px] uppercase text-slate-500 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                        <tr>
                            <th class="py-2.5 pr-4">Usuario</th>
                            <th class="py-2.5 pr-4">Rol</th>
                            <th class="py-2.5 pr-4">Estado</th>
                            <th class="py-2.5 text-right">Registro</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        @forelse($ultimosUsuarios as $item)
                            <tr wire:key="ultimo-usuario-{{ $item->id }}">
                                <td class="py-3 pr-4">
                                    <p class="font-bold text-slate-900 dark:text-white">{{ $item->nombre }}</p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $item->email }}</p>
                                </td>
                                <td class="py-3 pr-4">
                                    <x-ui.badge color="indigo">{{ $item->roles->first()?->nombre ?? 'Sin rol' }}</x-ui.badge>
                                </td>
                                <td class="py-3 pr-4">
                                    <x-ui.badge :color="$item->activo ? 'emerald' : 'rose'">
                                        {{ $item->activo ? 'Activo' : 'Inactivo' }}
                                    </x-ui.badge>
                                </td>
                                <td class="py-3 text-right text-slate-500 dark:text-slate-400 whitespace-nowrap">
                                    {{ $item->created_at?->diffForHumans() }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-500 dark:text-slate-400">No hay usuarios registrados todavía.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
