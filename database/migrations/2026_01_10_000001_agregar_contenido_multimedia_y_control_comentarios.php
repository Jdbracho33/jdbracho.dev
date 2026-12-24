<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proyectos_portafolio')) {
            Schema::table('proyectos_portafolio', function (Blueprint $table): void {
                if (! Schema::hasColumn('proyectos_portafolio', 'etapas_json')) {
                    $table->json('etapas_json')->nullable()->after('galeria_json');
                }
                if (! Schema::hasColumn('proyectos_portafolio', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('destacado');
                }
            });
        }

        if (Schema::hasTable('servicios_agencia')) {
            Schema::table('servicios_agencia', function (Blueprint $table): void {
                if (! Schema::hasColumn('servicios_agencia', 'etapas_json')) {
                    $table->json('etapas_json')->nullable()->after('caracteristicas_json');
                }
            });
        }

        if (Schema::hasTable('programas')) {
            Schema::table('programas', function (Blueprint $table): void {
                if (! Schema::hasColumn('programas', 'etapas_json')) {
                    $table->json('etapas_json')->nullable()->after('plataformas_json');
                }
                if (! Schema::hasColumn('programas', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('destacado');
                }
            });
        }

        if (Schema::hasTable('articulos')) {
            Schema::table('articulos', function (Blueprint $table): void {
                if (! Schema::hasColumn('articulos', 'etapas_json')) {
                    $table->json('etapas_json')->nullable()->after('contenido_markdown');
                }
                if (! Schema::hasColumn('articulos', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('destacado');
                }
            });
        }

        if (Schema::hasTable('publicaciones_canal')) {
            Schema::table('publicaciones_canal', function (Blueprint $table): void {
                if (! Schema::hasColumn('publicaciones_canal', 'etapas_json')) {
                    $table->json('etapas_json')->nullable()->after('contenido_markdown');
                }
                if (! Schema::hasColumn('publicaciones_canal', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('destacada');
                }
            });
        }

        if (Schema::hasTable('cursos')) {
            Schema::table('cursos', function (Blueprint $table): void {
                if (! Schema::hasColumn('cursos', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('destacado');
                }
            });
        }

        if (Schema::hasTable('lecciones')) {
            Schema::table('lecciones', function (Blueprint $table): void {
                if (! Schema::hasColumn('lecciones', 'comentarios_habilitados')) {
                    $table->boolean('comentarios_habilitados')->default(true)->after('publicada');
                }
            });
        }

        if (Schema::hasTable('configuracion_sitio')) {
            Schema::table('configuracion_sitio', function (Blueprint $table): void {
                if (! Schema::hasColumn('configuracion_sitio', 'comentarios_habilitados_global')) {
                    $table->boolean('comentarios_habilitados_global')->default(true)->after('registro_publico_habilitado');
                }
                if (! Schema::hasColumn('configuracion_sitio', 'comentarios_autoaprobados')) {
                    $table->boolean('comentarios_autoaprobados')->default(true)->after('comentarios_habilitados_global');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('configuracion_sitio')) {
            Schema::table('configuracion_sitio', function (Blueprint $table): void {
                $cols = array_values(array_filter([
                    Schema::hasColumn('configuracion_sitio', 'comentarios_habilitados_global') ? 'comentarios_habilitados_global' : null,
                    Schema::hasColumn('configuracion_sitio', 'comentarios_autoaprobados') ? 'comentarios_autoaprobados' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        foreach (['lecciones', 'cursos'] as $tabla) {
            if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'comentarios_habilitados')) {
                Schema::table($tabla, function (Blueprint $table): void {
                    $table->dropColumn('comentarios_habilitados');
                });
            }
        }

        foreach (['publicaciones_canal', 'articulos', 'programas', 'proyectos_portafolio'] as $tabla) {
            if (Schema::hasTable($tabla)) {
                Schema::table($tabla, function (Blueprint $table) use ($tabla): void {
                    $cols = array_values(array_filter([
                        Schema::hasColumn($tabla, 'etapas_json') ? 'etapas_json' : null,
                        Schema::hasColumn($tabla, 'comentarios_habilitados') ? 'comentarios_habilitados' : null,
                    ]));
                    if ($cols !== []) {
                        $table->dropColumn($cols);
                    }
                });
            }
        }

        if (Schema::hasTable('servicios_agencia') && Schema::hasColumn('servicios_agencia', 'etapas_json')) {
            Schema::table('servicios_agencia', function (Blueprint $table): void {
                $table->dropColumn('etapas_json');
            });
        }
    }
};
