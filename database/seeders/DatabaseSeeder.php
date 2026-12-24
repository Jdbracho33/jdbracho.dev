<?php

namespace Database\Seeders;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder de desarrollo y demostración: parte de ProduccionSeeder y añade usuarios demostrativos por rol.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(ProduccionSeeder::class);

        if (app()->isProduction()) {
            return;
        }

        $rolEditor = Rol::where('clave', Rol::CLAVE_EDITOR_INSTRUCTOR)->first();
        $rolEstudiante = Rol::where('clave', Rol::CLAVE_CLIENTE_ESTUDIANTE)->first();

        $editor = Usuario::firstOrNew(['email' => 'instructor@plataforma.local']);
        if (! $editor->exists) {
            $editor->fill([
                'nombre' => 'Carlos Méndez',
                'titulo_profesional' => 'Instructor Senior Laravel & Livewire',
                'telefono' => '+58 414 555 0102',
                'biografia' => 'Especialista en arquitectura web moderna, diseño de cursos prácticos y publicación de guías técnicas.',
                'password' => Hash::make('Editor2026!'),
                'activo' => true,
                'email_verificado_en' => now(),
            ]);
            $editor->save();
        }
        if ($rolEditor) {
            $editor->roles()->syncWithoutDetaching([$rolEditor->id]);
        }

        $estudiante = Usuario::firstOrNew(['email' => 'estudiante@plataforma.local']);
        if (! $estudiante->exists) {
            $estudiante->fill([
                'nombre' => 'María Fernanda Rojas',
                'titulo_profesional' => 'Desarrolladora Web Full-Stack',
                'telefono' => '+58 424 555 0199',
                'biografia' => 'Estudiante activa de la academia LMS y usuaria de programas profesionales.',
                'password' => Hash::make('Estudiante2026!'),
                'activo' => true,
                'email_verificado_en' => now(),
            ]);
            $estudiante->save();
        }
        if ($rolEstudiante) {
            $estudiante->roles()->syncWithoutDetaching([$rolEstudiante->id]);
        }

        // Sembrar usuarios de ejemplo adicionales solo si aún no existen suficientes cuentas demo
        if (Usuario::count() < 8 && $rolEstudiante) {
            Usuario::factory()
                ->count(5)
                ->create()
                ->each(fn (Usuario $u) => $u->roles()->syncWithoutDetaching([$rolEstudiante->id]));
        }

        // Sembrar carpetas, páginas y bloques de ejemplo del CMS
        $this->call(CmsDemoSeeder::class);

        // Sembrar portafolio, servicios y programas distribuibles de demostración
        $this->call(PortafolioYProgramasDemoSeeder::class);

        // Sembrar academia LMS, blog técnico y canal de contenido de demostración
        $this->call(AcademiaBlogCanalDemoSeeder::class);

        // Enriquecer con 3 meses de uso realista (blogs, archivos media, versiones, descargas, quizzes, certificados, auditoría y campañas)
        $this->call(ActividadTresMesesDemoSeeder::class);
    }
}
