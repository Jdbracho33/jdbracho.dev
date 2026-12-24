<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    use HasFactory;

    public const SUPER_ADMIN = 'Super Administrador';

    public const EDITOR_INSTRUCTOR = 'Editor / Instructor';

    public const CLIENTE_ESTUDIANTE = 'Cliente / Estudiante';

    public const CLAVE_SUPER_ADMIN = 'super_administrador';

    public const CLAVE_EDITOR_INSTRUCTOR = 'editor_instructor';

    public const CLAVE_CLIENTE_ESTUDIANTE = 'cliente_estudiante';

    protected $table = 'roles';

    protected $fillable = [
        'nombre',
        'clave',
        'descripcion',
        'es_sistema',
    ];

    protected function casts(): array
    {
        return [
            'es_sistema' => 'boolean',
        ];
    }

    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'rol_usuario', 'rol_id', 'usuario_id')->withTimestamps();
    }

    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'permiso_rol', 'rol_id', 'permiso_id')->withTimestamps();
    }
}
