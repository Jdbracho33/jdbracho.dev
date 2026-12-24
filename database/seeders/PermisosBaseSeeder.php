<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Siembra idempotente de los 3 roles base de la plataforma y la matriz de permisos granulares.
 */
class PermisosBaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $rolesBase = [
                [
                    'nombre' => Rol::SUPER_ADMIN,
                    'clave' => Rol::CLAVE_SUPER_ADMIN,
                    'descripcion' => 'Control total de la plataforma, arquitectura, usuarios, roles y configuración global.',
                    'es_sistema' => true,
                ],
                [
                    'nombre' => Rol::EDITOR_INSTRUCTOR,
                    'clave' => Rol::CLAVE_EDITOR_INSTRUCTOR,
                    'descripcion' => 'Gestión editorial de carpetas, páginas, portafolio, programas, cursos LMS, blog y canal.',
                    'es_sistema' => true,
                ],
                [
                    'nombre' => Rol::CLIENTE_ESTUDIANTE,
                    'clave' => Rol::CLAVE_CLIENTE_ESTUDIANTE,
                    'descripcion' => 'Acceso al área de estudiante/cliente, cursos inscritos, descargas autorizadas y comentarios.',
                    'es_sistema' => true,
                ],
            ];

            $roles = [];
            foreach ($rolesBase as $datosRol) {
                $roles[$datosRol['clave']] = Rol::updateOrCreate(
                    ['clave' => $datosRol['clave']],
                    $datosRol
                );
            }

            $catalogoPermisos = [
                // Dashboard
                ['clave' => 'dashboard.ver', 'nombre' => 'Ver dashboard administrativo', 'modulo' => 'DASHBOARD', 'descripcion' => 'Acceder al tablero principal y métricas del panel administrativo.'],

                // Explorador de Carpetas y Páginas (CMS)
                ['clave' => 'explorador.ver', 'nombre' => 'Ver explorador de carpetas y páginas', 'modulo' => 'CMS', 'descripcion' => 'Navegar y consultar carpetas, páginas y biblioteca media.'],
                ['clave' => 'explorador.gestionar', 'nombre' => 'Gestionar carpetas y páginas', 'modulo' => 'CMS', 'descripcion' => 'Crear, editar, mover, duplicar y eliminar carpetas, páginas y bloques.'],

                // Portafolio y Servicios
                ['clave' => 'portafolio.ver', 'nombre' => 'Ver gestión de portafolio', 'modulo' => 'PORTAFOLIO', 'descripcion' => 'Consultar proyectos de portafolio y servicios ofrecidos.'],
                ['clave' => 'portafolio.gestionar', 'nombre' => 'Gestionar portafolio y servicios', 'modulo' => 'PORTAFOLIO', 'descripcion' => 'Crear, editar y publicar proyectos y servicios de agencia.'],

                // Hub de Programas y Licencias
                ['clave' => 'programas.ver', 'nombre' => 'Ver hub de programas', 'modulo' => 'PROGRAMAS', 'descripcion' => 'Consultar programas, versiones, descargas y solicitudes de licencia.'],
                ['clave' => 'programas.gestionar', 'nombre' => 'Gestionar programas y versiones', 'modulo' => 'PROGRAMAS', 'descripcion' => 'Publicar programas, subir versiones y atender solicitudes de licencia.'],
                ['clave' => 'programas.descargar_premium', 'nombre' => 'Descargar programas premium', 'modulo' => 'PROGRAMAS', 'descripcion' => 'Descargar compilaciones reservadas para clientes autorizados.'],

                // Academia LMS
                ['clave' => 'cursos.ver', 'nombre' => 'Ver gestión de academia LMS', 'modulo' => 'ACADEMIA', 'descripcion' => 'Consultar cursos, rutas de aprendizaje, módulos y lecciones.'],
                ['clave' => 'cursos.gestionar', 'nombre' => 'Gestionar cursos y lecciones', 'modulo' => 'ACADEMIA', 'descripcion' => 'Crear y actualizar cursos, módulos, lecciones y certificados.'],
                ['clave' => 'cursos.estudiar', 'nombre' => 'Estudiar en el aula virtual', 'modulo' => 'ACADEMIA', 'descripcion' => 'Inscribirse en cursos gratuitos/autorizados, registrar progreso y emitir certificados.'],
                ['clave' => 'cursos.acceder_premium', 'nombre' => 'Acceder a cursos de pago', 'modulo' => 'ACADEMIA', 'descripcion' => 'Inscribirse y cursar programas académicos marcados como de pago.'],

                // Blog Técnico
                ['clave' => 'blog.ver', 'nombre' => 'Ver gestión de blog', 'modulo' => 'BLOG', 'descripcion' => 'Consultar artículos, etiquetas y comentarios del blog técnico.'],
                ['clave' => 'blog.gestionar', 'nombre' => 'Gestionar artículos y comentarios', 'modulo' => 'BLOG', 'descripcion' => 'Publicar artículos técnicos y moderar comentarios.'],

                // Canal y Comunidad
                ['clave' => 'canal.ver', 'nombre' => 'Ver gestión de canal', 'modulo' => 'CANAL', 'descripcion' => 'Consultar videos, tutoriales cortos y anuncios del canal.'],
                ['clave' => 'canal.gestionar', 'nombre' => 'Gestionar publicaciones del canal', 'modulo' => 'CANAL', 'descripcion' => 'Crear, editar y publicar contenido del canal.'],

                // Usuarios, Roles y Configuración
                ['clave' => 'usuarios.ver', 'nombre' => 'Ver usuarios y roles', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Consultar el listado de usuarios registrados y sus roles.'],
                ['clave' => 'usuarios.gestionar', 'nombre' => 'Gestionar usuarios y accesos', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Crear, editar, activar/desactivar usuarios y asignar roles.'],
                ['clave' => 'roles.gestionar', 'nombre' => 'Gestionar roles y permisos', 'modulo' => 'SEGURIDAD', 'descripcion' => 'Modificar matriz de permisos por rol y excepciones por usuario.'],
                ['clave' => 'configuracion.ver', 'nombre' => 'Ver configuración del sitio', 'modulo' => 'CONFIGURACION', 'descripcion' => 'Consultar parámetros de marca, SEO y redes sociales.'],
                ['clave' => 'configuracion.gestionar', 'nombre' => 'Editar configuración del sitio', 'modulo' => 'CONFIGURACION', 'descripcion' => 'Actualizar marca, logos, redes, tasa referencial USD/Bs. y SEO.'],
            ];

            $permisosPorClave = [];
            foreach ($catalogoPermisos as $item) {
                $permisosPorClave[$item['clave']] = Permiso::updateOrCreate(
                    ['clave' => $item['clave']],
                    $item
                );
            }

            // Super Administrador: todos los permisos
            $roles[Rol::CLAVE_SUPER_ADMIN]->permisos()->sync(
                collect($permisosPorClave)->pluck('id')->all()
            );

            // Editor / Instructor: todo el flujo editorial y académico (sin gestión de usuarios/roles ni configuración global)
            $clavesEditor = [
                'dashboard.ver',
                'explorador.ver',
                'explorador.gestionar',
                'portafolio.ver',
                'portafolio.gestionar',
                'programas.ver',
                'programas.gestionar',
                'programas.descargar_premium',
                'cursos.ver',
                'cursos.gestionar',
                'cursos.estudiar',
                'cursos.acceder_premium',
                'blog.ver',
                'blog.gestionar',
                'canal.ver',
                'canal.gestionar',
            ];
            $roles[Rol::CLAVE_EDITOR_INSTRUCTOR]->permisos()->sync(
                collect($clavesEditor)->map(fn (string $clave) => $permisosPorClave[$clave]->id)->all()
            );

            // Cliente / Estudiante: aula virtual gratuita/autorizada (accesos premium se conceden vía licencia/permiso directo)
            $clavesEstudiante = [
                'cursos.estudiar',
            ];
            $roles[Rol::CLAVE_CLIENTE_ESTUDIANTE]->permisos()->sync(
                collect($clavesEstudiante)->map(fn (string $clave) => $permisosPorClave[$clave]->id)->all()
            );
        });
    }
}
