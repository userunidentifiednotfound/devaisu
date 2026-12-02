<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\IdGenerator;
use Aisu\Core\Mailer;
use Aisu\Core\Notifier;
use Aisu\Core\Paginator;
use Aisu\Core\Pdf;

final class AdminApplicationController extends Controller
{
    private const STATUSES = ['submitted', 'under_review', 'additional_info', 'approved', 'rejected'];

    public function index(): string
    {
        $where = ['1 = 1'];
        $params = [];
        $status = (string) ($_GET['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = ?';
            $params[] = $status;
        }
        $type = (string) ($_GET['type'] ?? '');
        if (in_array($type, ['primary', 'student'], true)) {
            $where[] = 'a.membership_type = ?';
            $params[] = $type;
        }
        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query !== '') {
            $where[] = '(a.application_no LIKE ? OR a.full_name LIKE ? OR a.email LIKE ? OR a.mobile LIKE ?)';
            array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%', '%' . $query . '%');
        }
        $whereSql = implode(' AND ', $where);
        $pager = Paginator::make(
            'SELECT COUNT(*) FROM member_applications a WHERE ' . $whereSql,
            'SELECT a.*, s.name AS state_name, s.code AS state_code FROM member_applications a
             LEFT JOIN states s ON s.id = a.state_id WHERE ' . $whereSql . ' ORDER BY a.id DESC',
            $params,
            $this->page(),
            20
        );
        $counts = [];
        foreach (Database::fetchAll('SELECT status, COUNT(*) AS total FROM member_applications GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['total'];
        }
        return $this->admin('applications/index', [
            'title'  => 'Membership Applications',
            'pager'  => $pager,
            'status' => $status,
            'type'   => $type,
            'query'  => $query,
            'counts' => $counts,
            'statuses' => self::STATUSES,
        ]);
    }

    public function show(string $id): string
    {
        $application = $this->find((int) $id);
        if (!$application) {
            flash('error', 'Application not found.');
            return redirect('admin/applications');
        }
        $membership = $application['membership_id']
            ? Database::fetch('SELECT * FROM primary_memberships WHERE id = ?', [(int) $application['membership_id']])
                ?? Database::fetch('SELECT * FROM student_memberships WHERE id = ?', [(int) $application['membership_id']])
            : null;
        $history = Database::fetchAll(
            'SELECT al.*, u.name AS user_name FROM audit_logs al LEFT JOIN users u ON u.id = al.user_id
             WHERE al.entity_type = ? AND al.entity_id = ? ORDER BY al.id DESC',
            ['member_application', (int) $application['id']]
        );
        return $this->admin('applications/show', [
            'title'       => 'Application ' . $application['application_no'],
            'application' => $application,
            'membership'  => $membership,
            'history'     => $history,
            'statuses'    => self::STATUSES,
        ]);
    }

    public function status(string $id): string
    {
        $application = $this->find((int) $id);
        if (!$application) {
            flash('error', 'Application not found.');
            return redirect('admin/applications');
        }
        $status = (string) $this->post('status', '');
        $notes = trim((string) $this->post('review_notes', ''));
        if (!in_array($status, self::STATUSES, true)) {
            flash('error', 'Choose a valid status.');
            return redirect('admin/applications/' . $id);
        }
        if ($status === 'approved' && $application['status'] === 'approved') {
            flash('error', 'This application is already approved.');
            return redirect('admin/applications/' . $id);
        }
        if ($status === 'rejected' && $notes === '') {
            flash('error', 'A rejection reason is required.');
            return redirect('admin/applications/' . $id);
        }

        Database::transaction(function () use ($application, $status, $notes): void {
            $update = [
                'status'       => $status,
                'review_notes' => $notes !== '' ? $notes : $application['review_notes'],
                'reviewed_by'  => Auth::id(),
                'reviewed_at'  => now(),
                'updated_at'   => now(),
            ];

            if ($status === 'approved') {
                $stateCode = (string) Database::value('SELECT code FROM states WHERE id = ?', [(int) $application['state_id']]);
                $stateCode = $stateCode !== '' ? $stateCode : 'NA';
                $isPrimary = $application['membership_type'] === 'primary';
                $years = max(1, (int) setting('membership.validity_years', 3));
                $validFrom = date('Y-m-d');
                $validUntil = date('Y-m-d', strtotime('+' . $years . ' years'));
                $membershipNo = $isPrimary
                    ? IdGenerator::primaryMembership($stateCode)
                    : IdGenerator::studentMembership($stateCode);
                $table = $isPrimary ? 'primary_memberships' : 'student_memberships';
                $payload = [
                    'membership_no'  => $membershipNo,
                    'application_id' => (int) $application['id'],
                    'full_name'      => $application['full_name'],
                    'email'          => $application['email'],
                    'mobile'         => $application['mobile'],
                    'state_id'       => $application['state_id'],
                    'district_id'    => $application['district_id'],
                    'institution_id' => $application['institution_id'],
                    'valid_from'     => $validFrom,
                    'valid_until'    => $validUntil,
                    'status'         => 'active',
                    'approved_by'    => Auth::id(),
                    'approved_at'    => now(),
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ];
                if ($isPrimary) {
                    $payload['designation'] = $application['position_interested'];
                    $payload['joined_on'] = date('Y-m-d');
                } else {
                    $payload['course'] = $application['course'];
                    $payload['year_of_study'] = $application['year_of_study'];
                }
                $membershipId = Database::insert($table, $payload);

                $user = Database::fetch('SELECT * FROM users WHERE LOWER(email) = ? AND deleted_at IS NULL', [strtolower((string) $application['email'])]);
                $activationToken = null;
                if ($user) {
                    $userId = (int) $user['id'];
                    $userUpdate = [
                        'user_type'   => $isPrimary ? 'primary' : 'student',
                        'updated_at'  => now(),
                    ];
                    if (empty($user['member_code'])) {
                        $userUpdate['member_code'] = $membershipNo;
                    }
                    Database::update('users', $userUpdate, 'id = ?', [$userId]);
                } else {
                    $activationToken = bin2hex(random_bytes(32));
                    $userId = Database::insert('users', [
                        'user_type'            => $isPrimary ? 'primary' : 'student',
                        'name'                 => $application['full_name'],
                        'email'                => strtolower((string) $application['email']),
                        'mobile'               => $application['mobile'],
                        'password_hash'        => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                        'member_code'          => $membershipNo,
                        'status'               => 'inactive',
                        'designation'          => $application['position_interested'],
                        'state_id'             => $application['state_id'],
                        'district_id'          => $application['district_id'],
                        'institution_id'       => $application['institution_id'],
                        'activation_token'     => hash('sha256', $activationToken),
                        'activation_expires_at' => date('Y-m-d H:i:s', time() + (72 * 3600)),
                        'created_at'           => now(),
                        'updated_at'           => now(),
                    ]);
                }
                Database::update($table, ['user_id' => $userId], 'id = ?', [$membershipId]);
                Database::insert('member_role_history', [
                    'user_id'      => $userId,
                    'membership_no' => $membershipNo,
                    'role_title'   => $isPrimary ? 'Primary Member' : 'Student Member',
                    'level'        => 'state',
                    'state_id'     => $application['state_id'],
                    'district_id'  => $application['district_id'],
                    'start_date'   => $validFrom,
                    'status'       => 'active',
                    'notes'        => 'Created on approval of application ' . $application['application_no'],
                    'created_by'   => Auth::id(),
                    'created_at'   => now(),
                ]);
                $update['membership_id'] = $membershipId;

                Mailer::sendTemplate('application_approved', (string) $application['email'], [
                    'Name'         => $application['full_name'],
                    'MembershipNo' => $membershipNo,
                    'ValidUntil'   => fmt_date($validUntil, 'd F Y'),
                    'Link'         => $activationToken ? url('activate/' . $activationToken) : url('login'),
                    'Activation'   => $activationToken
                        ? 'Set your password using this one-time link (valid for 72 hours): <a href="' . url('activate/' . $activationToken) . '">Activate my account</a>'
                        : 'Sign in with your existing account to view your digital membership card.',
                ], 'Membership approved — ' . $membershipNo, '<p>Dear {{Name}},</p><p>Your AISU membership has been approved. Your membership number is <strong>{{MembershipNo}}</strong> and it is valid until <strong>{{ValidUntil}}</strong>.</p><p>{{Activation}}</p><p>No password is ever sent by e-mail.</p>');
                Notifier::push($userId, 'Membership approved', 'Welcome to AISU. Your membership number is ' . $membershipNo . '.', 'dashboard/membership', 'success');
            } else {
                Mailer::sendTemplate('application_status', (string) $application['email'], [
                    'Name'          => $application['full_name'],
                    'ApplicationNo' => $application['application_no'],
                    'Status'        => humanise($status),
                    'Notes'         => $notes !== '' ? '<p><strong>Note from the review team:</strong> ' . e($notes) . '</p>' : '',
                ], 'Application update — ' . $application['application_no'], '<p>Dear {{Name}},</p><p>Your application <strong>{{ApplicationNo}}</strong> is now <strong>{{Status}}</strong>.</p>{{Notes}}<p>You can reply to this e-mail if you need clarification.</p>');
            }

            Database::update('member_applications', $update, 'id = ?', [(int) $application['id']]);
        });

        Audit::log(Auth::id(), 'application_' . $status, 'member_application', (int) $application['id'], $notes);
        flash('success', 'Application marked as ' . humanise($status) . '.');
        return redirect('admin/applications/' . $id);
    }

    public function pdf(string $id): string
    {
        $application = $this->find((int) $id);
        if (!$application) {
            http_response_code(404);
            return $this->view('errors/404', ['title' => 'Application not found']);
        }
        $html = $this->applicationHtml($application);
        Pdf::output($html, 'AISU-Application-' . $application['application_no'] . '.pdf', true);
        return '';
    }

    public function document(string $id, string $field): string
    {
        $application = $this->find((int) $id);
        $allowed = ['photo' => 'photo_path', 'id_proof' => 'id_proof_path', 'signature' => 'signature_path'];
        if (!$application || !isset($allowed[$field])) {
            http_response_code(404);
            return '';
        }
        $path = (string) ($application[$allowed[$field]] ?? '');
        $full = storage_path('uploads/' . ltrim(str_replace('uploads/', '', $path), '/'));
        if ($path === '' || !is_file($full)) {
            http_response_code(404);
            return '';
        }
        header('Content-Type: ' . (new \finfo(FILEINFO_MIME_TYPE))->file($full));
        header('Content-Disposition: inline; filename="' . basename($full) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($full);
        return '';
    }

    private function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT a.*, s.name AS state_name, s.code AS state_code, d.name AS district_name
             FROM member_applications a
             LEFT JOIN states s ON s.id = a.state_id
             LEFT JOIN districts d ON d.id = a.district_id
             WHERE a.id = ?',
            [$id]
        );
    }

