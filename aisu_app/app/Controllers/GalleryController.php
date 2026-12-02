<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;

final class GalleryController extends Controller
{
    public function index(): string
    {
        $albums = Database::fetchAll(
            "SELECT a.*, (SELECT COUNT(*) FROM gallery_items i WHERE i.album_id = a.id) AS photo_count
             FROM gallery_albums a WHERE a.status = 'published' ORDER BY a.event_date DESC, a.id DESC"
        );
        $latest = Database::fetchAll(
            "SELECT i.*, a.title AS album_title, a.slug AS album_slug FROM gallery_items i
             LEFT JOIN gallery_albums a ON a.id = i.album_id
             WHERE a.id IS NULL OR a.status = 'published' ORDER BY i.id DESC LIMIT 12"
        );
        return $this->view('gallery/index', [
            'title'  => 'Gallery',
            'albums' => $albums,
            'latest' => $latest,
        ]);
    }

    public function album(string $slug): string
    {
        $album = Database::fetch("SELECT * FROM gallery_albums WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$album) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Album not found']);
        }
        $items = Database::fetchAll('SELECT * FROM gallery_items WHERE album_id = ? ORDER BY sort_order ASC, id ASC', [(int) $album['id']]);
        return $this->view('gallery/album', [
            'title' => (string) $album['title'],
            'album' => $album,
            'items' => $items,
        ]);
    }

    public function results(): string
    {
        $results = Database::fetchAll(
            "SELECT r.*, c.title AS competition_title, c.slug AS competition_slug,
                    reg.participant_name, reg.institution_name
             FROM competition_results r
             INNER JOIN competitions c ON c.id = r.competition_id
             LEFT JOIN competition_registrations reg ON reg.id = r.registration_id
             WHERE r.published_at IS NOT NULL
             ORDER BY c.start_date DESC, r.position ASC LIMIT 200"
        );
        return $this->view('gallery/results', [
            'title'   => 'Results',
            'results' => $results,
        ]);
    }
}
