<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Cache;
use Aisu\Core\Controller;
use Aisu\Core\Database;

final class HomeController extends Controller
{
    public function index(): string
    {
        $data = Cache::remember('home.page.v1', 30, static function (): array {
            $stats = [
                'primary_members' => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active'"),
                'student_members' => (int) Database::value("SELECT COUNT(*) FROM student_memberships WHERE status = 'active'"),
                'institutions'    => (int) Database::value('SELECT COUNT(*) FROM institutions WHERE is_active = 1'),
                'states'          => (int) Database::value('SELECT COUNT(*) FROM states WHERE is_active = 1'),
                'competitions'    => (int) Database::value("SELECT COUNT(*) FROM competitions WHERE status IN ('published','completed')"),
                'certificates'    => (int) Database::value("SELECT COUNT(*) FROM certificates WHERE status = 'issued'"),
            ];

            return [
                'stats'        => $stats,
                'featured'     => Database::fetchAll(
                    "SELECT * FROM news WHERE status = 'published' ORDER BY is_featured DESC, published_at DESC LIMIT 3"
                ),
                'events'       => Database::fetchAll(
                    "SELECT * FROM events WHERE status = 'published' AND (start_at IS NULL OR start_at >= ?) ORDER BY start_at ASC LIMIT 3",
                    [now()]
                ),
                'competitions' => Database::fetchAll(
                    "SELECT * FROM competitions WHERE status = 'published' ORDER BY start_date ASC LIMIT 3"
                ),
                'team'         => Database::fetchAll(
                    "SELECT * FROM team_members WHERE is_active = 1 AND level = 'national' ORDER BY sort_order ASC, id ASC LIMIT 4"
                ),
                'testimonials' => Database::fetchAll('SELECT * FROM testimonials WHERE is_active = 1 ORDER BY sort_order ASC LIMIT 3'),
                'photos'       => Database::fetchAll('SELECT * FROM gallery_items ORDER BY id DESC LIMIT 6'),
                'winners'      => Database::fetchAll(
                    "SELECT r.*, c.title AS competition_title, c.slug AS competition_slug,
                            reg.participant_name, reg.institution_name
                     FROM competition_results r
                     INNER JOIN competitions c ON c.id = r.competition_id
                     LEFT JOIN competition_registrations reg ON reg.id = r.registration_id
                     WHERE r.published_at IS NOT NULL AND r.position <= 3
                     ORDER BY c.start_date DESC, r.position ASC LIMIT 9"
                ),
            ];
        });

        return $this->view('home', $data + [
            'title'     => (string) setting('site.name', 'All India Students Union') . ' — Students First. Nation Always.',
            'bodyClass' => 'page-home',
        ]);
    }
}
