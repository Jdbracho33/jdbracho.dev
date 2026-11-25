<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class BoletoAereo extends Model
{
    use HasFactory;

    protected $table = 'boletos_aereos';

    protected $fillable = [
        'numero_boleto',
        'codigo_operacion',
        'aerolinea_nombre',
        'aerolinea_rif',
        'aerolinea_domicilio',
        'aerolinea_email',
        'fecha_hora_emision',
        'pasajero_nombre',
        'pasajero_documento',
        'pasajero_nacionalidad',
        'pasajero_email',
        'pasajero_telefono',
        'origen',
        'destino',
        'numero_vuelo',
        'fecha_hora_vuelo',
        'clase',
        'tarifa_base',
        'tasas_aeroportuarias',
        'impuesto_iva',
        'total_bolivares',
        'total_divisas',
        'tasa_cambio',
        'estado',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora_emision' => 'datetime',
            'fecha_hora_vuelo' => 'datetime',
            'tarifa_base' => 'decimal:2',
            'tasas_aeroportuarias' => 'decimal:2',
            'impuesto_iva' => 'decimal:2',
            'total_bolivares' => 'decimal:2',
            'total_divisas' => 'decimal:2',
            'tasa_cambio' => 'decimal:4',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Generar número correlativo de 14 caracteres reglamentario para Boletos de Transporte de Pasajeros.
     * Ejemplo: Código IATA/Aerolínea (3 dígitos ej: '044') + Secuencial de 11 dígitos -> Total 14 caracteres.
     */
    public static function generarNumeroBoleto(string $prefijoAerolinea = '044'): string
    {
        $prefijo = str_pad(substr($prefijoAerolinea, 0, 3), 3, '0', STR_PAD_LEFT);
        $secuencia = 1;
        
        try {
            $ultimo = static::where('numero_boleto', 'like', $prefijo . '%')
                ->orderByDesc('numero_boleto')
                ->first();

            if ($ultimo) {
                $secuencia = (int) substr($ultimo->numero_boleto, 3) + 1;
            }
        } catch (\Throwable $e) {
            $secuencia = 1;
        }

        return $prefijo . str_pad((string) $secuencia, 11, '0', STR_PAD_LEFT);
    }

    /**
     * Asegurar que la tabla exista para evitar excepciones 42S02
     */
    public static function asegurarTablaExiste(): void
    {
        try {
            if (!Schema::hasTable('boletos_aereos')) {
                Schema::create('boletos_aereos', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('numero_boleto', 14)->unique();
                    $table->string('codigo_operacion', 30);
                    $table->string('aerolinea_nombre', 150);
                    $table->string('aerolinea_rif', 30);
                    $table->text('aerolinea_domicilio')->nullable();
                    $table->string('aerolinea_email', 150)->nullable();
                    $table->timestamp('fecha_hora_emision');
                    $table->string('pasajero_nombre', 150);
                    $table->string('pasajero_documento', 30);
                    $table->string('pasajero_nacionalidad', 50)->default('Venezolana');
                    $table->string('pasajero_email', 150);
                    $table->string('pasajero_telefono', 50)->nullable();
                    $table->string('origen', 100);
                    $table->string('destino', 100);
                    $table->string('numero_vuelo', 30);
                    $table->dateTime('fecha_hora_vuelo');
                    $table->string('clase', 30)->default('Económica');
                    $table->decimal('tarifa_base', 18, 2)->default(0.00);
                    $table->decimal('tasas_aeroportuarias', 18, 2)->default(0.00);
                    $table->decimal('impuesto_iva', 18, 2)->default(0.00);
                    $table->decimal('total_bolivares', 18, 2)->default(0.00);
                    $table->decimal('total_divisas', 18, 2)->default(0.00);
                    $table->decimal('tasa_cambio', 18, 4)->default(1.0000);
                    $table->string('estado', 20)->default('EMITIDO');
                    $table->foreignId('usuario_id')->nullable()->constrained('usuarios')->nullOnDelete();
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error en asegurarTablaExiste de BoletoAereo: ' . $e->getMessage());
        }
    }
}
