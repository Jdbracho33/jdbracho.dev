<?php

namespace App\Livewire\Admin;

use App\Mail\CorreoPruebaPlataformaMail;
use App\Models\ConfiguracionSitio;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioCorreoPlataforma;
use App\Services\ServicioPaypal;
use App\Services\ServicioTasaBcv;
use App\Traits\ConSubidaAutorizada;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('components.layouts.admin', ['titulo' => 'Configuración del Sitio y Marca', 'moduloActivo' => 'configuracion'])]
class GestionConfiguracionSitio extends Component
{
    use ConSubidaAutorizada;

    public string $nombre_marca = '';

    public string $eslogan = '';

    public string $descripcion_corta = '';

    public string $biografia_autor = '';

    public string $color_primario = '#4f46e5';

    public string $email_contacto = '';

    public string $telefono_whatsapp = '';

    public string $url_github = '';

    public string $url_youtube = '';

    public string $url_linkedin = '';

    public string $url_instagram = '';

    public string $url_x = '';

    public string $url_comunidad = '';

    /** @var array<int, array{id: string, etiqueta: string, valor: string}> */
    public array $contactosRedes = [];

    #[Locked]
    public bool $contactosRedesEditados = false;

    public string $tasa_referencia_bs = '50.0000';

    public string $moneda_referencia = 'USD';

    public bool $mostrar_referencia_bs = true;

    // Actualización automática de tasa BCV mediante API
    public bool $bcv_auto_habilitado = false;

    public string $bcv_api_url = '';

    public string $bcv_api_ruta_json = '';

    public string $bcv_api_token_nuevo = '';

    #[Locked]
    public bool $tieneBcvApiToken = false;

    public int $bcv_intervalo_minutos = 60;

    #[Locked]
    public ?string $bcvUltimaActualizacion = null;

    #[Locked]
    public ?string $bcvUltimoEstado = null;

    #[Locked]
    public ?string $resultadoBcvMensaje = null;

    #[Locked]
    public string $resultadoBcvTipo = 'info';

    public string $seo_titulo_defecto = '';

    public string $seo_descripcion_defecto = '';

    public bool $registro_publico_habilitado = true;

    public bool $comentarios_habilitados_global = true;

    public bool $comentarios_autoaprobados = true;

    // Correo de envío a usuarios (Control exclusivo de Super Administrador)
    public string $mail_remitente_correo = '';

    public string $mail_remitente_nombre = '';

    public string $mail_responder_a = '';

    public string $mail_driver = 'env';

    public string $mail_host = '';

    public ?int $mail_puerto = 587;

    public string $mail_esquema = 'tls';

    public string $mail_usuario = '';

    public string $mail_password_nueva = '';

    #[Locked]
    public bool $tienePasswordSmtp = false;

    public string $correo_prueba_destino = '';

    #[Locked]
    public ?string $resultadoPruebaMensaje = null;

    #[Locked]
    public string $resultadoPruebaTipo = 'info';

    // PayPal, Tarjetas y Donaciones
    public bool $paypal_habilitado = false;

    public string $paypal_modo = 'sandbox';

    public string $paypal_client_id = '';

    public string $paypal_client_secret_nueva = '';

    #[Locked]
    public bool $tienePaypalSecret = false;

    #[Locked]
    public bool $mostrarSecretPaypalActual = false;

    #[Locked]
    public ?string $paypalSecretRevelado = null;

    public string $paypal_moneda = 'USD';

    public bool $paypal_tarjetas_habilitadas = true;

    public bool $donaciones_habilitadas = true;

    public string $donaciones_titulo = '';

    public string $donaciones_descripcion = '';

    public string $donaciones_montos_texto = '5, 10, 25, 50';

    #[Locked]
    public ?string $resultadoPaypalMensaje = null;

    #[Locked]
    public string $resultadoPaypalTipo = 'info';

    public $archivoLogoClaro = null;

    public $archivoLogoOscuro = null;

    public $archivoFavicon = null;

    public $archivoSeoImagenOg = null;

    #[Locked]
    public ?string $logoClaroActual = null;

    #[Locked]
    public ?string $logoOscuroActual = null;

    #[Locked]
    public ?string $faviconActual = null;

    #[Locked]
    public ?string $seoImagenOgActual = null;

