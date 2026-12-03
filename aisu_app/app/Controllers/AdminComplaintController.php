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
        $stateOfficers = [];
        $districts = [];
        if (!empty($complaint['state_id'])) {
            $stateOfficers = Database::fetchAll(
                "SELECT DISTINCT u.id, u.name, u.email FROM users u
                 INNER JOIN user_roles ur ON ur.user_id = u.id
                 INNER JOIN roles r ON r.id = ur.role_id
                 WHERE u.status = 'active' AND u.deleted_at IS NULL
                   AND r.level = 'state' AND ur.state_id = ? AND ur.is_active = 1
                 ORDER BY u.name",
                [(int) $complaint['state_id']]
            );
            $districts = Database::fetchAll(
                'SELECT id, name FROM districts WHERE state_id = ? ORDER BY name',
                [(int) $complaint['state_id']]
            );
        }
        $districtOfficers = [];
        if (!empty($complaint['state_id'])) {
            $districtOfficers = Database::fetchAll(
                "SELECT DISTINCT u.id, u.name, u.email, ur.district_id FROM users u
                 INNER JOIN user_roles ur ON ur.user_id = u.id
                 INNER JOIN roles r ON r.id = ur.role_id
                 INNER JOIN districts d ON d.id = ur.district_id
                 WHERE u.status = 'active' AND u.deleted_at IS NULL
                   AND r.level = 'district' AND d.state_id = ? AND ur.is_active = 1
                 ORDER BY u.name",
                [(int) $complaint['state_id']]
            );
        }
        $stateAssignee = !empty($complaint['state_assignee_id'])
            ? Database::fetch('SELECT id, name, email FROM users WHERE id = ?', [(int) $complaint['state_assignee_id']])
            : null;
        $assignedName = !empty($complaint['assigned_to'])
            ? Database::value('SELECT name FROM users WHERE id = ?', [(int) $complaint['assigned_to']])
            : null;
        return $this->admin('complaints/show', [
            'title'           => 'Complaint ' . $complaint['reference_no'],
            'complaint'       => $complaint,
            'actions'         => $actions,
            'staff'           => $staff,
            'statuses'        => self::STATUSES,
            'stateOfficers'   => $stateOfficers,
            'districtOfficers' => $districtOfficers,
            'districts'       => $districts,
            'stateAssignee'   => $stateAssignee,
            'assignedName'    => $assignedName,
            'isSuper'         => Auth::isSuper(),
            'canAssignDistrict' => Auth::isSuper() || (int) ($complaint['state_assignee_id'] ?? 0) === (int) Auth::id(),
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

    /** National administrator allocates a complaint to a state-level officer. */
    public function allocateState(string $id): string
    {
        $complaint = Database::fetch('SELECT * FROM complaints WHERE id = ?', [(int) $id]);
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            return redirect('admin/complaints');
        }
        if (!Auth::isSuper()) {
            flash('error', 'Only the national administrator can allocate a complaint to a state.');
            return redirect('admin/complaints/' . $id);
        }
        if (empty($complaint['state_id'])) {
            flash('error', 'This complaint has no state selected. Edit the complaint to add a state first.');
            return redirect('admin/complaints/' . $id);
        }
        $assigneeId = $this->int('state_assignee_id');
        $assignee = $assigneeId > 0 ? Database::fetch(
            "SELECT DISTINCT u.id, u.name, u.email FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL
               AND r.level = 'state' AND ur.state_id = ? AND ur.is_active = 1 LIMIT 1",
            [$assigneeId, (int) $complaint['state_id']]
        ) : null;
        if (!$assignee) {
            flash('error', 'Select a state-level officer for this complaint’s state.');
            return redirect('admin/complaints/' . $id);
        }

        Database::update('complaints', [
            'state_assignee_id' => (int) $assignee['id'],
            'allocated_at'      => now(),
            'updated_at'        => now(),
        ], 'id = ?', [(int) $complaint['id']]);
        Database::insert('complaint_actions', [
            'complaint_id' => (int) $complaint['id'],
            'action_by'    => Auth::id(),
            'action_type'  => 'allocated_to_state',
            'note'         => 'Allocated to ' . $assignee['name'] . ' (state office)',
            'old_status'   => $complaint['status'],
            'new_status'   => $complaint['status'],
            'is_internal'  => 0,
            'created_at'   => now(),
        ]);
        Mailer::sendTemplate('complaint_allocated', (string) $assignee['email'], [
            'Name'      => $assignee['name'],
            'Reference' => $complaint['reference_no'],
            'Subject'   => $complaint['subject'],
            'Link'      => url('admin/complaints/' . $complaint['id']),
        ], 'Complaint allocated — ' . $complaint['reference_no'], '<p>Dear {{Name}},</p><p>Complaint <strong>{{Reference}}</strong> has been allocated to your state office. Please review it and assign it to a district team.</p><p><a href="{{Link}}">Open complaint</a></p>');
        $this->mailComplainant($complaint, 'Allocated to the state office', 'Your complaint has been allocated to the state office for review. The district team will be assigned next.');
        Audit::log(Auth::id(), 'complaint_allocated_state', 'complaint', (int) $complaint['id'], (string) $assignee['name']);
        flash('success', 'Complaint allocated to ' . $assignee['name'] . '.');
        return redirect('admin/complaints/' . $id);
    }

    /** State-level officer assigns the complaint to a district member. */
    public function assignDistrict(string $id): string
    {
        $complaint = Database::fetch('SELECT * FROM complaints WHERE id = ?', [(int) $id]);
        if (!$complaint) {
            flash('error', 'Complaint not found.');
            return redirect('admin/complaints');
        }
        $can = Auth::isSuper() || ((int) ($complaint['state_assignee_id'] ?? 0) === (int) Auth::id());
        if (!$can) {
            flash('error', 'Only the national administrator or the allocated state officer can assign this complaint to a district.');
            return redirect('admin/complaints/' . $id);
        }
        if (empty($complaint['state_id'])) {
            flash('error', 'This complaint has no state selected.');
            return redirect('admin/complaints/' . $id);
        }
        $districtId = $this->int('district_id');
        $assigneeId = $this->int('assigned_to');
        $district = $districtId > 0 ? Database::fetch(
            'SELECT id, name FROM districts WHERE id = ? AND state_id = ?',
            [$districtId, (int) $complaint['state_id']]
        ) : null;
        if (!$district) {
            flash('error', 'Select a district within this complaint’s state.');
            return redirect('admin/complaints/' . $id);
        }
        $assignee = $assigneeId > 0 ? Database::fetch(
            "SELECT DISTINCT u.id, u.name, u.email FROM users u
             INNER JOIN user_roles ur ON ur.user_id = u.id
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL
               AND r.level = 'district' AND ur.district_id = ? AND ur.is_active = 1 LIMIT 1",
            [$assigneeId, $districtId]
        ) : null;
        if (!$assignee) {
            flash('error', 'Select a district-level officer for ' . $district['name'] . '.');
            return redirect('admin/complaints/' . $id);
        }

        Database::update('complaints', [
            'district_id'          => $districtId,
            'assigned_to'          => (int) $assignee['id'],
            'district_assigned_at' => now(),
            'updated_at'           => now(),
        ], 'id = ?', [(int) $complaint['id']]);
        Database::insert('complaint_actions', [
            'complaint_id' => (int) $complaint['id'],
            'action_by'    => Auth::id(),
            'action_type'  => 'assigned_to_district',
            'note'         => 'Assigned to ' . $assignee['name'] . ' (' . $district['name'] . ' district team)',
            'old_status'   => $complaint['status'],
            'new_status'   => $complaint['status'],
            'is_internal'  => 0,
            'created_at'   => now(),
        ]);
        Mailer::sendTemplate('complaint_assigned', (string) $assignee['email'], [
            'Name'      => $assignee['name'],
            'Reference' => $complaint['reference_no'],
            'Subject'   => $complaint['subject'],
            'District'  => $district['name'],
            'Link'      => url('admin/complaints/' . $complaint['id']),
        ], 'Complaint assigned — ' . $complaint['reference_no'], '<p>Dear {{Name}},</p><p>Complaint <strong>{{Reference}}</strong> has been assigned to the {{District}} district team. Please review and act on it.</p><p><a href="{{Link}}">Open complaint</a></p>');
        $this->mailComplainant($complaint, 'Assigned to the district team', 'Your complaint has been assigned to the ' . $district['name'] . ' district team for action.');
        Audit::log(Auth::id(), 'complaint_assigned_district', 'complaint', (int) $complaint['id'], (string) $assignee['name']);
        flash('success', 'Complaint assigned to ' . $assignee['name'] . ' (' . $district['name'] . ').');
        return redirect('admin/complaints/' . $id);
    }

    private function mailComplainant(array $complaint, string $status, string $note): void
    {
        if (!empty($complaint['is_anonymous']) || empty($complaint['complainant_email'])) {
            return;
        }
        Mailer::sendTemplate('complaint_tracking', (string) $complaint['complainant_email'], [
            'Name'      => $complaint['complainant_name'] ?: 'Student',
            'Reference' => $complaint['reference_no'],
            'Status'    => $status,
            'Note'      => $note !== '' ? '<p>' . e($note) . '</p>' : '',
            'Link'      => url('complaints/track'),
        ], 'Complaint update — ' . $complaint['reference_no'], '<p>Dear {{Name}},</p><p>Your complaint <strong>{{Reference}}</strong> status: <strong>{{Status}}</strong>.</p>{{Note}}<p><a href="{{Link}}">Track your complaint</a></p>');
    }
}
