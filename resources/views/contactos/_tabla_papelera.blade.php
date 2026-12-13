@if ($contactos->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'desde', 'hasta']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('participantes.contactos.papelera', $participante) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Los contactos que elimines aparecen acá y podés restaurarlos.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Contactos en la papelera</caption>
            <thead>
                <tr>
                    <th scope="col">Nombre</th>
                    <th scope="col" class="hidden md:table-cell">Eliminado</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($contactos as $contacto)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $contacto->nombre_contacto }}</div>
                            <div class="text-meta text-ink-muted">{{ $contacto->telefono }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $contacto->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            <form method="POST" action="{{ route('participantes.contactos.restaurar', [$participante, $contacto]) }}" class="inline">
                                @csrf
                                <button type="submit" class="btn-link">Restaurar</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $contactos->firstItem() }}–{{ $contactos->lastItem() }} de {{ $contactos->total() }}
        </p>
        {{ $contactos->withQueryString()->links() }}
    </div>
@endif
