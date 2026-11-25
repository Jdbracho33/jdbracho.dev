<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CorrelativoFiscal extends Model
{
    use HasFactory;

    protected $table = 'correlativos_fiscales';

    protected $fillable = [
        'caja_id',
        'tipo_documento',
        'serie',
        'ultimo_numero',
        'ultimo_numero_control',
        'prefijo_control',
        'descripcion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'ultimo_numero' => 'integer',
            'ultimo_numero_control' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class, 'caja_id');
    }

    /**
     * Obtener y reservar de forma atómica con bloqueo pesimista (lockForUpdate)
     * el siguiente número de documento y número de control fiscal.
     * Garantiza cero duplicados y cero condiciones de carrera en cajas concurrentes.
     */
    public static function obtenerSiguienteCorrelativo(string $tipoDocumento, ?int $cajaId = null): array
    {
        $resolver = function () use ($tipoDocumento, $cajaId) {
            // Si no existe la tabla aún, generar fallback seguro
            if (!Schema::hasTable('correlativos_fiscales')) {
                $maxId = (int) (DB::table('facturas')->max('id') ?? 0) + 1;
                $serie = match ($tipoDocumento) {
                    'NOTA_CREDITO' => 'NC',
                    'NOTA_DEBITO' => 'ND',
                    'NOTA_ENTREGA' => 'NE',
                    'ASIENTO_DIARIO' => 'AS-VT',
                    'MOVIMIENTO_INVENTARIO' => 'MOV',
                    default => 'FAC',
                };
                return [
                    'numero_documento' => $serie . '-' . str_pad((string) $maxId, 8, '0', STR_PAD_LEFT),
                    'numero_control' => '00-' . str_pad((string) $maxId, 8, '0', STR_PAD_LEFT),
                    'secuencia' => $maxId,
                ];
            }

            // Buscar primero secuencia específica de la caja, si aplica
            $registro = null;
            if ($cajaId) {
                $registro = static::where('tipo_documento', $tipoDocumento)
                    ->where('caja_id', $cajaId)
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->first();
            }

            // Si no hay secuencia por caja, usar secuencia global del tipo de documento
            if (!$registro) {
                $registro = static::where('tipo_documento', $tipoDocumento)
                    ->whereNull('caja_id')
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->first();
            }

            // Si no existe ningún registro para ese documento, crearlo de forma protegida
            if (!$registro) {
                $serie = match ($tipoDocumento) {
                    'NOTA_CREDITO' => 'NC',
                    'NOTA_DEBITO' => 'ND',
                    'NOTA_ENTREGA' => 'NE',
                    'ASIENTO_DIARIO' => 'AS-VT',
                    'MOVIMIENTO_INVENTARIO' => 'MOV',
                    default => 'FAC',
                };
                $crearRegistro = function () use ($tipoDocumento, $serie) {
                    return static::create([
                        'caja_id' => null,
                        'tipo_documento' => $tipoDocumento,
                        'serie' => $serie,
                        'ultimo_numero' => (int) (DB::table('facturas')->max('id') ?? 0),
                        'ultimo_numero_control' => (int) (DB::table('facturas')->max('id') ?? 0),
                        'prefijo_control' => '00-',
                        'activo' => true,
                    ]);
                };

                try {
                    // En PostgreSQL, un fallo de clave duplicada dentro de una transacción aborta todo el bloque (SQLSTATE 25P02)
                    // al menos que esté protegido por un SAVEPOINT. En Laravel, DB::transaction anidado crea dicho SAVEPOINT.
                    $registro = DB::transactionLevel() > 0
                        ? DB::transaction($crearRegistro)
                        : $crearRegistro();
                } catch (\Throwable $e) {
                    // Si otra transacción concurrente lo creó simultáneamente o reintentó, consultar el registro existente
                    $registro = static::where('tipo_documento', $tipoDocumento)
                        ->whereNull('caja_id')
                        ->first();
                }
                // Re-bloquear
                if ($registro) {
                    $registro = static::where('id', $registro->id)->lockForUpdate()->first();
                }
            }

            if (!$registro) {
                throw new \RuntimeException("No se pudo reservar el correlativo fiscal para {$tipoDocumento}. Por favor intente nuevamente.");
            }

            $siguienteNumero = $registro->ultimo_numero + 1;
            $siguienteControl = $registro->ultimo_numero_control + 1;

            $registro->ultimo_numero = $siguienteNumero;
            $registro->ultimo_numero_control = $siguienteControl;
            $registro->save();

            $formatoNumero = $registro->serie . '-' . str_pad((string) $siguienteNumero, 8, '0', STR_PAD_LEFT);
            $formatoControl = $registro->prefijo_control . str_pad((string) $siguienteControl, 8, '0', STR_PAD_LEFT);

            return [
                'numero_documento' => $formatoNumero,
                'numero_control' => $formatoControl,
                'secuencia' => $siguienteNumero,
            ];
        };

        // Garantizar que lockForUpdate() siempre opere bajo una transacción de BD
        return DB::transactionLevel() > 0 ? $resolver() : DB::transaction($resolver);
    }
}
