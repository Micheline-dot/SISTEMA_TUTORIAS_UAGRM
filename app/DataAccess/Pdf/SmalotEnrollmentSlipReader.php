<?php

namespace App\DataAccess\Pdf;

use App\Business\Horarios\Contracts\EnrollmentSlipReader;
use App\Business\Horarios\Exceptions\InvalidAcademicSchedule;
use Smalot\PdfParser\Parser;

/**
 * (+) CU29: lee la tabla "HORARIO | Lun | Mar | Mie | Jue | Vie | Sab" de la
 * boleta de inscripción de la UAGRM (PDF impreso desde inscripcion.uagrm.edu.bo).
 *
 * El texto extraído de un PDF pierde las columnas, por eso se usan las
 * coordenadas de cada fragmento: las filas se agrupan por su Y y cada celda
 * se asigna al día cuya cabecera está a su derecha más cercana (en una tabla
 * HTML la celda empieza en el borde izquierdo de su columna y la cabecera está
 * centrada, así que la celda nunca queda a la derecha del centro de su cabecera).
 * Solo se extraen día, horas y sigla de la materia; los datos personales de la
 * boleta (nombre, registro) se ignoran y el archivo no se guarda.
 */
final class SmalotEnrollmentSlipReader implements EnrollmentSlipReader
{
    private const ROW_TOLERANCE = 2.0;

    /** Distancia aproximada entre el inicio del rótulo del día y el centro de su columna. */
    private const HEADER_HALF_WIDTH = 10.0;

    private const DAYS = ['lun' => 1, 'mar' => 2, 'mie' => 3, 'jue' => 4, 'vie' => 5, 'sab' => 6];

    public function read(string $path): array
    {
        try {
            $pages = (new Parser())->parseFile($path)->getPages();
        } catch (\Throwable) {
            throw new InvalidAcademicSchedule('No se pudo leer el PDF. Sube la boleta de inscripción tal como la descargas del sistema de la UAGRM.');
        }

        $columns = null;
        $periods = [];
        foreach ($pages as $page) {
            try {
                $fragments = $page->getDataTm();
            } catch (\Throwable) {
                continue;
            }

            foreach ($this->rows($fragments) as $row) {
                $header = $this->headerColumns($row);
                if ($header !== null) {
                    $columns = $header;

                    continue;
                }
                if ($columns === null) {
                    continue;
                }

                $text = implode('', array_column($row, 'text'));
                if (preg_match('/(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})/', $text, $t) !== 1) {
                    continue;
                }
                $start = sprintf('%02d:%s', (int) $t[1], $t[2]);
                $end = sprintf('%02d:%s', (int) $t[3], $t[4]);

                foreach ($this->cells($row, $columns) as $day => $cellText) {
                    $subject = $this->subject($cellText);
                    if ($subject !== null) {
                        $periods[] = ['day' => $day, 'startTime' => $start, 'endTime' => $end, 'subject' => $subject];
                    }
                }
            }
        }

        if ($columns === null) {
            throw new InvalidAcademicSchedule('El PDF no parece una boleta de inscripción: no tiene la tabla de horario (Lun, Mar, Mie, Jue, Vie, Sab).');
        }

        return $periods;
    }

    /**
     * @param  list<array{0: array<int, mixed>, 1: string}>  $fragments
     * @return list<list<array{x: float, text: string}>> filas de arriba a abajo, fragmentos de izquierda a derecha
     */
    private function rows(array $fragments): array
    {
        $rows = [];
        foreach ($fragments as [$tm, $text]) {
            $text = (string) $text;
            if (trim($text) === '' && $text !== ' ') {
                continue;
            }
            $x = (float) ($tm[4] ?? 0);
            $y = (float) ($tm[5] ?? 0);
            foreach ($rows as $i => $row) {
                if (abs($row['y'] - $y) <= self::ROW_TOLERANCE) {
                    $rows[$i]['items'][] = ['x' => $x, 'text' => $text];

                    continue 2;
                }
            }
            $rows[] = ['y' => $y, 'items' => [['x' => $x, 'text' => $text]]];
        }

        usort($rows, fn (array $a, array $b) => $b['y'] <=> $a['y']);

        return array_map(function (array $row): array {
            usort($row['items'], fn (array $a, array $b) => $a['x'] <=> $b['x']);

            return $row['items'];
        }, $rows);
    }

    /**
     * Si la fila es la cabecera de la tabla devuelve la X de cada día.
     *
     * @param  list<array{x: float, text: string}>  $row
     * @return array<int, float>|null día => x del rótulo
     */
    private function headerColumns(array $row): ?array
    {
        // Texto unido con el índice del fragmento de cada byte, para ubicar la X de cada rótulo.
        $joined = '';
        $owner = [];
        foreach ($row as $i => $item) {
            $text = $this->fold($item['text']);
            $joined .= $text;
            $owner = array_merge($owner, array_fill(0, strlen($text), $i));
        }

        if (preg_match_all('/lun|mar|mie|jue|vie|sab/', $joined, $matches, PREG_OFFSET_CAPTURE) < 4) {
            return null;
        }

        $columns = [];
        foreach ($matches[0] as [$name, $offset]) {
            $day = self::DAYS[$name];
            if (! isset($columns[$day])) {
                $fragment = $owner[$offset];
                $start = array_search($fragment, $owner, true);
                $columns[$day] = $row[$fragment]['x'] + ($offset - $start) * 5.0;
            }
        }

        if (! isset($columns[1], $columns[2], $columns[4]) || ! str_contains($joined, 'horario')) {
            return null;
        }
        asort($columns);

        return $columns;
    }

    /**
     * Agrupa los fragmentos de la fila por día.
     *
     * @param  list<array{x: float, text: string}>  $row
     * @param  array<int, float>  $columns
     * @return array<int, string>
     */
    private function cells(array $row, array $columns): array
    {
        $cells = [];
        $lastDay = array_key_last($columns);
        foreach ($row as $item) {
            $target = $lastDay;
            foreach ($columns as $day => $x) {
                if ($x + self::HEADER_HALF_WIDTH >= $item['x']) {
                    $target = $day;
                    break;
                }
            }
            $cells[$target] = ($cells[$target] ?? '').$item['text'];
        }

        return $cells;
    }

    /** "MAT103 - M2" (sigla y grupo) o solo la sigla. */
    private function subject(string $cell): ?string
    {
        if (preg_match('/([A-Z]{2,4}\d{3}[A-Z]?)\s*-\s*([A-Z0-9]{1,4})\b/u', $cell, $m) === 1) {
            return $m[1].' - '.$m[2];
        }
        if (preg_match('/[A-Z]{2,4}\d{3}[A-Z]?/u', $cell, $m) === 1) {
            return $m[0];
        }

        return null;
    }

    /** Minúsculas sin tildes (Mié → mie, Sáb → sab, HORARIO → horario). */
    private function fold(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');

        return strtr($text, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
    }
}
