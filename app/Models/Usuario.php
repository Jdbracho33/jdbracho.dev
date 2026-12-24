<?php

namespace App\Models;

use App\Mail\RestablecerContrasenaMail;
use App\Mail\VerificarCorreoMail;
use App\Services\ServicioCorreoPlataforma;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Usuario extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'usuarios';

    protected $fillable = [
        'nombre',
        'email',
        'password',
        'telefono',
        'titulo_profesional',
        'biografia',
        'avatar',
        'activo',
        'email_verificado_en',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected ?array $permisosCache = null;

    protected function casts(): array
    {
        return [
            'email_verificado_en' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'rol_usuario', 'usuario_id', 'rol_id')->withTimestamps();
    }

    public function permisosDirectos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_usuario', 'usuario_id', 'permiso_id')
            ->withPivot('concedido')
            ->withTimestamps();
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(InscripcionCurso::class, 'usuario_id');
    }

    public function certificados(): HasMany
    {
        return $this->hasMany(Certificado::class, 'usuario_id');
    }

    public function tieneRol(string $nombreOClave): bool
    {
        if (! $this->exists) {
            return false;
        }

        if (! $this->relationLoaded('roles')) {
            $this->loadMissing('roles');
        }

        return $this->roles->contains(
            fn (Rol $rol): bool => $rol->nombre === $nombreOClave || $rol->clave === $nombreOClave
        );
    }

    public function esSuperAdmin(): bool
    {
        return $this->tieneRol(Rol::SUPER_ADMIN) || $this->tieneRol(Rol::CLAVE_SUPER_ADMIN);
    }

    public function esSuperAdminActivo(): bool
    {
        return $this->activo && $this->esSuperAdmin();
    }

    public function esEquipoEditorial(): bool
    {
        return $this->esSuperAdmin()
            || $this->tieneRol(Rol::EDITOR_INSTRUCTOR)
            || $this->tieneRol(Rol::CLAVE_EDITOR_INSTRUCTOR);
    }

    public function esEquipoEditorialActivo(): bool
    {
        return $this->activo && $this->esEquipoEditorial();
    }

    public function puedeAccederAdmin(): bool
    {
        if (! $this->activo) {
            return false;
        }

        return $this->esSuperAdmin()
            || $this->esEquipoEditorial()
            || $this->tienePermiso('dashboard.ver');
    }

    public function tienePermiso(string $clavePermiso): bool
    {
        if (! $this->activo) {
            return false;
        }

        if ($this->esSuperAdmin()) {
            return true;
        }

        if ($this->permisosCache === null) {
            $this->cargarCachePermisos();
        }

        if (array_key_exists($clavePermiso, $this->permisosCache['directos'])) {
            return (bool) $this->permisosCache['directos'][$clavePermiso];
        }

        return ! empty($this->permisosCache['roles'][$clavePermiso]);
    }

    public function cargarCachePermisos(): void
    {
        $directos = [];
        if ($this->relationLoaded('permisosDirectos')) {
            foreach ($this->permisosDirectos as $permiso) {
                $directos[$permiso->clave] = (bool) ($permiso->pivot->concedido ?? true);
            }
        } elseif ($this->exists) {
            $directos = DB::table('permiso_usuario')
                ->join('permisos', 'permiso_usuario.permiso_id', '=', 'permisos.id')
                ->where('permiso_usuario.usuario_id', $this->id)
                ->pluck('permiso_usuario.concedido', 'permisos.clave')
                ->map(fn ($valor) => (bool) $valor)
                ->toArray();
        }

        $rolesPermisos = [];
        if ($this->relationLoaded('roles')) {
            $rolesSinPermisosIds = [];
            foreach ($this->roles as $rol) {
                if ($rol->relationLoaded('permisos')) {
                    foreach ($rol->permisos as $permiso) {
                        $rolesPermisos[$permiso->clave] = true;
                    }
                } else {
                    $rolesSinPermisosIds[] = $rol->id;
                }
            }

            if ($rolesSinPermisosIds !== []) {
                $clavesFaltantes = DB::table('permiso_rol')
                    ->join('permisos', 'permiso_rol.permiso_id', '=', 'permisos.id')
                    ->whereIn('permiso_rol.rol_id', $rolesSinPermisosIds)
                    ->pluck('permisos.clave');

                foreach ($clavesFaltantes as $clave) {
                    $rolesPermisos[$clave] = true;
                }
            }
        } elseif ($this->exists) {
            $rolesPermisos = DB::table('rol_usuario')
                ->join('permiso_rol', 'rol_usuario.rol_id', '=', 'permiso_rol.rol_id')
                ->join('permisos', 'permiso_rol.permiso_id', '=', 'permisos.id')
                ->where('rol_usuario.usuario_id', $this->id)
                ->pluck('permisos.clave')
                ->flip()
                ->map(fn () => true)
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

    public function refresh()
    {
        $this->limpiarCachePermisos();

        return parent::refresh();
    }

    public function invalidarSesiones(?string $exceptoSessionId = null): void
    {
        if (! $this->exists || config('session.driver') !== 'database') {
            return;
        }

        $tabla = (string) config('session.table', 'sessions');
        if (! Schema::hasTable($tabla)) {
            return;
        }

        $consulta = DB::table($tabla)->where('user_id', $this->id);
        if ($exceptoSessionId !== null && $exceptoSessionId !== '') {
            $consulta->where('id', '!=', $exceptoSessionId);
        }

        $consulta->delete();
    }

    public function tieneCualquierPermiso(array $permisos): bool
    {
        foreach ($permisos as $permiso) {
            if ($this->tienePermiso($permiso)) {
                return true;
            }
        }

        return false;
    }

    public function tieneTodosLosPermisos(array $permisos): bool
    {
        foreach ($permisos as $permiso) {
            if (! $this->tienePermiso($permiso)) {
                return false;
            }
        }

        return true;
    }

    public function otorgarPermisoDirecto(string|Permiso $permiso): void
    {
        $permisoId = $permiso instanceof Permiso ? $permiso->id : Permiso::where('clave', $permiso)->value('id');
        if ($permisoId) {
            $this->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => true]]);
            $this->unsetRelation('permisosDirectos');
            $this->limpiarCachePermisos();
        }
    }

    public function revocarPermisoDirecto(string|Permiso $permiso): void
    {
        $permisoId = $permiso instanceof Permiso ? $permiso->id : Permiso::where('clave', $permiso)->value('id');
        if ($permisoId) {
            $this->permisosDirectos()->syncWithoutDetaching([$permisoId => ['concedido' => false]]);
            $this->unsetRelation('permisosDirectos');
            $this->limpiarCachePermisos();
        }
    }

    public function iniciales(): string
    {
        $partes = preg_split('/\s+/', trim((string) $this->nombre)) ?: [];
        $iniciales = '';
        foreach (array_slice($partes, 0, 2) as $parte) {
            $iniciales .= mb_strtoupper(mb_substr($parte, 0, 1));
        }

        return $iniciales !== '' ? $iniciales : 'U';
    }

    public function urlAvatar(): ?string
    {
        $ruta = preg_replace('/[\x00-\x1F\x7F]+/', '', trim((string) ($this->avatar ?? ''))) ?? '';
        if ($ruta === '' || str_starts_with($ruta, '//') || str_starts_with($ruta, '/\\')) {
            return null;
        }

        $min = strtolower($ruta);
        if (str_starts_with($min, 'http://') || str_starts_with($min, 'https://') || str_starts_with($ruta, '/')) {
            return $ruta;
        }

        return Storage::disk('public')->url($ruta);
    }

    public function tieneEmailVerificado(): bool
    {
        return $this->email_verificado_en !== null;
    }

    public function marcarEmailVerificado(): bool
    {
        return $this->forceFill([
            'email_verificado_en' => $this->freshTimestamp(),
        ])->save();
    }

    public function enviarCorreoVerificacion(): void
    {
        if (! $this->exists || ! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $url = URL::temporarySignedRoute(
            'verificacion.verificar',
            now()->addHours(24),
            [
                'id' => $this->id,
                'hash' => sha1($this->email),
            ]
        );

        ServicioCorreoPlataforma::despachar($this->email, new VerificarCorreoMail($this, $url));
    }

    public function sendPasswordResetNotification($token): void
    {
        if (! filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        ServicioCorreoPlataforma::despachar($this->email, new RestablecerContrasenaMail($this, (string) $token));
    }
}
