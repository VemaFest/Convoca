<?php

use App\Http\Controllers\Api\ActividadController;
use App\Http\Controllers\Api\AsistenciaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ComiteController;
use App\Http\Controllers\Api\ComiteMiembroController;
use App\Http\Controllers\Api\ContactoController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EventoController;
use App\Http\Controllers\Api\GafeteController;
use App\Http\Controllers\Api\ImportarParticipantesController;
use App\Http\Controllers\Api\InformeController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\OrganizacionController;
use App\Http\Controllers\Api\PagoController;
use App\Http\Controllers\Api\ParticipanteController;
use App\Http\Controllers\Api\ParticipanteHistorialController;
use App\Http\Controllers\Api\PerfilController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\PlanTarifaController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\SedeController;
use App\Http\Controllers\Api\TableroComiteController;
use App\Http\Controllers\Api\TareaComiteController;
use App\Http\Controllers\Api\TipoEventoController;
use App\Http\Controllers\Api\UsuarioController;
use App\Services\Informes\Informes;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de la API (prefijo /api, agregado por Laravel)
|--------------------------------------------------------------------------
|
| Las rutas de negocio van dentro del grupo protegido por Sanctum y con
| límite de solicitudes. Las únicas rutas públicas son el login y el portal
| público. Ninguna otra entidad se registra fuera del grupo.
|
*/

// El límite fino (fallos por usuario y por IP) vive en LoginRequest (RF-MT-03); el throttle de ruta es
// el piso grueso por IP, que cuenta toda petición, también la de cuerpo inválido.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1');

// Portal público (módulo 6, ERS §6.8): sin token. `portal` fija la organización desde el slug o, en la consulta,
// desde el código; `throttle` limita por IP.
Route::prefix('publico')->middleware(['throttle:portal', 'portal'])->group(function (): void {
    Route::get('inscripcion/{codigo}', [PortalController::class, 'consulta'])->where('codigo', '[A-Za-z0-9]{64}');
    Route::get('{slug}/eventos', [PortalController::class, 'eventos'])->where('slug', '[a-z0-9-]+');
    Route::get('{slug}/eventos/{evento}', [PortalController::class, 'evento'])->where('slug', '[a-z0-9-]+')->whereNumber('evento');
    Route::post('{slug}/eventos/{evento}/inscripcion', [PortalController::class, 'inscribir'])->where('slug', '[a-z0-9-]+')
        ->whereNumber('evento')->middleware('throttle:inscripcion-publica');
});

