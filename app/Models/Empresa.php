<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Empresa extends Model
{
    use HasFactory;

    protected $table = 'empresa';

    protected $fillable = [
        'nombre_razon_social',
        'nombre_comercial',
        'identificacion_fiscal',
        'condicion_seniat',
        'aplica_igtf_divisas',
        'porcentaje_igtf',
        'numero_providencia_seniat',
        'datos_imprenta_autorizada',
        'rango_control_asignado',
        'propietario_representante',
        'direccion',
        'ciudad',
        'telefono_principal',
        'telefono_secundario',
        'email',
        'slogan',
        'pie_factura',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'aplica_igtf_divisas' => 'boolean',
            'porcentaje_igtf' => 'decimal:2',
        ];
    }

    private static ?self $instanciaCache = null;

    protected static function booted(): void
    {
        static::saved(function () {
            self::limpiarCache();
        });
        static::deleted(function () {
            self::limpiarCache();
        });
    }

    public static function limpiarCache(): void
    {
        self::$instanciaCache = null;
    }

    /**
     * Obtener la instancia única de configuración de la empresa (con memoización en memoria de petición).
     */
    public static function obtenerDatos(): self
    {
        if (self::$instanciaCache !== null) {
            return self::$instanciaCache;
        }

        try {
            return self::$instanciaCache = static::firstOrCreate([], [
                'nombre_razon_social' => 'DISTRIBUIDORA Y COMERCIALIZADORA MULTIMONEDA C.A.',
                'nombre_comercial' => 'MULTIMONEDA STORE',
                'identificacion_fiscal' => 'J-40123456-7',
                'condicion_seniat' => 'Contribuyente Ordinario',
                'aplica_igtf_divisas' => false,
                'porcentaje_igtf' => 3.00,
                'numero_providencia_seniat' => 'SNAT/2011/00071',
                'datos_imprenta_autorizada' => 'Imprenta Autorizada Grafisegur C.A. - RIF J-31234567-8 - Providencia SENIAT/00452',
                'rango_control_asignado' => 'Desde 00-00000001 hasta 00-00100000',
                'propietario_representante' => 'Administrador General',
                'direccion' => 'Av. Principal con Calle Comercio, Edif. Torre Central, Nivel PB, Local 1-A',
                'ciudad' => 'Caracas, Venezuela',
                'telefono_principal' => '(0212) 555-1234',
                'telefono_secundario' => '(0414) 123-4567',
                'email' => 'contacto@multimoneda.com',
                'slogan' => 'Calidad, Variedad y Mejor Precio Garantizado',
                'pie_factura' => 'Documento emitido conforme a las Providencias Administrativas del SENIAT. Conserve esta factura para cualquier reclamo o garantía.',
            ]);
        } catch (\Throwable) {
            return new static([
                'nombre_razon_social' => 'DISTRIBUIDORA Y COMERCIALIZADORA MULTIMONEDA C.A.',
                'nombre_comercial' => 'MULTIMONEDA STORE',
                'identificacion_fiscal' => 'J-40123456-7',
                'condicion_seniat' => 'Contribuyente Ordinario',
                'aplica_igtf_divisas' => false,
                'porcentaje_igtf' => 3.00,
                'direccion' => 'Av. Principal con Calle Comercio',
                'ciudad' => 'Caracas, Venezuela',
            ]);
        }
    }

    /**
     * Alias de compatibilidad para obtener la instancia de configuración de la empresa.
     */
    public static function obtener(): self
    {
        return static::obtenerDatos();
    }

    /**
     * Indica si la empresa opera bajo el régimen de Contribuyente Formal del IVA (Ley del IVA Art. 8)
     */
    public function getEsContribuyenteFormalAttribute(): bool
    {
        return str_contains(strtolower($this->condicion_seniat ?? ''), 'formal');
    }

    /**
     * URL pública del logo de la empresa.
     */
    public function getLogoUrlAttribute(): ?string
    {
        if ($this->logo_path && Storage::disk('public')->exists($this->logo_path)) {
            return asset('storage/' . $this->logo_path);
        }
        return null;
    }
}
