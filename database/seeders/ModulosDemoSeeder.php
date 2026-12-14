<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\User;
use App\Services\ActividadService;
use App\Services\AsistenciaService;
use App\Services\ComiteMiembroService;
use App\Services\ComiteService;
use App\Services\TareaService;
use App\Services\UserService;
use App\Support\ContrasenaTemporal;
use App\Support\Inquilino;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Lo que le falta a `demo-estandar` para ver todos los módulos: un usuario de cada rol restante, agenda, contactos
 * de emergencia, comités con su equipo y tareas, y algunas entradas registradas.
 *
 * NO forma parte de `DatabaseSeeder`. Va después de `InscripcionesDemoSeeder` (o de una vez con `DemoSeeder`). No
 * corre en producción. Entra por los mismos servicios que la aplicación, es todo o nada, y si el primer comité ya
 * existe (aun en la papelera) no toca nada.
 */
class ModulosDemoSeeder extends Seeder
{
    private const ORGANIZACION = 'demo-estandar';

    private const COMITE_MARCA = 'Logística (demo)';

    /** @var list<array{string, string, Rol, ?int}> usuario, nombre, rol y persona de demostración a la que se vincula */
    private const USUARIOS = [
        ['demo-organizador', 'Organizador Demo', Rol::Organizador, null],
        ['demo-registro', 'Registro de Entrada Demo', Rol::RegistroEntrada, null],
        ['demo-participante', 'Ana Lucía Paz', Rol::Participante, 3],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('ModulosDemoSeeder crea datos de demostración y no corre en producción.');
        }

        $falta = 'Faltan los datos anteriores: ejecutá `php artisan db:seed --class=DemoSeeder`.';
        $organizacion = Organizacion::where('slug', self::ORGANIZACION)->first() ?? throw new LogicException($falta);
        $admin = User::where('id_organizacion', $organizacion->id_organizacion)->orderBy('id')->firstOrFail();

        Auth::setUser($admin);

