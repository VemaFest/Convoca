<?php

use App\Http\Controllers\Web\ActividadController;
use App\Http\Controllers\Web\AsistenciaController;
use App\Http\Controllers\Web\AsistenciaEventoController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ComiteController;
use App\Http\Controllers\Web\ComiteMiembroController;
use App\Http\Controllers\Web\ContactoController;
use App\Http\Controllers\Web\DashboardEventoController;
use App\Http\Controllers\Web\EventoController;
use App\Http\Controllers\Web\EventoEstadoController;
use App\Http\Controllers\Web\GafeteController;
use App\Http\Controllers\Web\GafeteLoteController;
use App\Http\Controllers\Web\ImportarParticipantesController;
use App\Http\Controllers\Web\InformeController;
use App\Http\Controllers\Web\InicioController;
use App\Http\Controllers\Web\InquilinoController;
use App\Http\Controllers\Web\InscripcionController;
use App\Http\Controllers\Web\OrganizacionController;
use App\Http\Controllers\Web\PagoController;
use App\Http\Controllers\Web\ParticipanteController;
use App\Http\Controllers\Web\ParticipanteHistorialController;
use App\Http\Controllers\Web\PerfilController;
use App\Http\Controllers\Web\PlanController;
use App\Http\Controllers\Web\PlanTarifaController;
use App\Http\Controllers\Web\PreferenciaController;
use App\Http\Controllers\Web\PublicoConsultaController;
use App\Http\Controllers\Web\PublicoEventoController;
use App\Http\Controllers\Web\PublicoInscripcionController;
use App\Http\Controllers\Web\PublicoOrganizacionController;
use App\Http\Controllers\Web\RegistroEntradaController;
use App\Http\Controllers\Web\SedeController;
use App\Http\Controllers\Web\TableroComiteController;
use App\Http\Controllers\Web\TareaComiteController;
use App\Http\Controllers\Web\TareaEstadoController;
use App\Http\Controllers\Web\TipoEventoController;
use App\Http\Controllers\Web\UsuarioController;
use App\Services\Informes\Informes;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inicio');

// Portal público (módulo 6): sin sesión, abierto a internet. Todo cuelga de /org/{slug} (RN-34). El middleware
// `portal` fija la organización desde el slug y `throttle:portal` limita por IP (RNF-09).
Route::prefix('org/{slug}')->where(['slug' => '[a-z0-9-]+'])->middleware(['throttle:portal', 'portal'])->group(function (): void {
    Route::get('/', [PublicoOrganizacionController::class, 'cartelera'])->name('portal.cartelera');
    Route::get('eventos/{evento}', [PublicoEventoController::class, 'show'])->whereNumber('evento')->name('portal.evento');
    Route::get('eventos/{evento}/inscribirse', [PublicoInscripcionController::class, 'create'])->whereNumber('evento')->name('portal.inscripcion.create');
    Route::post('eventos/{evento}/inscribirse', [PublicoInscripcionController::class, 'store'])->whereNumber('evento')->middleware('throttle:inscripcion-publica')->name('portal.inscripcion.store');
    // El código es la credencial (RN-45): 64 alfanuméricos.
    Route::get('inscripcion/{codigo}', [PublicoConsultaController::class, 'show'])->where('codigo', '[A-Za-z0-9]{64}')->name('portal.consulta');
    Route::get('inscripcion/{codigo}/gafete', [PublicoConsultaController::class, 'gafete'])
        ->where('codigo', '[A-Za-z0-9]{64}')->middleware('plan.gafetes')->name('portal.gafete');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    // El límite fino (fallos por usuario y por IP) vive en LoginRequest (RF-MT-03); el throttle de ruta es
    // el piso grueso por IP, que cuenta toda petición, también la de cuerpo inválido.
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.store');
});

