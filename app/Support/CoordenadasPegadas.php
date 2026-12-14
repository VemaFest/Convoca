<?php

namespace App\Support;

/**
 * Parte lo que se pega desde Google Maps en latitud y longitud. Es un auxiliar de entrada del formulario de
 * sede: no se guarda. No valida rangos (lo hacen las reglas de la sede) y no le pide nada a Google.
 *
 * `resources/js/coordenadas-pegadas.js` repite estas formas para llenar los campos mientras se pega: un cambio
 * acá se hace también allá.
 */
final class CoordenadasPegadas
{
    private const NUMERO = '(-?\d{1,3}(?:\.\d+)?)';

    /**
     * @return array{latitud: string, longitud: string}|null null si no se reconoce
     */
    public static function partir(string $texto): ?array
    {
        $texto = trim($texto);

        // El par suelto exige decimales en los dos: «14,07» es una coma decimal, no un par.
        if (preg_match('/^(-?\d{1,3}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)$/', $texto, $par)) {
            return self::par($par);
        }

        $url = self::enlaceDeMaps($texto);

        if ($url === null) {
            return null;
        }

        $ruta = rawurldecode($url['path'] ?? '');

        // En un enlace de lugar, `!3d…!4d…` es el marcador; `@…` es solo el centro de la vista. Manda el marcador.
        if (preg_match_all('/!3d'.self::NUMERO.'!4d'.self::NUMERO.'/', $ruta, $marcadores, PREG_SET_ORDER)) {
            return self::par(end($marcadores));
        }

        parse_str($url['query'] ?? '', $consulta);

        foreach (['q', 'query'] as $clave) {
            if (is_string($consulta[$clave] ?? null) && preg_match('/^\s*'.self::NUMERO.'\s*,\s*'.self::NUMERO.'\s*$/', $consulta[$clave], $par)) {
                return self::par($par);
            }
        }

        if (preg_match('#/@'.self::NUMERO.','.self::NUMERO.'(?=[,/]|$)#', $ruta, $par)) {
            return self::par($par);
        }

        return null;
    }

    /**
     * El nombre del lugar que trae un enlace de Google Maps (`/maps/place/El+Nombre/…`), o null si no trae uno: el
     * par suelto, un enlace sin lugar, o un «lugar» que solo son coordenadas en grados.
     */
    public static function nombre(string $texto): ?string
    {
        $url = self::enlaceDeMaps(trim($texto));

        if ($url === null || ! preg_match('#^/maps/place/([^/@]+)#', $url['path'] ?? '', $lugar)) {
            return null;
        }

        $nombre = trim(urldecode($lugar[1]));

        if ($nombre === '' || str_contains($nombre, '°') || preg_match('/^'.self::NUMERO.'\s*,\s*'.self::NUMERO.'$/', $nombre)) {
            return null;
        }

        return mb_substr($nombre, 0, 150);
    }

    /** El enlace del botón «Compartir»: no trae las coordenadas. */
    public static function esEnlaceCorto(string $texto): bool
    {
        return (bool) preg_match('#^\s*(https?://)?(maps\.app\.goo\.gl|goo\.gl/maps)(/|\?|\s*$)#i', $texto);
    }

    /**
     * @return array{path?: string, query?: string}|null las partes de la URL, solo si es de Google Maps
     */
    private static function enlaceDeMaps(string $texto): ?array
    {
        $url = parse_url(preg_match('#^https?://#i', $texto) ? $texto : 'https://'.$texto);

        if (! is_array($url) || ! preg_match('/^(www\.|maps\.)?google\.(com(\.[a-z]{2})?|co\.[a-z]{2}|[a-z]{2})$/i', $url['host'] ?? '')) {
            return null;
        }

        return $url;
    }

    /**
     * @param  array<int, string>  $grupos
     * @return array{latitud: string, longitud: string}
     */
    private static function par(array $grupos): array
    {
        return ['latitud' => $grupos[1], 'longitud' => $grupos[2]];
    }
}
