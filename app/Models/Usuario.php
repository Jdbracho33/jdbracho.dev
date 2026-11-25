<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable, Auditable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'cedula',
        'email',
        'telefono',
        'direccion',
        'password',
        'pin_autorizacion',
        'activo',
        'desactivado_en',
        'deposito_id',
        'email_verificado_en',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pin_autorizacion',
    ];

    protected ?array $permisosCache = null;

    protected function casts(): array
    {
        return [
            'email_verificado_en' => 'datetime',
            'desactivado_en' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'deposito_id' => 'integer',
        ];
    }

    public const DIAS_ENFRIAMIENTO_DESACTIVACION = 10;

    /**
     * Asegura de manera defensiva que la columna deposito_id exista en la tabla usuarios.
     */
    public static function asegurarColumnaDepositoId(): void
    {
        try {
            if (Schema::hasTable('usuarios') && !Schema::hasColumn('usuarios', 'deposito_id')) {
                Schema::table('usuarios', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->foreignId('deposito_id')
                        ->nullable()
                        ->after('activo')
                        ->constrained('depositos')
                        ->nullOnDelete();
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Usuario: Error asegurando columna deposito_id: ' . $e->getMessage());
        }
    }

    /**
     * Asegura de manera defensiva que la columna desactivado_en exista en la tabla usuarios.
     */
    public static function asegurarColumnaDesactivadoEn(): void
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('usuarios') && !\Illuminate\Support\Facades\Schema::hasColumn('usuarios', 'desactivado_en')) {
                \Illuminate\Support\Facades\Schema::table('usuarios', function (\Illuminate\Database\Schema\Blueprint $table) {
                    $table->timestamp('desactivado_en')->nullable()->after('activo');
                });
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Usuario: Error asegurando columna desactivado_en: ' . $e->getMessage());
        }
    }

    /**
     * Determina si el usuario está en el período de congelamiento de 10 días tras ser desactivado.
     * Regla de negocio: Una vez desactivado, no puede reactivarse antes de 10 días para evitar burlar la licencia.
     */
    public function estaEnPeriodoDeEnfriamiento(): bool
    {
        if ($this->activo || empty($this->desactivado_en)) {
            return false;
        }

        $fechaDesactivacion = $this->desactivado_en instanceof \Carbon\Carbon
            ? $this->desactivado_en
            : \Carbon\Carbon::parse($this->desactivado_en);

        return now()->lt($fechaDesactivacion->copy()->addDays(self::DIAS_ENFRIAMIENTO_DESACTIVACION));
    }

    /**
     * Días enteros restantes antes de que se autorice la reactivación del usuario.
     */
    public function diasRestantesParaReactivar(): int
    {
        if (!$this->estaEnPeriodoDeEnfriamiento()) {
            return 0;
        }

        $fechaDesactivacion = $this->desactivado_en instanceof \Carbon\Carbon
            ? $this->desactivado_en
            : \Carbon\Carbon::parse($this->desactivado_en);

        $fechaLiberacion = $fechaDesactivacion->copy()->addDays(self::DIAS_ENFRIAMIENTO_DESACTIVACION);
        return max(1, (int) ceil(now()->diffInSeconds($fechaLiberacion, false) / 86400));
    }

    /**
     * Fecha y hora exacta a partir de la cual se desbloquea la reactivación.
     */
    public function fechaDisponibleReactivacion(): ?\Carbon\Carbon
    {
        if (empty($this->desactivado_en)) {
            return null;
        }

        $fechaDesactivacion = $this->desactivado_en instanceof \Carbon\Carbon
            ? $this->desactivado_en
            : \Carbon\Carbon::parse($this->desactivado_en);

        return $fechaDesactivacion->copy()->addDays(self::DIAS_ENFRIAMIENTO_DESACTIVACION);
    }

    /**
     * Indica si el usuario puede ser activado legalmente bajo la regla de 10 días.
     */
    public function puedeSerReactivado(): bool
    {
        return !$this->estaEnPeriodoDeEnfriamiento();
    }

    /**
     * Relación Muchos a Muchos: Roles del Usuario
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_usuario', 'usuario_id', 'rol_id')->withTimestamps();
    }

    /**
     * Verificar si el usuario tiene un rol específico
     */
    public function tieneRol(string $nombreRol): bool
    {
        return $this->roles->contains('nombre', $nombreRol);
    }

    /**
     * Verificar si el usuario es el Super Administrador Supremo (Usuario0)
     */
    public function esSuperAdmin(): bool
    {
        return $this->tieneRol('Super Administrador') || strtolower($this->email) === 'usuario0@usuario0.com';
    }

    /**
     * Relación Muchos a Muchos: Excepciones Individuales de Permisos
     */
    public function permisosDirectos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_usuario', 'usuario_id', 'permiso_id')
                    ->withPivot('concedido')
                    ->withTimestamps();
    }

    /**
     * Verificar si el usuario posee un permiso particular bajo arquitectura RBAC granular.
     * 1. Super Administrador siempre tiene acceso total.
     * 2. Excepciones individuales por operador en `permiso_usuario` (concedido = true/false).
     * 3. Roles asignados en `permiso_rol`.
     * 4. Bloqueo estricto para no-SuperAdmin sobre reapertura de períodos fiscales o infraestructura.
     */
    public function tienePermiso(string $clavePermiso): bool
    {
        // 1. Acceso Supremo Total para Super Administrador
        if ($this->esSuperAdmin()) {
            return true;
        }

        // Permisos reservados exclusivamente para Super Administrador
        $permisosExclusivosSuperAdmin = [
            'periodos.reabrir',
            'sistema.arquitectura',
            'sistema.respaldos_tecnicos',
            'auditoria.purgar',
        ];

        if (in_array($clavePermiso, $permisosExclusivosSuperAdmin, true)) {
            return false;
        }

        // 2. Caché por instancia de usuario / petición
        if ($this->permisosCache === null) {
            $this->cargarCachePermisos();
        }

        // 3. Revisar excepciones directas en permiso_usuario
        if (array_key_exists($clavePermiso, $this->permisosCache['directos'])) {
            return (bool) $this->permisosCache['directos'][$clavePermiso];
        }

        // 4. Si tiene rol Administrador, posee acceso a gestión operativa comercial por defecto
        if ($this->tieneRol('Administrador')) {
            if (!empty($this->permisosCache['roles'])) {
                if (isset($this->permisosCache['roles'][$clavePermiso])) {
                    return true;
                }
            } else {
                return true;
            }
        }

        // 5. Verificar a través de roles asignados
        return !empty($this->permisosCache['roles'][$clavePermiso]);
    }

    public function cargarCachePermisos(): void
    {
        $directos = [];
        if ($this->relationLoaded('permisosDirectos')) {
            foreach ($this->permisosDirectos as $p) {
                $directos[$p->clave] = (bool) ($p->pivot->concedido ?? true);
            }
        } elseif ($this->exists && Schema::hasTable('permiso_usuario')) {
            $directos = \Illuminate\Support\Facades\DB::table('permiso_usuario')
                ->join('permisos', 'permiso_usuario.permiso_id', '=', 'permisos.id')
                ->where('permiso_usuario.usuario_id', $this->id)
                ->pluck('permiso_usuario.concedido', 'permisos.clave')
                ->map(fn($val) => (bool) $val)
                ->toArray();
        }

        $rolesPermisos = [];
        if ($this->relationLoaded('roles')) {
            foreach ($this->roles as $rol) {
                if ($rol->relationLoaded('permisos')) {
                    foreach ($rol->permisos as $p) {
                        $rolesPermisos[$p->clave] = true;
                    }
                } else {
                    foreach ($rol->permisos()->pluck('clave') as $c) {
                        $rolesPermisos[$c] = true;
                    }
                }
            }
        } elseif ($this->exists && Schema::hasTable('permiso_rol')) {
            $rolesPermisos = \Illuminate\Support\Facades\DB::table('rol_usuario')
                ->join('permiso_rol', 'rol_usuario.rol_id', '=', 'permiso_rol.rol_id')
                ->join('permisos', 'permiso_rol.permiso_id', '=', 'permisos.id')
                ->where('rol_usuario.usuario_id', $this->id)
                ->pluck('permisos.clave')
                ->flip()
                ->map(fn() => true)
                ->toArray();
        }

        $this->permisosCache = [
            'directos' => $directos,
            'roles' => $rolesPermisos,
        ];
    }

    public function limpiarCachePermisos(): void
    {
        $this->permisosCache = null;
    }

    public function tieneCualquierPermiso(array $permisos): bool
    {
        foreach ($permisos as $p) {
            if ($this->tienePermiso($p)) {
                return true;
            }
        }
        return false;
    }

    public function tieneTodosLosPermisos(array $permisos): bool
    {
        foreach ($permisos as $p) {
            if (!$this->tienePermiso($p)) {
                return false;
            }
        }
        return true;
    }

    public function asignarPinAutorizacion(string $pin): void
    {
        $this->pin_autorizacion = Hash::make($pin);
        if ($this->exists) {
            $this->save();
        }
    }

    public function verificarPinAutorizacion(string $pin): bool
    {
        if (empty($this->pin_autorizacion)) {
            return false;
        }

        return Hash::check($pin, $this->pin_autorizacion);
    }

    public function otorgarPermisoDirecto(string|Permiso $permiso): void
    {
        $permisoId = $permiso instanceof Permiso ? $permiso->id : Permiso::where('clave', $permiso)->value('id');
        if ($permisoId) {
            $this->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => true]]);
            $this->limpiarCachePermisos();
        }
    }

    public function revocarPermisoDirecto(string|Permiso $permiso): void
    {
        $permisoId = $permiso instanceof Permiso ? $permiso->id : Permiso::where('clave', $permiso)->value('id');
        if ($permisoId) {
            $this->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => false]]);
            $this->limpiarCachePermisos();
        }
    }

    public function facturas(): HasMany
    {
        return $this->hasMany(Factura::class, 'usuario_id');
    }

    public function bitacoras(): HasMany
    {
        return $this->hasMany(BitacoraAuditoria::class, 'usuario_id');
    }

    public function vendedor(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Vendedor::class, 'usuario_id');
    }

    public function caja(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Caja::class, 'usuario_id');
    }

    public function cajas(): HasMany
    {
        return $this->hasMany(Caja::class, 'usuario_id');
    }

    /**
     * Sucursal o Tienda asignada al usuario.
     */
    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Deposito::class, 'deposito_id');
    }

    /**
     * Obtiene el ID de la sucursal activa en la cual opera actualmente el usuario.
     * Prioridad:
     * 1. Sesión activa de navegación (session('sucursal_activa_id'))
     * 2. Sucursal asignada directamente al usuario ($this->deposito_id)
     * 3. Sucursal de la caja asociada al usuario ($this->caja?->deposito_id)
     * 4. Sucursal o tienda principal de la empresa (o el primer depósito activo)
     */
    public function obtenerSucursalActualId(): int
    {
        // 1. Revisar si hay una sucursal conmutada expresamente en la sesión
        try {
            if (session()->has('sucursal_activa_id')) {
                $sesionId = (int) session('sucursal_activa_id');
                if ($sesionId > 0 && Deposito::where('id', $sesionId)->where('activo', true)->exists()) {
                    return $sesionId;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al obtener sucursal de sesion: ' . $e->getMessage());
        }

        // 2. Revisar si el usuario tiene una sucursal guardada en su perfil
        if (!empty($this->deposito_id)) {
            try {
                if (Deposito::where('id', $this->deposito_id)->where('activo', true)->exists()) {
                    return (int) $this->deposito_id;
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::debug('Error al verificar sucursal de perfil: ' . $e->getMessage());
            }
        }

        // 3. Revisar sucursal asignada a su caja de trabajo
        try {
            if ($this->relationLoaded('caja') && $this->caja && !empty($this->caja->deposito_id)) {
                if (Deposito::where('id', $this->caja->deposito_id)->where('activo', true)->exists()) {
                    return (int) $this->caja->deposito_id;
                }
            } elseif ($this->caja()->exists()) {
                $cajaDepositoId = $this->caja()->value('deposito_id');
                if ($cajaDepositoId && Deposito::where('id', $cajaDepositoId)->where('activo', true)->exists()) {
                    return (int) $cajaDepositoId;
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al verificar sucursal de caja: ' . $e->getMessage());
        }

        // 4. Fallback a la sucursal principal o primer depósito activo
        try {
            $principalId = Deposito::where('es_principal', true)->where('activo', true)->value('id');
            if ($principalId) {
                return (int) $principalId;
            }
            $primerId = Deposito::where('activo', true)->value('id');
            if ($primerId) {
                return (int) $primerId;
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al resolver deposito principal fallback: ' . $e->getMessage());
        }

        return 1;
    }

    /**
     * Establece la sucursal activa para el usuario tanto en su modelo persistido como en la sesión.
     */
    public function establecerSucursalActiva(int $depositoId): void
    {
        try {
            if (session()) {
                session(['sucursal_activa_id' => $depositoId]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al guardar sucursal_activa_id en sesion: ' . $e->getMessage());
        }

        try {
            $this->deposito_id = $depositoId;
            $this->save();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::debug('Error al persistir deposito_id en usuario: ' . $e->getMessage());
        }
    }
}
