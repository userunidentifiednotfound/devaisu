<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Spreadsheet;

final class AdminReportController extends Controller
{
    public function index(): string
    {
        $applicationsByStatus = Database::fetchAll(
            'SELECT status, COUNT(*) AS total FROM member_applications GROUP BY status ORDER BY total DESC'
        );
        $applicationsByState = Database::fetchAll(
            "SELECT s.name, COUNT(a.id) AS total FROM member_applications a
             INNER JOIN states s ON s.id = a.state_id GROUP BY s.id, s.name ORDER BY total DESC LIMIT 15"
        );
        $membersByValidity = [
            'valid'   => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active' AND valid_until >= ?", [date('Y-m-d')]),
            'expiring' => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active' AND valid_until BETWEEN ? AND ?", [date('Y-m-d'), date('Y-m-d', strtotime('+60 days'))]),
            'expired' => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'expired' OR (status = 'active' AND valid_until < ?)", [date('Y-m-d')]),
        ];
        $complaintsByCategory = Database::fetchAll(
            'SELECT category, COUNT(*) AS total, SUM(CASE WHEN status = \'resolved\' THEN 1 ELSE 0 END) AS resolved
             FROM complaints GROUP BY category ORDER BY total DESC'
        );
        $competitionParticipation = Database::fetchAll(
            'SELECT c.title, COUNT(r.id) AS registrations, COUNT(s.id) AS submissions
             FROM competitions c
             LEFT JOIN competition_registrations r ON r.competition_id = c.id
             LEFT JOIN competition_submissions s ON s.competition_id = c.id
             GROUP BY c.id, c.title ORDER BY registrations DESC LIMIT 10'
        );
        $certificatesByType = Database::fetchAll(
            "SELECT certificate_type, COUNT(*) AS total FROM certificates WHERE status = 'issued' GROUP BY certificate_type ORDER BY total DESC"
        );
        $quizStats = [
            'attempts' => (int) Database::value('SELECT COUNT(*) FROM quiz_attempts'),
            'average'  => round((float) Database::value("SELECT COALESCE(AVG(score),0) FROM quiz_attempts WHERE status IN ('submitted','expired')"), 2),
            'focus'    => (int) Database::value('SELECT COALESCE(SUM(focus_loss_count),0) FROM quiz_attempts'),
        ];
        $internshipStats = Database::fetchAll(
            'SELECT status, COUNT(*) AS total FROM internship_applications GROUP BY status'
        );
        return $this->admin('reports/index', [
            'title'                   => 'Reports',
            'applicationsByStatus'    => $applicationsByStatus,
            'applicationsByState'     => $applicationsByState,
            'membersByValidity'       => $membersByValidity,
            'complaintsByCategory'    => $complaintsByCategory,
            'competitionParticipation' => $competitionParticipation,
            'certificatesByType'      => $certificatesByType,
            'quizStats'               => $quizStats,
            'internshipStats'         => $internshipStats,
        ]);
    }

    public function export(): string
    {
        $report = (string) ($_GET['report'] ?? 'members');
        [$headers, $rows, $name] = match ($report) {
            'applications' => [
                ['Application No', 'Type', 'Name', 'E-mail', 'Mobile', 'Status', 'Submitted'],
                array_map(static fn ($r) => [$r['application_no'], $r['membership_type'], $r['full_name'], $r['email'], $r['mobile'], $r['status'], $r['created_at']],
                    Database::fetchAll('SELECT * FROM member_applications ORDER BY id DESC')),
                'applications',
            ],
            'complaints' => [
                ['Reference', 'Category', 'Subject', 'Status', 'Priority', 'Created'],
                array_map(static fn ($r) => [$r['reference_no'], $r['category'], $r['subject'], $r['status'], $r['priority'], $r['created_at']],
                    Database::fetchAll('SELECT * FROM complaints ORDER BY id DESC')),
                'complaints',
            ],
            'certificates' => [
                ['Certificate No', 'Recipient', 'Type', 'Programme', 'Issued', 'Status'],
                array_map(static fn ($r) => [$r['certificate_no'], $r['recipient_name'], $r['certificate_type'], $r['program_name'], $r['issue_date'], $r['status']],
                    Database::fetchAll('SELECT * FROM certificates ORDER BY id DESC')),
                'certificates',
            ],
            'quizzes' => [
                ['Attempt', 'User', 'Room', 'Score', 'Correct', 'Wrong', 'Focus Losses', 'Status', 'Started'],
                array_map(static fn ($r) => [$r['id'], $r['user_name'] ?? '', $r['room_name'] ?? '', $r['score'], $r['correct'], $r['wrong'], $r['focus_loss_count'], $r['status'], $r['started_at']],
                    Database::fetchAll('SELECT a.*, u.name AS user_name, r.name AS room_name FROM quiz_attempts a LEFT JOIN users u ON u.id = a.user_id LEFT JOIN quiz_rooms r ON r.id = a.quiz_room_id ORDER BY a.id DESC')),
                'quiz-attempts',
            ],
            default => [
                ['Membership No', 'Name', 'E-mail', 'Mobile', 'State', 'Valid From', 'Valid Until', 'Status'],
                array_map(static fn ($r) => [$r['membership_no'], $r['full_name'], $r['email'], $r['mobile'], $r['state_name'] ?? '', $r['valid_from'], $r['valid_until'], $r['status']],
                    Database::fetchAll('SELECT m.*, s.name AS state_name FROM primary_memberships m LEFT JOIN states s ON s.id = m.state_id ORDER BY m.id DESC')),
                'primary-members',
            ],
        };
        Audit::log(Auth::id(), 'report_exported', 'report', null, $name);
        Spreadsheet::download($name . '-' . date('Ymd-His'), $headers, $rows);
        return '';
    }
}
