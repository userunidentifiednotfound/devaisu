<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;

final class AdminUserRoleController extends Controller
{
    public function edit(string $id): string
    {
        $user = $this->user((int) $id);
        return $this->admin('users/roles', [
            'title'       => 'Roles for ' . $user['name'],
            'user'        => $user,
            'roles'       => Database::fetchAll('SELECT * FROM roles ORDER BY level ASC, name ASC'),
            'states'      => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'districts'   => Database::fetchAll('SELECT id, state_id, name FROM districts ORDER BY name'),
            'assignments' => Database::fetchAll(
                'SELECT ur.*, r.name AS role_name, r.level, r.is_super,
                        s.name AS state_name, d.name AS district_name
                 FROM user_roles ur
                 INNER JOIN roles r ON r.id = ur.role_id
                 LEFT JOIN states s ON s.id = ur.state_id
                 LEFT JOIN districts d ON d.id = ur.district_id
                 WHERE ur.user_id = ? ORDER BY ur.id ASC',
                [(int) $user['id']]
            ),
            'errors'      => $this->takeErrors(),
        ]);
    }

    public function update(string $id): string
    {
        $user = $this->user((int) $id);
        $roleId = $this->int('role_id');
        $role = $roleId > 0 ? Database::fetch('SELECT * FROM roles WHERE id = ?', [$roleId]) : null;
        if (!$role) {
            flash('error', 'Select a role to assign.');
            return redirect('admin/users/' . $user['id'] . '/roles');
        }
        $stateId = $this->int('state_id') ?: null;
        $districtId = $this->int('district_id') ?: null;
        $level = (string) $role['level'];

        if (in_array($level, ['state', 'district'], true) && !$stateId) {
            flash('error', 'Select the state for a state or district role.');
            return redirect('admin/users/' . $user['id'] . '/roles');
        }
        if ($level === 'district') {
            if (!$districtId) {
                flash('error', 'Select the district for a district role.');
                return redirect('admin/users/' . $user['id'] . '/roles');
            }
            $valid = Database::value(
                'SELECT COUNT(*) FROM districts WHERE id = ? AND state_id = ?',
                [$districtId, $stateId]
            );
            if (!(int) $valid) {
                flash('error', 'That district does not belong to the selected state.');
                return redirect('admin/users/' . $user['id'] . '/roles');
            }
        } else {
            $districtId = null;
        }
        if (!in_array($level, ['state', 'district'], true)) {
            $stateId = null;
        }

        $exists = Database::value(
            'SELECT id FROM user_roles
             WHERE user_id = ? AND role_id = ?
               AND COALESCE(state_id, 0) = ? AND COALESCE(district_id, 0) = ?',
            [(int) $user['id'], $roleId, (int) ($stateId ?? 0), (int) ($districtId ?? 0)]
        );
        if ($exists) {
            flash('error', 'This role and scope is already assigned.');
            return redirect('admin/users/' . $user['id'] . '/roles');
        }

        Database::insert('user_roles', [
            'user_id'     => (int) $user['id'],
            'role_id'     => $roleId,
            'state_id'    => $stateId,
            'district_id' => $districtId,
            'assigned_by' => Auth::id(),
            'assigned_at' => now(),
            'is_active'   => 1,
        ]);
        Audit::log(Auth::id(), 'user_role_assigned', 'user', (int) $user['id'], (string) $role['name']);
        flash('success', $role['name'] . ' assigned to ' . $user['name'] . '.');
        return redirect('admin/users/' . $user['id'] . '/roles');
    }

    public function destroy(string $id, string $assignment): string
    {
        $user = $this->user((int) $id);
        $row = Database::fetch(
            'SELECT ur.*, r.name AS role_name, r.is_super FROM user_roles ur
             INNER JOIN roles r ON r.id = ur.role_id
             WHERE ur.id = ? AND ur.user_id = ?',
            [(int) $assignment, (int) $user['id']]
        );
        if (!$row) {
            flash('error', 'Role assignment not found.');
            return redirect('admin/users/' . $user['id'] . '/roles');
        }
        if (!empty($row['is_super']) && (int) $user['id'] === (int) Auth::id()) {
            $superCount = (int) Database::value(
                'SELECT COUNT(*) FROM user_roles ur INNER JOIN roles r ON r.id = ur.role_id
                 WHERE ur.user_id = ? AND r.is_super = 1',
                [(int) $user['id']]
            );
            if ($superCount <= 1) {
                flash('error', 'You cannot remove your own only super-administrator role.');
                return redirect('admin/users/' . $user['id'] . '/roles');
            }
        }
        Database::delete('user_roles', 'id = ?', [(int) $row['id']]);
        Audit::log(Auth::id(), 'user_role_removed', 'user', (int) $user['id'], (string) $row['role_name']);
        flash('success', 'Role removed.');
        return redirect('admin/users/' . $user['id'] . '/roles');
    }

    private function user(int $id): array
    {
        $user = Database::fetch('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
        if (!$user) {
            flash('error', 'User not found.');
            redirect('admin/users');
            exit;
        }
        return $user;
    }
}
