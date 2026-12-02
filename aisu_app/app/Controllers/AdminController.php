<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Notifier;
use Aisu\Core\Validator;

final class AdminController extends Controller
{
    public function dashboard(): string
    {
        $metrics = [
            'applications_total' => (int) Database::value('SELECT COUNT(*) FROM member_applications'),
            'pending'            => (int) Database::value("SELECT COUNT(*) FROM member_applications WHERE status IN ('submitted','under_review','additional_info')"),
            'members'            => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active'"),
            'students'           => (int) Database::value("SELECT COUNT(*) FROM student_memberships WHERE status = 'active'"),
            'complaints_open'    => (int) Database::value("SELECT COUNT(*) FROM complaints WHERE status IN ('open','under_review')"),
            'certificates'       => (int) Database::value("SELECT COUNT(*) FROM certificates WHERE status = 'issued'"),
            'institutions'       => (int) Database::value('SELECT COUNT(*) FROM institutions WHERE is_active = 1'),
            'revenue'            => (float) Database::value('SELECT COALESCE(SUM(fee_amount),0) FROM membership_renewals'),
        ];
        $recentApplications = Database::fetchAll('SELECT * FROM member_applications ORDER BY id DESC LIMIT 6');
        $recentComplaints = Database::fetchAll('SELECT * FROM complaints ORDER BY id DESC LIMIT 5');
        $recentAudit = Database::fetchAll(
            'SELECT a.*, u.name AS user_name FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT 8'
        );
        $monthly = Database::fetchAll(
            "SELECT substr(created_at, 1, 7) AS month, COUNT(*) AS total FROM member_applications GROUP BY substr(created_at, 1, 7) ORDER BY month DESC LIMIT 6"
        );
        $byState = Database::fetchAll(
            "SELECT s.name, COUNT(a.id) AS total FROM states s
             LEFT JOIN member_applications a ON a.state_id = s.id
             GROUP BY s.id, s.name HAVING total > 0 ORDER BY total DESC LIMIT 6"
        );
        $membershipSplit = [
            'primary' => (int) Database::value("SELECT COUNT(*) FROM primary_memberships WHERE status = 'active'"),
            'student' => (int) Database::value("SELECT COUNT(*) FROM student_memberships WHERE status = 'active'"),
        ];
        return $this->admin('dashboard', [
            'title'              => 'Dashboard',
            'metrics'            => $metrics,
            'recentApplications' => $recentApplications,
            'recentComplaints'   => $recentComplaints,
            'recentAudit'        => $recentAudit,
            'monthly'            => array_reverse($monthly),
            'byState'            => $byState,
            'membershipSplit'    => $membershipSplit,
            'unread'             => Notifier::unreadCount(Auth::id()),
        ]);
    }

    public function profile(): string
    {
        return $this->admin('profile', [
            'title'  => 'My Profile',
            'user'   => Auth::user(),
            'roles'  => Auth::roles(),
            'errors' => $this->takeErrors(),
        ]);
    }

    public function updateProfile(): string
    {
        $name = (string) $this->post('name', '');
        $mobile = preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '';
        $password = (string) $this->post('password', '');
        $confirm = (string) $this->post('password_confirmation', '');
        $errors = array_filter([
            'name'   => Validator::required($name) ?: Validator::length($name, 2, 150, 'Name'),
            'mobile' => $mobile === '' ? null : Validator::mobile($mobile),
        ]);
        if ($password !== '') {
            $passwordErrors = \Aisu\Core\Security::passwordErrors($password);
            if ($passwordErrors) {
                $errors['password'] = $passwordErrors[0];
            }
            if ($password !== $confirm) {
                $errors['password'] = 'Passwords do not match.';
            }
        }
        if ($errors) {
            return $this->failed($errors, 'admin/profile');
        }
        $update = ['name' => $name, 'mobile' => $mobile ?: null, 'updated_at' => now()];
        if ($password !== '') {
            $update['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        Database::update('users', $update, 'id = ?', [Auth::id()]);
        Auth::flush();
        Audit::log(Auth::id(), 'profile_updated', 'user', Auth::id());
        flash('success', 'Profile updated.');
        return redirect('admin/profile');
    }
}
