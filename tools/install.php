<?php
declare(strict_types=1);

/**
 * CLI installer / schema importer.
 *
 * Usage:
 *   php tools/install.php --driver=mysql --host=127.0.0.1 --port=3306 \
 *        --database=aisu4india --username=root --password=secret \
 *        --admin-email=admin@aisu4india.org --admin-password="Admin@12345"
 *
 *   php tools/install.php --driver=sqlite --database=aisu_app/storage/database.sqlite --demo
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

$driver = $options['driver'] ?? 'sqlite';
$database = $options['database'] ?? (dirname(__DIR__) . '/aisu_app/storage/database.sqlite');

$config = [
    'driver'   => $driver,
    'database' => $database,
    'host'     => $options['host'] ?? '127.0.0.1',
    'port'     => (int) ($options['port'] ?? 3306),
    'username' => $options['username'] ?? '',
    'password' => $options['password'] ?? '',
    'charset'  => 'utf8mb4',
    'prefix'   => '',
];

if ($driver === 'mysql') {
    $server = new PDO(
        'mysql:host=' . $config['host'] . ';port=' . $config['port'] . ';charset=utf8mb4',
        $config['username'],
        $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $database) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database `{$database}` ready.\n";
}

Database::reset();
Database::setConnection(Database::connect($config));
$pdo = Database::pdo();
echo 'Connected using ' . $driver . ".\n";

$schemaFile = dirname(__DIR__) . '/database/' . ($driver === 'mysql' ? 'schema.sql' : 'schema.sqlite.sql');
if (!is_file($schemaFile)) {
    fwrite(STDERR, "Missing {$schemaFile}. Run php tools/dump_schema.php first.\n");
    exit(1);
}

$sql = file_get_contents($schemaFile) ?: '';
$statements = array_filter(array_map('trim', preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: []));
$count = 0;
foreach ($statements as $statement) {
    if ($statement === '' || str_starts_with($statement, '--') || str_starts_with($statement, 'SET ') || str_starts_with($statement, 'PRAGMA ')) {
        continue;
    }
    $pdo->exec($statement);
    $count++;
}
echo "Executed {$count} schema statements.\n";

$adminEmail = $options['admin-email'] ?? 'admin@aisu4india.org';
$adminPassword = $options['admin-password'] ?? 'Admin@12345';
$adminName = $options['admin-name'] ?? 'National Administrator';

$existing = Database::value('SELECT id FROM users WHERE LOWER(email) = ?', [strtolower($adminEmail)]);
if (!$existing) {
    $now = now();
    $adminId = Database::insert('users', [
        'user_type'      => 'admin',
        'name'           => $adminName,
        'email'          => strtolower($adminEmail),
        'mobile'         => $options['admin-mobile'] ?? null,
        'password_hash'  => password_hash($adminPassword, PASSWORD_DEFAULT),
        'status'         => 'active',
        'designation'    => 'National Administrator',
        'email_verified_at' => $now,
        'created_at'     => $now,
        'updated_at'     => $now,
    ]);

    $roleId = Database::value('SELECT id FROM roles WHERE slug = ?', ['national-administrator']);
    if (!$roleId) {
        $roleId = Database::insert('roles', [
            'name'        => 'National Administrator',
            'slug'        => 'national-administrator',
            'level'       => 'national',
            'is_super'    => 1,
            'description' => 'Full access to every module.',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }
    Database::insert('user_roles', [
        'user_id'     => $adminId,
        'role_id'     => $roleId,
        'assigned_at' => $now,
        'is_active'   => 1,
    ]);
    echo "Administrator created: {$adminEmail}\n";
} else {
    echo "Administrator already exists: {$adminEmail}\n";
}

// Base permissions + organisational levels are required by the UI.
require __DIR__ . '/seed_base.php';

if (isset($options['demo'])) {
    require __DIR__ . '/seed_demo.php';
}

echo "Installation complete.\n";
echo "Sign in at /login with {$adminEmail}\n";
