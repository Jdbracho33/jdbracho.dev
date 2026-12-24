<?php

namespace App\Providers;

use App\Http\Middleware\VerificarPermisoRuta;
use App\Http\Middleware\VerificarUsuarioActivo;
use App\Mail\Transports\CorreoApiHttpTransport;
use App\Models\ArchivoMedia;
use App\Models\Articulo;
use App\Models\BloquePagina;
use App\Models\Carpeta;
use App\Models\Certificado;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\DescargaPrograma;
use App\Models\InscripcionCurso;
use App\Models\Pagina;
use App\Models\Permiso;
use App\Models\Programa;
use App\Models\ProyectoPortafolio;
use App\Models\PublicacionCanal;
use App\Models\Rol;
use App\Models\ServicioAgencia;
use App\Models\SolicitudLicencia;
use App\Models\Usuario;
use App\Services\ServicioCachePlataforma;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if (app()->isProduction() && (config('app.force_https') || str_starts_with((string) config('app.url'), 'https://'))) {
            URL::forceScheme('https');
        }

        // Re-aplicar middlewares de autorización y cuenta activa en cada petición /livewire/update
        Livewire::addPersistentMiddleware([
            VerificarUsuarioActivo::class,
            VerificarPermisoRuta::class,
        ]);

        // Activar modo estricto de Eloquent fuera de producción para prevenir N+1,
        // atributos no asignados y desbordes perezosos.
        Model::shouldBeStrict(! app()->isProduction());

        // Invalidación reactiva de cachés tras confirmar la transacción (afterCommit)
        $modelosMenu = [
            Carpeta::class,
            Pagina::class,
        ];
        foreach ($modelosMenu as $claseModelo) {
            $claseModelo::saved(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarTodoContenido()));
            $claseModelo::deleted(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarTodoContenido()));
        }

        $modelosContenidoSinMenu = [
            Programa::class,
            Curso::class,
            Articulo::class,
            ProyectoPortafolio::class,
            PublicacionCanal::class,
        ];
        foreach ($modelosContenidoSinMenu as $claseModelo) {
            $claseModelo::saved(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarContenidoSinMenu()));
            $claseModelo::deleted(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarContenidoSinMenu()));
        }

        $modelosDashboard = [
            Usuario::class,
            Rol::class,
            Permiso::class,
            BloquePagina::class,
            ArchivoMedia::class,
            ServicioAgencia::class,
            SolicitudLicencia::class,
            DescargaPrograma::class,
            InscripcionCurso::class,
            Certificado::class,
        ];
        foreach ($modelosDashboard as $claseModelo) {
            $claseModelo::saved(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarDashboard()));
            $claseModelo::deleted(static fn () => DB::afterCommit(static fn () => ServicioCachePlataforma::invalidarDashboard()));
        }

        // Configuración diferida de correo (From / SMTP): se aplica automáticamente al resolver Mail,
        // sin ejecutar lookups DNS síncronos en peticiones HTTP que no envían correo.
        ConfiguracionSitio::saved(static fn (ConfiguracionSitio $cfg) => ServicioCorreoPlataforma::aplicarConfiguracionDinamica($cfg));

        $this->app->afterResolving('mail.manager', static function ($manager): void {
            $manager->extend('gmail_script', static fn (array $config): CorreoApiHttpTransport => new CorreoApiHttpTransport(
                'gmail_script',
                (string) ($config['token'] ?? ''),
                20,
                isset($config['endpoint']) ? (string) $config['endpoint'] : null,
            ));
            $manager->extend('brevo_api', static fn (array $config): CorreoApiHttpTransport => new CorreoApiHttpTransport(
                'brevo',
                (string) ($config['api_key'] ?? ''),
            ));
            $manager->extend('resend_api', static fn (array $config): CorreoApiHttpTransport => new CorreoApiHttpTransport(
                'resend',
                (string) ($config['api_key'] ?? ''),
            ));

            ServicioCorreoPlataforma::aplicarConfiguracionDinamica();
        });

        Event::listen(MessageSending::class, static function (): void {
            ServicioCorreoPlataforma::aplicarConfiguracionDinamica();
        });

        // Recargar configuración SMTP antes de cada job en cola (sin reiniciar queue:work)
        Queue::before(static function (): void {
            ConfiguracionSitio::limpiarCache();
            ServicioCorreoPlataforma::aplicarConfiguracionDinamica();
        });
    }
}
