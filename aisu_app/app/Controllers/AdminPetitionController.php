<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;

final class AdminPetitionController extends Controller
{
    public function show(string $id): string
    {
        $petition = Database::fetch('SELECT * FROM petitions WHERE id = ?', [(int) $id]);
        if (!$petition) {
            flash('error', 'Petition not found.');
            return redirect('admin/petitions');
        }
        $photos = Database::fetchAll(
            'SELECT * FROM petition_photos WHERE petition_id = ? ORDER BY id ASC',
            [(int) $petition['id']]
        );
        $supporters = Database::fetchAll(
            'SELECT name, email, created_at FROM petition_supports WHERE petition_id = ? ORDER BY id DESC LIMIT 50',
            [(int) $petition['id']]
        );
        $demands = json_decode((string) ($petition['demands'] ?? '[]'), true);
        return $this->admin('petitions/show', [
            'title'      => 'Petition ' . $petition['reference_no'],
            'petition'   => $petition,
            'photos'     => $photos,
            'supporters' => $supporters,
            'demands'    => is_array($demands) ? $demands : [],
        ]);
    }

    public function photo(string $id, string $photo): string
    {
        $row = Database::fetch(
            'SELECT * FROM petition_photos WHERE id = ? AND petition_id = ?',
            [(int) $photo, (int) $id]
        );
        if (!$row) {
            http_response_code(404);
            exit('Not found');
        }
        $path = storage_path('uploads/' . ltrim((string) $row['path'], '/'));
        if (!is_file($path)) {
            http_response_code(404);
            exit('Not found');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: private, max-age=3600');
        readfile($path);
        exit;
    }
}
