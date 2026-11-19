<?php

namespace App\Services;

use App\Models\BitacoraAuditoria;
use App\Models\ConfiguracionSistema;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\Usuario;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ServicioAlertaForense
{
    /**
     * Registrar evento en la bitácora forense y despachar alerta en tiempo real al propietario si aplica.
     */
    public function registrarYAlertar(
        string $modulo,
        string $accion,
        string $tabla,
        ?int $registroId = null,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?int $usuarioId = null,
        bool $esEventoCritico = false,
        ?string $motivoCritico = null
    ): BitacoraAuditoria {
        $bitacora = BitacoraAuditoria::create([
            'usuario_id' => $usuarioId ?? auth()->id(),
            'modulo' => strtoupper($modulo),
            'accion' => strtoupper($accion),
            'tabla' => $tabla,
            'registro_id' => $registroId,
            'datos_anteriores' => $datosAnteriores,
            'datos_nuevos' => $datosNuevos,
            'direccion_ip' => request()?->ip() ?? '127.0.0.1',
            'agente_usuario' => request()?->userAgent() ?? 'Sistema ERP Backend',
        ]);

        if ($esEventoCritico) {
            $this->despacharNotificacionPropietario($accion, $modulo, $motivoCritico ?? 'Evento de alta seguridad', $bitacora);
        }

        return $bitacora;
    }

    /**
     * Despachar alerta instantánea a Telegram / WhatsApp / Webhook del propietario.
     */
    public function despacharNotificacionPropietario(string $accion, string $modulo, string $descripcion, BitacoraAuditoria $bitacora): void
    {
        try {
            $empresa = Empresa::first();
            $config = ConfiguracionSistema::first();
            $usuario = $bitacora->usuario ? $bitacora->usuario->nombre : 'Usuario del Sistema';
            $fechaHora = now()->format('d/m/Y h:i:s A');

            $mensaje = "🚨 *ALERTA DE SEGURIDAD ERP*\n"
                . "━━━━━━━━━━━━━━━━━━━━━━\n"
                . "📌 *Acción:* {$accion}\n"
                . "🏢 *Módulo:* {$modulo}\n"
                . "👤 *Responsable:* {$usuario}\n"
                . "📝 *Detalle:* {$descripcion}\n"
                . "🌐 *IP:* {$bitacora->direccion_ip}\n"
                . "⏰ *Fecha y Hora:* {$fechaHora}\n"
                . "━━━━━━━━━━━━━━━━━━━━━━";

            // Si se configuró Webhook o Telegram Bot en variables de entorno
            $telegramToken = env('TELEGRAM_BOT_TOKEN');
            $telegramChatId = env('TELEGRAM_CHAT_ID');

            if ($telegramToken && $telegramChatId) {
                Http::timeout(3)->post("https://api.telegram.org/bot{$telegramToken}/sendMessage", [
                    'chat_id' => $telegramChatId,
                    'text' => $mensaje,
                    'parse_mode' => 'Markdown',
                ]);
            }

            $webhookUrl = env('WEBHOOK_ALERTAS_URL');
            if ($webhookUrl) {
                Http::timeout(3)->post($webhookUrl, [
                    'tipo' => 'ALERTA_FORENSE',
                    'accion' => $accion,
                    'modulo' => $modulo,
                    'descripcion' => $descripcion,
                    'usuario' => $usuario,
                    'ip' => $bitacora->direccion_ip,
                    'fecha_hora' => $fechaHora,
                    'datos' => $bitacora->datos_nuevos,
                ]);
            }

            Log::channel('single')->warning("[ALERTA FORENSE] {$accion} en {$modulo} por {$usuario}: {$descripcion}");
        } catch (\Throwable $e) {
            Log::channel('single')->error("[ALERTA FORENSE ERROR] Fallo al enviar notificación: " . $e->getMessage());
        }
    }

    /**
     * Alerta específica para anulación de facturas.
     */
    public function alertarAnulacionFactura(Factura $factura, string $motivo, ?int $usuarioId = null): void
    {
        $detalle = "Factura #{$factura->numero_factura} anulada por un monto de "
            . number_format((float) $factura->total_neto_moneda_base, 2) . " Bs. ("
            . number_format((float) $factura->total_neto_moneda_referencia, 2) . " $). Motivo: {$motivo}";

        $this->registrarYAlertar(
            'VENTAS',
            'ANULAR_FACTURA',
            'facturas',
            $factura->id,
            ['estado' => 'PAGADA'],
            ['estado' => 'ANULADA', 'motivo' => $motivo],
            $usuarioId,
            true,
            $detalle
        );
    }

    /**
     * Alerta para sangría o retiro de efectivo en caja.
     */
    public function alertarSangriaCaja(string $cajaNombre, float $monto, string $moneda, string $motivo, string $supervisor): void
    {
        $detalle = "Sangría en {$cajaNombre} de {$monto} {$moneda}. Autorizado por Supervisor: {$supervisor}. Motivo: {$motivo}";

        $this->registrarYAlertar(
            'CAJAS',
            'SANGRIA_EFECTIVO',
            'movimientos_caja',
            null,
            null,
            ['caja' => $cajaNombre, 'monto' => $monto, 'moneda' => $moneda, 'supervisor' => $supervisor],
            auth()->id(),
            true,
            $detalle
        );
    }
}
