<?php

namespace App\Services\Informes;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

/**
 * El informe como hoja de cálculo. Todo texto entra como texto: un nombre que empiece con «=» no puede convertirse en
 * fórmula al abrir el archivo, y una identidad con cero adelante no pierde el cero.
 */
class HojaDeInforme extends DefaultValueBinder implements FromArray, ShouldAutoSize, WithCustomValueBinder, WithDrawings
{
    /**
     * @param  array<int, array<int, string|int|float>>  $filas
     */
    public function __construct(private array $filas, private ?string $logo) {}

    public function array(): array
    {
        return $this->filas;
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function drawings(): array
    {
        if ($this->logo === null) {
            return [];
        }

        $dibujo = new Drawing;
        $dibujo->setPath($this->logo);
        $dibujo->setHeight(48);
        $dibujo->setCoordinates('H1');

        return [$dibujo];
    }
}
