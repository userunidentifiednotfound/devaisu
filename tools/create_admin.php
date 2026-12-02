<?php
declare(strict_types=1);

/**
 * Create an additional administrator (or another staff role) without
 * touching existing data. Safe to run on a live installation.
 *
 * Usage:
 *   php tools/create_admin.php --email=admin@example.org --password='…' \
 *        [--name='Full Name'] [--mobile=98…] [--role=state-president] [--state=DL]
 *
 * Available roles: national-administrator, national-office, state-president,
 * district-president, mandal-president, institution-coordinator, department-officer.
 */

use Aisu\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require dirname(__DIR__) . '/aisu_app/bootstrap.php';

$options = [];
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--')) {
        $parts = explode('=', substr($arg, 2), 2);
        $options[$parts[0]] = $parts[1] ?? '1';
    }
}

$email = strtolower(trim((string) ($options['email'] ?? '')));
$password = (string) ($options['password'] ?? '');
$name = trim((string) ($options['name'] ?? 'Administrator'));
$roleSlug = (string) ($options['role'] ?? 'national-administrator');

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Provide a valid --email.\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Use a password of at least 10 characters.\n");
    exit(1);
}

$role = Database::fetch('SELECT * FROM roles WHERE slug = ?', [$roleSlug]);
if (!$role) {
    fwrite(STDERR, "Unknown role '{$roleSlug}'.\n");
    exit(1);
}

$existing = Database::fetch('SELECT id, user_type FROM users WHERE LOWER(email) = ?', [$email]);
$now = now();

if ($existing) {
    if ($existing['user_type'] !== 'admin') {
        fwrite(STDERR, "That e-mail belongs to a non-admin account. Use a different address.\n");
        exit(1);
    }
    Database::update('users', [
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'status'        => 'active',
        'updated_at'    => $now,
    ], 'id = ?', [(int) $existing['id']]);
    $userId = (int) $existing['id'];
    echo "Existing administrator updated: {$email}\n";
} else {
    $userId = Database::insert('users', [
        'user_type'         => 'admin',
        'name'              => $name,
        'email'             => $email,
        'mobile'            => $options['mobile'] ?? null,
        'password_hash'     => password_hash($password, PASSWORD_DEFAULT),
        'status'            => 'active',
        'designation'       => $role['name'],
        'email_verified_at' => $now,
        'created_at'        => $now,
        'updated_at'        => $now,
    ]);
    echo "Administrator created: {$email}\n";
}

$hasRole = Database::value(
    'SELECT id FROM user_roles WHERE user_id = ? AND role_id = ?',
    [$userId, (int) $role['id']]
);
if (!$hasRole) {
    Database::insert('user_roles', [
        'user_id'     => $userId,
        'role_id'     => (int) $role['id'],
        'assigned_by' => null,
        'assigned_at' => $now,
        'is_active'   => 1,
    ]);
}

echo "Role assigned: {$role['name']}\n";
echo "Sign in at /login\n";
