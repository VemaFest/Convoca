{{-- El panel de credenciales, UNA vez para la página y el diálogo. Recibe $creada (App\Services\OrganizacionCreada). --}}
<p class="mb-4">«{{ $creada->organizacion->nombre_organizacion }}» ya tiene su primer Administrador de organización.</p>

<div class="alert alert-warning mb-4" role="alert">
    Copiá la contraseña ahora: se muestra una sola vez y no se puede volver a consultar.
</div>

<dl class="grid gap-4">
    <div>
        <dt class="label">Usuario</dt>
        <dd class="select-all break-all font-mono">{{ $creada->usuario }}</dd>
    </div>
    <div>
        <dt class="label">Contraseña</dt>
        <dd class="select-all break-all font-mono">{{ $creada->password }}</dd>
    </div>
</dl>

{{-- RF-MT-14: que no sea un callejón sin salida. --}}
<p class="help mt-4">¿Se perdió? No pasa nada: entrá a la organización, abrí «Usuarios» y usá «Restablecer contraseña» en ese usuario.</p>

<div class="mt-6 flex justify-end border-t border-border pt-5">
    <a href="{{ route('organizaciones.index') }}" class="btn btn-primary" data-dialogo-cerrar>Ya la copié</a>
</div>