    private function applicationHtml(array $application): string
    {
        $rows = [
            'Application No.' => $application['application_no'],
            'Membership Type' => humanise((string) $application['membership_type']),
            'Full Name' => $application['full_name'],
            "Father's Name" => $application['father_name'],
            "Mother's Name" => $application['mother_name'],
            'Date of Birth' => fmt_date((string) $application['dob']),
            'Gender' => humanise((string) $application['gender']),
            'Category' => $application['category'],
            'E-mail' => $application['email'],
            'Mobile' => $application['mobile'],
            'State' => $application['state_name'],
            'District' => $application['district_name'],
            'Institution' => $application['institution_name'],
            'Course' => $application['course'],
            'Year of Study' => $application['year_of_study'],
            'Position of Interest' => $application['position_interested'],
            'Status' => humanise((string) $application['status']),
            'Submitted On' => fmt_datetime((string) $application['created_at']),
            'Reviewed On' => $application['reviewed_at'] ? fmt_datetime((string) $application['reviewed_at']) : '—',
        ];
        $table = '';
        foreach ($rows as $label => $value) {
            $table .= '<tr><th style="text-align:left;width:35%;padding:6px 10px;background:#FFF1E6;border:1px solid #E7E9EF">'
                . e($label) . '</th><td style="padding:6px 10px;border:1px solid #E7E9EF">' . e((string) ($value ?? '—')) . '</td></tr>';
        }
        $motivation = $application['motivation']
            ? '<h3>Statement of Purpose</h3><p>' . nl2br(e((string) $application['motivation'])) . '</p>'
            : '';
        return '<!doctype html><html><head><meta charset="utf-8"><style>
            body{font-family:"DejaVu Sans",sans-serif;color:#202D4C;font-size:11pt}
            .head{background:#202D4C;color:#fff;padding:16px 20px}
            .head h1{margin:0;font-size:18pt;letter-spacing:1px}
            .head p{margin:4px 0 0;color:#F47716;font-size:9pt;letter-spacing:2px;text-transform:uppercase}
            table{width:100%;border-collapse:collapse;margin-top:16px}
            h3{margin:18px 0 6px;font-size:11pt}
            .foot{margin-top:22px;font-size:8pt;color:#667085;border-top:1px solid #E7E9EF;padding-top:8px}
            </style></head><body>
            <div class="head"><h1>All India Students Union</h1><p>Membership application form</p></div>
            <table>' . $table . '</table>' . $motivation . '
            <div class="foot">Generated ' . e(now()) . ' from the AISU4India membership portal. ' .
            'This is a computer-generated copy of the submitted application.</div></body></html>';
    }
}
