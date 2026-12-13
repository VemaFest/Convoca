<?php

namespace App\Enums;

/**
 * En qué termina una lectura en la puerta (ERS §6.6). El valor es el `resultado` de la API; el tono es el del aviso.
 */
enum ResultadoEntrada: string
{
    case Ok = 'ok';
    case YaRegistrado = 'ya_registrado';
    case NoEncontrado = 'no_encontrado';
    case OtroEvento = 'otro_evento';
    case EventoSinEntrada = 'evento_sin_entrada';
    case NoConfirmada = 'no_confirmada';

    public function titulo(): string
    {
        return match ($this) {
            self::Ok => 'Entrada registrada',
            self::YaRegistrado => 'Ya registró entrada',
            self::NoEncontrado => 'Código no válido',
            self::OtroEvento => 'Gafete de otro evento',
            self::EventoSinEntrada => 'No se registran entradas',
            self::NoConfirmada => 'No puede entrar',
        };
    }

    public function tono(): string
    {
        return match ($this) {
            self::Ok => 'success',
            self::YaRegistrado => 'warning',
            self::NoEncontrado, self::OtroEvento, self::EventoSinEntrada, self::NoConfirmada => 'danger',
        };
    }
}