        try {
            Inquilino::como($organizacion, function () use ($falta): void {
                $congreso = Evento::where('nombre_evento', 'Congreso de Liderazgo (demo)')->first() ?? throw new LogicException($falta);
                $retiro = Evento::where('nombre_evento', 'Retiro de Jóvenes (demo)')->first() ?? throw new LogicException($falta);

                if (ComiteEvento::withTrashed()->where('id_evento', $congreso->getKey())->where('nombre_comite', self::COMITE_MARCA)->exists()) {
                    $this->command?->line('La agenda, los comités y las entradas de demostración ya están: no se toca nada.');

                    return;
                }

                $contrasenas = DB::transaction(function () use ($congreso, $retiro): array {
                    $personas = $this->personas();
                    $contrasenas = $this->usuarios($personas);
                    $this->agenda($congreso, $retiro);
                    $this->contactos($personas);
                    $this->comites($congreso, $retiro, $personas);
                    $this->entradas($congreso, $retiro, $personas);

                    return $contrasenas;
                });

                $this->command?->info('Sembrados en «'.self::ORGANIZACION.'»: usuarios por rol, agenda, contactos, comités, tareas y entradas.');

                foreach ($contrasenas as $usuario => $password) {
                    $this->command?->warn("Contraseña generada de {$usuario} (guardala, no se vuelve a mostrar): {$password}");
                }
            });
        } finally {
            Auth::forgetGuards();
        }
    }

    /**
     * Las doce personas de `InscripcionesDemoSeeder`, con su mismo número.
     *
     * @return array<int, Participante>
     */
    private function personas(): array
    {
        $personas = [];

        foreach (range(1, 12) as $n) {
            $identidad = '00002000000'.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            $personas[$n] = Participante::where('identidad', $identidad)->first()
                ?? throw new LogicException("Falta la persona de demostración con identidad {$identidad}.");
        }

        return $personas;
    }

    /**
     * Un usuario por cada rol que no es el administrador. Si el nombre de usuario ya existe, no se toca.
     *
     * @param  array<int, Participante>  $personas
     * @return array<string, string> las contraseñas generadas; las de `SEED_DEMO_PASSWORD` no se repiten
     */
    private function usuarios(array $personas): array
    {
        $fija = (string) env('SEED_DEMO_PASSWORD', '');
        $generadas = [];

        foreach (self::USUARIOS as [$username, $nombre, $rol, $persona]) {
            if (User::where('username', $username)->exists()) {
                continue;
            }

            $password = $fija !== '' ? $fija : ContrasenaTemporal::generar();
            $vinculo = $persona === null ? null : $personas[$persona]->getKey();

            $usuario = app(UserService::class)->crear([
                'name' => $nombre, 'username' => $username, 'password' => $password,
                'id_participante' => $vinculo !== null && ! User::where('id_participante', $vinculo)->exists() ? $vinculo : null,
            ], [$rol->value]);

            if ($fija === '') {
                $generadas[$username] = $password;

                continue;
            }

            // La eligió quien sembró: no se le pide cambiarla (igual que con el Superadministrador).
            $usuario->password_changed_at = now();
            $usuario->save();
        }

        return $generadas;
    }

    private function agenda(Evento $congreso, Evento $retiro): void
    {
        $actividades = app(ActividadService::class);
        $agregar = fn (Evento $evento, int $dia, string $desde, string $hasta, string $titulo, ?string $expositor, string $lugar) => $actividades->crear($evento, [
            'titulo' => $titulo, 'expositor' => $expositor, 'lugar' => $lugar,
            'fecha_hora_inicio' => $evento->fecha_inicio->copy()->addDays($dia)->setTimeFromTimeString($desde),
            'fecha_hora_fin' => $evento->fecha_inicio->copy()->addDays($dia)->setTimeFromTimeString($hasta),
        ]);

        $agregar($congreso, 0, '08:00', '09:00', 'Acreditación y bienvenida', null, 'Entrada principal');
        $agregar($congreso, 0, '09:00', '11:00', 'Liderazgo que sirve', 'Marta Ríos', 'Salón comunal');
        $agregar($congreso, 0, '14:00', '16:00', 'Taller de trabajo en equipo', 'Jorge Andino', 'Aula 2');
        $agregar($congreso, 1, '15:00', '17:00', 'Clausura y entrega de diplomas', null, 'Salón comunal');
        $agregar($retiro, 0, '07:00', '08:00', 'Salida en bus', null, 'Parque central');
        $agregar($retiro, 0, '10:00', '12:00', 'Dinámicas de integración', 'Equipo de jóvenes', 'Cancha');
        $agregar($retiro, 1, '13:00', '15:00', 'Cierre del retiro', null, 'Capilla');
    }

    /**
     * @param  array<int, Participante>  $personas
     */
    private function contactos(array $personas): void
    {
        foreach ([
            1 => ['Rosa Cruz', 'Madre', '0000-0101'],
            3 => ['Pedro Paz', 'Padre', '0000-0103'],
            11 => ['Elena Osorto', 'Hermana', '0000-0111'],
            12 => ['Mario Ordóñez', 'Tío', '0000-0112'],
        ] as $n => [$nombre, $parentesco, $telefono]) {
            $personas[$n]->contactos()->create(['nombre_contacto' => $nombre, 'parentesco' => $parentesco, 'telefono' => $telefono]);
        }
    }

    /**
     * @param  array<int, Participante>  $personas
     */
    private function comites(Evento $congreso, Evento $retiro, array $personas): void
    {
        $equipos = app(ComiteMiembroService::class);
        $tareas = app(TareaService::class);

        $comite = function (Evento $evento, string $nombre, string $descripcion, array $numeros) use ($equipos, $personas): array {
            $comite = app(ComiteService::class)->crear($evento, ['nombre_comite' => $nombre, 'descripcion' => $descripcion]);
            $miembros = [];

            // El primero de la lista coordina.
            foreach ($numeros as $i => $n) {
                $miembros[$n] = $equipos->agregar($comite, $personas[$n]->getKey(), $i === 0 ? RolComite::COORDINADOR : RolComite::MIEMBRO)->getKey();
            }

            return [$comite, $miembros];
        };

        /** @param  list<int>  $estados  los pasos por los que avanza desde Pendiente */
        $tarea = function (ComiteEvento $comite, ?int $miembro, string $titulo, int $dias, array $estados = []) use ($tareas): void {
            $creada = $tareas->crear($comite, ['titulo' => $titulo, 'fecha_limite' => now()->addDays($dias)->toDateString()], $miembro);

            foreach ($estados as $estado) {
                $creada = $tareas->cambiarEstado($creada, $estado);
            }
        };

        [$logistica, $l] = $comite($congreso, self::COMITE_MARCA, 'Local, sonido y mobiliario.', [2, 3, 4]);
        $tarea($logistica, $l[2], 'Reservar el equipo de sonido', 10, [EstadoTarea::EN_PROCESO, EstadoTarea::COMPLETADA]);
        $tarea($logistica, $l[3], 'Confirmar las sillas y las mesas', 5, [EstadoTarea::EN_PROCESO]);
        $tarea($logistica, $l[3], 'Imprimir la señalización', -3);
        $tarea($logistica, $l[4], 'Cotizar el proyector', 7, [EstadoTarea::CANCELADA]);
        $tarea($logistica, null, 'Comprar extensiones eléctricas', 14);

        [$programa, $p] = $comite($congreso, 'Programa (demo)', 'Expositores y horario.', [1, 5]);
        $tarea($programa, $p[1], 'Confirmar a los expositores', 8, [EstadoTarea::EN_PROCESO]);
        $tarea($programa, $p[5], 'Preparar los diplomas', 20);

        [$alimentacion, $a] = $comite($retiro, 'Alimentación (demo)', 'Comidas y refrigerios del retiro.', [11, 12, 3]);
        $tarea($alimentacion, $a[11], 'Definir el menú', 12, [EstadoTarea::EN_PROCESO, EstadoTarea::COMPLETADA]);
        $tarea($alimentacion, $a[3], 'Cotizar los refrigerios', 15);
    }

    /**
     * Entran algunas de las confirmadas; el resto queda como ausente en el informe.
     *
     * @param  array<int, Participante>  $personas
     */
    private function entradas(Evento $congreso, Evento $retiro, array $personas): void
    {
        foreach ([[$congreso, [1, 2, 4]], [$retiro, [1]]] as [$evento, $numeros]) {
            foreach ($numeros as $n) {
                $inscripcion = Inscripcion::where('id_evento', $evento->getKey())
                    ->where('id_participante', $personas[$n]->getKey())
                    ->where('id_estado_inscripcion', EstadoInscripcion::CONFIRMADA)
                    ->first();

                // Si alguien la canceló a mano, se salta: no es un dato que valga detener la siembra.
                if ($inscripcion !== null) {
                    app(AsistenciaService::class)->registrar($inscripcion, $evento);
                }
            }
        }
    }
}
