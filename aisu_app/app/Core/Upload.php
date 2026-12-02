<?php
declare(strict_types=1);

namespace Aisu\Core;

/**
 * Validated file uploads with random names.
 */
final class Upload
{
    private const MIME_EXT = [
        'application/pdf'  => 'pdf',
        'image/jpeg'       => 'jpg',
        'image/png'        => 'png',
        'image/webp'       => 'webp',
        'image/gif'        => 'gif',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.ms-excel' => 'xls',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'text/csv' => 'csv',
    ];

    /**
     * Store a private document outside the web root.
     *
     * @return array{ok: bool, path?: string, error?: string, name?: string}
     */
    public static function storePrivate(?array $file, string $folder, array $allowed = ['pdf', 'jpg', 'jpeg', 'png'], int $maxBytes = 5242880): array
    {
        $base = storage_path('uploads/' . trim($folder, '/'));
        return self::store($file, $base, $allowed, $maxBytes);
    }

    /**
     * Store an image that is publicly served.
     *
     * @return array{ok: bool, path?: string, error?: string, name?: string}
     */
    public static function storePublic(?array $file, string $folder = 'media', array $allowed = ['jpg', 'jpeg', 'png', 'webp'], int $maxBytes = 5242880): array
    {
        $base = public_path('uploads/' . trim($folder, '/'));
        return self::store($file, $base, $allowed, $maxBytes);
    }

    private static function store(?array $file, string $baseDir, array $allowed, int $maxBytes): array
    {
        if ($file === null) {
            return ['ok' => false, 'error' => 'No file uploaded.'];
        }
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
                UPLOAD_ERR_PARTIAL => 'The upload was interrupted. Try again.',
                default => 'Upload failed. Please try again.',
            }];
        }
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            return ['ok' => false, 'error' => 'Files must be under ' . round($maxBytes / 1048576, 1) . ' MB.'];
        }

        $original = Security::sanitizeFilename((string) ($file['name'] ?? 'file'));
        $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) {
            return ['ok' => false, 'error' => 'Allowed file types: ' . implode(', ', $allowed) . '.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file((string) $file['tmp_name']);
        if (!isset(self::MIME_EXT[$mime]) || !in_array(self::MIME_EXT[$mime], $allowed, true)) {
            return ['ok' => false, 'error' => 'The file content does not match an allowed type (' . $mime . ').'];
        }
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) && @getimagesize((string) $file['tmp_name']) === false) {
            return ['ok' => false, 'error' => 'The image file appears to be corrupted.'];
        }

        if (!is_dir($baseDir) && !@mkdir($baseDir, 0775, true)) {
            return ['ok' => false, 'error' => 'Upload folder is not writable.'];
        }

        $filename = date('Ymd') . '_' . bin2hex(random_bytes(10)) . '.' . self::MIME_EXT[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $baseDir . '/' . $filename)) {
            return ['ok' => false, 'error' => 'Could not save the uploaded file.'];
        }
        @chmod($baseDir . '/' . $filename, 0644);

        return [
            'ok'   => true,
            'path' => self::relative($baseDir, $filename),
            'name' => $filename,
        ];
    }

    private static function relative(string $baseDir, string $filename): string
    {
        $public = str_replace('\\', '/', public_path('uploads'));
        $private = str_replace('\\', '/', storage_path('uploads'));
        $dir = str_replace('\\', '/', $baseDir);
        if (str_starts_with($dir, $public)) {
            return 'uploads/' . ltrim(substr($dir, strlen($public)), '/') . '/' . $filename;
        }
        return ltrim(substr($dir, strlen($private)), '/') . '/' . $filename;
    }

    public static function delete(?string $relativePath): void
    {
        if (!$relativePath) {
            return;
        }
        $relativePath = str_replace('\\', '/', $relativePath);
        $candidates = [
            public_path($relativePath),
            public_path('uploads/' . ltrim(str_replace('uploads/', '', $relativePath), '/')),
            storage_path('uploads/' . ltrim(str_replace('uploads/', '', $relativePath), '/')),
        ];
        foreach ($candidates as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
