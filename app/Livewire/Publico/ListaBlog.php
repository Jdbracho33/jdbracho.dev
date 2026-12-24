<?php

namespace App\Livewire\Publico;

use App\Enums\EstadoPublicacionEnum;
use App\Models\Articulo;
use App\Models\CategoriaContenido;
use App\Models\Etiqueta;
use App\Models\Usuario;
use App\Services\ServicioVisibilidadContenido;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.publico', ['titulo' => 'Blog Técnico'])]
class ListaBlog extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $busqueda = '';

    #[Url(except: '')]
    public string $categoriaSlug = '';

    #[Url(except: '')]
    public string $etiquetaSlug = '';

    public function updatedBusqueda(): void
    {
        $this->resetPage();
    }

    public function filtrarCategoria(string $slug): void
    {
        $this->categoriaSlug = $this->categoriaSlug === $slug ? '' : $slug;
        $this->resetPage();
    }

    public function filtrarEtiqueta(string $slug): void
    {
        $this->etiquetaSlug = $this->etiquetaSlug === $slug ? '' : $slug;
        $this->resetPage();
    }

    public function render(ServicioVisibilidadContenido $servicioVisibilidad)
    {
        $termino = trim($this->busqueda);
        $terminoSeguro = addcslashes($termino, '%_\\');
        /** @var Usuario|null $usuario */
        $usuario = Auth::user();
        $visibilidades = $servicioVisibilidad->visibilidadesPermitidas($usuario);

        $articulos = Articulo::query()
            ->with(['categoria', 'etiquetas', 'autor'])
            ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
            ->whereIn('visibilidad_id', $visibilidades)
            ->when($termino !== '', fn ($q) => $q->where(fn ($s) => $s->whereLike('titulo', "%{$terminoSeguro}%")->orWhereLike('extracto', "%{$terminoSeguro}%")))
            ->when($this->categoriaSlug !== '', fn ($q) => $q->whereHas('categoria', fn ($c) => $c->where('slug', $this->categoriaSlug)))
            ->when($this->etiquetaSlug !== '', fn ($q) => $q->whereHas('etiquetas', fn ($e) => $e->where('slug', $this->etiquetaSlug)))
            ->orderByDesc('destacado')
            ->latest('publicado_en')
            ->paginate(9);

        $etiquetasVisibles = Etiqueta::query()
            ->whereHas('articulos', fn ($q) => $q
                ->where('estado_id', EstadoPublicacionEnum::PUBLICADO->value)
                ->whereIn('visibilidad_id', $visibilidades))
            ->orderBy('nombre')
            ->limit(20)
            ->get();

        return view('livewire.publico.lista-blog', [
            'articulos' => $articulos,
            'categorias' => CategoriaContenido::query()->where('activa', true)->whereIn('tipo', ['blog', 'general'])->orderBy('nombre')->get(),
            'etiquetas' => $etiquetasVisibles,
        ]);
    }
}
