<?php

namespace App\Livewire\Publico;

use App\Enums\EstadoPublicacionEnum;
use App\Enums\TipoPublicacionCanalEnum;
use App\Models\ConfiguracionSitio;
use App\Models\PublicacionCanal;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.publico', ['titulo' => 'Canal y Comunidad'])]
class GaleriaCanal extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $tipoFiltro = '';

    public ?int $videoReproduciendoId = null;

    public function filtrarTipo(string $tipo): void
    {
        if ($tipo !== '' && TipoPublicacionCanalEnum::tryFrom((int) $tipo) === null) {
            return;
        }

        $this->tipoFiltro = $this->tipoFiltro === $tipo ? '' : $tipo;
        $this->videoReproduciendoId = null;
        $this->resetPage();
    }

    public function reproducir(int $id): void
    {
        $this->videoReproduciendoId = $id;
    }

    public function render()
    {
        $tipoEnum = $this->tipoFiltro !== '' && ctype_digit($this->tipoFiltro)
            ? TipoPublicacionCanalEnum::tryFrom((int) $this->tipoFiltro)
            : null;
        if ($this->tipoFiltro !== '' && $tipoEnum === null) {
            $this->tipoFiltro = '';
        }

        $publicaciones = PublicacionCanal::query()
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->when($tipoEnum !== null, fn ($q) => $q->where('tipo_publicacion_id', $tipoEnum->value))
            ->orderByDesc('destacada')
            ->latest('publicado_en')
            ->paginate(12);

        $coleccion = $publicaciones->getCollection();
        $esReproducible = static fn (PublicacionCanal $p): bool => $p->urlVideoEmbed() !== null || $p->urlVideoDirecto() !== null;

        $videoActivo = $this->videoReproduciendoId
            ? $coleccion->first(fn (PublicacionCanal $p) => $p->id === $this->videoReproduciendoId && $esReproducible($p))
            : null;

        if ($videoActivo === null) {
            $videoActivo = $coleccion->first($esReproducible);
        }

        return view('livewire.publico.galeria-canal', [
            'publicaciones' => $publicaciones,
            'videoActivo' => $videoActivo,
            'tipos' => TipoPublicacionCanalEnum::opciones(),
            'config' => ConfiguracionSitio::obtener(),
        ]);
    }
}
