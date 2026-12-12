<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EstadoEvento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * ANDAMIO TEMPORAL de los moldes L1 y F1: pantallas con datos ficticios en memoria,
 * sin tocar la base, para ver el diseño antes de que exista una entidad real.
 * Existe solo hasta que el módulo 0 tenga el listado y el formulario reales de
 * planes; desde ese momento esas pantallas son la referencia y se borra todo esto:
 * este controlador, routes/moldes.php y el `require` condicional de routes/web.php,
 * el enlace «Catálogo de moldes» y su ícono, resources/views/moldes, CatalogoMoldesTest,
 * MoldesSinJsTest y MarcadoAccesibleTest (antes, portar a la entidad real las
 * pruebas que apliquen), y las dos líneas del README. Las rutas solo se registran
 * en el entorno local.
 */
class MoldesDemoController extends Controller
{
    public function listado(Request $request): View
    {
        $estados = $this->estados();
        $perPage = in_array((int) $request->query('per_page', 15), [10, 15, 25, 50], true) ? (int) $request->query('per_page', 15) : 15;

        $eventos = $this->eventos($estados)
            ->when($request->filled('q'), fn (Collection $c) => $c->filter(
                fn ($e) => str_contains(mb_strtolower($e->nombre_evento), mb_strtolower((string) $request->query('q')))
            ))
            ->when($request->filled('id_estado_evento'), fn (Collection $c) => $c->filter(
                fn ($e) => $e->estado->id_estado_evento === (int) $request->query('id_estado_evento')
            ))
            ->values();

        $pagina = max(1, (int) $request->query('page', 1));
        $paginador = new LengthAwarePaginator(
            $eventos->forPage($pagina, $perPage)->values(),
            $eventos->count(),
            $perPage,
            $pagina,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        if ($request->ajax()) {
            return view('moldes._tabla', ['eventos' => $paginador]);
        }

        return view('moldes.listado', ['eventos' => $paginador, 'estados' => $estados]);
    }

    public function formulario(): View
    {
        return view('moldes.formulario');
    }

    public function guardar(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre_evento' => ['required', 'string', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'cupo' => ['nullable', 'integer', 'min:1'],
            'costo' => ['nullable', 'numeric', 'min:0'],
        ]);

        return redirect()->route('moldes.listado')->with('ok', 'Evento de ejemplo validado (no se guardó nada).');
    }

    /**
     * @return Collection<int, EstadoEvento>
     */
    private function estados(): Collection
    {
        return collect([1 => 'Borrador', 2 => 'Abierto', 3 => 'Cerrado', 4 => 'Finalizado', 5 => 'Cancelado'])
            ->map(fn ($nombre, $id) => (new EstadoEvento)->forceFill(['id_estado_evento' => $id, 'nombre_estado_evento' => $nombre]))
            ->values();
    }

    /**
     * @param  Collection<int, EstadoEvento>  $estados
     * @return Collection<int, object>
     */
    private function eventos(Collection $estados): Collection
    {
        $nombres = ['Taller de Intercesión', 'Retiro de Jóvenes', 'Congreso Anual', 'Campamento de Verano', 'Vigilia de Oración', 'Seminario de Liderazgo'];
        $tipos = ['Taller', 'Retiro', 'Congreso', 'Campamento'];

        return collect(range(1, 42))->map(fn (int $i) => (object) [
            'nombre_evento' => $nombres[$i % 6].' '.(2025 + intdiv($i, 12)).' #'.$i,
            'tipo' => $tipos[$i % 4],
            'sede' => $i % 5 === 0 ? null : 'Sede '.chr(64 + ($i % 6) + 1),
            'fecha_inicio' => sprintf('%02d/%02d/2026', ($i % 27) + 1, ($i % 12) + 1),
            'cupo' => $i % 4 === 0 ? null : 40 + $i,
            'estado' => $estados[$i % 5],
            'recaudado' => $i % 3 === 0 ? 0 : $i * 1250.5,
        ]);
    }
}
