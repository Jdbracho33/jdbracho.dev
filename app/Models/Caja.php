<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Caja extends Model
{
    use HasFactory, Auditable;

    protected $table = 'cajas';

    protected $fillable = [
        'codigo',
        'nombre',
        'descripcion',
        'activa',
        'deposito_id',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    public function deposito(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'caja_id');
    }

    /**
     * Garantizar que la tabla 'cajas' y sus columnas asociadas existan sin arrojar error 42S02
     */
    public static function asegurarTablaExiste(): void
    {
        try {
            if (!Schema::hasTable('cajas')) {
                Schema::create('cajas', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('codigo', 30)->unique();
                    $table->string('nombre', 100);
                    $table->string('descripcion', 255)->nullable();
                    $table->boolean('activa')->default(true);
                    $table->unsignedBigInteger('deposito_id')->nullable();
                    $table->unsignedBigInteger('usuario_id')->nullable();
                    $table->timestamps();
                });
            } else {
                if (!Schema::hasColumn('cajas', 'usuario_id')) {
                    Schema::table('cajas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('usuario_id')->nullable()->after('deposito_id');
                    });
                }
            }

            if (Schema::hasTable('facturas')) {
                if (!Schema::hasColumn('facturas', 'caja_id')) {
                    Schema::table('facturas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('caja_id')->nullable()->after('deposito_id');
                    });
                }
                if (!Schema::hasColumn('facturas', 'caja_nombre')) {
                    Schema::table('facturas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->string('caja_nombre', 100)->nullable()->after('caja_id');
                    });
                }
            }

            if (Schema::hasTable('clientes')) {
                if (!Schema::hasColumn('clientes', 'ultima_caja_id')) {
                    Schema::table('clientes', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('ultima_caja_id')->nullable();
                    });
                }
            }
        } catch (\Throwable $e) {
            // Tolerante si ya se estaba creando en concurrencia
        }
    }

    /**
     * Obtener o crear una caja por defecto para garantizar fluidez en ventas
     */
    public static function obtenerCajaPorDefecto(): ?self
    {
        try {
            if (!Schema::hasTable('cajas')) {
                return null;
            }

            return self::firstOrCreate(
                ['codigo' => 'CAJA-01'],
                [
                    'nombre' => 'Caja 01 - Principal',
                    'descripcion' => 'Terminal de cobro principal en mostrador',
                    'activa' => true,
                    'deposito_id' => Deposito::where('es_principal', true)->value('id') ?? Deposito::first()?->id,
                ]
            );
        } catch (\Throwable $e) {
            return null;
        }
    }
}
