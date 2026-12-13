@if ($miembros->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'rol']))
            <p class="text-base font-semibold">Nada de la papelera coincide con la búsqueda</p>
            <a href="{{ route('comites.miembros.papelera', $comite) }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">La papelera está vacía</p>
            <p class="mt-1 text-ink-muted">Las personas que quites del comité aparecen acá.</p>
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="sr-only">Personas quitadas del comité</caption>
            <thead>
                <tr>
                    <th scope="col">Persona</th>
                    <th scope="col" class="hidden md:table-cell">Quitada</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($miembros as $miembro)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $miembro->participante->nombreCompleto() }}</div>
                            <div class="text-meta text-ink-muted">{{ $miembro->rol->nombre_rol_comite }}</div>
                        </td>
                        <td class="hidden md:table-cell">{{ $miembro->deleted_at->format('d/m/Y H:i') }}</td>
                        <td class="cell-actions">
                            @unless ($comite->evento->esSoloLectura())
                                <form method="POST" action="{{ route('miembros.restaurar', $miembro) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-link">Restaurar</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        <p class="text-meta text-ink-muted">
            Mostrando {{ $miembros->firstItem() }}–{{ $miembros->lastItem() }} de {{ $miembros->total() }}
        </p>
        {{ $miembros->withQueryString()->links() }}
    </div>
@endif
