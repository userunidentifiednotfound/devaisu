<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Mailer;
use Aisu\Core\Security;
use Aisu\Core\Validator;

final class AuthController extends Controller
{
    public function loginForm(): string
    {
        return $this->view('auth/login', [
            'title'  => 'Sign in',
            'errors' => $this->takeErrors(),
            'staff'  => ($_GET['portal'] ?? '') === 'admin',
        ]);
    }

    public function login(): string
    {
        $identifier = (string) $this->post('identifier', '');
        $password = (string) $this->post('password', '');
        $staff = (string) $this->post('portal', '') === 'admin';

        [$ok, $message] = Auth::attempt($identifier, $password, false);
        if (!$ok) {
            flash('error', $message);
            remember_old(['identifier' => $identifier]);
            return redirect('login' . ($staff ? '?portal=admin' : ''));
        }

        clear_old();
        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        flash('success', 'Signed in successfully.');

        if (Auth::isStaff() && ($staff || str_starts_with((string) $intended, '/admin'))) {
            return redirect('admin');
        }
        if ($intended && is_string($intended) && str_starts_with($intended, '/')) {
            return redirect($intended);
        }
        return redirect(Auth::isStaff() ? 'admin' : 'dashboard');
    }

    public function registerForm(): string
    {
        return $this->view('auth/register', [
            'title'  => 'Create an account',
            'errors' => $this->takeErrors(),
        ]);
    }

    public function register(): string
    {
        $data = [
            'name'     => (string) $this->post('name', ''),
            'email'    => strtolower((string) $this->post('email', '')),
            'mobile'   => preg_replace('/\D/', '', (string) $this->post('mobile', '')) ?? '',
            'password' => (string) $this->post('password', ''),
            'confirm'  => (string) $this->post('password_confirmation', ''),
        ];

        $errors = array_filter([
            'name'    => Validator::required($data['name']) ?: Validator::length($data['name'], 3, 150, 'Name'),
            'email'   => Validator::email($data['email']),
            'mobile'  => Validator::mobile($data['mobile']),
            'password' => Security::passwordErrors($data['password'])[0] ?? null,
        ]);
        if ($data['password'] !== $data['confirm']) {
            $errors['password'] = 'Passwords do not match.';
        }
        if (!$errors && Database::value('SELECT id FROM users WHERE LOWER(email) = ? OR mobile = ?', [$data['email'], $data['mobile']])) {
            $errors['email'] = 'An account already exists with this e-mail or mobile number.';
        }
        if ($errors) {
            return $this->failed($errors, 'register');
        }

        $token = bin2hex(random_bytes(24));
        $userId = Database::insert('users', [
            'user_type'            => 'general',
            'name'                 => $data['name'],
            'email'                => $data['email'],
            'mobile'               => $data['mobile'],
            'password_hash'        => password_hash($data['password'], PASSWORD_DEFAULT),
            'status'               => 'inactive',
            'activation_token'     => hash('sha256', $token),
            'activation_expires_at' => date('Y-m-d H:i:s', time() + 86400),
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        Mailer::sendTemplate('account_activation', $data['email'], [
            'Name' => $data['name'],
            'Link' => url('activate/' . $token),
            'Site' => (string) setting('site.name', 'AISU4India'),
        ], 'Activate your AISU4India account', '<p>Dear {{Name}},</p><p>Welcome to AISU4India. Click the link below to activate your account (valid for 24 hours):</p><p><a href="{{Link}}">Activate my account</a></p><p>If you did not create this account, ignore this e-mail.</p>');

        Audit::log($userId, 'register', 'user', $userId);
        clear_old();
        flash('success', 'Account created. Check your e-mail to activate it, then sign in.');
        return redirect('login');
    }

    public function activate(string $token): string
    {
        $hash = hash('sha256', $token);
        $user = Database::fetch('SELECT * FROM users WHERE activation_token = ? LIMIT 1', [$hash]);
        if (!$user || ($user['activation_expires_at'] !== null && strtotime((string) $user['activation_expires_at']) < time())) {
            flash('error', 'This activation link is invalid or has expired. Ask the office to resend it.');
            return redirect('login');
        }
        Database::update('users', [
            'status'            => 'active',
            'activation_token'  => null,
            'activation_expires_at' => null,
            'email_verified_at' => now(),
            'updated_at'        => now(),
        ], 'id = ?', [(int) $user['id']]);
        Audit::log((int) $user['id'], 'account_activated', 'user', (int) $user['id']);
        flash('success', 'Your account is active. You can sign in now.');
        return redirect('login');
    }

    public function forgotForm(): string
    {
        return $this->view('auth/forgot', ['title' => 'Reset your password']);
    }

    public function forgot(): string
    {
        $email = strtolower((string) $this->post('email', ''));
        if (Validator::email($email)) {
            flash('error', 'Enter a valid e-mail address.');
            return redirect('forgot-password');
        }
        $user = Database::fetch('SELECT id, name FROM users WHERE LOWER(email) = ? AND deleted_at IS NULL', [$email]);
        // Always show the same message so accounts cannot be enumerated.
        if ($user) {
            $token = bin2hex(random_bytes(32));
            Database::insert('password_resets', [
                'email'      => $email,
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 3600),
                'created_at' => now(),
            ]);
            Mailer::sendTemplate('password_reset', $email, [
                'Name' => $user['name'],
                'Link' => url('reset-password/' . $token),
            ], 'Reset your AISU4India password', '<p>Dear {{Name}},</p><p>Use the link below to set a new password. It expires in 60 minutes and can be used once.</p><p><a href="{{Link}}">Choose a new password</a></p>');
        }
        flash('success', 'If that e-mail is registered, a reset link has been sent.');
        return redirect('login');
    }

    public function resetForm(string $token): string
    {
        $record = Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1',
            [hash('sha256', $token), now()]
        );
        if (!$record) {
            flash('error', 'This reset link is invalid or has expired.');
            return redirect('forgot-password');
        }
        return $this->view('auth/reset', [
            'title'  => 'Choose a new password',
            'token'  => $token,
            'errors' => $this->takeErrors(),
        ]);
    }

