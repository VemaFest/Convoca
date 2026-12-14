@if ($usuarios->isEmpty())
    <div class="px-6 py-12 text-center">
        @if (request()->hasAny(['q', 'rol']))
            <p class="text-base font-semibold">Ningún usuario coincide con la búsqueda</p>
            <p class="mt-1 text-ink-muted">Probá con otro texto o quitá los filtros.</p>
            <a href="{{ route('usuarios.index') }}" class="btn btn-secondary mt-4">Limpiar filtros</a>
        @else
            <p class="text-base font-semibold">Todavía no hay usuarios en esta organización</p>
            <p class="mt-1 text-ink-muted">Creá el primero y dale un rol.</p>
            @can('create', App\Models\User::class)
                <a href="{{ route('usuarios.create') }}" class="btn btn-primary mt-4" data-dialogo>Nuevo usuario</a>
            @endcan
        @endif
    </div>
@else
    <div class="table-wrap">
        <table class="table table-apilada">
            <caption class="sr-only">Usuarios</caption>
            <thead>
                <tr>
                    <th scope="col">Usuario</th>
                    <th scope="col">Roles</th>
                    <th scope="col"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($usuarios as $usuario)
                    <tr>
                        <td>
                            <div class="cell-title">{{ $usuario->name }}</div>
                            <div class="text-meta text-ink-muted">{{ $usuario->username }}</div>
                            @if ($usuario->participante)
                                <div class="text-meta text-ink-muted">Participante: {{ $usuario->participante->nombreCompleto() }}</div>
                            @endif
                        </td>
                        <td data-label="Roles">
                            @forelse ($usuario->roles as $rol)
                                <x-ui.badge>{{ $rol->name }}</x-ui.badge>
                            @empty
                                <span class="cell-empty">Sin rol</span>
                            @endforelse
                        </td>
                        <td class="cell-actions">
                            @can('update', $usuario)
                                <a href="{{ route('usuarios.edit', $usuario) }}" class="btn-link" data-dialogo>Editar</a>
                            @endcan
                            @can('restablecerPassword', $usuario)
                                <a href="{{ route('usuarios.password', $usuario) }}" class="btn-link" data-dialogo>Restablecer contraseña</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="list-footer">
        {{-- El conteo NO lleva data-list-status: el servidor lo redibuja en cada reemplazo de la región. --}}
        <p class="text-meta text-ink-muted">
            Mostrando {{ $usuarios->firstItem() }}–{{ $usuarios->lastItem() }} de {{ $usuarios->total() }}
        </p>
        {{ $usuarios->withQueryString()->links() }}
    </div>
@endif
