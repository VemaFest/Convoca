<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Http\Requests\Participante\StoreParticipanteRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

/**
 * Importar participantes desde CSV o Excel (RF-M2-08). Cada fila se da de alta por separado, con las mismas reglas
 * que el formulario y el mismo servicio (así valen el límite del plan y los repetidos): las que sirven entran y las
 * demás se informan con su motivo.
 */
class ImportarParticipantesService
{
    public const MAX_FILAS = 1000;

    public const COLUMNAS = ['nombres', 'apellidos', 'identidad', 'correo_electronico', 'telefono', 'fecha_nacimiento', 'sexo'];

    private const OBLIGATORIAS = ['nombres', 'apellidos', 'sexo'];

    private const ALIAS = ['correo' => 'correo_electronico', 'nombre' => 'nombres', 'apellido' => 'apellidos'];

    private const SEXOS = ['masculino' => 1, 'm' => 1, '1' => 1, 'femenino' => 2, 'f' => 2, '2' => 2];

    public function __construct(private readonly ParticipanteService $participantes) {}

    /**
     * @return array{aceptadas: int, rechazadas: array<int, array{fila: int, nombre: string, errores: array<int, string>}>}
     *
     * @throws ReglaDeNegocio
     */
    public function importar(UploadedFile $archivo): array
    {
        $filas = strtolower($archivo->getClientOriginalExtension()) === 'xlsx' ? $this->deExcel($archivo) : $this->deCsv($archivo);
        $columnas = $this->columnas(array_shift($filas) ?? []);

        $reglas = new StoreParticipanteRequest;
        $aceptadas = 0;
        $rechazadas = [];

        foreach ($filas as $indice => $fila) {
            if (array_filter($fila, fn ($valor) => trim((string) $valor) !== '') === []) {
                continue;
            }

            $datos = $this->datos($columnas, $fila);
            $validacion = Validator::make($datos, $reglas->rules(), $reglas->messages() + ['id_sexo.required' => 'Poné el sexo: Masculino o Femenino.']);
            $errores = [];

            if ($validacion->fails()) {
                $errores = $validacion->errors()->all();
            } else {
                try {
                    $this->participantes->crear($validacion->validated());
                    $aceptadas++;
                } catch (ValidationException $e) {
                    $errores = $e->validator->errors()->all();
                } catch (UniqueConstraintViolationException) {
                    $errores = ['Ya existe un participante con esa identidad o ese correo.'];
                }
            }

            if ($errores !== []) {
                // +2: la primera fila del archivo son los títulos, y se cuenta desde 1.
                $rechazadas[] = ['fila' => $indice + 2, 'nombre' => trim(($datos['nombres'] ?? '').' '.($datos['apellidos'] ?? '')), 'errores' => $errores];
            }
        }

        return ['aceptadas' => $aceptadas, 'rechazadas' => $rechazadas];
    }

    /**
     * @param  array<int, mixed>  $titulos
     * @return array<string, int> columna => posición
     *
     * @throws ReglaDeNegocio
     */
    private function columnas(array $titulos): array
    {
        $columnas = [];
        foreach ($titulos as $posicion => $titulo) {
            $nombre = Str::of((string) $titulo)->ascii()->lower()->trim()->replace([' ', '-'], '_')->toString();
            $nombre = self::ALIAS[$nombre] ?? $nombre;
            if (in_array($nombre, self::COLUMNAS, true)) {
                $columnas[$nombre] = $posicion;
            }
        }

        $faltan = array_diff(self::OBLIGATORIAS, array_keys($columnas));
        if ($faltan !== []) {
            throw new ReglaDeNegocio('La primera fila tiene que llevar los títulos de las columnas. Faltan: '.implode(', ', $faltan).'.');
        }

        return $columnas;
    }

    /**
     * @param  array<string, int>  $columnas
     * @param  array<int, mixed>  $fila
     * @return array<string, mixed>
     */
    private function datos(array $columnas, array $fila): array
    {
        $datos = [];
        foreach ($columnas as $columna => $posicion) {
            $valor = $fila[$posicion] ?? null;
            // Excel entrega números: como texto, y sin notación científica si vienen como flotantes.
            if ((is_int($valor) || is_float($valor)) && $columna !== 'fecha_nacimiento') {
                $valor = number_format($valor, 0, '', '');
            }
            $valor = is_string($valor) ? trim($valor) : $valor;
            $datos[$columna] = $valor === '' ? null : $valor;
        }

        $sexo = Str::lower((string) ($datos['sexo'] ?? ''));
        $datos['id_sexo'] = self::SEXOS[$sexo] ?? ($sexo === '' ? null : $sexo);
        unset($datos['sexo']);

        if (isset($datos['fecha_nacimiento'])) {
            $datos['fecha_nacimiento'] = $this->fecha($datos['fecha_nacimiento']);
        }

        return $datos;
    }

    /** Acepta 2008-05-31, 31/05/2008 y la fecha nativa de Excel. Lo demás se deja igual y lo rechaza la validación. */
    private function fecha(mixed $valor): string
    {
        if (is_int($valor) || is_float($valor)) {
            return Date::excelToDateTimeObject($valor)->format('Y-m-d');
        }

        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', (string) $valor, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return (string) $valor;
    }

    /**
     * @return array<int, array<int, mixed>>
     *
     * @throws ReglaDeNegocio
     */
    private function deCsv(UploadedFile $archivo): array
    {
        $texto = (string) $archivo->get();

        // El Excel en español guarda el CSV en Windows-1252 y con «;».
        if (! mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
        $separador = substr_count(strtok($texto, "\r\n") ?: '', ';') > substr_count(strtok($texto, "\r\n") ?: '', ',') ? ';' : ',';

        $memoria = fopen('php://temp', 'r+');
        fwrite($memoria, $texto);
        rewind($memoria);

        $filas = [];
        while (($fila = fgetcsv($memoria, null, $separador, '"', '')) !== false) {
            $filas[] = $fila;
            $this->noPasarDelMaximo(count($filas) - 1);
        }
        fclose($memoria);

        return $filas;
    }

    /**
     * @return array<int, array<int, mixed>>
     *
     * @throws ReglaDeNegocio
     */
    private function deExcel(UploadedFile $archivo): array
    {
        try {
            $lector = IOFactory::createReader('Xlsx');
            // El tamaño de la hoja se mira antes de cargarla: un archivo chico puede declarar millones de celdas.
            $this->noPasarDelMaximo($lector->listWorksheetInfo($archivo->getRealPath())[0]['totalRows'] - 1);
            $lector->setReadDataOnly(true);

            return $lector->load($archivo->getRealPath())->getSheet(0)->toArray(null, false, false);
        } catch (ReglaDeNegocio $e) {
            throw $e;
        } catch (Throwable) {
            throw new ReglaDeNegocio('No se pudo leer el archivo. Guardalo de nuevo como .xlsx o .csv.');
        }
    }

    /**
     * @throws ReglaDeNegocio
     */
    private function noPasarDelMaximo(int $filas): void
    {
        if ($filas > self::MAX_FILAS) {
            throw new ReglaDeNegocio('El archivo pasa de '.self::MAX_FILAS.' filas: partilo en varios.');
        }
    }
}
