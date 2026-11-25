<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ArqueoCaja extends Model
{
    use HasFactory;

    protected $table = 'arqueos_caja';

    protected $fillable = [
        'caja_id',
        'usuario_id',
        'fecha_apertura',
        'fecha_cierre',
        'monto_inicial_bs',
        'monto_inicial_usd',
        'ventas_efectivo_bs',
        'ventas_efectivo_usd',
        'ventas_pago_movil_bs',
        'ventas_punto_venta_bs',
        'ventas_transferencia_bs',
        'ventas_credito_bs',
        'vueltos_entregados_bs',
        'vueltos_entregados_usd',
        'total_esperado_efectivo_bs',
        'total_esperado_efectivo_usd',
        'monto_real_efectivo_bs',
        'monto_real_efectivo_usd',
        'diferencia_bs',
        'diferencia_usd',
        'total_facturas',
        'tipo_cierre',
        'estado',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
            'monto_inicial_bs' => 'decimal:2',
            'monto_inicial_usd' => 'decimal:2',
            'ventas_efectivo_bs' => 'decimal:2',
            'ventas_efectivo_usd' => 'decimal:2',
            'ventas_pago_movil_bs' => 'decimal:2',
            'ventas_punto_venta_bs' => 'decimal:2',
            'ventas_transferencia_bs' => 'decimal:2',
            'ventas_credito_bs' => 'decimal:2',
            'vueltos_entregados_bs' => 'decimal:2',
            'vueltos_entregados_usd' => 'decimal:2',
            'total_esperado_efectivo_bs' => 'decimal:2',
            'total_esperado_efectivo_usd' => 'decimal:2',
            'monto_real_efectivo_bs' => 'decimal:2',
            'monto_real_efectivo_usd' => 'decimal:2',
            'diferencia_bs' => 'decimal:2',
            'diferencia_usd' => 'decimal:2',
            'total_facturas' => 'integer',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Obtener el arqueo activo / abierto actualmente para una caja dada
     */
    public static function obtenerArqueoAbierto(int $cajaId, ?int $usuarioId = null): ?self
    {
        self::asegurarTablaExiste();

        $query = static::where('caja_id', $cajaId)->where('estado', 'ABIERTA');
        if ($usuarioId) {
            $query->where('usuario_id', $usuarioId);
        }
        return $query->latest('id')->first();
    }

    /**
     * Abrir una nueva sesión de caja con fondo inicial
     */
    public static function abrirCaja(int $cajaId, int $usuarioId, float $montoInicialBs = 0, float $montoInicialUsd = 0): self
    {
        self::asegurarTablaExiste();

        // Si ya hay una abierta, retornar esa misma
        $existente = static::obtenerArqueoAbierto($cajaId, $usuarioId);
        if ($existente) {
            return $existente;
        }

        return static::create([
            'caja_id' => $cajaId,
            'usuario_id' => $usuarioId,
            'fecha_apertura' => now(),
            'monto_inicial_bs' => max(0, $montoInicialBs),
            'monto_inicial_usd' => max(0, $montoInicialUsd),
            'total_esperado_efectivo_bs' => max(0, $montoInicialBs),
            'total_esperado_efectivo_usd' => max(0, $montoInicialUsd),
            'estado' => 'ABIERTA',
            'tipo_cierre' => 'DEFINITIVO_CIERRE_Z',
        ]);
    }

    /**
     * Calcular en tiempo real las ventas y movimientos de la sesión de caja (Corte X)
     */
    public static function calcularTotalesSesion(int $cajaId, ?Carbon $desde = null): array
    {
        self::asegurarTablaExiste();

        $desde = $desde ?: Carbon::today()->startOfDay();

        $queryFacturas = Factura::with(['pagos.metodoPago.moneda'])
            ->where('caja_id', $cajaId)
            ->where('estado', '!=', 'ANULADA')
            ->where('created_at', '>=', $desde);

        $facturas = $queryFacturas->get();
        $totalFacturas = $facturas->count();

        $ventasEfectivoBs = 0.0;
        $ventasEfectivoUsd = 0.0;
        $ventasPagoMovilBs = 0.0;
        $ventasPuntoVentaBs = 0.0;
        $ventasTransferenciaBs = 0.0;
        $ventasCreditoBs = 0.0;

        $vueltosEntregadosBs = 0.0;
        $vueltosEntregadosUsd = 0.0;

        foreach ($facturas as $factura) {
            // Sumar vueltos entregados según el método de entrega
            $vueltoBs = (float) ($factura->monto_cambio_base ?? 0);
            $vueltoUsd = (float) ($factura->monto_cambio_ref ?? 0);
            $metodoCambio = $factura->metodo_cambio ?? 'EFECTIVO_BS';

            if ($metodoCambio === 'EFECTIVO_USD') {
                $vueltosEntregadosUsd += $vueltoUsd;
            } else {
                $vueltosEntregadosBs += $vueltoBs;
            }

            foreach ($factura->pagos as $pago) {
                $codigo = strtoupper($pago->metodoPago?->codigo ?? '');
                $montoBase = (float) $pago->monto_equivalente_base;
                $montoDivisa = (float) $pago->monto_en_moneda;

                if (str_contains($codigo, 'EFECTIVO_DIVISA') || str_contains($codigo, 'DIVISA')) {
                    $ventasEfectivoUsd += $montoDivisa;
                } elseif (str_contains($codigo, 'EFECTIVO')) {
                    $ventasEfectivoBs += $montoBase;
                } elseif (str_contains($codigo, 'PAGO_MOVIL')) {
                    $ventasPagoMovilBs += $montoBase;
                } elseif (str_contains($codigo, 'PUNTO_VENTA') || str_contains($codigo, 'TARJETA')) {
                    $ventasPuntoVentaBs += $montoBase;
                } elseif (str_contains($codigo, 'CREDITO')) {
                    $ventasCreditoBs += $montoBase;
                } else {
                    $ventasTransferenciaBs += $montoBase;
                }
            }
        }

        return [
            'total_facturas' => $totalFacturas,
            'ventas_efectivo_bs' => round($ventasEfectivoBs, 2),
            'ventas_efectivo_usd' => round($ventasEfectivoUsd, 2),
            'ventas_pago_movil_bs' => round($ventasPagoMovilBs, 2),
            'ventas_punto_venta_bs' => round($ventasPuntoVentaBs, 2),
            'ventas_transferencia_bs' => round($ventasTransferenciaBs, 2),
            'ventas_credito_bs' => round($ventasCreditoBs, 2),
            'vueltos_entregados_bs' => round($vueltosEntregadosBs, 2),
            'vueltos_entregados_usd' => round($vueltosEntregadosUsd, 2),
        ];
    }

    /**
     * Cerrar definitivamente o hacer corte del arqueo
     */
    public function cerrarArqueo(float $montoRealBs, float $montoRealUsd, string $tipoCierre = 'DEFINITIVO_CIERRE_Z', ?string $observaciones = null): void
    {
        $totales = static::calcularTotalesSesion($this->caja_id, $this->fecha_apertura);

        $montoInicialBs = (float) $this->monto_inicial_bs;
        $montoInicialUsd = (float) $this->monto_inicial_usd;

        $totalEsperadoBs = round($montoInicialBs + $totales['ventas_efectivo_bs'] - $totales['vueltos_entregados_bs'], 2);
        $totalEsperadoUsd = round($montoInicialUsd + $totales['ventas_efectivo_usd'] - $totales['vueltos_entregados_usd'], 2);

        $montoRealBs = round(max(0, $montoRealBs), 2);
        $montoRealUsd = round(max(0, $montoRealUsd), 2);

        $diferenciaBs = round($montoRealBs - $totalEsperadoBs, 2);
        $diferenciaUsd = round($montoRealUsd - $totalEsperadoUsd, 2);

        $this->update([
            'fecha_cierre' => now(),
            'ventas_efectivo_bs' => $totales['ventas_efectivo_bs'],
            'ventas_efectivo_usd' => $totales['ventas_efectivo_usd'],
            'ventas_pago_movil_bs' => $totales['ventas_pago_movil_bs'],
            'ventas_punto_venta_bs' => $totales['ventas_punto_venta_bs'],
            'ventas_transferencia_bs' => $totales['ventas_transferencia_bs'],
            'ventas_credito_bs' => $totales['ventas_credito_bs'],
            'vueltos_entregados_bs' => $totales['vueltos_entregados_bs'],
            'vueltos_entregados_usd' => $totales['vueltos_entregados_usd'],
            'total_esperado_efectivo_bs' => $totalEsperadoBs,
            'total_esperado_efectivo_usd' => $totalEsperadoUsd,
            'monto_real_efectivo_bs' => $montoRealBs,
            'monto_real_efectivo_usd' => $montoRealUsd,
            'diferencia_bs' => $diferenciaBs,
            'diferencia_usd' => $diferenciaUsd,
            'total_facturas' => $totales['total_facturas'],
            'tipo_cierre' => $tipoCierre,
            'estado' => $tipoCierre === 'DEFINITIVO_CIERRE_Z' ? 'CERRADA' : 'ABIERTA',
            'observaciones' => $observaciones,
        ]);
    }

    /**
     * Asegurar que la tabla exista para evitar errores si no se ha ejecutado migrate
     */
    public static function asegurarTablaExiste(): void
    {
        try {
            if (!Schema::hasTable('arqueos_caja')) {
                Schema::create('arqueos_caja', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('caja_id');
                    $table->unsignedBigInteger('usuario_id');
                    $table->timestamp('fecha_apertura')->useCurrent();
                    $table->timestamp('fecha_cierre')->nullable();
                    $table->decimal('monto_inicial_bs', 18, 2)->default(0.00);
                    $table->decimal('monto_inicial_usd', 18, 2)->default(0.00);
                    $table->decimal('ventas_efectivo_bs', 18, 2)->default(0.00);
                    $table->decimal('ventas_efectivo_usd', 18, 2)->default(0.00);
                    $table->decimal('ventas_pago_movil_bs', 18, 2)->default(0.00);
                    $table->decimal('ventas_punto_venta_bs', 18, 2)->default(0.00);
                    $table->decimal('ventas_transferencia_bs', 18, 2)->default(0.00);
                    $table->decimal('ventas_credito_bs', 18, 2)->default(0.00);
                    $table->decimal('vueltos_entregados_bs', 18, 2)->default(0.00);
                    $table->decimal('vueltos_entregados_usd', 18, 2)->default(0.00);
                    $table->decimal('total_esperado_efectivo_bs', 18, 2)->default(0.00);
                    $table->decimal('total_esperado_efectivo_usd', 18, 2)->default(0.00);
                    $table->decimal('monto_real_efectivo_bs', 18, 2)->nullable();
                    $table->decimal('monto_real_efectivo_usd', 18, 2)->nullable();
                    $table->decimal('diferencia_bs', 18, 2)->default(0.00);
                    $table->decimal('diferencia_usd', 18, 2)->default(0.00);
                    $table->integer('total_facturas')->default(0);
                    $table->string('tipo_cierre', 30)->default('DEFINITIVO_CIERRE_Z');
                    $table->string('estado', 20)->default('ABIERTA');
                    $table->text('observaciones')->nullable();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('facturas')) {
                if (!Schema::hasColumn('facturas', 'monto_recibido_base')) {
                    Schema::table('facturas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->decimal('monto_recibido_base', 18, 2)->default(0);
                        $table->decimal('monto_recibido_ref', 18, 2)->default(0);
                        $table->decimal('monto_cambio_base', 18, 2)->default(0);
                        $table->decimal('monto_cambio_ref', 18, 2)->default(0);
                        $table->string('metodo_cambio', 50)->nullable()->default('EFECTIVO_BS');
                    });
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error en asegurarTablaExiste de ArqueoCaja: ' . $e->getMessage());
        }
    }
}
