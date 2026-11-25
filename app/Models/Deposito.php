<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Deposito extends Model
{
    use HasFactory;

    protected $table = 'depositos';

    protected $fillable = [
        'codigo',
        'nombre',
        'ubicacion',
        'telefono',
        'direccion',
        'ciudad',
        'es_principal',
        'es_sucursal',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'es_principal' => 'boolean',
            'es_sucursal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function existencias(): HasMany
    {
        return $this->hasMany(InventarioDeposito::class, 'deposito_id');
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class, 'deposito_id');
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'deposito_id');
    }

    /**
     * Asegurar que las columnas de sucursal existan en la base de datos de forma defensiva
     */
    public static function asegurarColumnasSucursal(): void
    {
        try {
            if (Schema::hasTable('depositos')) {
                Schema::table('depositos', function (\Illuminate\Database\Schema\Blueprint $table) {
                    if (!Schema::hasColumn('depositos', 'telefono')) {
                        $table->string('telefono', 50)->nullable()->after('ubicacion');
                    }
                    if (!Schema::hasColumn('depositos', 'direccion')) {
                        $table->text('direccion')->nullable()->after('telefono');
                    }
                    if (!Schema::hasColumn('depositos', 'ciudad')) {
                        $table->string('ciudad', 100)->nullable()->after('direccion');
                    }
                    if (!Schema::hasColumn('depositos', 'es_sucursal')) {
                        $table->boolean('es_sucursal')->default(true)->after('es_principal');
                    }
                });
            }
        } catch (\Throwable $e) {
            // Tolerante
        }
    }

    /**
     * Scope para ordenar las sucursales colocando en PRIMER LUGAR la sucursal activa del usuario.
     */
    public function scopeOrdenadasParaUsuario(Builder $query, int $sucursalUsuarioId): Builder
    {
        return $query->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$sucursalUsuarioId])
            ->orderBy('es_principal', 'desc')
            ->orderBy('nombre', 'asc');
    }

    /**
     * Scope para sucursales / depósitos activos
     */
    public function scopeActivo(Builder $query): void
    {
        $query->where('activo', true);
    }

    private static ?Collection $sucursalesActivasCache = null;

    protected static function booted(): void
    {
        static::saved(function () {
            self::limpiarCacheSucursales();
        });
        static::deleted(function () {
            self::limpiarCacheSucursales();
        });
    }

    public static function limpiarCacheSucursales(): void
    {
        self::$sucursalesActivasCache = null;
    }

    /**
     * Obtener todas las sucursales y tiendas activas (con memoización en memoria de petición)
     */
    public static function sucursalesActivas(): Collection
    {
        return self::$sucursalesActivasCache ??= static::where('activo', true)
            ->orderBy('es_principal', 'desc')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Obtener todas las sucursales externas (excluyendo la tienda local actual)
     */
    public static function sucursalesExternas(int $depositoActualId): Collection
    {
        return static::where('activo', true)
            ->where('id', '!=', $depositoActualId)
            ->orderBy('es_principal', 'desc')
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Obtener el stock disponible de un producto en este depósito
     */
    public function stockDeProducto(int $productoId): float
    {
        $inv = $this->existencias()->where('producto_id', $productoId)->first();
        return (float) ($inv?->cantidad_disponible ?? 0.0);
    }

    /**
     * Nombre descriptivo completo
     */
    public function getNombreCompletoAttribute(): string
    {
        $tipo = $this->es_principal ? 'Tienda Principal' : 'Sucursal Externa';
        return "{$this->codigo} - {$this->nombre} ({$tipo})";
    }

    /**
     * Dirección y ubicación física formateada
     */
    public function getDireccionFormateadaAttribute(): string
    {
        $partes = array_filter([$this->direccion, $this->ubicacion, $this->ciudad]);
        return !empty($partes) ? implode(', ', $partes) : 'Ubicación local';
    }
}
