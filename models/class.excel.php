<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class FYExcel
{
    private $spreadsheet;
    private $sheet;
    private $filename;

    // --------------------------------------------------
    // CONSTRUCTOR
    // --------------------------------------------------
    public function __construct($filename = '')
    {
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet();
        $this->filename = $filename;
    }

    // --------------------------------------------------
    // HOJA
    // --------------------------------------------------
    public function getSheet()
    {
        return $this->sheet;
    }

    public function setTitle($title)
    {
        $title = preg_replace('/[\\\\\/?*\[\]:]/', '', (string) $title);
        $title = trim($title);

        if ($title === '') {
            $title = 'Reporte';
        }

        $this->sheet->setTitle(substr($title, 0, 31));

        return $this;
    }

    public function mergeCells($range)
    {
        $this->sheet->mergeCells($range);

        return $this;
    }

    public function freezePane($cell)
    {
        $this->sheet->freezePane($cell);

        return $this;
    }

    // --------------------------------------------------
    // ENCABEZADOS
    // --------------------------------------------------
    public function setHeaders(array $headers, $row = 1)
    {
        if (empty($headers)) {
            return $this;
        }

        $row = (int) $row;

        if ($row < 1) {
            throw new InvalidArgumentException('Fila de encabezados inválida.');
        }

        $this->sheet->fromArray($headers, null, 'A' . $row);

        $lastColumn = $this->getColumnLetter(count($headers));

        $range = "A{$row}:{$lastColumn}{$row}";

        $this->applyStyle($range, [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '003152'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        return $this;
    }

    // --------------------------------------------------
    // DATOS
    // --------------------------------------------------
    public function addRow(array $data, $row)
    {
        $row = (int) $row;

        if ($row < 1) {
            throw new InvalidArgumentException('Número de fila inválido.');
        }

        if (!empty($data)) {
            $this->sheet->fromArray($data, null, 'A' . $row);
        }

        return $this;
    }

    public function setCell($cell, $value)
    {
        $this->sheet->setCellValue($cell, $value);

        return $this;
    }

    // --------------------------------------------------
    // ESTILOS GENERALES
    // --------------------------------------------------
    public function applyStyle($range, array $styles)
    {
        $this->sheet->getStyle($range)->applyFromArray($styles);

        return $this;
    }

    public function setBold($range, $bold = true)
    {
        $this->sheet->getStyle($range)
            ->getFont()
            ->setBold($bold);

        return $this;
    }

    public function setFontSize($range, $size)
    {
        $this->sheet->getStyle($range)
            ->getFont()
            ->setSize($size);

        return $this;
    }

    public function setFontColor($range, $color)
    {
        $this->sheet->getStyle($range)
            ->getFont()
            ->getColor()
            ->setRGB($color);

        return $this;
    }

    public function setAlignment($range, $alignment)
    {
        $this->sheet->getStyle($range)
            ->getAlignment()
            ->setHorizontal($alignment);

        return $this;
    }

    public function setVerticalAlignment($range, $alignment)
    {
        $this->sheet->getStyle($range)
            ->getAlignment()
            ->setVertical($alignment);

        return $this;
    }

    public function setNumberFormat($range, $format)
    {
        $this->sheet->getStyle($range)
            ->getNumberFormat()
            ->setFormatCode($format);

        return $this;
    }

    public function setBorders($range, $style = Border::BORDER_THIN, $color = 'D9E2EC')
    {
        $this->sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => $style,
                    'color' => ['rgb' => $color],
                ],
            ],
        ]);

        return $this;
    }

    // --------------------------------------------------
    // FILAS Y COLUMNAS
    // --------------------------------------------------
    public function setRowHeight($row, $height)
    {
        $this->sheet->getRowDimension((int) $row)
            ->setRowHeight($height);

        return $this;
    }

    public function setColumnWidth($column, $width)
    {
        $this->sheet->getColumnDimension($column)
            ->setWidth($width);

        return $this;
    }

    public function autoSize($columns)
    {
        if (!is_array($columns)) {
            $columns = [$columns];
        }

        foreach ($columns as $column) {
            $this->sheet->getColumnDimension($column)
                ->setAutoSize(true);
        }

        return $this;
    }

    // --------------------------------------------------
    // FILTROS
    // --------------------------------------------------
    public function setAutoFilter($range)
    {
        $this->sheet->setAutoFilter($range);

        return $this;
    }

    // --------------------------------------------------
    // UTILIDADES INTERNAS
    // --------------------------------------------------
    private function getColumnLetter($number)
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($number);
    }

    private function sanitizeFilename($filename)
    {
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $filename);

        $filename = trim($filename, '_');

        if ($filename === '') {
            $filename = 'Reporte_' . date('Y-m-d_H-i-s');
        }

        if (strtolower(substr($filename, -5)) !== '.xlsx') {
            $filename .= '.xlsx';
        }

        return $filename;
    }

    // --------------------------------------------------
    // DESCARGAR EXCEL
    // --------------------------------------------------
    public function download($filename = null)
    {
        $filename = $filename ?: $this->filename;

        if (empty($filename)) {
            $filename = 'Reporte_' . date('Y-m-d_H-i-s');
        }

        $filename = $this->sanitizeFilename($filename);

        if (headers_sent($file, $line)) {
            throw new RuntimeException(
                "Los encabezados HTTP ya fueron enviados en {$file}, línea {$line}."
            );
        }

        $writer = new Xlsx($this->spreadsheet);

        // Limpiar buffers de salida
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Pragma: public');
        header('Expires: 0');

        $writer->save('php://output');

        $this->spreadsheet->disconnectWorksheets();

        exit;
    }
}