    public function mount(): void
    {
        $config = ConfiguracionSitio::obtener();
        $this->nombre_marca = $config->nombre_marca;
        $this->eslogan = $config->eslogan;
        $this->descripcion_corta = (string) ($config->descripcion_corta ?? '');
        $this->biografia_autor = (string) ($config->biografia_autor ?? '');
        $this->color_primario = $config->color_primario;
        $this->email_contacto = (string) ($config->email_contacto ?? '');
        $this->telefono_whatsapp = (string) ($config->telefono_whatsapp ?? '');
        $this->url_github = (string) ($config->url_github ?? '');
        $this->url_youtube = (string) ($config->url_youtube ?? '');
        $this->url_linkedin = (string) ($config->url_linkedin ?? '');
        $this->url_instagram = (string) ($config->url_instagram ?? '');
        $this->url_x = (string) ($config->url_x ?? '');
        $this->url_comunidad = (string) ($config->url_comunidad ?? '');
        $this->contactosRedes = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'etiqueta' => $item['etiqueta'],
                'valor' => $item['valor'],
            ],
            $config->contactosYRedes()
        );
        $this->contactosRedesEditados = false;
        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;
        $this->tasa_referencia_bs = number_format((float) $config->tasa_referencia_bs, 4, '.', '');
        $this->moneda_referencia = $config->moneda_referencia;
        $this->mostrar_referencia_bs = (bool) $config->mostrar_referencia_bs;
        $this->bcv_auto_habilitado = (bool) ($config->bcv_auto_habilitado ?? false);
        $this->bcv_api_url = (string) ($config->bcv_api_url ?? '');
        $this->bcv_api_ruta_json = (string) ($config->bcv_api_ruta_json ?? '');
        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();
        $this->bcv_intervalo_minutos = in_array((int) ($config->bcv_intervalo_minutos ?? 60), ServicioTasaBcv::INTERVALOS_PERMITIDOS, true)
            ? (int) $config->bcv_intervalo_minutos
            : 60;
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;
        $this->seo_titulo_defecto = (string) ($config->seo_titulo_defecto ?? '');
        $this->seo_descripcion_defecto = (string) ($config->seo_descripcion_defecto ?? '');
        $this->registro_publico_habilitado = (bool) $config->registro_publico_habilitado;
        $this->comentarios_habilitados_global = $config->comentariosHabilitadosGlobal();
        $this->comentarios_autoaprobados = $config->comentariosAutoaprobados();
        $this->logoClaroActual = $config->urlLogoClaro();
        $this->logoOscuroActual = $config->logo_oscuro ? $config->urlLogoOscuro() : null;
        $this->faviconActual = $config->urlFavicon();
        $this->seoImagenOgActual = $config->urlSeoImagenOg();
        $this->email_contacto = (string) ($config->email_contacto ?? '');
        $this->telefono_whatsapp = (string) ($config->telefono_whatsapp ?? '');
        $this->url_github = (string) ($config->url_github ?? '');
        $this->url_youtube = (string) ($config->url_youtube ?? '');
        $this->url_linkedin = (string) ($config->url_linkedin ?? '');
        $this->url_instagram = (string) ($config->url_instagram ?? '');
        $this->url_x = (string) ($config->url_x ?? '');
        $this->url_comunidad = (string) ($config->url_comunidad ?? '');
        $this->contactosRedes = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'etiqueta' => $item['etiqueta'],
                'valor' => $item['valor'],
            ],
            $config->contactosYRedes()
        );
        $this->contactosRedesEditados = false;
        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;
        $this->donaciones_habilitadas = $config->donacionesHabilitadas();
        $this->donaciones_titulo = (string) ($config->donaciones_titulo ?? 'Apoya este proyecto');
        $this->donaciones_descripcion = (string) ($config->donaciones_descripcion ?? '');
        $this->donaciones_montos_texto = implode(', ', array_map(
            static fn (float $m): string => rtrim(rtrim(number_format($m, 2, '.', ''), '0'), '.'),
            $config->montosDonacionSugeridos()
        ));

        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if ($usuario && $usuario->esSuperAdminActivo()) {
            $this->paypal_habilitado = (bool) $config->paypal_habilitado;
            $this->paypal_modo = $config->paypalModoEfectivo();
            $this->paypal_client_id = (string) ($config->paypal_client_id ?? '');
            $this->paypal_client_secret_nueva = '';
            $this->tienePaypalSecret = $config->tienePaypalClientSecretEnBd();
            $this->paypal_moneda = $config->paypalMonedaEfectiva();
            $this->paypal_tarjetas_habilitadas = (bool) ($config->paypal_tarjetas_habilitadas ?? true);

            $this->mail_remitente_correo = (string) ($config->mail_remitente_correo ?? '');
            $this->mail_remitente_nombre = (string) ($config->mail_remitente_nombre ?? '');
            $this->mail_responder_a = (string) ($config->mail_responder_a ?? '');
            $this->mail_driver = in_array((string) $config->mail_driver, ['env', 'smtp', 'log'], true)
                ? (string) $config->mail_driver
                : 'env';
            $this->mail_host = (string) ($config->mail_host ?? '');
            $this->mail_puerto = $config->mail_puerto ? (int) $config->mail_puerto : 587;
            $this->mail_esquema = (string) ($config->mail_esquema ?: 'tls');
            $this->mail_usuario = (string) ($config->mail_usuario ?? '');
            $this->mail_password_nueva = '';
            $this->tienePasswordSmtp = $config->tienePasswordSmtp();
            $this->correo_prueba_destino = (string) $usuario->email;
        }
    }

    public function updatedContactosRedes(): void
    {
        $this->contactosRedesEditados = true;
    }

    public function agregarContactoRed(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para modificar contactos y redes.');
        }

        if (count($this->contactosRedes) >= 30) {
            $this->dispatch('alerta', mensaje: 'Se permite un máximo de 30 elementos de contacto y redes.', tipo: 'warning');

            return;
        }

        $this->contactosRedes[] = [
            'id' => 'cr_'.Str::lower(Str::random(8)),
            'etiqueta' => '',
            'valor' => '',
        ];
        $this->contactosRedesEditados = true;
    }

    public function eliminarContactoRed(int $indice): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para modificar contactos y redes.');
        }

        if (! array_key_exists($indice, $this->contactosRedes)) {
            return;
        }

        unset($this->contactosRedes[$indice]);
        $this->contactosRedes = array_values($this->contactosRedes);
        $this->contactosRedesEditados = true;
    }

    public function moverContactoRed(int $indice, string $direccion): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para modificar contactos y redes.');
        }

        $destino = $direccion === 'arriba' ? $indice - 1 : $indice + 1;
        if (! array_key_exists($indice, $this->contactosRedes) || ! array_key_exists($destino, $this->contactosRedes)) {
            return;
        }

        $tmp = $this->contactosRedes[$destino];
        $this->contactosRedes[$destino] = $this->contactosRedes[$indice];
        $this->contactosRedes[$indice] = $tmp;
        $this->contactosRedes = array_values($this->contactosRedes);
        $this->contactosRedesEditados = true;
    }

    public function limpiarBcvApiToken(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para gestionar la API de tasa BCV.');
        }

        $config = DB::transaction(function (): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $registro->update(['bcv_api_token' => null]);

            return $registro->fresh();
        });

        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = false;
        ServicioAuditoria::registrar('configuracion.bcv_token_eliminado', 'Eliminó el token almacenado de la API BCV.', ConfiguracionSitio::class, $config->id);
        $this->dispatch('alerta', mensaje: 'Token de API BCV eliminado.', tipo: 'info');
    }

    public function actualizarTasaBcvAhora(ServicioTasaBcv $servicioBcv): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para actualizar la tasa BCV.');
        }

        $claveThrottle = 'bcv-sync-admin:'.$usuario->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 6)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->resultadoBcvTipo = 'warning';
            $this->resultadoBcvMensaje = "Espera {$segundos} segundos antes de volver a consultar la API BCV.";
            $this->dispatch('alerta', mensaje: $this->resultadoBcvMensaje, tipo: 'warning');

            return;
        }
        RateLimiter::hit($claveThrottle, 60);

        $this->bcv_api_url = trim($this->bcv_api_url);
        $this->bcv_api_ruta_json = trim($this->bcv_api_ruta_json);

        $this->validate([
            'bcv_api_url' => [
                'required',
                'string',
                'url:http,https',
                'max:500',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || ! ServicioTasaBcv::esUrlApiPermitida($value)) {
                        $fail('La URL de la API BCV no está permitida (usa una URL HTTPS pública válida).');
                    }
                },
            ],
            'bcv_api_ruta_json' => ['nullable', 'string', 'max:120'],
            'bcv_api_token_nuevo' => ['nullable', 'string', 'max:500'],
            'bcv_intervalo_minutos' => ['required', 'integer', 'in:'.implode(',', ServicioTasaBcv::INTERVALOS_PERMITIDOS)],
        ], [
            'bcv_api_url.required' => 'Ingresa la URL de la API de tasa BCV.',
            'bcv_api_url.url' => 'Ingresa una URL válida que comience con https:// o http://.',
        ]);

        $config = DB::transaction(function (): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());

            $datos = [
                'bcv_auto_habilitado' => (bool) $this->bcv_auto_habilitado,
                'bcv_api_url' => $this->bcv_api_url,
                'bcv_api_ruta_json' => $this->bcv_api_ruta_json !== '' ? $this->bcv_api_ruta_json : null,
                'bcv_intervalo_minutos' => (int) $this->bcv_intervalo_minutos,
            ];
            if (trim($this->bcv_api_token_nuevo) !== '') {
                $datos['bcv_api_token'] = ConfiguracionSitio::cifrarBcvApiToken($this->bcv_api_token_nuevo);
            }

            $registro->update($datos);

            return $registro->fresh();
        });

        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();

        $resultado = $servicioBcv->sincronizar($config, forzar: true);
        $config = $config->fresh();
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;

        if ($resultado['ok']) {
            $this->tasa_referencia_bs = number_format((float) $config->tasa_referencia_bs, 4, '.', '');
            $this->resultadoBcvTipo = 'success';
            $this->resultadoBcvMensaje = $resultado['mensaje'];
            $this->dispatch('alerta', mensaje: $resultado['mensaje'], tipo: 'success');
        } else {
            $this->resultadoBcvTipo = 'error';
            $this->resultadoBcvMensaje = $resultado['mensaje'];
            $this->dispatch('alerta', mensaje: $resultado['mensaje'], tipo: 'error');
        }
    }

    public function limpiarPaypalSecret(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede gestionar credenciales de PayPal.');
        }

        $config = DB::transaction(function (): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $registro->update(['paypal_client_secret' => null]);

            return $registro->fresh();
        });

        $this->paypal_client_secret_nueva = '';
        $this->tienePaypalSecret = false;
        $this->mostrarSecretPaypalActual = false;
        $this->paypalSecretRevelado = null;
        ServicioAuditoria::registrar('configuracion.paypal_secret_eliminado', 'Eliminó el Client Secret de PayPal almacenado.', ConfiguracionSitio::class, $config->id);
        $this->dispatch('alerta', mensaje: 'Client Secret de PayPal eliminado.', tipo: 'info');
    }

    public function alternarVisibilidadPaypalSecret(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede consultar el Client Secret de PayPal.');
        }

        if ($this->mostrarSecretPaypalActual) {
            $this->mostrarSecretPaypalActual = false;
            $this->paypalSecretRevelado = null;

            return;
        }

        $secret = ConfiguracionSitio::obtener()->obtenerPaypalClientSecretDescifrado();
        if ($secret === null) {
            $this->dispatch('alerta', mensaje: 'Aún no hay un PayPal Client Secret configurado.', tipo: 'warning');

            return;
        }

        $this->paypalSecretRevelado = $secret;
        $this->mostrarSecretPaypalActual = true;
    }

    public function probarConexionPaypal(ServicioPaypal $servicioPaypal): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede probar la conexión con PayPal.');
        }

        $res = $servicioPaypal->probarConexion(ConfiguracionSitio::obtener());
        $this->resultadoPaypalTipo = $res['ok'] ? 'success' : 'error';
        $this->resultadoPaypalMensaje = $res['mensaje'];
        $this->dispatch('alerta', mensaje: $res['mensaje'], tipo: $this->resultadoPaypalTipo);
    }

    public function limpiarPasswordSmtp(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede gestionar credenciales de correo.');
        }

        $config = DB::transaction(function (): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $registro->update(['mail_password' => null]);

            return $registro->fresh();
        });

        $this->mail_password_nueva = '';
        $this->tienePasswordSmtp = false;

        ServicioAuditoria::registrar(
            'configuracion.correo_password_eliminada',
            'Eliminó la contraseña SMTP almacenada del correo de envío.',
            ConfiguracionSitio::class,
            $config->id
        );

        $this->dispatch('alerta', mensaje: 'Contraseña SMTP eliminada correctamente.', tipo: 'info');
    }

    public function aplicarPlantillaSmtp(string $proveedor): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede configurar SMTP.');
        }

        $plantillas = [
            'gmail' => [
                'host' => 'smtp.gmail.com',
                'puerto' => 587,
                'esquema' => 'tls',
                'nota' => 'Plantilla Gmail cargada (smtp.gmail.com:587). Usa una Contraseña de Aplicación de Google y pulsa Guardar.',
            ],
            'protonmail' => [
                'host' => 'smtp.protonmail.ch',
                'puerto' => 587,
                'esquema' => 'tls',
                'nota' => 'Plantilla Proton Mail cargada (smtp.protonmail.ch:587). Ingresa tu Token SMTP de Proton Mail (IMAP/SMTP) y pulsa Guardar.',
            ],
            'yahoo' => [
                'host' => 'smtp.mail.yahoo.com',
                'puerto' => 465,
                'esquema' => 'smtps',
                'nota' => 'Plantilla Yahoo Mail cargada (smtp.mail.yahoo.com:465 SSL). Usa una Contraseña de Aplicación de Yahoo y pulsa Guardar.',
            ],
            'outlook' => [
                'host' => 'smtp.office365.com',
                'puerto' => 587,
                'esquema' => 'tls',
                'nota' => 'Plantilla Outlook / 365 cargada (smtp.office365.com:587). Ingresa tu contraseña y pulsa Guardar.',
            ],
            'zoho' => [
                'host' => 'smtp.zoho.com',
                'puerto' => 465,
                'esquema' => 'smtps',
                'nota' => 'Plantilla Zoho Mail cargada (smtp.zoho.com:465 SSL). Ingresa tu clave de aplicación y pulsa Guardar.',
            ],
            'brevo' => [
                'host' => 'smtp-relay.brevo.com',
                'puerto' => 587,
                'esquema' => 'tls',
                'nota' => 'Plantilla Brevo cargada (smtp-relay.brevo.com:587). Ingresa tu SMTP Key y pulsa Guardar.',
            ],
        ];

        if (! isset($plantillas[$proveedor])) {
            return;
        }

        $this->mail_driver = 'smtp';
        $this->mail_host = $plantillas[$proveedor]['host'];
        $this->mail_puerto = $plantillas[$proveedor]['puerto'];
        $this->mail_esquema = $plantillas[$proveedor]['esquema'];
        if (trim($this->mail_usuario) === '' && trim($this->mail_remitente_correo) !== '') {
            $this->mail_usuario = trim($this->mail_remitente_correo);
        }
        $this->resultadoPruebaMensaje = null;
        $this->dispatch('alerta', mensaje: $plantillas[$proveedor]['nota'], tipo: 'info');
    }

    public function guardarConfiguracionCorreo(bool $silencioso = false): ConfiguracionSitio
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede configurar el correo de envío.');
        }

        $this->mail_remitente_correo = Str::lower(trim($this->mail_remitente_correo));
        $this->mail_responder_a = Str::lower(trim($this->mail_responder_a));
        $endpointEnvValido = ServicioCorreoPlataforma::normalizarUrlGoogleScript((string) Config::get('mail.mailers.gmail_script.endpoint', '')) !== null;

        $datos = $this->validate([
            'mail_remitente_correo' => ['nullable', 'string', 'email', 'max:150'],
            'mail_remitente_nombre' => ['nullable', 'string', 'max:120'],
            'mail_responder_a' => ['nullable', 'string', 'email', 'max:150'],
            'mail_driver' => ['required', 'string', 'in:env,smtp,gmail_script,brevo_api,resend_api,log'],
            'mail_host' => $this->mail_driver === 'smtp'
                ? [
                    'required',
                    'string',
                    'max:180',
                    'regex:/^[a-zA-Z0-9.-]+$/',
                    static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || ! ServicioCorreoPlataforma::esHostSmtpPermitido($value)) {
                            $fail('El servidor SMTP no puede apuntar a direcciones locales, privadas o reservadas.');
                        }
                    },
                ]
                : ['nullable', 'string', 'max:180', 'regex:/^[a-zA-Z0-9.-]+$/'],
            'mail_puerto' => $this->mail_driver === 'smtp'
                ? ['required', 'integer', 'min:1', 'max:65535']
                : ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail_esquema' => ['nullable', 'string', 'in:tls,ssl,smtps,smtp,ninguno'],
            'mail_usuario' => $this->mail_driver === 'gmail_script'
                ? [
                    $endpointEnvValido ? 'nullable' : 'required',
                    'string',
                    'max:255',
                    static function (string $attribute, mixed $value, Closure $fail): void {
                        if (trim((string) $value) !== '' && ServicioCorreoPlataforma::normalizarUrlGoogleScript((string) $value) === null) {
                            $fail('Ingresa una URL válida de Aplicación Web de Google Apps Script (https://script.google.com/macros/s/.../exec).');
                        }
                    },
                ]
                : ['nullable', 'string', 'max:180'],
            'mail_password_nueva' => ['nullable', 'string', 'max:250'],
        ], [
            'mail_remitente_correo.email' => 'Ingresa un correo remitente válido (ej. hola@tudominio.com).',
            'mail_responder_a.email' => 'Ingresa un correo Reply-To válido.',
            'mail_host.required' => 'Indica el servidor SMTP (ej. smtp.gmail.com) al activar el modo SMTP.',
            'mail_host.regex' => 'El servidor SMTP solo debe contener dominio o IP sin espacios ni http://.',
            'mail_usuario.required' => 'Pega la URL de tu Aplicación Web de Google Apps Script (https://script.google.com/macros/s/.../exec).',
        ]);

        $config = DB::transaction(function () use ($datos): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());

            $limpiar = static fn (mixed $v): ?string => trim((string) ($v ?? '')) !== '' ? trim((string) $v) : null;

            $cambios = [
                'mail_remitente_correo' => $limpiar($datos['mail_remitente_correo'] ?? null),
                'mail_remitente_nombre' => $limpiar($datos['mail_remitente_nombre'] ?? null),
                'mail_responder_a' => $limpiar($datos['mail_responder_a'] ?? null),
                'mail_driver' => $datos['mail_driver'] ?? 'env',
                'mail_host' => $limpiar($datos['mail_host'] ?? null),
                'mail_puerto' => ! empty($datos['mail_puerto']) ? (int) $datos['mail_puerto'] : null,
                'mail_esquema' => $limpiar($datos['mail_esquema'] ?? null),
                'mail_usuario' => ($datos['mail_driver'] ?? 'env') === 'gmail_script'
                    ? ServicioCorreoPlataforma::normalizarUrlGoogleScript($datos['mail_usuario'] ?? null)
                    : $limpiar($datos['mail_usuario'] ?? null),
            ];

            if (trim((string) ($datos['mail_password_nueva'] ?? '')) !== '') {
                $passLimpia = trim((string) $datos['mail_password_nueva']);
                if (ServicioCorreoPlataforma::esHostGmail((string) ($cambios['mail_host'] ?? ''))
                    && preg_match('/^[a-zA-Z]{4}(?:\s+[a-zA-Z]{4}){3}$/', $passLimpia)) {
                    $passLimpia = (string) preg_replace('/\s+/', '', $passLimpia);
                }
                $cambios['mail_password'] = ConfiguracionSitio::cifrarPasswordSmtp($passLimpia);
            }

            $registro->update($cambios);

            return $registro->fresh();
        });

        ConfiguracionSitio::limpiarCache();
        ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);

        $this->mail_password_nueva = '';
        $this->tienePasswordSmtp = $config->tienePasswordSmtp();
        $this->mail_usuario = (string) ($config->mail_usuario ?? '');
        $this->mail_driver = (string) ($config->mail_driver ?? 'env');

        if (! $silencioso) {
            ServicioAuditoria::registrar(
                'configuracion.correo_actualizado',
                "Actualizó la configuración de correo de envío (driver: {$config->mail_driver}).",
                ConfiguracionSitio::class,
                $config->id,
                ['mail_driver' => $config->mail_driver]
            );
            $this->dispatch('alerta', mensaje: 'Configuración de correo guardada correctamente.', tipo: 'success');
        }

        return $config;
    }

    public function enviarCorreoPrueba(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->esSuperAdminActivo()) {
            abort(403, 'Solo un Super Administrador activo puede enviar correos de prueba.');
        }

        $claveThrottle = 'correo-prueba-admin:'.$usuario->id;
        if (RateLimiter::tooManyAttempts($claveThrottle, 5)) {
            $segundos = RateLimiter::availableIn($claveThrottle);
            $this->resultadoPruebaTipo = 'warning';
            $this->resultadoPruebaMensaje = "Límite alcanzado. Espera {$segundos} segundos antes de enviar otra prueba.";
            $this->dispatch('alerta', mensaje: $this->resultadoPruebaMensaje, tipo: 'warning');

            return;
        }
        RateLimiter::hit($claveThrottle, 60);

        $this->correo_prueba_destino = Str::lower(trim($this->correo_prueba_destino));
        $this->validate([
            'correo_prueba_destino' => ['required', 'string', 'email', 'max:150'],
        ], [
            'correo_prueba_destino.required' => 'Indica el correo electrónico de destino para la prueba.',
            'correo_prueba_destino.email' => 'Ingresa un correo electrónico válido.',
        ]);

        // Guardar automáticamente cualquier cambio de correo en pantalla antes de probar
        $config = $this->guardarConfiguracionCorreo(true);

        try {
            $driverReal = ServicioCorreoPlataforma::driverEfectivo($config);
            ServicioCorreoPlataforma::despachar(
                $this->correo_prueba_destino,
                new CorreoPruebaPlataformaMail($usuario->nombre),
                true,
                $config
            );

            ServicioAuditoria::registrar(
                'configuracion.correo_prueba_enviado',
                "Envió correo de prueba a {$this->correo_prueba_destino} (transporte efectivo: {$driverReal}).",
                ConfiguracionSitio::class,
                $config->id,
                ['destino' => $this->correo_prueba_destino, 'driver' => $driverReal]
            );

            if ($driverReal === 'log') {
                $this->resultadoPruebaTipo = 'warning';
                $this->resultadoPruebaMensaje = "El correo NO se envió por internet porque el transporte efectivo actual es LOG (MAIL_MAILER=log en .env). Se registró solo en storage/logs/laravel.log. Para enviarlo a una bandeja real, selecciona 'Configurar servidor SMTP personalizado aquí', completa tus credenciales y guarda.";
                $this->dispatch('alerta', mensaje: 'Modo LOG activo: el correo solo se guardó en storage/logs/laravel.log (no salió a internet).', tipo: 'warning');
            } else {
                $remitente = ServicioCorreoPlataforma::obtenerRemitente($config);
                $this->resultadoPruebaTipo = 'success';
                $this->resultadoPruebaMensaje = 'Correo de prueba enviado vía '.strtoupper($driverReal)." desde {$remitente->address} hacia {$this->correo_prueba_destino}. Revisa tu bandeja de entrada o Spam.";
                $this->dispatch('alerta', mensaje: $this->resultadoPruebaMensaje, tipo: 'success');
            }
        } catch (\Throwable $e) {
            $detalle = $e->getMessage();
            $consejo = '';
            if (str_contains($detalle, '535') || str_contains($detalle, 'Failed to authenticate')) {
                $consejo = ' Verifica que el usuario SMTP coincida exactamente con la cuenta que generó la Contraseña de Aplicación (16 letras sin espacios, NO la contraseña normal de Gmail) y que la Verificación en 2 pasos siga activa.';
            } elseif (str_contains($detalle, 'Operation timed out') || str_contains($detalle, 'Connection could not be established')) {
                $consejo = ' En Render Free los puertos SMTP (25, 465 y 587) están bloqueados. Cambia "Servidor / Modo de envío" a Gmail directo (Google Apps Script HTTPS), Brevo API (HTTPS) o Resend API (HTTPS) para enviar correos por el puerto 443.';
            }
            $this->resultadoPruebaTipo = 'error';
            $this->resultadoPruebaMensaje = 'Error al enviar correo: '.Str::limit($detalle, 450).$consejo;
            $this->dispatch('alerta', mensaje: 'No se pudo enviar el correo de prueba. Revisa el detalle debajo del botón.', tipo: 'error');
        }
    }

    public function eliminarImagenMarca(string $campo): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para modificar la configuración del sitio.');
        }

        if (! in_array($campo, ['logo_claro', 'logo_oscuro', 'favicon', 'seo_imagen_og'], true)) {
            return;
        }

        $rutaPrevia = null;
        $config = DB::transaction(function () use ($campo, &$rutaPrevia): ConfiguracionSitio {
            $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());
            $rutaPrevia = $registro->{$campo};
            $registro->update([$campo => null]);

            return $registro->fresh();
        });

        if (is_string($rutaPrevia) && str_starts_with($rutaPrevia, 'marca/')) {
            Storage::disk('public')->delete($rutaPrevia);
        }

        $this->logoClaroActual = $config->urlLogoClaro();
        $this->logoOscuroActual = $config->logo_oscuro ? $config->urlLogoOscuro() : null;
        $this->faviconActual = $config->urlFavicon();
        $this->seoImagenOgActual = $config->urlSeoImagenOg();
        $this->email_contacto = (string) ($config->email_contacto ?? '');
        $this->telefono_whatsapp = (string) ($config->telefono_whatsapp ?? '');
        $this->url_github = (string) ($config->url_github ?? '');
        $this->url_youtube = (string) ($config->url_youtube ?? '');
        $this->url_linkedin = (string) ($config->url_linkedin ?? '');
        $this->url_instagram = (string) ($config->url_instagram ?? '');
        $this->url_x = (string) ($config->url_x ?? '');
        $this->url_comunidad = (string) ($config->url_comunidad ?? '');
        $this->contactosRedes = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'etiqueta' => $item['etiqueta'],
                'valor' => $item['valor'],
            ],
            $config->contactosYRedes()
        );
        $this->contactosRedesEditados = false;
        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;

        ServicioAuditoria::registrar(
            'configuracion.imagen_eliminada',
            "Eliminó la imagen de marca '{$campo}'.",
            ConfiguracionSitio::class,
            $config->id,
            ['campo' => $campo]
        );

        $this->dispatch('alerta', mensaje: 'Imagen de marca eliminada correctamente.', tipo: 'info');
    }

    public function guardar(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para modificar la configuración del sitio.');
        }

        $esSuperAdmin = $usuario->esSuperAdminActivo();

        $reglas = [
            'nombre_marca' => ['required', 'string', 'min:2', 'max:120'],
            'eslogan' => ['required', 'string', 'min:4', 'max:180'],
            'descripcion_corta' => ['nullable', 'string', 'max:300'],
            'biografia_autor' => ['nullable', 'string', 'max:2000'],
            'color_primario' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'email_contacto' => ['nullable', 'email', 'max:150'],
            'telefono_whatsapp' => ['nullable', 'string', 'max:35'],
            'url_github' => ['nullable', 'url:http,https', 'max:255'],
            'url_youtube' => ['nullable', 'url:http,https', 'max:255'],
            'url_linkedin' => ['nullable', 'url:http,https', 'max:255'],
            'url_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'url_x' => ['nullable', 'url:http,https', 'max:255'],
            'url_comunidad' => ['nullable', 'url:http,https', 'max:255'],
            'contactosRedes' => ['array', 'max:30'],
            'contactosRedes.*.etiqueta' => ['required', 'string', 'min:1', 'max:80'],
            'contactosRedes.*.valor' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        $fail('El valor indicado no es válido.');

                        return;
                    }
                    $val = trim($value);
                    if (filter_var($val, FILTER_VALIDATE_EMAIL) !== false) {
                        return;
                    }

                    if (preg_match('/^[0-9+\s().-]+$/', $val) === 1) {
                        $digitos = preg_replace('/\D+/', '', $val) ?? '';
                        if (strlen($digitos) >= 5 && strlen($digitos) <= 20) {
                            return;
                        }
                        $fail('Ingresa un número telefónico válido (entre 5 y 20 dígitos).');

                        return;
                    }

                    if (! \App\Services\ServicioSanitizadorHtml::esUrlHttpORelativa($val, false)) {
                        $fail('Ingresa un correo válido, un número telefónico o una URL que comience por https:// o http://.');
                    }
                },
            ],
            'tasa_referencia_bs' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'moneda_referencia' => ['required', 'string', 'in:USD,EUR'],
            'mostrar_referencia_bs' => ['boolean'],
            'bcv_auto_habilitado' => ['boolean'],
            'bcv_api_url' => [
                'nullable',
                'string',
                'url:http,https',
                'max:500',
                static function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && trim($value) !== '' && ! ServicioTasaBcv::esUrlApiPermitida($value)) {
                        $fail('La URL de la API BCV no está permitida (usa una URL HTTPS pública válida).');
                    }
                },
            ],
            'bcv_api_ruta_json' => ['nullable', 'string', 'max:120'],
            'bcv_api_token_nuevo' => ['nullable', 'string', 'max:500'],
            'bcv_intervalo_minutos' => ['required', 'integer', 'in:'.implode(',', ServicioTasaBcv::INTERVALOS_PERMITIDOS)],
            'seo_titulo_defecto' => ['nullable', 'string', 'max:160'],
            'seo_descripcion_defecto' => ['nullable', 'string', 'max:300'],
            'registro_publico_habilitado' => ['boolean'],
            'comentarios_habilitados_global' => ['boolean'],
            'comentarios_autoaprobados' => ['boolean'],
            'donaciones_habilitadas' => ['boolean'],
            'donaciones_titulo' => ['nullable', 'string', 'max:180'],
            'donaciones_descripcion' => ['nullable', 'string', 'max:1000'],
            'donaciones_montos_texto' => ['nullable', 'string', 'max:120'],
            'archivoLogoClaro' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048'],
            'archivoLogoOscuro' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp,gif', 'max:2048'],
            'archivoFavicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif,ico', 'max:1024'],
            'archivoSeoImagenOg' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:3072'],
        ];

        if ($esSuperAdmin) {
            $this->mail_remitente_correo = Str::lower(trim($this->mail_remitente_correo));
            $this->mail_responder_a = Str::lower(trim($this->mail_responder_a));
            $reglas['mail_remitente_correo'] = ['nullable', 'string', 'email', 'max:150'];
            $reglas['mail_remitente_nombre'] = ['nullable', 'string', 'max:120'];
            $reglas['mail_responder_a'] = ['nullable', 'string', 'email', 'max:150'];
            $reglas['mail_driver'] = ['required', 'string', 'in:env,smtp,gmail_script,brevo_api,resend_api,log'];
            $reglas['mail_host'] = $this->mail_driver === 'smtp'
                ? [
                    'required',
                    'string',
                    'max:180',
                    'regex:/^[a-zA-Z0-9.-]+$/',
                    static function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || ! ServicioCorreoPlataforma::esHostSmtpPermitido($value)) {
                            $fail('El servidor SMTP no puede apuntar a direcciones locales, privadas o reservadas.');
                        }
                    },
                ]
                : ['nullable', 'string', 'max:180', 'regex:/^[a-zA-Z0-9.-]+$/'];
            $reglas['mail_puerto'] = $this->mail_driver === 'smtp'
                ? ['required', 'integer', 'min:1', 'max:65535']
                : ['nullable', 'integer', 'min:1', 'max:65535'];
            $reglas['mail_esquema'] = ['nullable', 'string', 'in:tls,ssl,smtps,smtp,ninguno'];
            $endpointEnvValido = ServicioCorreoPlataforma::normalizarUrlGoogleScript((string) Config::get('mail.mailers.gmail_script.endpoint', '')) !== null;
            $reglas['mail_usuario'] = $this->mail_driver === 'gmail_script'
                ? [
                    $endpointEnvValido ? 'nullable' : 'required',
                    'string',
                    'max:255',
                    static function (string $attribute, mixed $value, Closure $fail): void {
                        if (trim((string) $value) !== '' && ServicioCorreoPlataforma::normalizarUrlGoogleScript((string) $value) === null) {
                            $fail('Ingresa una URL válida de Aplicación Web de Google Apps Script (https://script.google.com/macros/s/.../exec).');
                        }
                    },
                ]
                : ['nullable', 'string', 'max:180'];
            $reglas['mail_password_nueva'] = ['nullable', 'string', 'max:250'];
            $reglas['paypal_habilitado'] = ['boolean'];
            $reglas['paypal_modo'] = ['required', 'string', 'in:sandbox,live'];
            $reglas['paypal_client_id'] = ['nullable', 'string', 'max:255'];
            $reglas['paypal_client_secret_nueva'] = ['nullable', 'string', 'max:255'];
            $reglas['paypal_moneda'] = ['required', 'string', 'in:USD,EUR,MXN,COP,ARS,CLP,PEN,BRL,GBP'];
            $reglas['paypal_tarjetas_habilitadas'] = ['boolean'];
        }

        $datos = $this->validate($reglas, [
            'color_primario.regex' => 'El color primario debe ser un código hexadecimal válido (ej. #4f46e5).',
            'tasa_referencia_bs.min' => 'La tasa referencial debe ser mayor a cero.',
            'archivoLogoClaro.mimes' => 'El logo claro debe ser PNG, JPG, WEBP o GIF (SVG no permitido).',
            'archivoLogoOscuro.mimes' => 'El logo oscuro debe ser PNG, JPG, WEBP o GIF (SVG no permitido).',
            'archivoFavicon.mimes' => 'El ícono de pestaña (favicon) debe ser PNG, ICO, WEBP, JPG o GIF.',
            'archivoFavicon.max' => 'El favicon no debe superar 1 MB.',
            'archivoSeoImagenOg.mimes' => 'La imagen Open Graph debe ser PNG, JPG o WEBP.',
            'archivoSeoImagenOg.max' => 'La imagen Open Graph no debe superar 3 MB.',
            'mail_remitente_correo.email' => 'Ingresa un correo remitente válido (ej. hola@tudominio.com).',
            'mail_responder_a.email' => 'Ingresa un correo Reply-To válido.',
            'mail_host.required' => 'Indica el servidor SMTP (ej. smtp.gmail.com) al activar el modo SMTP.',
            'mail_host.regex' => 'El servidor SMTP solo debe contener dominio o IP sin espacios ni http://.',
        ]);

        $archivosReemplazados = [];
        $archivosNuevos = [];

        try {
            $config = DB::transaction(function () use ($datos, $esSuperAdmin, &$archivosReemplazados, &$archivosNuevos): ConfiguracionSitio {
                $registro = ConfiguracionSitio::query()->orderBy('id')->lockForUpdate()->first()
                    ?? ConfiguracionSitio::query()->create(ConfiguracionSitio::valoresPorDefecto());

                $limpiar = static fn (mixed $v): ?string => trim((string) ($v ?? '')) !== '' ? trim((string) $v) : null;

                $cambios = [
                    'nombre_marca' => trim($datos['nombre_marca']),
                    'eslogan' => trim($datos['eslogan']),
                    'descripcion_corta' => $limpiar($datos['descripcion_corta'] ?? null),
                    'biografia_autor' => $limpiar($datos['biografia_autor'] ?? null),
                    'color_primario' => $datos['color_primario'],
                    'email_contacto' => $limpiar($datos['email_contacto'] ?? null),
                    'telefono_whatsapp' => $limpiar($datos['telefono_whatsapp'] ?? null),
                    'url_github' => $limpiar($datos['url_github'] ?? null),
                    'url_youtube' => $limpiar($datos['url_youtube'] ?? null),
                    'url_linkedin' => $limpiar($datos['url_linkedin'] ?? null),
                    'url_instagram' => $limpiar($datos['url_instagram'] ?? null),
                    'url_x' => $limpiar($datos['url_x'] ?? null),
                    'url_comunidad' => $limpiar($datos['url_comunidad'] ?? null),
                    'tasa_referencia_bs' => (float) $datos['tasa_referencia_bs'],
                    'moneda_referencia' => $datos['moneda_referencia'],
                    'mostrar_referencia_bs' => (bool) $datos['mostrar_referencia_bs'],
                    'bcv_auto_habilitado' => (bool) $datos['bcv_auto_habilitado'],
                    'bcv_api_url' => $limpiar($datos['bcv_api_url'] ?? null),
                    'bcv_api_ruta_json' => $limpiar($datos['bcv_api_ruta_json'] ?? null),
                    'bcv_intervalo_minutos' => (int) $datos['bcv_intervalo_minutos'],
                    'seo_titulo_defecto' => $limpiar($datos['seo_titulo_defecto'] ?? null),
                    'seo_descripcion_defecto' => $limpiar($datos['seo_descripcion_defecto'] ?? null),
                    'registro_publico_habilitado' => (bool) $datos['registro_publico_habilitado'],
                    'comentarios_habilitados_global' => (bool) $datos['comentarios_habilitados_global'],
                    'comentarios_autoaprobados' => (bool) $datos['comentarios_autoaprobados'],
                    'donaciones_habilitadas' => (bool) $datos['donaciones_habilitadas'],
                    'donaciones_titulo' => $limpiar($datos['donaciones_titulo'] ?? null),
                    'donaciones_descripcion' => $limpiar($datos['donaciones_descripcion'] ?? null),
                    'donaciones_montos_json' => array_slice(array_values(array_unique(array_filter(
                        array_map(
                            static fn (string $v): ?float => is_numeric(trim($v)) && (float) trim($v) >= 1 && (float) trim($v) <= 10000
                                ? round((float) trim($v), 2)
                                : null,
                            explode(',', (string) ($datos['donaciones_montos_texto'] ?? ''))
                        ),
                        static fn (?float $v): bool => $v !== null
                    ))), 0, 8) ?: [5.0, 10.0, 25.0, 50.0],
                ];

                if (trim((string) ($datos['bcv_api_token_nuevo'] ?? '')) !== '') {
                    $cambios['bcv_api_token'] = ConfiguracionSitio::cifrarBcvApiToken($datos['bcv_api_token_nuevo']);
                }

                if ($esSuperAdmin) {
                    $cambios['paypal_habilitado'] = (bool) $datos['paypal_habilitado'];
                    $cambios['paypal_modo'] = $datos['paypal_modo'];
                    $cambios['paypal_client_id'] = $limpiar($datos['paypal_client_id'] ?? null);
                    $cambios['paypal_moneda'] = $datos['paypal_moneda'];
                    $cambios['paypal_tarjetas_habilitadas'] = (bool) $datos['paypal_tarjetas_habilitadas'];
                    if (trim((string) ($datos['paypal_client_secret_nueva'] ?? '')) !== '') {
                        $cambios['paypal_client_secret'] = ConfiguracionSitio::cifrarPaypalClientSecret($datos['paypal_client_secret_nueva']);
                    }

                    $cambios['mail_remitente_correo'] = $limpiar($datos['mail_remitente_correo'] ?? null);
                    $cambios['mail_remitente_nombre'] = $limpiar($datos['mail_remitente_nombre'] ?? null);
                    $cambios['mail_responder_a'] = $limpiar($datos['mail_responder_a'] ?? null);
                    $cambios['mail_driver'] = $datos['mail_driver'] ?? 'env';
                    $cambios['mail_host'] = $limpiar($datos['mail_host'] ?? null);
                    $cambios['mail_puerto'] = ! empty($datos['mail_puerto']) ? (int) $datos['mail_puerto'] : null;
                    $cambios['mail_esquema'] = $limpiar($datos['mail_esquema'] ?? null);
                    $cambios['mail_usuario'] = ($datos['mail_driver'] ?? 'env') === 'gmail_script'
                        ? ServicioCorreoPlataforma::normalizarUrlGoogleScript($datos['mail_usuario'] ?? null)
                        : $limpiar($datos['mail_usuario'] ?? null);

                    if (trim((string) ($datos['mail_password_nueva'] ?? '')) !== '') {
                        $passLimpia = trim((string) $datos['mail_password_nueva']);
                        if (ServicioCorreoPlataforma::esHostGmail((string) ($cambios['mail_host'] ?? ''))
                            && preg_match('/^[a-zA-Z]{4}(?:\s+[a-zA-Z]{4}){3}$/', $passLimpia)) {
                            $passLimpia = (string) preg_replace('/\s+/', '', $passLimpia);
                        }
                        $cambios['mail_password'] = ConfiguracionSitio::cifrarPasswordSmtp($passLimpia);
                    }
                }

                if ($this->archivoLogoClaro) {
                    if (is_string($registro->logo_claro) && str_starts_with($registro->logo_claro, 'marca/')) {
                        $archivosReemplazados[] = $registro->logo_claro;
                    }
                    $cambios['logo_claro'] = $this->archivoLogoClaro->store('marca', 'public');
                    $archivosNuevos[] = $cambios['logo_claro'];
                }
                if ($this->archivoLogoOscuro) {
                    if (is_string($registro->logo_oscuro) && str_starts_with($registro->logo_oscuro, 'marca/')) {
                        $archivosReemplazados[] = $registro->logo_oscuro;
                    }
                    $cambios['logo_oscuro'] = $this->archivoLogoOscuro->store('marca', 'public');
                    $archivosNuevos[] = $cambios['logo_oscuro'];
                }
                if ($this->archivoFavicon) {
                    if (is_string($registro->favicon) && str_starts_with($registro->favicon, 'marca/')) {
                        $archivosReemplazados[] = $registro->favicon;
                    }
                    $cambios['favicon'] = $this->archivoFavicon->store('marca', 'public');
                    $archivosNuevos[] = $cambios['favicon'];
                }
                if ($this->archivoSeoImagenOg) {
                    if (is_string($registro->seo_imagen_og) && str_starts_with($registro->seo_imagen_og, 'marca/')) {
                        $archivosReemplazados[] = $registro->seo_imagen_og;
                    }
                    $cambios['seo_imagen_og'] = $this->archivoSeoImagenOg->store('marca', 'public');
                    $archivosNuevos[] = $cambios['seo_imagen_og'];
                }

                if ($this->contactosRedesEditados) {
                    $listaLimpia = [];
                    $tiposDetectados = [];
                    foreach ($datos['contactosRedes'] ?? [] as $idx => $item) {
                        $valor = trim((string) ($item['valor'] ?? ''));
                        $etiqueta = trim((string) ($item['etiqueta'] ?? ''));
                        if ($valor === '' || $etiqueta === '') {
                            continue;
                        }
                        $idRaw = trim((string) ($this->contactosRedes[$idx]['id'] ?? ''));
                        $listaLimpia[] = [
                            'id' => $idRaw !== '' ? substr($idRaw, 0, 40) : 'cr_'.Str::lower(Str::random(8)),
                            'etiqueta' => $etiqueta,
                            'valor' => $valor,
                        ];
                        $tipoDetectado = ConfiguracionSitio::detectarTipoContactoRed($etiqueta, $valor);
                        if (! isset($tiposDetectados[$tipoDetectado])) {
                            $tiposDetectados[$tipoDetectado] = $valor;
                        }
                    }

                    $cambios['contactos_redes_json'] = $listaLimpia;

                    // Sincronizar columnas heredadas con el primer elemento detectado de cada tipo
                    $cambios['email_contacto'] = $tiposDetectados['correo'] ?? null;
                    $cambios['telefono_whatsapp'] = $tiposDetectados['whatsapp'] ?? null;
                    $cambios['url_github'] = $tiposDetectados['github'] ?? null;
                    $cambios['url_youtube'] = $tiposDetectados['youtube'] ?? null;
                    $cambios['url_linkedin'] = $tiposDetectados['linkedin'] ?? null;
                    $cambios['url_instagram'] = $tiposDetectados['instagram'] ?? null;
                    $cambios['url_x'] = $tiposDetectados['x'] ?? null;
                    $cambios['url_comunidad'] = $tiposDetectados['comunidad'] ?? null;
                }

                $registro->update($cambios);

                return $registro->fresh();
            });
        } catch (\Throwable $e) {
            foreach (array_unique($archivosNuevos) as $rutaHuerfana) {
                Storage::disk('public')->delete($rutaHuerfana);
            }
            throw $e;
        }

        foreach (array_unique($archivosReemplazados) as $rutaVieja) {
            Storage::disk('public')->delete($rutaVieja);
        }

        $this->archivoLogoClaro = null;
        $this->archivoLogoOscuro = null;
        $this->archivoFavicon = null;
        $this->archivoSeoImagenOg = null;
        $this->logoClaroActual = $config->urlLogoClaro();
        $this->logoOscuroActual = $config->logo_oscuro ? $config->urlLogoOscuro() : null;
        $this->faviconActual = $config->urlFavicon();
        $this->seoImagenOgActual = $config->urlSeoImagenOg();
        $this->email_contacto = (string) ($config->email_contacto ?? '');
        $this->telefono_whatsapp = (string) ($config->telefono_whatsapp ?? '');
        $this->url_github = (string) ($config->url_github ?? '');
        $this->url_youtube = (string) ($config->url_youtube ?? '');
        $this->url_linkedin = (string) ($config->url_linkedin ?? '');
        $this->url_instagram = (string) ($config->url_instagram ?? '');
        $this->url_x = (string) ($config->url_x ?? '');
        $this->url_comunidad = (string) ($config->url_comunidad ?? '');
        $this->contactosRedes = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'etiqueta' => $item['etiqueta'],
                'valor' => $item['valor'],
            ],
            $config->contactosYRedes()
        );
        $this->contactosRedesEditados = false;
        $this->bcv_api_token_nuevo = '';
        $this->tieneBcvApiToken = $config->tieneBcvApiToken();
        $this->bcvUltimaActualizacion = $config->bcv_ultima_actualizacion_en?->format('d/m/Y H:i');
        $this->bcvUltimoEstado = $config->bcv_ultimo_estado ? (string) $config->bcv_ultimo_estado : null;
        if ($esSuperAdmin) {
            $this->mail_password_nueva = '';
            $this->tienePasswordSmtp = $config->tienePasswordSmtp();
            $this->paypal_client_secret_nueva = '';
            $this->tienePaypalSecret = $config->tienePaypalClientSecretEnBd();
            $this->mostrarSecretPaypalActual = false;
            $this->paypalSecretRevelado = null;
            ServicioCorreoPlataforma::aplicarConfiguracionDinamica($config);
        }

        ServicioAuditoria::registrar(
            'configuracion.actualizada',
            "Actualizó la configuración global del sitio ({$config->nombre_marca}).",
            ConfiguracionSitio::class,
            $config->id,
            array_filter([
                'color_primario' => $config->color_primario,
                'tasa_referencia_bs' => (float) $config->tasa_referencia_bs,
                'registro_publico_habilitado' => (bool) $config->registro_publico_habilitado,
                'comentarios_habilitados_global' => $config->comentariosHabilitadosGlobal(),
                'comentarios_autoaprobados' => $config->comentariosAutoaprobados(),
                'mail_remitente_correo' => $esSuperAdmin ? $config->mail_remitente_correo : null,
                'mail_driver' => $esSuperAdmin ? $config->mail_driver : null,
            ], static fn ($v) => $v !== null)
        );

        $this->dispatch('alerta', mensaje: 'Configuración de marca, correo y sitio guardada correctamente.', tipo: 'success');
    }

    protected function autorizarSubidaArchivos(): void
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.gestionar')) {
            abort(403, 'No tienes permisos para subir archivos de marca o configuración.');
        }
    }

    public function render()
    {
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        if (! $usuario || ! $usuario->tienePermiso('configuracion.ver')) {
            abort(403, 'No tienes permisos para acceder a la configuración del sitio.');
        }

        $esSuperAdmin = (bool) ($usuario && $usuario->esSuperAdminActivo());
        $config = ConfiguracionSitio::obtener();

        $paypalClientIdEfectivo = null;
        $paypalClientIdOrigen = 'No configurado';
        $paypalSecretOrigen = 'No configurado';
        $paypalSecretEnmascarado = null;
        $paypalOperativo = false;

        if ($esSuperAdmin) {
            $paypalOperativo = $config->paypalOperativo();
            $paypalClientIdEfectivo = $config->paypalClientIdEfectivo();
            $clientIdBd = trim((string) ($config->getAttributes()['paypal_client_id'] ?? ''));
            if ($clientIdBd !== '') {
                $paypalClientIdOrigen = 'Panel Admin (BD)';
            } elseif (trim((string) config('services.paypal.client_id', '')) !== '') {
                $paypalClientIdOrigen = 'Archivo .env';
            }

            $secretEfectivo = $config->obtenerPaypalClientSecretDescifrado();
            if ($config->tienePaypalClientSecretEnBd()) {
                $paypalSecretOrigen = 'Panel Admin (cifrado en BD)';
            } elseif (trim((string) config('services.paypal.client_secret', '')) !== '') {
                $paypalSecretOrigen = 'Archivo .env';
            }

            if ($secretEfectivo !== null) {
                $len = strlen($secretEfectivo);
                $paypalSecretEnmascarado = $len >= 10
                    ? substr($secretEfectivo, 0, 4).'••••••••'.substr($secretEfectivo, -4)
                    : '••••••••';
            }
        }

        return view('livewire.admin.gestion-configuracion-sitio', [
            'puedeEditar' => (bool) $usuario?->tienePermiso('configuracion.gestionar'),
            'esSuperAdmin' => $esSuperAdmin,
            'driverCorreoEfectivo' => ServicioCorreoPlataforma::driverEfectivo(),
            'paypalOperativo' => $paypalOperativo,
            'paypalClientIdEfectivo' => $paypalClientIdEfectivo,
            'paypalClientIdOrigen' => $paypalClientIdOrigen,
            'paypalSecretOrigen' => $paypalSecretOrigen,
            'paypalSecretEnmascarado' => $paypalSecretEnmascarado,
        ]);
    }
}
