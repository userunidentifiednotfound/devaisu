<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Data export. Uses PhpSpreadsheet for real .xlsx files, otherwise CSV.
 */
final class Spreadsheet
{
    /**
     * @param array<int, string> $headers
     * @param array<int, array<int, mixed>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): void
    {
        $base = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'export';

        if (class_exists('PhpOffice\\PhpSpreadsheet\\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->fromArray($headers, null, 'A1');
            $sheet->fromArray($rows, null, 'A2');
            foreach (range(1, max(1, count($headers))) as $index) {
                $sheet->getColumnDimensionByColumn($index)->setAutoSize(true);
            }
            $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
            foreach (['A1:' . $sheet->getHighestColumn() . '1'] as $range) {
                $sheet->getStyle($range)->getFill()
                    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('FFF1E6');
            }

            if (!headers_sent()) {
                header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
                header('Content-Disposition: attachment; filename="' . $base . '.xlsx"');
                header('Cache-Control: max-age=0');
            }
            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
            return;
        }

        error_log('[AISU] PhpSpreadsheet unavailable; exporting CSV instead of ' . $base . '.xlsx');
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $base . '.csv"');
            header('X-AISU-Export-Fallback: csv');
        }
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, array_map(static fn ($cell) => is_scalar($cell) || $cell === null ? (string) $cell : json_encode($cell), $row));
        }
        fclose($out);
    }
}
