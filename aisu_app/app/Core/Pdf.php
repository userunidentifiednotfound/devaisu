<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * PDF rendering through Dompdf. When Dompdf is unavailable the HTML is shown
 * with a print stylesheet so the feature still works (and the limitation is
 * logged rather than faked).
 */
final class Pdf
{
    public static function available(): bool
    {
        return class_exists('Dompdf\\Dompdf');
    }

    public static function output(string $html, string $filename, bool $download = true, array $options = []): void
    {
        $filename = Security::sanitizeFilename($filename);
        if (!str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        if (self::available()) {
            $dompdf = new \Dompdf\Dompdf([
                'isRemoteEnabled'      => false,
                'isHtml5ParserEnabled' => true,
                'defaultFont'          => 'DejaVu Sans',
                'chroot'               => APP_ROOT,
            ]);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper($options['paper'] ?? 'A4', $options['orientation'] ?? 'portrait');
            $dompdf->render();
            $dompdf->stream($filename, ['Attachment' => $download]);
            return;
        }

        error_log('[AISU] Dompdf unavailable; serving printable HTML for ' . $filename);
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
            header('X-AISU-Pdf-Fallback: 1');
        }
        echo '<!doctype html><html><head><meta charset="utf-8"><title>' . e($filename) . '</title>'
            . '<style>@page{size:A4;margin:12mm}body{font-family:Georgia,serif;margin:0}'
            . '.pdf-notice{background:#FFF1E6;color:#A64B12;padding:10px 16px;font:12px/1.5 sans-serif;'
            . 'text-align:center}@media print{.pdf-notice{display:none}}</style></head><body>'
            . '<div class="pdf-notice">PDF library (Dompdf) is not installed. Use your browser\'s '
            . 'Print → Save as PDF. Run <code>composer install</code> to enable direct PDF downloads.</div>'
            . $html . '</body></html>';
    }

    public static function save(string $html, string $path, array $options = []): bool
    {
        if (!self::available()) {
            return false;
        }
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $dompdf = new \Dompdf\Dompdf([
            'isRemoteEnabled'      => false,
            'isHtml5ParserEnabled' => true,
            'defaultFont'          => 'DejaVu Sans',
            'chroot'               => APP_ROOT,
        ]);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($options['paper'] ?? 'A4', $options['orientation'] ?? 'portrait');
        $dompdf->render();
        return (bool) @file_put_contents($path, $dompdf->output());
    }
}