Route::middleware(['auth:sanctum', 'organizacion.activa', 'password.cambiada', 'throttle:60,1'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout'])->withoutMiddleware('password.cambiada');
    // Cuenta propia (RF-MT-14): sin inquilino, también el Superadministrador.
    Route::put('/perfil/password', [PerfilController::class, 'cambiarPassword'])->withoutMiddleware('password.cambiada')->name('api.perfil.password');

    // Planes. «papelera» va antes del resource para no caer en planes/{plan}.
    Route::get('/planes/papelera', [PlanController::class, 'papelera'])->name('api.planes.papelera');
    Route::post('/planes/{plan}/restaurar', [PlanController::class, 'restaurar'])->whereNumber('plan')->withTrashed()->name('api.planes.restaurar');
    Route::apiResource('planes', PlanController::class)->parameters(['planes' => 'plan'])->whereNumber('plan')->names('api.planes');

    // Organizaciones. «papelera» va antes del resource para no caer en {organizacion}.
    Route::get('/organizaciones/papelera', [OrganizacionController::class, 'papelera'])->name('api.organizaciones.papelera');
    Route::post('/organizaciones/{organizacion}/restaurar', [OrganizacionController::class, 'restaurar'])
        ->whereNumber('organizacion')->withTrashed()->name('api.organizaciones.restaurar');
    Route::patch('/organizaciones/{organizacion}/estado', [OrganizacionController::class, 'estado'])
        ->whereNumber('organizacion')->name('api.organizaciones.estado');
    Route::apiResource('organizaciones', OrganizacionController::class)
        ->parameters(['organizaciones' => 'organizacion'])->whereNumber('organizacion')->names('api.organizaciones');

    // Usuarios de la organización del token. Sin DELETE ni papelera: `users` no tiene borrado suave.
    Route::middleware('inquilino')->group(function (): void {
        Route::patch('/usuarios/{usuario}/password', [UsuarioController::class, 'restablecer'])
            ->whereNumber('usuario')->name('api.usuarios.restablecer');
        Route::apiResource('usuarios', UsuarioController::class)->parameters(['usuarios' => 'usuario'])
            ->only(['index', 'show', 'store', 'update'])->whereNumber('usuario')->names('api.usuarios');
    });

    // Tipos de evento de la organización del token (RF-M0-09). «papelera» va antes del resource.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/tipos-evento/papelera', [TipoEventoController::class, 'papelera'])->name('api.tipos-evento.papelera');
        Route::post('/tipos-evento/{tipo_evento}/restaurar', [TipoEventoController::class, 'restaurar'])
            ->whereNumber('tipo_evento')->withTrashed()->name('api.tipos-evento.restaurar');
        Route::apiResource('tipos-evento', TipoEventoController::class)->parameters(['tipos-evento' => 'tipo_evento'])
            ->whereNumber('tipo_evento')->names('api.tipos-evento');
    });

    // Eventos de la organización del token (RF-M1-04). «papelera» va antes del resource.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/eventos/papelera', [EventoController::class, 'papelera'])->name('api.eventos.papelera');
        Route::post('/eventos/{evento}/restaurar', [EventoController::class, 'restaurar'])
            ->whereNumber('evento')->withTrashed()->name('api.eventos.restaurar');
        Route::post('/eventos/{evento}/duplicar', [EventoController::class, 'duplicar'])->whereNumber('evento')->name('api.eventos.duplicar');
        Route::patch('/eventos/{evento}/estado', [EventoController::class, 'estado'])->whereNumber('evento')->name('api.eventos.estado');
        Route::apiResource('eventos', EventoController::class)->parameters(['eventos' => 'evento'])
            ->whereNumber('evento')->names('api.eventos');
    });

    // Comités (RF-M5-01): se listan y se crean en su evento; después, por su id.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/eventos/{evento}/comites', [ComiteController::class, 'index'])->whereNumber('evento')->name('api.eventos.comites.index');
        Route::post('/eventos/{evento}/comites', [ComiteController::class, 'store'])->whereNumber('evento')->name('api.eventos.comites.store');
        Route::get('/eventos/{evento}/comites/papelera', [ComiteController::class, 'papelera'])->whereNumber('evento')->name('api.eventos.comites.papelera');
        Route::get('/comites/{comite}', [ComiteController::class, 'show'])->whereNumber('comite')->name('api.comites.show');
        Route::put('/comites/{comite}', [ComiteController::class, 'update'])->whereNumber('comite')->name('api.comites.update');
        Route::delete('/comites/{comite}', [ComiteController::class, 'destroy'])->whereNumber('comite')->name('api.comites.destroy');
        Route::post('/comites/{comite}/restaurar', [ComiteController::class, 'restaurar'])->whereNumber('comite')->withTrashed()->name('api.comites.restaurar');

        // Su equipo (RF-M5-02).
        Route::get('/comites/{comite}/miembros', [ComiteMiembroController::class, 'index'])->whereNumber('comite')->name('api.comites.miembros.index');
        Route::post('/comites/{comite}/miembros', [ComiteMiembroController::class, 'store'])->whereNumber('comite')->name('api.comites.miembros.store');
        Route::get('/comites/{comite}/miembros/papelera', [ComiteMiembroController::class, 'papelera'])->whereNumber('comite')->name('api.comites.miembros.papelera');
        Route::put('/miembros/{miembro}', [ComiteMiembroController::class, 'update'])->whereNumber('miembro')->name('api.miembros.update');
        Route::delete('/miembros/{miembro}', [ComiteMiembroController::class, 'destroy'])->whereNumber('miembro')->name('api.miembros.destroy');
        Route::post('/miembros/{miembro}/restaurar', [ComiteMiembroController::class, 'restaurar'])->whereNumber('miembro')->withTrashed()->name('api.miembros.restaurar');

        Route::get('/eventos/{evento}/comites/avance', [TableroComiteController::class, 'avance'])->whereNumber('evento')->name('api.eventos.comites.avance');

        // Las tareas (RF-M5-05 a 11) y las propias de quien pregunta (RF-M5-08).
        Route::get('/comites/{comite}/tareas', [TareaComiteController::class, 'index'])->whereNumber('comite')->name('api.comites.tareas.index');
        Route::post('/comites/{comite}/tareas', [TareaComiteController::class, 'store'])->whereNumber('comite')->name('api.comites.tareas.store');
        Route::get('/comites/{comite}/tareas/papelera', [TareaComiteController::class, 'papelera'])->whereNumber('comite')->name('api.comites.tareas.papelera');
        Route::get('/tareas/{tarea}', [TareaComiteController::class, 'show'])->whereNumber('tarea')->name('api.tareas.show');
        Route::put('/tareas/{tarea}', [TareaComiteController::class, 'update'])->whereNumber('tarea')->name('api.tareas.update');
        Route::patch('/tareas/{tarea}/estado', [TareaComiteController::class, 'estado'])->whereNumber('tarea')->name('api.tareas.estado');
        Route::delete('/tareas/{tarea}', [TareaComiteController::class, 'destroy'])->whereNumber('tarea')->name('api.tareas.destroy');
        Route::post('/tareas/{tarea}/restaurar', [TareaComiteController::class, 'restaurar'])->whereNumber('tarea')->withTrashed()->name('api.tareas.restaurar');
        Route::get('/mis-tareas', [TareaComiteController::class, 'mias'])->name('api.mis-tareas');
    });

    // Agenda de un evento (RF-M1-11), siempre anidada. «papelera» va antes del resource.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/eventos/{evento}/actividades/papelera', [ActividadController::class, 'papelera'])
            ->whereNumber('evento')->name('api.eventos.actividades.papelera');
        Route::post('/eventos/{evento}/actividades/{actividad}/restaurar', [ActividadController::class, 'restaurar'])
            ->whereNumber(['evento', 'actividad'])->scopeBindings()->withTrashed()->name('api.eventos.actividades.restaurar');
        Route::apiResource('eventos.actividades', ActividadController::class)
            ->parameters(['eventos' => 'evento', 'actividades' => 'actividad'])
            ->whereNumber(['evento', 'actividad'])->scoped()->names('api.eventos.actividades');
    });

    // Contactos de emergencia (RF-M2-04): se listan y crean bajo el participante; lo demás, por su id.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/participantes/{participante}/contactos/papelera', [ContactoController::class, 'papelera'])
            ->whereNumber('participante')->name('api.participantes.contactos.papelera');
        Route::get('/participantes/{participante}/contactos', [ContactoController::class, 'index'])
            ->whereNumber('participante')->name('api.participantes.contactos.index');
        Route::post('/participantes/{participante}/contactos', [ContactoController::class, 'store'])
            ->whereNumber('participante')->name('api.participantes.contactos.store');
        Route::get('/contactos/{contacto}', [ContactoController::class, 'show'])->whereNumber('contacto')->name('api.contactos.show');
        Route::put('/contactos/{contacto}', [ContactoController::class, 'update'])->whereNumber('contacto')->name('api.contactos.update');
        Route::delete('/contactos/{contacto}', [ContactoController::class, 'destroy'])->whereNumber('contacto')->name('api.contactos.destroy');
        Route::post('/contactos/{contacto}/restaurar', [ContactoController::class, 'restaurar'])
            ->whereNumber('contacto')->withTrashed()->name('api.contactos.restaurar');
    });

    // Participantes de la organización del token (RF-M2-01). «papelera» y «buscar» van antes del resource.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/participantes/papelera', [ParticipanteController::class, 'papelera'])->name('api.participantes.papelera');
        Route::post('/participantes/importar', ImportarParticipantesController::class)->name('api.participantes.importar');
        Route::get('/participantes/buscar', [ParticipanteController::class, 'index'])->name('api.participantes.buscar');
        Route::post('/participantes/{participante}/restaurar', [ParticipanteController::class, 'restaurar'])
            ->whereNumber('participante')->withTrashed()->name('api.participantes.restaurar');
        Route::get('/participantes/{participante}/historial', [ParticipanteHistorialController::class, 'index'])
            ->whereNumber('participante')->name('api.participantes.historial');
        Route::apiResource('participantes', ParticipanteController::class)->parameters(['participantes' => 'participante'])
            ->whereNumber('participante')->names('api.participantes');
    });

    // Sedes de la organización del token (RF-M1-01). «papelera» va antes del resource.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/sedes/papelera', [SedeController::class, 'papelera'])->name('api.sedes.papelera');
        Route::post('/sedes/{sede}/restaurar', [SedeController::class, 'restaurar'])
            ->whereNumber('sede')->withTrashed()->name('api.sedes.restaurar');
        Route::apiResource('sedes', SedeController::class)->parameters(['sedes' => 'sede'])
            ->whereNumber('sede')->names('api.sedes');
    });

    // Inscripciones (ERS §6.5): se listan bajo el evento y se crean con `id_evento`; lo demás, por su id.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/eventos/{evento}/inscripciones/papelera', [InscripcionController::class, 'papelera'])
            ->whereNumber('evento')->name('api.eventos.inscripciones.papelera');
        Route::get('/eventos/{evento}/inscripciones', [InscripcionController::class, 'index'])
            ->whereNumber('evento')->name('api.eventos.inscripciones.index');
        Route::get('/eventos/{evento}/lista-espera', [InscripcionController::class, 'listaEspera'])
            ->whereNumber('evento')->name('api.eventos.lista-espera');
        Route::post('/inscripciones', [InscripcionController::class, 'store'])->name('api.inscripciones.store');
        Route::get('/inscripciones/{inscripcion}', [InscripcionController::class, 'show'])->whereNumber('inscripcion')->name('api.inscripciones.show');
        Route::delete('/inscripciones/{inscripcion}', [InscripcionController::class, 'destroy'])->whereNumber('inscripcion')->name('api.inscripciones.destroy');
        Route::get('/inscripciones/{inscripcion}/saldo', [InscripcionController::class, 'saldo'])->whereNumber('inscripcion')->name('api.inscripciones.saldo');
        Route::patch('/inscripciones/{inscripcion}/estado', [InscripcionController::class, 'estado'])->whereNumber('inscripcion')->name('api.inscripciones.estado');
        Route::post('/inscripciones/{inscripcion}/promover', [InscripcionController::class, 'promover'])->whereNumber('inscripcion')->name('api.inscripciones.promover');
        Route::post('/inscripciones/{inscripcion}/exonerar', [InscripcionController::class, 'exonerar'])->whereNumber('inscripcion')->name('api.inscripciones.exonerar');
        Route::post('/inscripciones/{inscripcion}/restaurar', [InscripcionController::class, 'restaurar'])
            ->whereNumber('inscripcion')->withTrashed()->name('api.inscripciones.restaurar');
    });

    // Paneles (ERS §6.10). El de la plataforma no lleva inquilino: cuenta entre organizaciones.
    Route::get('/dashboard', [DashboardController::class, 'organizacion'])->middleware('inquilino')->name('api.dashboard');
    Route::get('/eventos/{evento}/dashboard', [DashboardController::class, 'evento'])->whereNumber('evento')->middleware('inquilino')->name('api.eventos.dashboard');
    foreach (array_keys(Informes::CLASES) as $informe) {
        Route::get("/informes/{$informe}", InformeController::class)->defaults('informe', $informe)->middleware(['inquilino', 'plan.informes'])->name("api.informes.{$informe}");
    }
    Route::get('/plataforma/dashboard', [DashboardController::class, 'plataforma'])->name('api.plataforma.dashboard');

    // Gafetes (ERS §6.9): solo si el plan de la organización los incluye.
    Route::middleware(['inquilino', 'plan.gafetes'])->group(function (): void {
        Route::get('/inscripciones/{inscripcion}/gafete', [GafeteController::class, 'show'])->whereNumber('inscripcion')->name('api.inscripciones.gafete');
        Route::post('/inscripciones/{inscripcion}/regenerar-qr', [GafeteController::class, 'regenerar'])->whereNumber('inscripcion')->name('api.inscripciones.regenerar-qr');
        Route::post('/eventos/{evento}/gafetes', [GafeteController::class, 'lote'])->whereNumber('evento')->name('api.eventos.gafetes');
        Route::post('/eventos/{evento}/gafetes-recepcion', [GafeteController::class, 'loteRecepcion'])->whereNumber('evento')->name('api.eventos.gafetes-recepcion');
        Route::get('/inscripciones/{inscripcion}/gafete-recepcion', [GafeteController::class, 'recepcion'])->whereNumber('inscripcion')->name('api.inscripciones.gafete-recepcion');
        Route::post('/inscripciones/{inscripcion}/enviar-gafete', [GafeteController::class, 'enviar'])->whereNumber('inscripcion')->middleware('throttle:envio-gafete')->name('api.inscripciones.enviar-gafete');
    });

    // Asistencia (ERS §6.6): escanear, buscar en la puerta, listar y anular.
    Route::middleware('inquilino')->group(function (): void {
        Route::post('/asistencias/escanear', [AsistenciaController::class, 'escanear'])->name('api.asistencias.escanear');
        Route::get('/inscripciones/buscar', [AsistenciaController::class, 'buscar'])->name('api.inscripciones.buscar');
        Route::get('/eventos/{evento}/asistencia', [AsistenciaController::class, 'index'])
            ->whereNumber('evento')->name('api.eventos.asistencia.index');
        Route::get('/eventos/{evento}/asistencia/totales', [AsistenciaController::class, 'totales'])
            ->whereNumber('evento')->name('api.eventos.asistencia.totales');
        Route::delete('/asistencias/{asistencia}', [AsistenciaController::class, 'destroy'])
            ->whereNumber('asistencia')->name('api.asistencias.destroy');
    });

    // Pagos (ERS §6.5): se listan y registran bajo la inscripción; lo demás, por su id.
    Route::middleware('inquilino')->group(function (): void {
        Route::get('/inscripciones/{inscripcion}/pagos/papelera', [PagoController::class, 'papelera'])
            ->whereNumber('inscripcion')->name('api.inscripciones.pagos.papelera');
        Route::get('/inscripciones/{inscripcion}/pagos', [PagoController::class, 'index'])
            ->whereNumber('inscripcion')->name('api.inscripciones.pagos.index');
        Route::post('/inscripciones/{inscripcion}/pagos', [PagoController::class, 'store'])
            ->whereNumber('inscripcion')->name('api.inscripciones.pagos.store');
        Route::get('/pagos/{pago}', [PagoController::class, 'show'])->whereNumber('pago')->name('api.pagos.show');
        Route::delete('/pagos/{pago}', [PagoController::class, 'destroy'])->whereNumber('pago')->name('api.pagos.destroy');
        Route::get('/pagos/{pago}/recibo', [PagoController::class, 'recibo'])->whereNumber('pago')->name('api.pagos.recibo');
        Route::get('/pagos/{pago}/comprobante', [PagoController::class, 'comprobante'])
            ->whereNumber('pago')->withTrashed()->name('api.pagos.comprobante');
        Route::post('/pagos/{pago}/restaurar', [PagoController::class, 'restaurar'])
            ->whereNumber('pago')->withTrashed()->name('api.pagos.restaurar');
    });

    // Tarifas de un plan: siempre anidadas, sin listado global.
    Route::get('/planes/{plan}/tarifas/papelera', [PlanTarifaController::class, 'papelera'])->whereNumber('plan')->name('api.planes.tarifas.papelera');
    Route::post('/planes/{plan}/tarifas/{tarifa}/restaurar', [PlanTarifaController::class, 'restaurar'])
        ->whereNumber(['plan', 'tarifa'])->scopeBindings()->withTrashed()->name('api.planes.tarifas.restaurar');
    Route::apiResource('planes.tarifas', PlanTarifaController::class)
        ->parameters(['planes' => 'plan'])->whereNumber(['plan', 'tarifa'])->scoped()->names('api.planes.tarifas');
});
