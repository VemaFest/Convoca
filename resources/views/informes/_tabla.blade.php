@if ($registros === null)
    <p class="card-body cell-empty">Elegí un evento para ver el informe.</p>
@else
    {{-- Las descargas van dentro de la región: así llevan los filtros que están puestos (RF-M8-08). --}}
    <div class="informe-barra">
        <p><span class="cifra">{{ $registros->total() }}</span> <span class="text-ink-muted">{{ $registros->total() === 1 ? 'resultado' : 'resultados' }}</span></p>
        @foreach ($totales as $etiqueta => $valor)
            <p class="informe-total"><span class="text-ink-muted">{{ $etiqueta }}</span> <span class="cifra">L {{ number_format($valor, 2) }}</span></p>
        @endforeach
        <p class="flex flex-wrap gap-3 sm:ml-auto">
            <a href="{{ route('informes.'.$clave, request()->except('page', 'per_page') + ['formato' => 'pdf']) }}" class="btn btn-primary">Descargar PDF</a>
            <a href="{{ route('informes.'.$clave, request()->except('page', 'per_page') + ['formato' => 'xlsx']) }}" class="btn btn-secondary">Descargar Excel</a>
        </p>
    </div>
    @if ($registros->isEmpty())
        <p class="card-body cell-empty">No hay resultados con esos filtros.</p>
    @else
        <div class="table-wrap">
            <table class="table table-apilada">
                <caption class="sr-only">{{ $informe->titulo() }}</caption>
                <thead>
                    <tr>
                        @foreach ($informe->columnas() as $columna)
                            <th scope="col" @class(['num' => is_float(array_values($informe->fila($registros->first()))[$loop->index])])>{{ $columna }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        <tr>
                            @foreach (array_values($informe->fila($registro)) as $valor)
                                <td data-label="{{ $informe->columnas()[$loop->index] }}" @class(['num' => is_float($valor)])>{{ is_float($valor) ? number_format($valor, 2) : ($valor === '' ? '—' : $valor) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="list-footer">
            <p class="text-meta text-ink-muted">Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }}</p>
            {{ $registros->links() }}
        </div>
    @endif
@endif
