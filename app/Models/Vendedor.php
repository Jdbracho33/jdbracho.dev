<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Vendedor extends Model
{
    use HasFactory;

    protected $table = 'vendedores';

    protected $fillable = [
        'codigo',
        'nombre',
        'cedula',
        'telefono',
        'email',
        'comision_porcentaje',
        'activo',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'comision_porcentaje' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'vendedor_id');
    }

    public function clientesAtendidos(): HasMany
    {
        return $this->hasMany(Cliente::class, 'ultimo_vendedor_id');
    }

    /**
     * Garantizar que la tabla 'vendedores' y sus columnas asociadas existan sin arrojar error 42S02
     */
    public static function asegurarTablaExiste(): void
    {
        try {
            if (!Schema::hasTable('vendedores')) {
                Schema::create('vendedores', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->id();
                    $table->string('codigo', 30)->unique();
                    $table->string('nombre', 120);
                    $table->string('cedula', 40)->nullable()->index();
                    $table->string('telefono', 50)->nullable();
                    $table->string('email', 150)->nullable();
                    $table->decimal('comision_porcentaje', 5, 2)->default(0.00);
                    $table->boolean('activo')->default(true);
                    $table->unsignedBigInteger('usuario_id')->nullable();
                    $table->timestamps();
                });
            }

            if (Schema::hasTable('facturas')) {
                if (!Schema::hasColumn('facturas', 'vendedor_id')) {
                    Schema::table('facturas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('vendedor_id')->nullable()->after('cliente_id');
                    });
                }
                if (!Schema::hasColumn('facturas', 'vendedor_nombre')) {
                    Schema::table('facturas', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->string('vendedor_nombre', 120)->nullable()->after('vendedor_id');
                    });
                }
            }

            if (Schema::hasTable('clientes')) {
                if (!Schema::hasColumn('clientes', 'ultimo_vendedor_id')) {
                    Schema::table('clientes', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->unsignedBigInteger('ultimo_vendedor_id')->nullable();
                    });
                }
                if (!Schema::hasColumn('clientes', 'ultima_atencion_en')) {
                    Schema::table('clientes', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->timestamp('ultima_atencion_en')->nullable();
                    });
                }
            }
        } catch (\Throwable $e) {
            // Tolerante si ya se estaba creando en concurrencia
        }
    }

    /**
     * Obtener o crear un vendedor por defecto para operaciones de mostrador
     */
    public static function obtenerVendedorPorDefecto(): ?self
    {
        try {
            self::asegurarTablaExiste();

            if (!Schema::hasTable('vendedores')) {
                return null;
            }

            return self::firstOrCreate(
                ['codigo' => 'VEN-001'],
                [
                    'nombre' => 'Vendedor 01 - Mostrador General',
                    'cedula' => 'V-00000001',
                    'telefono' => null,
                    'email' => null,
                    'comision_porcentaje' => 0.00,
                    'activo' => true,
                    'usuario_id' => auth()->id() ?? Usuario::first()?->id,
                ]
            );
        } catch (\Throwable $e) {
            return null;
        }
    }
}
