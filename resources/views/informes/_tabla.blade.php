@if ($registros === null)
    <p class="card-body cell-empty">Elegí un evento para ver el informe.</p>
@else
    {{-- Las descargas van dentro de la región: así llevan los filtros que están puestos (RF-M8-08). --}}
    <p class="card-body flex flex-wrap gap-3">
        <a href="{{ route('informes.'.$clave, request()->except('page', 'per_page') + ['formato' => 'pdf']) }}" class="btn btn-secondary">Descargar PDF</a>
        <a href="{{ route('informes.'.$clave, request()->except('page', 'per_page') + ['formato' => 'xlsx']) }}" class="btn btn-secondary">Descargar Excel</a>
    </p>
    @if ($registros->isEmpty())
        <p class="card-body cell-empty">No hay resultados con esos filtros.</p>
    @else
        <div class="table-wrap">
            <table class="table table-apilada">
                <caption class="sr-only">{{ $informe->titulo() }}</caption>
                <thead>
                    <tr>
                        @foreach ($informe->columnas() as $columna)
                            <th scope="col">{{ $columna }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($registros as $registro)
                        <tr>
                            @foreach (array_values($informe->fila($registro)) as $valor)
                                <td data-label="{{ $informe->columnas()[$loop->index] }}">{{ is_float($valor) ? number_format($valor, 2) : ($valor === '' ? '—' : $valor) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($totales !== [])
            <dl class="card-body flex flex-wrap gap-6">
                @foreach ($totales as $etiqueta => $valor)
                    <div><dt class="label">{{ $etiqueta }}</dt><dd class="font-semibold">L {{ number_format($valor, 2) }}</dd></div>
                @endforeach
            </dl>
        @endif
        <div class="list-footer">
            <p class="text-meta text-ink-muted">Mostrando {{ $registros->firstItem() }}–{{ $registros->lastItem() }} de {{ $registros->total() }}</p>
            {{ $registros->links() }}
        </div>
    @endif
@endif
