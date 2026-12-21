<?php

namespace App\Services;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExcelExportHelper
{
    /**
     * Convert JSON data to Excel base64 string
     *
     * @param array  $data         Array of associative arrays (rows)
     * @param array  $columns      [ ['key' => 'name', 'label' => 'Full Name'], ... ]
     * @param array  $infoRows     [ ['label' => 'Period', 'value' => '2025-01-01 to 2025-12-31'], ... ]
     * @param string $sheetTitle   Sheet name
     * @return string              Base64 encoded xlsx
     */
    public static function toBase64(
        array $data,
        array $columns,
        array $infoRows = [],
        string $sheetTitle = 'Export'
    ): string {
        return self::sheetsToBase64([
            ['title' => $sheetTitle, 'data' => $data, 'columns' => $columns, 'info' => $infoRows],
        ]);
    }

    /**
     * Several sheets in one workbook. Each sheet:
     *   [
     *     'title'   => 'By Day',
     *     'data'    => [...rows],
     *     'columns' => [['key' => 'amount', 'label' => 'Amount', 'format' => '#,##0'], ...],
     *     'info'    => [['label' => 'Month', 'value' => '11/2026'], ...],   // optional
     *     'totals'  => ['date' => 'Total', 'amount' => 123456],               // optional, bold last row
     *   ]
     * A column's optional 'format' is an Excel number format ('#,##0' for riel).
     */
    public static function sheetsToBase64(array $sheets): string
    {
        $spreadsheet = new Spreadsheet();
        foreach (array_values($sheets) as $i => $def) {
            $sheet = $i === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            // Excel sheet names: max 31 chars, no []:*?/\
            $sheet->setTitle(mb_substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $def['title'] ?? 'Sheet' . ($i + 1)), 0, 31));
            self::fillSheet($sheet, $def['data'] ?? [], $def['columns'] ?? [], $def['info'] ?? [], $def['totals'] ?? null);
        }
        $spreadsheet->setActiveSheetIndex(0);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return base64_encode($content);
    }

    private static function fillSheet(Worksheet $sheet, array $data, array $columns, array $infoRows, ?array $totals): void
    {
        $currentRow = 1;

        // ── Info rows at the top ──────────────────────────────────────────────
        foreach ($infoRows as $info) {
            $label = $info['label'] ?? '';
            $value = $info['value'] ?? '';

            $sheet->setCellValue("A{$currentRow}", $label);
            $sheet->setCellValue("B{$currentRow}", $value);

            $sheet->getStyle("A{$currentRow}")->applyFromArray([
                'font' => ['bold' => true, 'color' => ['argb' => 'FF374151']],
            ]);
            $sheet->getStyle("B{$currentRow}")->applyFromArray([
                'font' => ['color' => ['argb' => 'FF6B7280']],
            ]);

            $currentRow++;
        }

        // blank spacer row after info block
        if (!empty($infoRows)) {
            $currentRow++;
        }

        // ── Header row ────────────────────────────────────────────────────────
        $headerRow = $currentRow;
        $colIndex  = 1;

        foreach ($columns as $col) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $col['label'] ?? $col['key']);

            $sheet->getStyle("{$colLetter}{$headerRow}")->applyFromArray([
                'font' => [
                    'bold'  => true,
                    'color' => ['argb' => 'FFFFFFFF'],
                    'size'  => 11,
                ],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1E40AF'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['argb' => 'FFBFDBFE'],
                    ],
                ],
            ]);

            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
            $colIndex++;
        }

        $currentRow++;

        // ── Data rows ─────────────────────────────────────────────────────────
        foreach ($data as $rowIndex => $rowData) {
            $colIndex  = 1;
            $isEvenRow = $rowIndex % 2 === 0;

            foreach ($columns as $col) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $value     = self::resolveValue($rowData, $col['key']);

                $sheet->setCellValue("{$colLetter}{$currentRow}", $value);

                $sheet->getStyle("{$colLetter}{$currentRow}")->applyFromArray([
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => $isEvenRow ? 'FFFFFFFF' : 'FFEFF6FF'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['argb' => 'FFE2E8F0'],
                        ],
                    ],
                ]);

                $colIndex++;
            }

            $currentRow++;
        }

        // ── Totals row ────────────────────────────────────────────────────────
        if ($totals) {
            $colIndex = 1;
            foreach ($columns as $col) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                if (array_key_exists($col['key'], $totals)) {
                    $sheet->setCellValue("{$colLetter}{$currentRow}", $totals[$col['key']]);
                }
                $sheet->getStyle("{$colLetter}{$currentRow}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDBEAFE']],
                    'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF1E40AF']]],
                ]);
                $colIndex++;
            }
            $currentRow++;
        }

        // ── Number formats (e.g. '#,##0' for riel) ────────────────────────────
        $colIndex = 1;
        foreach ($columns as $col) {
            if (!empty($col['format']) && $currentRow - 1 > $headerRow) {
                $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                $sheet->getStyle("{$colLetter}" . ($headerRow + 1) . ":{$colLetter}" . ($currentRow - 1))
                    ->getNumberFormat()->setFormatCode($col['format']);
            }
            $colIndex++;
        }

        // ── Auto-fit row height ───────────────────────────────────────────────
        $sheet->getRowDimension($headerRow)->setRowHeight(22);
    }

    /**
     * Resolve dot-notation key from row data  e.g. 'created_by.name'
     */
    private static function resolveValue(array $row, string $key): mixed
    {
        if (str_contains($key, '.')) {
            $parts = explode('.', $key);
            $value = $row;
            foreach ($parts as $part) {
                $value = is_array($value) ? ($value[$part] ?? null) : null;
            }
            return $value ?? '';
        }

        return $row[$key] ?? '';
    }
}