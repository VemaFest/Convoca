<?php

namespace Database\Seeders;

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\EstadoInscripcionService;
use App\Services\EventoEstadoService;
use App\Services\EventoService;
use App\Services\InscripcionService;
use App\Services\PagoService;
use App\Services\ParticipanteService;
use App\Services\SedeService;
use App\Services\TipoEventoService;
use App\Support\Inquilino;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Datos de demostración del módulo 3, dentro de `demo-estandar`: 2 eventos, 12 participantes, 16 inscripciones y
 * 10 pagos (uno anulado), con cupo lleno, lista de espera y los cuatro estados de pago.
 *
 * NO forma parte de `DatabaseSeeder`: se pide con `php artisan db:seed --class=InscripcionesDemoSeeder`, después de
 * `OrganizacionesDemoSeeder`. No corre en producción. Entra por los mismos servicios que la aplicación, así que
 * cupo, lista de espera y saldo salen de las reglas de verdad. Es todo o nada, y si el primer evento ya existe (aun
 * en la papelera) no toca nada. Las personas son inventadas.
 */
class InscripcionesDemoSeeder extends Seeder
{
    private const ORGANIZACION = 'demo-estandar';

    private const CONGRESO = 'Congreso de Liderazgo (demo)';

    private const RETIRO = 'Retiro de Jóvenes (demo)';

    /** @var list<array{string, string, int}> nombres, apellidos y sexo */
    private const PERSONAS = [
        ['María José', 'Cruz', 2], ['Carlos', 'Mejía', 1], ['Ana Lucía', 'Paz', 2], ['José Manuel', 'Flores', 1],
        ['Karla', 'Hernández', 2], ['Luis Fernando', 'Zelaya', 1], ['Gabriela', 'Núñez', 2], ['Óscar', 'Martínez', 1],
        ['Sofía', 'Aguilar', 2], ['Daniel', 'Banegas', 1], ['Valeria', 'Osorto', 2], ['Kevin', 'Ordóñez', 1],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new LogicException('InscripcionesDemoSeeder crea datos de demostración y no corre en producción.');
        }

        $organizacion = Organizacion::where('slug', self::ORGANIZACION)->first()
            ?? throw new LogicException('Falta la organización de demostración: ejecutá `php artisan db:seed --class=OrganizacionesDemoSeeder` primero.');
        $admin = User::where('id_organizacion', $organizacion->id_organizacion)->orderBy('id')->firstOrFail();

        Auth::setUser($admin);

        try {
            Inquilino::como($organizacion, function (): void {
                if (Evento::withTrashed()->where('nombre_evento', self::CONGRESO)->exists()) {
                    $this->command?->line('Los datos de demostración del módulo 3 ya están: no se toca nada.');

                    return;
                }

                DB::transaction(fn () => $this->sembrar());

                $this->command?->info('Módulo 3 sembrado en «'.self::ORGANIZACION.'»: 2 eventos, 12 participantes, 16 inscripciones y 10 pagos.');
            });
        } finally {
            Auth::forgetGuards();
        }
    }

    private function sembrar(): void
    {
        $tipo = app(TipoEventoService::class)->crear(['nombre_tipo_evento' => 'Demostración']);
        $sede = app(SedeService::class)->crear(['nombre_sede' => 'Salón comunal (demo)', 'direccion' => 'Choluteca']);
        $evento = fn (string $nombre, string $inicio, string $fin, string $costo, int $cupo): Evento => app(EventoEstadoService::class)->cambiar(
            app(EventoService::class)->crear([
                'nombre_evento' => $nombre, 'id_tipo_evento' => $tipo->getKey(), 'id_sede' => $sede->getKey(),
                'fecha_inicio' => $inicio, 'fecha_fin' => $fin, 'costo' => $costo, 'cupo' => $cupo,
            ]),
            EstadoEvento::ABIERTO,
        );
        $congreso = $evento(self::CONGRESO, '2027-03-12 08:00', '2027-03-13 17:00', '500.00', 6);
        $retiro = $evento(self::RETIRO, '2027-04-17 07:00', '2027-04-18 15:00', '0.00', 30);

        $personas = [];
        foreach (self::PERSONAS as $i => [$nombres, $apellidos, $sexo]) {
            $numero = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $personas[$i + 1] = app(ParticipanteService::class)->crear([
                'nombres' => $nombres, 'apellidos' => $apellidos, 'id_sexo' => $sexo,
                'identidad' => "00002000000{$numero}", 'correo_electronico' => "persona{$numero}@demo.test",
                'telefono' => "0000-00{$numero}",
            ]);
        }

        $inscribir = fn (Evento $en, Participante $quien): Inscripcion => app(InscripcionService::class)->inscribir($en, $quien, []);
        $estados = app(EstadoInscripcionService::class);

        // Congreso: siete antes de confirmar; con seis confirmadas se llena y las siguientes van a la lista de espera.
        $c = [];
        foreach (range(1, 7) as $n) {
            $c[$n] = $inscribir($congreso, $personas[$n]);
        }
        foreach (range(1, 6) as $n) {
            $estados->cambiar($c[$n], EstadoInscripcion::CONFIRMADA);
        }
        foreach (range(8, 10) as $n) {
            $c[$n] = $inscribir($congreso, $personas[$n]);
        }
        $estados->cambiar($c[9], EstadoInscripcion::CANCELADA);
        app(InscripcionService::class)->exonerar($c[8], 'Beca completa (demostración).');

        // Retiro, sin costo.
        foreach ([1, 2, 3, 4, 11, 12] as $n) {
            $inscripcion = $inscribir($retiro, $personas[$n]);

            if ($n <= 2) {
                $estados->cambiar($inscripcion, EstadoInscripcion::CONFIRMADA);
            }
        }

        // Pagos del Congreso: pagadas (1, 2 y 5), parciales (3 y 4), un abono de quien sigue Pendiente (7) y uno anulado (6).
        $pagos = app(PagoService::class);
        $pagar = fn (int $n, string $monto, int $metodo = 1) => $pagos->registrar($c[$n]->refresh(), [
            'monto' => $monto, 'fecha_pago' => now()->toDateString(), 'id_metodo_pago' => $metodo, 'referencia' => "DEMO-{$n}",
        ]);
        $pagar(1, '500.00');
        $pagar(2, '250.00');
        $pagar(2, '250.00', 2);
        $pagar(3, '200.00');
        $pagar(3, '100.00');
        $pagar(4, '150.00', 2);
        $pagar(4, '100.00');
        $pagar(5, '500.00', 2);
        $pagos->anular($pagar(6, '300.00'));
        $pagar(7, '50.00');
    }
}
