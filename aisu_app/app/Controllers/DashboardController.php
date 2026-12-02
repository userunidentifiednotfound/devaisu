<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Notifier;
use Aisu\Core\Security;
use Aisu\Core\Validator;

final class DashboardController extends Controller
{
    public function index(): string
    {
        $user = Auth::user();
        $userId = Auth::id();
        $membership = $this->primaryMembership($userId);
        $student = Database::fetch('SELECT * FROM student_memberships WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$userId]);
        $applications = Database::fetchAll('SELECT * FROM member_applications WHERE user_id = ? OR LOWER(email) = ? ORDER BY id DESC LIMIT 5', [$userId, strtolower((string) $user['email'])]);
        $notifications = Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$userId]);
        $certificates = Database::fetchAll('SELECT * FROM certificates WHERE user_id = ? OR LOWER(recipient_email) = ? ORDER BY id DESC LIMIT 5', [$userId, strtolower((string) $user['email'])]);
        return $this->view('dashboard/index', [
            'title'         => 'My Dashboard',
            'user'          => $user,
            'membership'    => $membership,
            'student'       => $student,
            'applications'  => $applications,
            'notifications' => $notifications,
            'certificates'  => $certificates,
            'unread'        => Notifier::unreadCount($userId),
        ], 'dashboard');
    }

    public function profile(): string
    {
        return $this->view('dashboard/profile', [
            'title'  => 'My Profile',
            'user'   => Auth::user(),
            'states' => Database::fetchAll('SELECT id, name FROM states WHERE is_active = 1 ORDER BY name'),
            'errors' => $this->takeErrors(),
        ], 'dashboard');
    }

    public function updateProfile(): string
    {
        $name = (string) $this->post('name', '');
        $mobile = preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '';
        $stateId = $this->int('state_id') ?: null;
        $designation = (string) $this->post('designation', '');
        $errors = array_filter([
            'name'   => Validator::required($name) ?: Validator::length($name, 2, 150, 'Name'),
            'mobile' => $mobile === '' ? null : Validator::mobile($mobile),
        ]);
        if ($errors) {
            return $this->failed($errors, 'dashboard/profile');
        }
        $existing = Database::value('SELECT id FROM users WHERE mobile = ? AND id <> ?', [$mobile, Auth::id()]);
        if ($existing) {
            return $this->failed(['mobile' => 'That mobile number is used by another account.'], 'dashboard/profile');
        }
        Database::update('users', [
            'name'        => $name,
            'mobile'      => $mobile ?: null,
            'state_id'    => $stateId,
            'designation' => $designation,
            'updated_at'  => now(),
        ], 'id = ?', [Auth::id()]);
        Auth::flush();
        Audit::log(Auth::id(), 'profile_updated', 'user', Auth::id());
        flash('success', 'Profile updated.');
        return redirect('dashboard/profile');
    }

    public function membership(): string
    {
        $user = Auth::user();
        $membership = $this->primaryMembership((int) $user['id']);
        $student = Database::fetch('SELECT * FROM student_memberships WHERE user_id = ? ORDER BY id DESC LIMIT 1', [(int) $user['id']]);
        $history = $membership
            ? Database::fetchAll('SELECT * FROM member_role_history WHERE membership_no = ? ORDER BY id DESC', [$membership['membership_no']])
            : [];
        $renewals = $membership
            ? Database::fetchAll('SELECT * FROM membership_renewals WHERE membership_no = ? ORDER BY id DESC', [$membership['membership_no']])
            : [];
        return $this->view('dashboard/membership', [
            'title'      => 'My Membership',
            'user'       => $user,
            'membership' => $membership,
            'student'    => $student,
            'history'    => $history,
            'renewals'   => $renewals,
        ], 'dashboard');
    }

    public function applications(): string
    {
        $user = Auth::user();
        $apps = Database::fetchAll(
            'SELECT * FROM member_applications WHERE user_id = ? OR LOWER(email) = ? ORDER BY id DESC',
            [(int) $user['id'], strtolower((string) $user['email'])]
        );
        $internships = Database::fetchAll(
            'SELECT a.*, i.title FROM internship_applications a LEFT JOIN internships i ON i.id = a.internship_id
             WHERE a.user_id = ? OR LOWER(a.email) = ? ORDER BY a.id DESC',
            [(int) $user['id'], strtolower((string) $user['email'])]
        );
        $proposals = Database::fetchAll('SELECT * FROM innovation_proposals WHERE user_id = ? ORDER BY id DESC', [(int) $user['id']]);
        $registrations = Database::fetchAll('SELECT r.*, c.title FROM competition_registrations r LEFT JOIN competitions c ON c.id = r.competition_id WHERE r.user_id = ? ORDER BY r.id DESC', [(int) $user['id']]);
        return $this->view('dashboard/applications', [
            'title'         => 'My Applications',
            'applications'  => $apps,
            'internships'   => $internships,
            'proposals'     => $proposals,
            'registrations' => $registrations,
        ], 'dashboard');
    }

    public function complaints(): string
    {
        $user = Auth::user();
        $complaints = Database::fetchAll(
            'SELECT * FROM complaints WHERE LOWER(complainant_email) = ? ORDER BY id DESC',
            [strtolower((string) $user['email'])]
        );
        return $this->view('dashboard/complaints', [
            'title'      => 'My Complaints',
            'complaints' => $complaints,
        ], 'dashboard');
    }

    public function certificates(): string
    {
        $user = Auth::user();
        $certificates = Database::fetchAll(
            'SELECT * FROM certificates WHERE user_id = ? OR LOWER(recipient_email) = ? ORDER BY id DESC',
            [(int) $user['id'], strtolower((string) $user['email'])]
        );
        return $this->view('dashboard/certificates', [
            'title'        => 'My Certificates',
            'certificates' => $certificates,
        ], 'dashboard');
    }

    public function notifications(): string
    {
        $notifications = Database::fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100', [Auth::id()]);
        return $this->view('dashboard/notifications', [
            'title'         => 'Notifications',
            'notifications' => $notifications,
        ], 'dashboard');
    }

    public function readNotifications(): string
    {
        Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [Auth::id()]);
        flash('success', 'All notifications marked as read.');
        return redirect('dashboard/notifications');
    }

    public function quizHistory(): string
    {
        $attempts = Database::fetchAll(
            'SELECT a.*, r.name AS room_name FROM quiz_attempts a LEFT JOIN quiz_rooms r ON r.id = a.quiz_room_id
             WHERE a.user_id = ? ORDER BY a.id DESC',
            [Auth::id()]
        );
        return $this->view('dashboard/quiz', ['title' => 'My Quiz Attempts', 'attempts' => $attempts], 'dashboard');
    }

    private function primaryMembership(int $userId): ?array
    {
        return Database::fetch(
            'SELECT * FROM primary_memberships WHERE user_id = ? OR email = (SELECT email FROM users WHERE id = ?) ORDER BY id DESC LIMIT 1',
            [$userId, $userId]
        );
    }
}
