<?php

namespace App\Http\Controllers;

use App\Enums\EstadoPagoEnum;
use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoPagoEnum;
use App\Models\ConfiguracionSitio;
use App\Models\Curso;
use App\Models\InscripcionCurso;
use App\Models\Pago;
use App\Models\Usuario;
use App\Services\ServicioAuditoria;
use App\Services\ServicioPaypal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PagoPaypalController extends Controller
{
    public function donar(): View
    {
        $config = ConfiguracionSitio::obtener();
        abort_unless($config->donacionesHabilitadas(), 404);

        return view('publico.pagos.donar', [
            'config' => $config,
            'montosSugeridos' => $config->montosDonacionSugeridos(),
            'usuario' => Auth::user(),
        ]);
    }

    public function crearOrden(Request $request, ServicioPaypal $servicioPaypal): JsonResponse
    {
        $config = ConfiguracionSitio::obtener();
        if (! $config->paypalOperativo()) {
            return response()->json([
                'ok' => false,
                'mensaje' => 'PayPal y pagos con tarjeta aún no están habilitados en la plataforma.',
            ], 503);
        }

        $datos = $request->validate([
            'tipo' => ['required', 'string', 'in:donacion,curso'],
            'monto' => ['nullable', 'numeric', 'min:1', 'max:10000'],
            'curso_id' => ['nullable', 'integer'],
            'pagador_nombre' => ['required', 'string', 'min:3', 'max:160'],
            'pagador_correo' => ['required', 'string', 'email', 'max:180'],
            'pagador_telefono' => ['nullable', 'string', 'max:40'],
            'pagador_pais' => ['nullable', 'string', 'max:80'],
            'pagador_documento' => ['nullable', 'string', 'max:60'],
            'mensaje_donacion' => ['nullable', 'string', 'max:500'],
        ], [
            'pagador_nombre.required' => 'Ingresa tu nombre completo.',
            'pagador_correo.required' => 'Ingresa tu correo electrónico para el comprobante.',
            'pagador_correo.email' => 'Ingresa un correo electrónico válido.',
        ]);

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $curso = null;
        $moneda = $config->paypalMonedaEfectiva();

        if ($datos['tipo'] === 'donacion') {
            if (! $config->donacionesHabilitadas()) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Las donaciones se encuentran temporalmente deshabilitadas.',
                ], 403);
            }

            if (! isset($datos['monto']) || (float) $datos['monto'] < 1) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Ingresa un monto de donación válido (mínimo 1.00).',
                ], 422);
            }

            $tipoPago = TipoPagoEnum::DONACION;
            $monto = round((float) $datos['monto'], 2);
            $descripcion = "Donación a {$config->nombre_marca}";
        } else {
            if (! $usuario || ! $usuario->activo) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Debes iniciar sesión con una cuenta activa para comprar este curso.',
                ], 401);
            }

            $curso = Curso::query()
                ->whereKey((int) ($datos['curso_id'] ?? 0))
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->first();

            if (! $curso || (float) $curso->precio_usd <= 0) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'El curso seleccionado no está disponible para compra directa.',
                ], 404);
            }

            $yaInscrito = InscripcionCurso::query()
                ->where('usuario_id', $usuario->id)
                ->where('curso_id', $curso->id)
                ->exists();

            if ($yaInscrito) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Ya estás inscrito en este curso.',
                    'redirect_url' => route('aula.ver', ['curso' => $curso->slug]),
                ], 409);
            }

            $tipoPago = TipoPagoEnum::CURSO;
            // El monto de un curso SIEMPRE se toma del servidor (nunca del cliente)
            $monto = round((float) $curso->precio_usd, 2);
            $descripcion = "Curso: {$curso->titulo}";
        }

        $referencia = 'PAG-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));

        $pago = Pago::query()->create([
            'referencia_local' => $referencia,
            'usuario_id' => $usuario?->id,
            'curso_id' => $curso?->id,
            'tipo_pago_id' => $tipoPago->value,
            'estado_pago_id' => EstadoPagoEnum::PENDIENTE->value,
            'proveedor' => 'paypal',
            'monto' => $monto,
            'moneda' => $moneda,
            'pagador_nombre' => trim($datos['pagador_nombre']),
            'pagador_correo' => Str::lower(trim($datos['pagador_correo'])),
            'pagador_telefono' => trim((string) ($datos['pagador_telefono'] ?? '')) !== '' ? trim((string) $datos['pagador_telefono']) : null,
            'pagador_pais' => trim((string) ($datos['pagador_pais'] ?? '')) !== '' ? trim((string) $datos['pagador_pais']) : null,
            'pagador_documento' => trim((string) ($datos['pagador_documento'] ?? '')) !== '' ? trim((string) $datos['pagador_documento']) : null,
            'mensaje_donacion' => $tipoPago === TipoPagoEnum::DONACION && trim((string) ($datos['mensaje_donacion'] ?? '')) !== ''
                ? trim((string) $datos['mensaje_donacion'])
                : null,
        ]);

        try {
            $orden = $servicioPaypal->crearOrden($pago, $descripcion, $config);
            $pago->update([
                'paypal_order_id' => $orden['id'],
                'respuesta_proveedor_json' => $orden['raw'],
            ]);
        } catch (\Throwable $e) {
            Log::warning('Error al crear orden PayPal.', [
                'referencia' => $pago->referencia_local,
                'error' => $e->getMessage(),
            ]);

            $pago->update([
                'estado_pago_id' => EstadoPagoEnum::FALLIDO->value,
                'respuesta_proveedor_json' => ['error' => mb_substr($e->getMessage(), 0, 500)],
            ]);

            return response()->json([
                'ok' => false,
                'mensaje' => 'No se pudo iniciar la orden en PayPal. Verifica tu conexión o intenta más tarde.',
            ], 502);
        }

        return response()->json([
            'ok' => true,
            'id' => $pago->paypal_order_id,
            'referencia' => $pago->referencia_local,
        ]);
    }

    public function capturarOrden(Request $request, ServicioPaypal $servicioPaypal): JsonResponse
    {
        $datos = $request->validate([
            'order_id' => ['required', 'string', 'max:100'],
        ]);

        $orderId = trim($datos['order_id']);
        $config = ConfiguracionSitio::obtener();
        /** @var Usuario|null $usuario */
        $usuario = $request->user();

        $resultadoHttp = DB::transaction(function () use ($orderId, $config, $usuario, $servicioPaypal): array {
            $pago = Pago::query()
                ->with('curso')
                ->where('paypal_order_id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $pago) {
                return [
                    'status' => 404,
                    'body' => ['ok' => false, 'mensaje' => 'No se encontró la orden de pago solicitada.'],
                ];
            }

            if ($pago->tipo_pago_id === TipoPagoEnum::CURSO) {
                if (! $usuario || (int) $usuario->id !== (int) $pago->usuario_id) {
                    return [
                        'status' => 403,
                        'body' => ['ok' => false, 'mensaje' => 'No estás autorizado para confirmar esta orden de curso.'],
                    ];
                }
            }

            // Idempotencia: si ya fue completado, devolver recibo sin recapturar
            if ($pago->estaCompletado()) {
                return [
                    'status' => 200,
                    'referencia' => $pago->referencia_local,
                    'body' => [
                        'ok' => true,
                        'referencia' => $pago->referencia_local,
                        'redirect_url' => route('pagos.recibo', ['referencia' => $pago->referencia_local]),
                    ],
                ];
            }

            try {
                $captura = $servicioPaypal->capturarOrden($orderId, $config);
            } catch (\Throwable $e) {
                Log::warning('Error al capturar orden PayPal.', [
                    'order_id' => $orderId,
                    'referencia' => $pago->referencia_local,
                    'error' => $e->getMessage(),
                ]);

                $pago->update([
                    'estado_pago_id' => EstadoPagoEnum::FALLIDO->value,
                    'respuesta_proveedor_json' => array_merge(
                        is_array($pago->respuesta_proveedor_json) ? $pago->respuesta_proveedor_json : [],
                        ['capture_error' => mb_substr($e->getMessage(), 0, 500)]
                    ),
                ]);

                return [
                    'status' => 502,
                    'body' => ['ok' => false, 'mensaje' => 'No se pudo completar el cobro en PayPal. No se realizó ningún cargo definitivo.'],
                ];
            }

            $monedaEsperada = strtoupper($pago->moneda);
            $montoCoincide = $captura['monto'] !== null && abs($captura['monto'] - (float) $pago->monto) < 0.01;
            $monedaCoincide = $captura['moneda'] === $monedaEsperada;

            if ($captura['status'] !== 'COMPLETED' || ! $montoCoincide || ! $monedaCoincide) {
                $pago->update([
                    'estado_pago_id' => EstadoPagoEnum::FALLIDO->value,
                    'respuesta_proveedor_json' => $captura['resumen'],
                ]);

                return [
                    'status' => 422,
                    'body' => ['ok' => false, 'mensaje' => 'El estado, moneda o monto confirmado por PayPal no coincide con la orden.'],
                ];
            }

            $pago->update([
                'estado_pago_id' => EstadoPagoEnum::COMPLETADO->value,
                'metodo_pago' => $captura['metodo_pago'],
                'paypal_capture_id' => $captura['capture_id'],
                'respuesta_proveedor_json' => $captura['resumen'],
                'pagado_en' => now(),
            ]);

            // Si es compra de curso, desbloquear e inscribir automáticamente
            if ($pago->tipo_pago_id === TipoPagoEnum::CURSO && $pago->usuario_id && $pago->curso_id) {
                InscripcionCurso::query()->firstOrCreate(
                    [
                        'usuario_id' => $pago->usuario_id,
                        'curso_id' => $pago->curso_id,
                    ],
                    [
                        'progreso_porcentaje' => 0,
                        'completado_en' => null,
                    ]
                );
            }

            ServicioAuditoria::registrar(
                'pago.completado',
                "Confirmó {$pago->tipo_pago_id->etiqueta()} {$pago->referencia_local} por {$pago->montoFormateado()} vía {$pago->etiquetaMetodo()}.",
                Pago::class,
                $pago->id,
                [
                    'tipo' => $pago->tipo_pago_id->etiqueta(),
                    'monto' => (float) $pago->monto,
                    'moneda' => $pago->moneda,
                    'metodo' => $pago->metodo_pago,
                    'paypal_order_id' => $pago->paypal_order_id,
                    'paypal_capture_id' => $pago->paypal_capture_id,
                ],
                $usuario
            );

            return [
                'status' => 200,
                'referencia' => $pago->referencia_local,
                'body' => [
                    'ok' => true,
                    'referencia' => $pago->referencia_local,
                    'redirect_url' => route('pagos.recibo', ['referencia' => $pago->referencia_local]),
                ],
            ];
        });

        if (isset($resultadoHttp['referencia']) && $request->hasSession()) {
            $autorizados = (array) $request->session()->get('pagos_autorizados', []);
            if (! in_array($resultadoHttp['referencia'], $autorizados, true)) {
                $autorizados[] = $resultadoHttp['referencia'];
                $request->session()->put('pagos_autorizados', array_slice($autorizados, -20));
            }
        }

        return response()->json($resultadoHttp['body'], $resultadoHttp['status']);
    }

    public function recibo(Request $request, string $referencia): View
    {
        $pago = Pago::query()
            ->with(['curso', 'usuario'])
            ->where('referencia_local', $referencia)
            ->firstOrFail();

        /** @var Usuario|null $usuario */
        $usuario = $request->user();
        $autorizadosSesion = $request->hasSession() ? (array) $request->session()->get('pagos_autorizados', []) : [];

        $puedeVer = in_array($pago->referencia_local, $autorizadosSesion, true)
            || ($usuario !== null && $pago->usuario_id !== null && (int) $usuario->id === (int) $pago->usuario_id)
            || ($usuario !== null && $usuario->tienePermiso('configuracion.ver'));

        if (! $puedeVer) {
            abort(403, 'No tienes autorización para consultar este comprobante de pago.');
        }

        return view('publico.pagos.recibo', [
            'pago' => $pago,
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }
}