    public function reset(): string
    {
        $token = (string) $this->post('token', '');
        $password = (string) $this->post('password', '');
        $confirm = (string) $this->post('password_confirmation', '');
        $record = Database::fetch(
            'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ? ORDER BY id DESC LIMIT 1',
            [hash('sha256', $token), now()]
        );
        if (!$record) {
            flash('error', 'This reset link is invalid or has expired.');
            return redirect('forgot-password');
        }
        $errors = Security::passwordErrors($password);
        if ($password !== $confirm) {
            $errors[] = 'Passwords do not match.';
        }
        if ($errors) {
            return $this->failed(['password' => $errors[0]], 'reset-password/' . $token);
        }
        $user = Database::fetch('SELECT id FROM users WHERE LOWER(email) = ?', [$record['email']]);
        if (!$user) {
            flash('error', 'Account not found.');
            return redirect('login');
        }
        Database::transaction(static function () use ($record, $user, $password): void {
            Database::update('users', [
                'password_hash'   => password_hash($password, PASSWORD_DEFAULT),
                'reset_token'     => null,
                'reset_expires_at' => null,
                'must_change_password' => 0,
                'status'          => 'active',
                'failed_attempts' => 0,
                'locked_until'    => null,
                'updated_at'      => now(),
            ], 'id = ?', [(int) $user['id']]);
            Database::update('password_resets', ['used_at' => now()], 'id = ?', [(int) $record['id']]);
        });
        Audit::log((int) $user['id'], 'password_reset', 'user', (int) $user['id']);
        flash('success', 'Password updated. Please sign in.');
        return redirect('login');
    }

    public function logout(): string
    {
        Auth::logout();
        flash('success', 'You have been signed out.');
        return redirect('/');
    }
}
