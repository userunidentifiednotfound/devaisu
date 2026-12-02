<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Mailer;
use Aisu\Core\Paginator;

final class AdminComplaintController extends Controller
{
    private const STATUSES = ['open', 'under_review', 'resolved', 'rejected'];

    public function index(): string
    {
        $where = ['1 = 1'];
        $params = [];
        $status = (string) ($_GET['status'] ?? '');
        if (in_array($status, self::STATUSES, true)) {
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        $category = (string) ($_GET['category'] ?? '');
        if ($category !== '' && array_key_exists($category, ComplaintController::CATEGORIES)) {
            $where[] = 'c.category = ?';
            $params[] = $category;
        }
        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query !== '') {
            $where[] = '(c.reference_no LIKE ? OR c.subject LIKE ? OR c.complainant_email LIKE ?)';
            array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%');
        }
        $whereSql = implode(' AND ', $where);
        $pager = Paginator::make(
            'SELECT COUNT(*) FROM complaints c WHERE ' . $whereSql,
            'SELECT c.*, u.name AS assigned_name FROM complaints c LEFT JOIN users u ON u.id = c.assigned_to
             WHERE ' . $whereSql . ' ORDER BY CASE c.priority WHEN \'urgent\' THEN 0 WHEN \'high\' THEN 1 ELSE 2 END, c.id DESC',
            $params,
            $this->page(),
            20
        );
        return $this->admin('complaints/index', [
            'title'      => 'Complaints',
            'pager'      => $pager,
            'status'     => $status,
            'category'   => $category,
            'query'      => $query,
            'statuses'   => self::STATUSES,
            'categories' => ComplaintController::CATEGORIES,
        ]);
    }

    public function show(string $id): string
    {
        $complaint = Database::fetch(
            'SELECT c.*, s.name AS state_name, u.name AS assigned_name FROM complaints c
             LEFT JOIN states s ON s.id = c.state_id LEFT JOIN users u ON u.id = c.assigned_to WHERE c.id = ?',
            [(int) $id]
        );
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            return redirect('admin/complaints');
        }
        $actions = Database::fetchAll(
            'SELECT a.*, u.name AS user_name FROM complaint_actions a LEFT JOIN users u ON u.id = a.action_by
             WHERE a.complaint_id = ? ORDER BY a.id DESC',
            [(int) $complaint['id']]
        );
        $staff = Database::fetchAll(
            "SELECT id, name FROM users WHERE user_type IN ('admin','department') AND status = 'active' AND deleted_at IS NULL ORDER BY name"
        );
        return $this->admin('complaints/show', [
            'title'     => 'Complaint ' . $complaint['reference_no'],
            'complaint' => $complaint,
            'actions'   => $actions,
            'staff'     => $staff,
            'statuses'  => self::STATUSES,
        ]);
    }

    public function update(string $id): string
    {
        $complaint = Database::fetch('SELECT * FROM complaints WHERE id = ?', [(int) $id]);
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            return redirect('admin/complaints');
        }
        $status = (string) $this->post('status', (string) $complaint['status']);
        $priority = (string) $this->post('priority', (string) $complaint['priority']);
        $assignedTo = $this->int('assigned_to') ?: null;
        $note = trim((string) $this->post('note', ''));
        $resolution = trim((string) $this->post('resolution', ''));
        $isInternal = !empty($_POST['is_internal']) ? 1 : 0;

        if (!in_array($status, self::STATUSES, true)) {
            flash('error', 'Invalid status.');
            return redirect('admin/complaints/' . $id);
        }
        if (!in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            $priority = 'normal';
        }
        if ($status === 'resolved' && $resolution === '') {
            flash('error', 'Add a resolution summary before resolving a complaint.');
            return redirect('admin/complaints/' . $id);
        }

        $update = [
            'status'      => $status,
            'priority'    => $priority,
            'assigned_to' => $assignedTo,
            'updated_at'  => now(),
        ];
        if ($resolution !== '') {
            $update['resolution'] = $resolution;
        }
        if ($status === 'resolved') {
            $update['resolved_at'] = now();
        }

        Database::transaction(function () use ($complaint, $update, $note, $status, $isInternal, $resolution): void {
            Database::update('complaints', $update, 'id = ?', [(int) $complaint['id']]);
            if ($note !== '' || $status !== $complaint['status']) {
                Database::insert('complaint_actions', [
                    'complaint_id' => (int) $complaint['id'],
                    'action_by'    => Auth::id(),
                    'action_type'  => 'status_update',
                    'note'         => $note !== '' ? $note : 'Status changed to ' . humanise($status),
                    'old_status'   => $complaint['status'],
                    'new_status'   => $status,
                    'is_internal'  => $isInternal,
                    'created_at'   => now(),
                ]);
            }
        });

        if (!$isInternal && $status !== $complaint['status'] && !$complaint['is_anonymous'] && $complaint['complainant_email']) {
            Mailer::sendTemplate('complaint_update', (string) $complaint['complainant_email'], [
                'Name'       => $complaint['complainant_name'] ?: 'Student',
                'Reference'  => $complaint['reference_no'],
                'Status'     => humanise($status),
                'Resolution' => $resolution !== '' ? '<p><strong>Resolution:</strong> ' . e($resolution) . '</p>' : '',
                'Note'       => $note !== '' ? '<p>' . e($note) . '</p>' : '',
                'Link'       => url('complaints/track'),
            ], 'Complaint update — ' . $complaint['reference_no'], '<p>Dear {{Name}},</p><p>Your complaint <strong>{{Reference}}</strong> is now <strong>{{Status}}</strong>.</p>{{Note}}{{Resolution}}<p><a href="{{Link}}">Track your complaint</a></p>');
        }

        Audit::log(Auth::id(), 'complaint_updated', 'complaint', (int) $complaint['id'], $status . ' — ' . $note);
        flash('success', 'Complaint updated.');
        return redirect('admin/complaints/' . $id);
    }
}