Route::middleware(['auth', 'organizacion.activa', 'password.cambiada'])->group(function (): void {
    Route::get('/inicio', InicioController::class)->name('inicio');
    Route::post('/preferencias/menu', [PreferenciaController::class, 'menu'])->name('preferencias.menu');
    Route::post('/logout', [AuthController::class, 'logout'])->withoutMiddleware('password.cambiada')->name('logout');
    // Cuenta propia (RF-MT-14): sin inquilino ni policy, cualquier usuario autenticado sobre sí mismo.
    Route::get('perfil/password', [PerfilController::class, 'password'])->withoutMiddleware('password.cambiada')->name('perfil.password');
    Route::put('perfil/password', [PerfilController::class, 'cambiarPassword'])->withoutMiddleware('password.cambiada')->name('perfil.password.cambiar');
    // Antes del resource: «papelera» no debe caer en planes/{plan}.
    Route::get('planes/papelera', [PlanController::class, 'papelera'])->name('planes.papelera');
    Route::get('planes/{plan}/eliminar', [PlanController::class, 'eliminar'])->whereNumber('plan')->name('planes.eliminar');
    Route::post('planes/{plan}/restaurar', [PlanController::class, 'restaurar'])->whereNumber('plan')->withTrashed()->name('planes.restaurar');
    // Las tarifas se alcanzan siempre a través de su plan: no hay listado global.
    // «papelera» va antes del resource para no caer en planes/{plan}/tarifas/{tarifa}.
    Route::get('planes/{plan}/tarifas/papelera', [PlanTarifaController::class, 'papelera'])
        ->whereNumber('plan')->name('planes.tarifas.papelera');
    Route::get('planes/{plan}/tarifas/{tarifa}/eliminar', [PlanTarifaController::class, 'eliminar'])
        ->whereNumber(['plan', 'tarifa'])->scopeBindings()->name('planes.tarifas.eliminar');
    Route::post('planes/{plan}/tarifas/{tarifa}/restaurar', [PlanTarifaController::class, 'restaurar'])
        ->whereNumber(['plan', 'tarifa'])->scopeBindings()->withTrashed()->name('planes.tarifas.restaurar');
    Route::resource('planes.tarifas', PlanTarifaController::class)
        ->parameters(['planes' => 'plan'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->whereNumber(['plan', 'tarifa'])
        ->scoped();
    Route::resource('planes', PlanController::class)->parameters(['planes' => 'plan'])->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('plan');

    // Usuarios de la organización en la que se actúa. Sin inquilino no hay pantalla: se invita a entrar a una.
    // No hay eliminar ni papelera: `users` no tiene borrado suave (CLAUDE.md §3.4).
    Route::middleware('inquilino')->group(function (): void {
        Route::get('usuarios/{usuario}/password', [UsuarioController::class, 'password'])
            ->whereNumber('usuario')->name('usuarios.password');
        Route::patch('usuarios/{usuario}/password', [UsuarioController::class, 'restablecer'])
            ->whereNumber('usuario')->name('usuarios.restablecer');
        Route::resource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario'])
            ->only(['index', 'create', 'store', 'edit', 'update'])->whereNumber('usuario');
    });

    // Tipos de evento de la organización en la que se actúa (RF-M0-09). Con borrado suave y papelera propia.
    // «papelera» va antes del resource para no caer en tipos-evento/{tipo_evento}.
    Route::middleware('inquilino')->prefix('configuracion')->group(function (): void {
        Route::get('tipos-evento/papelera', [TipoEventoController::class, 'papelera'])->name('tipos-evento.papelera');
        Route::get('tipos-evento/{tipo_evento}/eliminar', [TipoEventoController::class, 'eliminar'])
            ->whereNumber('tipo_evento')->name('tipos-evento.eliminar');
        Route::post('tipos-evento/{tipo_evento}/restaurar', [TipoEventoController::class, 'restaurar'])
            ->whereNumber('tipo_evento')->withTrashed()->name('tipos-evento.restaurar');
        Route::resource('tipos-evento', TipoEventoController::class)->parameters(['tipos-evento' => 'tipo_evento'])
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])->whereNumber('tipo_evento');
    });

    // Participantes de la organización en la que se actúa (RF-M2-01).
    Route::middleware('inquilino')->group(function (): void {
        // «papelera» va antes del resource para no caer en participantes/{participante}.
        Route::get('participantes/papelera', [ParticipanteController::class, 'papelera'])->name('participantes.papelera');
        Route::get('participantes/importar', [ImportarParticipantesController::class, 'create'])->name('participantes.importar');
        Route::post('participantes/importar', [ImportarParticipantesController::class, 'store'])->name('participantes.importar.store');
        Route::get('participantes/{participante}/eliminar', [ParticipanteController::class, 'eliminar'])
            ->whereNumber('participante')->name('participantes.eliminar');
        Route::post('participantes/{participante}/restaurar', [ParticipanteController::class, 'restaurar'])
            ->whereNumber('participante')->withTrashed()->name('participantes.restaurar');
        Route::get('participantes/{participante}/historial', [ParticipanteHistorialController::class, 'index'])
            ->whereNumber('participante')->name('participantes.historial');
        Route::resource('participantes', ParticipanteController::class)->parameters(['participantes' => 'participante'])
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('participante');

        // Contactos de emergencia: siempre a través del participante.
        Route::get('participantes/{participante}/contactos/papelera', [ContactoController::class, 'papelera'])
            ->whereNumber('participante')->name('participantes.contactos.papelera');
        Route::get('participantes/{participante}/contactos/{contacto}/eliminar', [ContactoController::class, 'eliminar'])
            ->whereNumber(['participante', 'contacto'])->scopeBindings()->name('participantes.contactos.eliminar');
        Route::post('participantes/{participante}/contactos/{contacto}/restaurar', [ContactoController::class, 'restaurar'])
            ->whereNumber(['participante', 'contacto'])->scopeBindings()->withTrashed()->name('participantes.contactos.restaurar');
        Route::resource('participantes.contactos', ContactoController::class)
            ->parameters(['participantes' => 'participante', 'contactos' => 'contacto'])
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->whereNumber(['participante', 'contacto'])
            ->scoped();
    });

    // Sedes de la organización en la que se actúa (RF-M1-01).
    // Con borrado suave y papelera propia. «papelera» va antes del resource para no caer en sedes/{sede}.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('sedes/papelera', [SedeController::class, 'papelera'])->name('sedes.papelera');
        Route::get('sedes/{sede}/eliminar', [SedeController::class, 'eliminar'])->whereNumber('sede')->name('sedes.eliminar');
        Route::post('sedes/{sede}/restaurar', [SedeController::class, 'restaurar'])
            ->whereNumber('sede')->withTrashed()->name('sedes.restaurar');
        Route::resource('sedes', SedeController::class)->parameters(['sedes' => 'sede'])
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('sede');
    });

    // Eventos de la organización en la que se actúa (RF-M1-04).
    Route::middleware('inquilino')->group(function (): void {
        // «papelera» va antes del resource para no caer en eventos/{evento}.
        Route::get('eventos/papelera', [EventoController::class, 'papelera'])->name('eventos.papelera');
        Route::get('eventos/{evento}/eliminar', [EventoController::class, 'eliminar'])->whereNumber('evento')->name('eventos.eliminar');
        Route::get('eventos/{evento}/duplicar', [EventoController::class, 'confirmarDuplicado'])->whereNumber('evento')->name('eventos.duplicar');
        Route::post('eventos/{evento}/duplicar', [EventoController::class, 'duplicar'])->whereNumber('evento')->name('eventos.duplicar.store');
        Route::post('eventos/{evento}/restaurar', [EventoController::class, 'restaurar'])
            ->whereNumber('evento')->withTrashed()->name('eventos.restaurar');
        Route::resource('eventos', EventoController::class)->parameters(['eventos' => 'evento'])
            ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('evento');
        Route::get('eventos/{evento}/estado', [EventoEstadoController::class, 'confirmar'])->whereNumber('evento')->name('eventos.estado');
        Route::patch('eventos/{evento}/estado', [EventoEstadoController::class, 'update'])->whereNumber('evento')->name('eventos.estado.update');

        // Agenda del evento: siempre a través de él.
        Route::get('eventos/{evento}/actividades/papelera', [ActividadController::class, 'papelera'])
            ->whereNumber('evento')->name('eventos.actividades.papelera');
        Route::get('eventos/{evento}/actividades/{actividad}/eliminar', [ActividadController::class, 'eliminar'])
            ->whereNumber(['evento', 'actividad'])->scopeBindings()->name('eventos.actividades.eliminar');
        Route::post('eventos/{evento}/actividades/{actividad}/restaurar', [ActividadController::class, 'restaurar'])
            ->whereNumber(['evento', 'actividad'])->scopeBindings()->withTrashed()->name('eventos.actividades.restaurar');
        Route::resource('eventos.actividades', ActividadController::class)
            ->parameters(['eventos' => 'evento', 'actividades' => 'actividad'])
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
            ->whereNumber(['evento', 'actividad'])
            ->scoped();
    });

    // Comités (RF-M5-01): se listan y se crean en su evento; después tienen su propia dirección.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('eventos/{evento}/comites', [ComiteController::class, 'index'])->whereNumber('evento')->name('eventos.comites.index');
        Route::get('eventos/{evento}/comites/create', [ComiteController::class, 'create'])->whereNumber('evento')->name('eventos.comites.create');
        Route::post('eventos/{evento}/comites', [ComiteController::class, 'store'])->whereNumber('evento')->name('eventos.comites.store');
        Route::get('eventos/{evento}/comites/avance', [TableroComiteController::class, 'avance'])->whereNumber('evento')->name('eventos.comites.avance');
        Route::get('eventos/{evento}/comites/papelera', [ComiteController::class, 'papelera'])->whereNumber('evento')->name('eventos.comites.papelera');
        Route::get('comites/{comite}', [ComiteController::class, 'show'])->whereNumber('comite')->name('comites.show');
        Route::get('comites/{comite}/edit', [ComiteController::class, 'edit'])->whereNumber('comite')->name('comites.edit');
        Route::put('comites/{comite}', [ComiteController::class, 'update'])->whereNumber('comite')->name('comites.update');
        Route::get('comites/{comite}/eliminar', [ComiteController::class, 'eliminar'])->whereNumber('comite')->name('comites.eliminar');
        Route::delete('comites/{comite}', [ComiteController::class, 'destroy'])->whereNumber('comite')->name('comites.destroy');
        Route::post('comites/{comite}/restaurar', [ComiteController::class, 'restaurar'])->whereNumber('comite')->withTrashed()->name('comites.restaurar');

        // Su equipo (RF-M5-02): el listado está en la pantalla del comité.
        Route::get('comites/{comite}/miembros/create', [ComiteMiembroController::class, 'create'])->whereNumber('comite')->name('comites.miembros.create');
        Route::post('comites/{comite}/miembros', [ComiteMiembroController::class, 'store'])->whereNumber('comite')->name('comites.miembros.store');
        Route::get('miembros/{miembro}/edit', [ComiteMiembroController::class, 'edit'])->whereNumber('miembro')->name('miembros.edit');
        Route::put('miembros/{miembro}', [ComiteMiembroController::class, 'update'])->whereNumber('miembro')->name('miembros.update');
        Route::get('comites/{comite}/miembros/papelera', [ComiteMiembroController::class, 'papelera'])->whereNumber('comite')->name('comites.miembros.papelera');
        Route::get('miembros/{miembro}/eliminar', [ComiteMiembroController::class, 'eliminar'])->whereNumber('miembro')->name('miembros.eliminar');
        Route::delete('miembros/{miembro}', [ComiteMiembroController::class, 'destroy'])->whereNumber('miembro')->name('miembros.destroy');
        Route::post('miembros/{miembro}/restaurar', [ComiteMiembroController::class, 'restaurar'])->whereNumber('miembro')->withTrashed()->name('miembros.restaurar');

        // Sus tareas (RF-M5-05).
        Route::get('comites/{comite}/tareas', [TareaComiteController::class, 'index'])->whereNumber('comite')->name('comites.tareas.index');
        Route::get('comites/{comite}/tareas/create', [TareaComiteController::class, 'create'])->whereNumber('comite')->name('comites.tareas.create');
        Route::post('comites/{comite}/tareas', [TareaComiteController::class, 'store'])->whereNumber('comite')->name('comites.tareas.store');
        Route::get('tareas/{tarea}/edit', [TareaComiteController::class, 'edit'])->whereNumber('tarea')->name('tareas.edit');
        Route::put('tareas/{tarea}', [TareaComiteController::class, 'update'])->whereNumber('tarea')->name('tareas.update');
        Route::get('tareas/{tarea}/cancelar', [TareaEstadoController::class, 'confirmarCancelacion'])->whereNumber('tarea')->name('tareas.cancelar');
        Route::patch('tareas/{tarea}/estado', [TareaEstadoController::class, 'update'])->whereNumber('tarea')->name('tareas.estado');
        Route::get('comites/{comite}/tareas/papelera', [TareaComiteController::class, 'papelera'])->whereNumber('comite')->name('comites.tareas.papelera');
        Route::get('tareas/{tarea}/eliminar', [TareaComiteController::class, 'eliminar'])->whereNumber('tarea')->name('tareas.eliminar');
        Route::delete('tareas/{tarea}', [TareaComiteController::class, 'destroy'])->whereNumber('tarea')->name('tareas.destroy');
        Route::post('tareas/{tarea}/restaurar', [TareaComiteController::class, 'restaurar'])->whereNumber('tarea')->withTrashed()->name('tareas.restaurar');
        Route::get('mis-tareas', [TareaEstadoController::class, 'mias'])->name('mis-tareas');
    });

    // Inscripciones (RF-M3-01): se crean a través del evento; después tienen su propia dirección.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('eventos/{evento}/inscripciones/crear', [InscripcionController::class, 'create'])
            ->whereNumber('evento')->name('eventos.inscripciones.create');
        Route::get('eventos/{evento}/inscripciones/papelera', [InscripcionController::class, 'papelera'])
            ->whereNumber('evento')->name('eventos.inscripciones.papelera');
        Route::get('inscripciones/{inscripcion}/eliminar', [InscripcionController::class, 'eliminar'])
            ->whereNumber('inscripcion')->name('inscripciones.eliminar');
        Route::delete('inscripciones/{inscripcion}', [InscripcionController::class, 'destroy'])
            ->whereNumber('inscripcion')->name('inscripciones.destroy');
        Route::post('inscripciones/{inscripcion}/restaurar', [InscripcionController::class, 'restaurar'])
            ->whereNumber('inscripcion')->withTrashed()->name('inscripciones.restaurar');
        Route::get('eventos/{evento}/inscripciones', [InscripcionController::class, 'index'])
            ->whereNumber('evento')->name('eventos.inscripciones.index');
        Route::post('eventos/{evento}/inscripciones', [InscripcionController::class, 'store'])
            ->whereNumber('evento')->name('eventos.inscripciones.store');
        Route::get('inscripciones/{inscripcion}/pagos/crear', [PagoController::class, 'create'])
            ->whereNumber('inscripcion')->name('inscripciones.pagos.create');
        Route::get('inscripciones/{inscripcion}/pagos', [PagoController::class, 'index'])
            ->whereNumber('inscripcion')->name('inscripciones.pagos.index');
        Route::post('inscripciones/{inscripcion}/pagos', [PagoController::class, 'store'])
            ->whereNumber('inscripcion')->name('inscripciones.pagos.store');
        Route::get('pagos/{pago}/comprobante', [PagoController::class, 'comprobante'])
            ->whereNumber('pago')->withTrashed()->name('pagos.comprobante');
        Route::get('inscripciones/{inscripcion}/pagos/papelera', [PagoController::class, 'papelera'])
            ->whereNumber('inscripcion')->name('inscripciones.pagos.papelera');
        Route::get('pagos/{pago}/recibo', [PagoController::class, 'recibo'])->whereNumber('pago')->name('pagos.recibo');
        Route::get('pagos/{pago}/anular', [PagoController::class, 'anular'])->whereNumber('pago')->name('pagos.anular');
        Route::delete('pagos/{pago}', [PagoController::class, 'destroy'])->whereNumber('pago')->name('pagos.destroy');
        Route::post('pagos/{pago}/restaurar', [PagoController::class, 'restaurar'])
            ->whereNumber('pago')->withTrashed()->name('pagos.restaurar');
        Route::get('inscripciones/{inscripcion}', [InscripcionController::class, 'show'])
            ->whereNumber('inscripcion')->name('inscripciones.show');
        Route::get('eventos/{evento}/gafetes', [GafeteLoteController::class, 'index'])
            ->whereNumber('evento')->middleware('plan.gafetes')->name('eventos.gafetes');
        Route::get('eventos/{evento}/gafetes/descargar', [GafeteLoteController::class, 'descargar'])
            ->whereNumber('evento')->middleware('plan.gafetes')->name('eventos.gafetes.descargar');
        Route::get('inscripciones/{inscripcion}/regenerar-qr', [GafeteController::class, 'confirmarRegeneracion'])
            ->whereNumber('inscripcion')->middleware('plan.gafetes')->name('inscripciones.confirmar-qr');
        Route::post('inscripciones/{inscripcion}/regenerar-qr', [GafeteController::class, 'regenerar'])
            ->whereNumber('inscripcion')->middleware('plan.gafetes')->name('inscripciones.regenerar-qr');
        // Los informes (RF-M8). La descarga es la misma dirección con `formato`.
        foreach (array_keys(Informes::CLASES) as $informe) {
            Route::get("informes/{$informe}", InformeController::class)->defaults('informe', $informe)->middleware('plan.informes')->name("informes.{$informe}");
        }
        Route::get('eventos/{evento}/dashboard', DashboardEventoController::class)
            ->whereNumber('evento')->name('eventos.dashboard');
        Route::get('eventos/{evento}/gafetes/recepcion', [GafeteLoteController::class, 'recepcion'])
            ->whereNumber('evento')->middleware('plan.gafetes')->name('eventos.gafetes.recepcion');
        Route::get('inscripciones/{inscripcion}/gafete-recepcion', [GafeteController::class, 'recepcion'])
            ->whereNumber('inscripcion')->middleware('plan.gafetes')->name('inscripciones.gafete-recepcion');
        Route::post('inscripciones/{inscripcion}/enviar-gafete', [GafeteController::class, 'enviar'])
            ->whereNumber('inscripcion')->middleware(['plan.gafetes', 'throttle:envio-gafete'])->name('inscripciones.enviar-gafete');
        Route::get('inscripciones/{inscripcion}/gafete', [GafeteController::class, 'show'])
            ->whereNumber('inscripcion')->middleware('plan.gafetes')->name('inscripciones.gafete');
        Route::patch('inscripciones/{inscripcion}/estado', [InscripcionController::class, 'estado'])
            ->whereNumber('inscripcion')->name('inscripciones.estado');
        Route::get('inscripciones/{inscripcion}/exonerar', [InscripcionController::class, 'formularioExonerar'])
            ->whereNumber('inscripcion')->name('inscripciones.exonerar.formulario');
        Route::post('inscripciones/{inscripcion}/exonerar', [InscripcionController::class, 'exonerar'])
            ->whereNumber('inscripcion')->name('inscripciones.exonerar');
    });

    // Registro de entrada (RF-M4-01).
    Route::middleware('inquilino')->group(function (): void {
        Route::get('registro-entrada', [RegistroEntradaController::class, 'index'])->name('registro-entrada.index');
        Route::get('registro-entrada/{evento}', [RegistroEntradaController::class, 'show'])
            ->whereNumber('evento')->name('registro-entrada.show');
        Route::post('registro-entrada/{evento}', [RegistroEntradaController::class, 'store'])
            ->whereNumber('evento')->name('registro-entrada.store');
        Route::get('eventos/{evento}/asistencia', [AsistenciaEventoController::class, 'index'])
            ->whereNumber('evento')->name('eventos.asistencia');
        Route::get('asistencias/{asistencia}/eliminar', [AsistenciaController::class, 'eliminar'])
            ->whereNumber('asistencia')->name('asistencias.eliminar');
        Route::delete('asistencias/{asistencia}', [AsistenciaController::class, 'destroy'])
            ->whereNumber('asistencia')->name('asistencias.destroy');
    });

    // «papelera» va antes del resource para no caer en organizaciones/{organizacion}.
    Route::get('organizaciones/papelera', [OrganizacionController::class, 'papelera'])->name('organizaciones.papelera');
    Route::get('organizaciones/{organizacion}/eliminar', [OrganizacionController::class, 'eliminar'])
        ->whereNumber('organizacion')->name('organizaciones.eliminar');
    Route::post('organizaciones/{organizacion}/restaurar', [OrganizacionController::class, 'restaurar'])
        ->whereNumber('organizacion')->withTrashed()->name('organizaciones.restaurar');
    Route::post('organizaciones/{organizacion}/entrar', [InquilinoController::class, 'entrar'])
        ->whereNumber('organizacion')->name('inquilino.entrar');
    Route::post('inquilino/salir', [InquilinoController::class, 'salir'])->name('inquilino.salir');
    Route::get('organizaciones/{organizacion}/suspender', [OrganizacionController::class, 'suspender'])
        ->whereNumber('organizacion')->name('organizaciones.suspender');
    Route::patch('organizaciones/{organizacion}/estado', [OrganizacionController::class, 'estado'])
        ->whereNumber('organizacion')->name('organizaciones.estado');
    // «show» no existe todavía: el detalle no está en el plan de esta entidad.
    Route::resource('organizaciones', OrganizacionController::class)->parameters(['organizaciones' => 'organizacion'])->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])->whereNumber('organizacion');
});
