<?php

namespace Database\Seeders;

use App\Models\ConfiguracionSitio;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Seeder limpio de producción: siembra exclusivamente estructura RBAC, configuración de marca
 * y cuenta Super Administrador inicial sin datos ficticios de demostración.
 */
class ProduccionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PermisosBaseSeeder::class);

        ConfiguracionSitio::obtener();

        $correoConfig = trim((string) config('auth.seed_superadmin.email', ''));
        $claveConfig = (string) config('auth.seed_superadmin.password', '');

        if (app()->isProduction()) {
            if ($correoConfig === '' || ! filter_var($correoConfig, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('En producción debe configurar un correo válido en SEED_SUPERADMIN_EMAIL antes de ejecutar ProduccionSeeder.');
            }
            if (strlen($claveConfig) < 8) {
                throw new RuntimeException('En producción debe configurar una contraseña de al menos 8 caracteres en SEED_SUPERADMIN_PASSWORD antes de ejecutar ProduccionSeeder.');
            }
        }

        $correoAdmin = $correoConfig !== '' ? strtolower($correoConfig) : 'usuario0@usuario0.com';
        $claveAdmin = $claveConfig !== '' ? $claveConfig : 'Usuario0';

        $superAdmin = Usuario::firstOrNew(['email' => $correoAdmin]);
        if (! $superAdmin->exists) {
            $superAdmin->fill([
                'nombre' => 'Usuario0 (Super Administrador)',
                'titulo_profesional' => 'Arquitecto Principal de la Plataforma',
                'biografia' => 'Cuenta maestra de administración técnica y gobierno de contenidos.',
                'password' => Hash::make($claveAdmin),
                'activo' => true,
                'email_verificado_en' => now(),
            ]);
            $superAdmin->save();
        }

        $rolSuperAdmin = Rol::where('clave', Rol::CLAVE_SUPER_ADMIN)->first();
        if ($rolSuperAdmin) {
            $superAdmin->roles()->syncWithoutDetaching([$rolSuperAdmin->id]);
        }
    }
}
