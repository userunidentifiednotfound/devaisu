<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Controller;
use Aisu\Core\Database;

final class PageController extends Controller
{
    public function about(): string
    {
        $stats = [
            'members'      => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active'"),
            'students'     => (int) Database::value("SELECT COUNT(*) FROM student_memberships WHERE status = 'active'"),
            'institutions' => (int) Database::value('SELECT COUNT(*) FROM institutions WHERE is_active = 1'),
            'states'       => (int) Database::value('SELECT COUNT(*) FROM states WHERE is_active = 1'),
        ];
        $objectives = [
            ['icon' => 'fa-scale-balanced', 'title' => 'Represent students honestly', 'text' => 'A single, accountable voice for students in every state, district and campus.'],
            ['icon' => 'fa-graduation-cap', 'title' => 'Expand access to opportunity', 'text' => 'Competitions, internships and innovation programmes that reward merit and effort.'],
            ['icon' => 'fa-shield-halved', 'title' => 'Protect student rights', 'text' => 'A confidential complaints mechanism with tracked, time-bound resolution.'],
            ['icon' => 'fa-handshake-angle', 'title' => 'Build institutional partnerships', 'text' => 'Formal affiliation for colleges and universities that share our standards.'],
        ];
        return $this->view('pages/about', [
            'title'      => 'About AISU4India',
            'stats'      => $stats,
            'objectives' => $objectives,
        ]);
    }

    public function team(): string
    {
        $level = (string) ($_GET['level'] ?? '');
        $levels = ['national', 'state', 'district', 'mandal', 'institutional', 'department'];
        $sql = 'SELECT t.*, s.name AS state_name FROM team_members t LEFT JOIN states s ON s.id = t.state_id WHERE t.is_active = 1';
        $params = [];
        if (in_array($level, $levels, true)) {
            $sql .= ' AND t.level = ?';
            $params[] = $level;
        }
        $sql .= ' ORDER BY t.sort_order ASC, t.id ASC';
        $members = Database::fetchAll($sql, $params);
        $counts = [];
        foreach (Database::fetchAll('SELECT level, COUNT(*) AS total FROM team_members WHERE is_active = 1 GROUP BY level') as $row) {
            $counts[(string) $row['level']] = (int) $row['total'];
        }
        return $this->view('pages/team', [
            'title'   => 'Our Team',
            'members' => $members,
            'level'   => $level,
            'levels'  => $levels,
            'counts'  => $counts,
        ]);
    }

    public function initiatives(): string
    {
        $internships = Database::fetchAll("SELECT * FROM internships WHERE status = 'open' ORDER BY id DESC LIMIT 4");
        return $this->view('pages/initiatives', [
            'title'       => 'Initiatives',
            'internships' => $internships,
        ]);
    }

    public function events(): string
    {
        $events = Database::fetchAll(
            "SELECT * FROM events WHERE status IN ('published','completed') ORDER BY start_at DESC LIMIT 40"
        );
        return $this->view('pages/events', ['title' => 'Events', 'events' => $events]);
    }
}
