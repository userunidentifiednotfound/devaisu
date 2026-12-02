<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Paginator;

final class NewsController extends Controller
{
    public function index(): string
    {
        $type = (string) ($_GET['type'] ?? '');
        $types = ['news', 'press_release', 'announcement', 'competition', 'workshop', 'webinar', 'achievement'];
        $where = "status = 'published'";
        $params = [];
        if (in_array($type, $types, true)) {
            $where .= ' AND type = ?';
            $params[] = $type;
        }
        $pager = Paginator::make(
            'SELECT COUNT(*) FROM news WHERE ' . $where,
            'SELECT * FROM news WHERE ' . $where . ' ORDER BY published_at DESC, id DESC',
            $params,
            $this->page(),
            9
        );
        return $this->view('news/index', [
            'title' => 'News & Announcements',
            'pager' => $pager,
            'type'  => $type,
            'types' => $types,
        ]);
    }

    public function show(string $slug): string
    {
        $article = Database::fetch("SELECT * FROM news WHERE slug = ? AND status = 'published'", [$slug]);
        if (!$article) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Article not found']);
        }
        Database::run('UPDATE news SET views = views + 1 WHERE id = ?', [(int) $article['id']]);
        $related = Database::fetchAll(
            "SELECT * FROM news WHERE status = 'published' AND id <> ? ORDER BY published_at DESC LIMIT 3",
            [(int) $article['id']]
        );
        return $this->view('news/show', [
            'title'   => $article['title'],
            'article' => $article,
            'related' => $related,
            'metaDescription' => (string) ($article['excerpt'] ?? ''),
        ]);
    }
}
