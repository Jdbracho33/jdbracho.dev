<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class ComprobanteRetencion extends Model
{
    use HasFactory;

    protected $table = 'comprobantes_retencion';

    protected $fillable = [
        'numero_comprobante',
        'periodo_fiscal',
        'fecha_emision',
        'proveedor_id',
        'proveedor_rif',
        'proveedor_nombre',
        'proveedor_direccion',
        'proveedor_email',
        'compra_id',
        'numero_factura_afectada',
        'numero_control_afectada',
        'fecha_factura_afectada',
        'monto_total_factura',
        'monto_exento',
        'base_imponible',
        'alicuota_iva',
        'impuesto_iva',
        'porcentaje_retencion',
        'monto_retenido',
        'estado',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'datetime',
            'fecha_factura_afectada' => 'date',
            'monto_total_factura' => 'decimal:2',
            'monto_exento' => 'decimal:2',
            'base_imponible' => 'decimal:2',
            'alicuota_iva' => 'decimal:2',
            'impuesto_iva' => 'decimal:2',
            'porcentaje_retencion' => 'decimal:2',
            'monto_retenido' => 'decimal:2',
        ];
    }

    public function proveedor(): BelongsTo
    {
        return $this->belongsTo(Proveedor::class, 'proveedor_id');
    }

    public function compra(): BelongsTo
    {
        return $this->belongsTo(Compra::class, 'compra_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Generar el siguiente número correlativo reglamentario de 14 caracteres (AAAAMMSSSSSSSS).
     * Ejemplo: Año 2026, Mes 11, Secuencia 00000001 -> '20261100000001'
     */
    public static function generarNumeroComprobante(?string $periodo = null): string
    {
        $periodo = $periodo ?: now()->format('Ym'); // 6 caracteres (ej: 202611)
        
        $ultimo = static::where('numero_comprobante', 'like', $periodo . '%')
            ->orderByDesc('numero_comprobante')
            ->first();

        if ($ultimo) {
            $secuencia = (int) substr($ultimo->numero_comprobante, 6) + 1;
        } else {
            $secuencia = 1;
        }

        return $periodo . str_pad((string) $secuencia, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Asegurar que la tabla exista para evitar errores de ejecución en cualquier entorno
     */
    public static function asegurarTablaExiste(): void
    {
        try {
            if (!Schema::hasTable('comprobantes_retencion')) {
                Schema::create('comprobantes_retencion', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('numero_comprobante', 14)->unique();
                    $table->string('periodo_fiscal', 7);
                    $table->timestamp('fecha_emision');
                    $table->foreignId('proveedor_id')->nullable()->constrained('proveedores')->nullOnDelete();
                    $table->string('proveedor_rif', 30);
                    $table->string('proveedor_nombre', 200);
                    $table->text('proveedor_direccion')->nullable();
                    $table->string('proveedor_email', 150);
                    $table->foreignId('compra_id')->nullable()->constrained('compras')->nullOnDelete();
                    $table->string('numero_factura_afectada', 50);
                    $table->string('numero_control_afectada', 50);
                    $table->date('fecha_factura_afectada');
                    $table->decimal('monto_total_factura', 18, 2)->default(0.00);
                    $table->decimal('monto_exento', 18, 2)->default(0.00);
                    $table->decimal('base_imponible', 18, 2)->default(0.00);
                    $table->decimal('alicuota_iva', 5, 2)->default(16.00);
                    $table->decimal('impuesto_iva', 18, 2)->default(0.00);
                    $table->decimal('porcentaje_retencion', 5, 2)->default(75.00);
                    $table->decimal('monto_retenido', 18, 2)->default(0.00);
                    $table->string('estado', 20)->default('EMITIDO');
                    $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error en asegurarTablaExiste de ComprobanteRetencion: ' . $e->getMessage());
        }
    }
}
