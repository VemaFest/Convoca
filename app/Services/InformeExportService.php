<?php

namespace App\Services;

use App\Exceptions\ReglaDeNegocio;
use App\Models\Organizacion;
use App\Services\Informes\HojaDeInforme;
use App\Services\Informes\Informe;
use App\Support\ImagenIncrustada;
use App\Support\Inquilino;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un informe a PDF o a XLSX, con su encabezado (RF-M8-08 y 09): organización y logo, título, filtros, fecha de
 * generación y quién lo generó.
 */
class InformeExportService
{
    /** `dompdf` se queda sin memoria con tablas muy largas; el Excel no tiene este tope. */
    public const PDF_MAX_FILAS = 1000;

    /**
     * @param  array<string, mixed>  $filtros
     *
     * @throws ReglaDeNegocio
     */
    public function exportar(Informe $informe, array $filtros, string $formato): Response
    {
        $consulta = $informe->consulta($filtros) ?? throw new ReglaDeNegocio('Elegí un evento antes de exportar.');

        if ($formato === 'pdf' && (clone $consulta)->toBase()->getCountForPagination() > self::PDF_MAX_FILAS) {
            throw new ReglaDeNegocio('Son demasiadas filas para un PDF: filtrá más o descargalo en Excel.');
        }

        $organizacion = Organizacion::findOrFail(Inquilino::id());
        $datos = [
            'organizacion' => $organizacion->nombre_organizacion,
            'titulo' => $informe->titulo(),
            'filtros' => $informe->descripcion($filtros),
            'fecha' => now()->format('d/m/Y H:i'),
            'usuario' => Auth::user()->name,
            'columnas' => $informe->columnas(),
            'filas' => $consulta->get()->map(fn ($registro) => $informe->fila($registro))->all(),
            'totales' => $informe->totales($filtros),
        ];
        $nombre = str($informe->titulo())->slug().'-'.now()->format('Ymd-Hi');

        return $formato === 'pdf'
            ? Pdf::loadView('informes.pdf', $datos + ['logo' => ImagenIncrustada::dePublico($organizacion->logo_path)])
                ->setPaper('letter', 'landscape')
                ->setOption('isFontSubsettingEnabled', true)
                ->download("{$nombre}.pdf")
            : Excel::download(new HojaDeInforme($this->hoja($datos), $this->logoEnDisco($organizacion)), "{$nombre}.xlsx");
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<int, array<int, string|int|float>>
     */
    private function hoja(array $datos): array
    {
        $encabezado = [[$datos['organizacion']], [$datos['titulo']]];
        foreach ($datos['filtros'] as $etiqueta => $valor) {
            $encabezado[] = [$etiqueta, $valor];
        }
        $encabezado[] = ['Generado', $datos['fecha']];
        $encabezado[] = ['Por', $datos['usuario']];
        // Una fila en blanco separa el encabezado de la tabla. Con `['']`: una fila sin celdas se saltaría.
        $encabezado[] = [''];

        $totales = [];
        foreach ($datos['totales'] as $etiqueta => $valor) {
            $totales[] = [$etiqueta, $valor];
        }

        return [...$encabezado, $datos['columnas'], ...$datos['filas'], ...($totales === [] ? [] : [[''], ...$totales])];
    }

    /** La ruta del logo, si la hoja de cálculo la puede dibujar (WebP no). */
    private function logoEnDisco(Organizacion $organizacion): ?string
    {
        $ruta = $organizacion->logo_path;

        return $ruta !== null && preg_match('/\.(png|jpe?g)$/i', $ruta) && Storage::disk('public')->exists($ruta)
            ? Storage::disk('public')->path($ruta)
            : null;
    }
}
