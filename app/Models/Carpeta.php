<?php

namespace App\Models;

use App\Enums\VisibilidadContenidoEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Carpeta extends Model
{
    use HasFactory;

    protected $table = 'carpetas';

    protected $fillable = [
        'carpeta_padre_id',
        'nombre',
        'slug',
        'ruta_completa',
        'descripcion',
        'icono',
        'color',
        'orden',
        'visibilidad_id',
        'mostrar_en_menu',
        'mostrar_en_portada',
        'activa',
        'usuario_id',
    ];

    protected function casts(): array
    {
        return [
            'carpeta_padre_id' => 'integer',
            'orden' => 'integer',
            'visibilidad_id' => VisibilidadContenidoEnum::class,
            'mostrar_en_menu' => 'boolean',
            'mostrar_en_portada' => 'boolean',
            'activa' => 'boolean',
            'usuario_id' => 'integer',
        ];
    }

    public function padre(): BelongsTo
    {
        return $this->belongsTo(self::class, 'carpeta_padre_id');
    }

    public function subcarpetas(): HasMany
    {
        return $this->hasMany(self::class, 'carpeta_padre_id')->orderBy('orden')->orderBy('nombre');
    }

    public function paginas(): HasMany
    {
        return $this->hasMany(Pagina::class, 'carpeta_id')->orderBy('orden')->orderBy('titulo');
    }

    public function archivosMedia(): HasMany
    {
        return $this->hasMany(ArchivoMedia::class, 'carpeta_id')->latest('id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Devuelve la cadena ordenada de ancestros desde la raíz hasta la carpeta actual.
     *
     * @return Collection<int, self>
     */
    public function migasDePan(): Collection
    {
        if ($this->carpeta_padre_id === null) {
            return collect([$this]);
        }

        $todas = self::query()
            ->select(['id', 'carpeta_padre_id', 'nombre', 'slug', 'ruta_completa', 'visibilidad_id', 'activa'])
            ->get()
            ->keyBy('id');

        $cadena = collect();
        $actual = $todas->get($this->id) ?? $this;
        $visitados = [];

        while ($actual !== null && ! in_array($actual->id, $visitados, true)) {
            $visitados[] = $actual->id;
            $cadena->prepend($actual);
            $actual = $actual->carpeta_padre_id ? $todas->get($actual->carpeta_padre_id) : null;
        }

        return $cadena;
    }
}
