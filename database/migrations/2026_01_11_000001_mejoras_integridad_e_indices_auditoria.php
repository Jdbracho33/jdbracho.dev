<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AUD-09: Impedir borrado físico en cascada de certificados oficiales al borrar cursos o usuarios
        Schema::table('certificados', function (Blueprint $table): void {
            $table->dropForeign(['usuario_id']);
            $table->dropForeign(['curso_id']);
        });

        Schema::table('certificados', function (Blueprint $table): void {
            $table->foreign('usuario_id')->references('id')->on('usuarios')->restrictOnDelete();
            $table->foreign('curso_id')->references('id')->on('cursos')->restrictOnDelete();
            $table->index('curso_id', 'idx_certificados_curso_id');
        });

        // AUD-15: Índices compuestos para menú CMS, recálculo de progreso y resumen de evaluaciones
        Schema::table('paginas', function (Blueprint $table): void {
            $table->index(['estado_id', 'mostrar_en_menu', 'visibilidad_id', 'orden'], 'idx_paginas_menu_publico');
        });

        Schema::table('lecciones', function (Blueprint $table): void {
            $table->index(['modulo_curso_id', 'publicada'], 'idx_lecciones_modulo_publicada');
        });

        Schema::table('inscripciones_curso', function (Blueprint $table): void {
            $table->index('curso_id', 'idx_inscripciones_curso_id');
        });

        Schema::table('progreso_lecciones', function (Blueprint $table): void {
            $table->index(['leccion_id', 'completada', 'usuario_id'], 'idx_progreso_leccion_comp_usr');
            $table->index('inscripcion_curso_id', 'idx_progreso_inscripcion_id');
        });

        Schema::table('intentos_evaluacion', function (Blueprint $table): void {
            $table->index(['usuario_id', 'evaluacion_modulo_id', 'puntaje_porcentaje'], 'idx_intentos_usr_eval_puntaje');
        });

        // AUD-40: Eliminar índices redundantes por prefijo izquierdo (solo si existen)
        if ($this->indiceExiste('usuarios', 'usuarios_activo_index')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->dropIndex('usuarios_activo_index');
            });
        }

        if ($this->indiceExiste('permisos', 'permisos_modulo_index')) {
            Schema::table('permisos', function (Blueprint $table): void {
                $table->dropIndex('permisos_modulo_index');
            });
        }
    }

    public function down(): void
    {
        if (! $this->indiceExiste('usuarios', 'usuarios_activo_index')) {
            Schema::table('usuarios', function (Blueprint $table): void {
                $table->index('activo', 'usuarios_activo_index');
            });
        }

        if (! $this->indiceExiste('permisos', 'permisos_modulo_index')) {
            Schema::table('permisos', function (Blueprint $table): void {
                $table->index('modulo', 'permisos_modulo_index');
            });
        }

        Schema::table('intentos_evaluacion', function (Blueprint $table): void {
            $table->dropIndex('idx_intentos_usr_eval_puntaje');
        });

        Schema::table('progreso_lecciones', function (Blueprint $table): void {
            $table->dropIndex('idx_progreso_leccion_comp_usr');
            $table->dropIndex('idx_progreso_inscripcion_id');
        });

        Schema::table('inscripciones_curso', function (Blueprint $table): void {
            $table->dropIndex('idx_inscripciones_curso_id');
        });

        Schema::table('lecciones', function (Blueprint $table): void {
            $table->dropIndex('idx_lecciones_modulo_publicada');
        });

        Schema::table('paginas', function (Blueprint $table): void {
            $table->dropIndex('idx_paginas_menu_publico');
        });

        Schema::table('certificados', function (Blueprint $table): void {
            $table->dropIndex('idx_certificados_curso_id');
            $table->dropForeign(['usuario_id']);
            $table->dropForeign(['curso_id']);
        });

        Schema::table('certificados', function (Blueprint $table): void {
            $table->foreign('usuario_id')->references('id')->on('usuarios')->cascadeOnDelete();
            $table->foreign('curso_id')->references('id')->on('cursos')->cascadeOnDelete();
        });
    }

    private function indiceExiste(string $tabla, string $indice): bool
    {
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $fila = DB::selectOne(
                'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
                [$tabla, $indice]
            );

            return $fila !== null;
        }

        return false;
    }
};
