<?php

namespace App\Models;

use App\Enums\ModuloAuditoriaEnum;
use App\Enums\ModuloSistemaEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BitacoraAuditoria extends Model
{
    protected $table = 'bitacoras_auditoria';

    protected $fillable = [
        'usuario_id',
        'modulo_id',
        'modulo',
        'accion',
        'tabla',
        'registro_id',
        'datos_anteriores',
        'datos_nuevos',
        'direccion_ip',
        'agente_usuario',
    ];

    protected function casts(): array
    {
        return [
            'modulo_id' => 'integer',
            'datos_anteriores' => 'array',
            'datos_nuevos' => 'array',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Mutador de seguridad: Sanitizar y truncar de forma segura para evitar SQLSTATE[22001]
     */
    public function setAccionAttribute($value): void
    {
        $this->attributes['accion'] = mb_substr(strtoupper(trim((string) $value)), 0, 30);
    }

    public function setModuloAttribute($value): void
    {
        $texto = mb_substr(strtoupper(trim((string) $value)), 0, 50);
        $this->attributes['modulo'] = $texto;
        $this->attributes['modulo_id'] = ModuloAuditoriaEnum::desdeTexto($texto)->value;
    }

    public function getModuloEnumAttribute(): ModuloAuditoriaEnum
    {
        return ModuloAuditoriaEnum::desdeTexto($this->modulo_id ?? $this->attributes['modulo'] ?? 1);
    }

    public function setTablaAttribute($value): void
    {
        $this->attributes['tabla'] = mb_substr(trim((string) $value), 0, 60);
    }

    public function setAgenteUsuarioAttribute($value): void
    {
        $this->attributes['agente_usuario'] = mb_substr(trim((string) $value), 0, 120);
    }

    /**
     * Registrar un evento en la bitácora de auditoría.
     * Aplica optimización extrema de almacenamiento:
     * - Almacena únicamente el diferencial real (array_diff_assoc), excluyendo updated_at y tokens.
     * - Omite el guardado innecesario si no hubo cambios reales en una actualización.
     * - Recorta agente_usuario a un máximo de 120 caracteres.
     */
    public static function registrar(
        string $modulo,
        string $accion,
        string $tabla,
        mixed $registroId = null,
        mixed $descripcion = null,
        ?array $datosAnteriores = null,
        ?array $datosNuevos = null,
        ?int $usuarioId = null
    ): self {
        $regId = null;
        $desc = null;
        $anteriores = $datosAnteriores;
        $nuevos = $datosNuevos ?? [];
        $usrId = $usuarioId;

        // Normalización defensiva de parámetros para compatibilidad total (soporta arrays en argumentos posicionales)
        if (is_array($registroId)) {
            $anteriores = $registroId;
            if (is_array($descripcion)) {
                $nuevos = $descripcion;
            } elseif (is_string($descripcion)) {
                $desc = $descripcion;
            }
            if (is_int($datosAnteriores)) {
                $usrId = $datosAnteriores;
            }
        } else {
            $regId = is_numeric($registroId) ? (int) $registroId : null;

            if (is_array($descripcion)) {
                if (is_array($datosAnteriores)) {
                    // registrar($modulo, $accion, $tabla, $regId, $anteriores, $nuevos, $usrId)
                    $anteriores = $descripcion;
                    $nuevos = $datosAnteriores;
                    if (is_int($datosNuevos)) {
                        $usrId = $datosNuevos;
                    }
                } else {
                    // registrar($modulo, $accion, $tabla, $regId, $nuevos, $usrId)
                    $nuevos = $descripcion;
                    if (is_int($datosAnteriores)) {
                        $usrId = $datosAnteriores;
                    }
                }
            } elseif (is_string($descripcion)) {
                $desc = $descripcion;
            }
        }

        if ($desc !== null) {
            $nuevos['descripcion'] = $desc;
        }

        // Optimización extrema: almacenar únicamente el diferencial real excluyendo ruido
        if (!empty($anteriores) && !empty($nuevos)) {
            $camposExcluidos = ['updated_at', 'remember_token', 'token', '_token'];
            foreach ($camposExcluidos as $campo) {
                unset($anteriores[$campo], $nuevos[$campo]);
            }

            $diffNuevos = array_diff_assoc($nuevos, $anteriores);
            $diffAnteriores = array_intersect_key($anteriores, $diffNuevos);

            $nuevos = !empty($diffNuevos) ? $diffNuevos : null;
            $anteriores = !empty($diffAnteriores) ? $diffAnteriores : null;

            // Si es actualización y no hubo cambios reales, omitir guardado
            $accionUpper = strtoupper(trim($accion));
            if (in_array($accionUpper, ['MODIFICACION', 'ACTUALIZACION', 'UPDATE'], true) && empty($diffNuevos) && empty($desc)) {
                return new static();
            }
        }

        $moduloId = ModuloAuditoriaEnum::desdeTexto($modulo)->value;

        return static::create([
            'usuario_id' => $usrId ?? auth()->id(),
            'modulo_id' => $moduloId,
            'modulo' => $modulo,
            'accion' => $accion,
            'tabla' => $tabla,
            'registro_id' => $regId,
            'datos_anteriores' => $anteriores,
            'datos_nuevos' => $nuevos,
            'direccion_ip' => request()?->ip() ?? '127.0.0.1',
            'agente_usuario' => mb_substr(request()?->userAgent() ?? 'CLI/Sistema', 0, 120),
        ]);
    }
}
