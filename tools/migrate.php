<?php
declare(strict_types=1);

/**
 * Idempotent schema upgrade for existing installations.
 *
 * Usage (from the project root):
 *   php tools/migrate.php
 *
 * Safe to run repeatedly. Adds the complaint routing columns and the
 * petitions tables without touching existing rows.
 */

if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require dirname(__DIR__) . '/aisu_app/bootstrap.php';

use Aisu\Core\Database;

Database::reset();
$pdo = Database::pdo();
$driver = Database::driver();
echo 'Connected using ' . $driver . PHP_EOL;

$addColumn = static function (string $table, string $column, string $definition) use ($pdo, $driver): void {
    $exists = false;
    if ($driver === 'sqlite') {
        foreach ($pdo->query('PRAGMA table_info("' . $table . '")') as $row) {
            if (($row['name'] ?? '') === $column) {
                $exists = true;
                break;
            }
        }
    } else {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        $exists = (int) $stmt->fetchColumn() > 0;
    }
    if ($exists) {
        return;
    }
    try {
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $definition);
        echo 'Added ' . $table . '.' . $column . PHP_EOL;
    } catch (\Throwable $e) {
        echo 'Skipped ' . $table . '.' . $column . ': ' . $e->getMessage() . PHP_EOL;
    }
};

$addColumn('complaints', 'state_assignee_id', 'BIGINT NULL');
$addColumn('complaints', 'allocated_at', 'DATETIME NULL');
$addColumn('complaints', 'district_assigned_at', 'DATETIME NULL');

$idColumn = $driver === 'sqlite'
    ? '"id" INTEGER PRIMARY KEY AUTOINCREMENT'
    : '`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';

$tables = [
    'petitions' => 'CREATE TABLE IF NOT EXISTS petitions (
        ' . $idColumn . ',
        ' . ($driver === 'sqlite' ? '' : '`') . 'reference_no' . ($driver === 'sqlite' ? '' : '`') . ($driver === 'sqlite' ? '' : '') . ' VARCHAR(30) NOT NULL UNIQUE,
        title VARCHAR(190) NOT NULL,
        description TEXT NOT NULL,
        category VARCHAR(80) NOT NULL DEFAULT \'student_rights\',
        state_id BIGINT NULL,
        institution_name VARCHAR(190) NULL,
        petitioner_name VARCHAR(150) NULL,
        petitioner_email VARCHAR(190) NULL,
        petitioner_mobile VARCHAR(20) NULL,
        is_anonymous TINYINT(1) NOT NULL DEFAULT 0,
        demands TEXT NULL,
        status VARCHAR(30) NOT NULL DEFAULT \'open\',
        support_count INT NOT NULL DEFAULT 0,
        ip_address VARCHAR(45) NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NULL
    )',
    'petition_photos' => 'CREATE TABLE IF NOT EXISTS petition_photos (
        ' . $idColumn . ',
        petition_id BIGINT NOT NULL,
        path VARCHAR(255) NOT NULL,
        created_at DATETIME NOT NULL
    )',
    'petition_supports' => 'CREATE TABLE IF NOT EXISTS petition_supports (
        ' . $idColumn . ',
        petition_id BIGINT NOT NULL,
        name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL,
        created_at DATETIME NOT NULL
    )',
];

foreach ($tables as $table => $sql) {
    try {
        $pdo->exec($sql);
        echo 'Ensured table ' . $table . PHP_EOL;
    } catch (\Throwable $e) {
        echo 'Table ' . $table . ' failed: ' . $e->getMessage() . PHP_EOL;
    }
}

$indexes = [
    'idx_complaints_state_id' => 'complaints (state_id)',
    'idx_complaints_state_assignee' => 'complaints (state_assignee_id)',
    'idx_complaints_status_created' => 'complaints (status, created_at)',
    'idx_petitions_status' => 'petitions (status)',
    'idx_petitions_created' => 'petitions (created_at)',
    'idx_petition_supports_email' => 'petition_supports (email)',
];
foreach ($indexes as $name => $target) {
    try {
        $pdo->exec('CREATE INDEX ' . $name . ' ON ' . $target);
        echo 'Added index ' . $name . PHP_EOL;
    } catch (\Throwable) {
        // Index already exists (or the driver rejects duplicates); nothing to do.
    }
}

$now = date('Y-m-d H:i:s');
$permissionId = $pdo->query("SELECT id FROM permissions WHERE slug = 'petitions.manage'")->fetchColumn();
if (!$permissionId) {
    $stmt = $pdo->prepare('INSERT INTO permissions (name, slug, module, description, created_at) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute(['Manage petitions', 'petitions.manage', 'petitions', 'Review and update student petitions.', $now]);
    $permissionId = (int) $pdo->lastInsertId();
    echo 'Added petitions.manage permission' . PHP_EOL;
}
foreach (['national-administrator', 'state-president', 'district-president'] as $roleSlug) {
    $roleId = (int) $pdo->query('SELECT id FROM roles WHERE slug = ' . $pdo->quote($roleSlug))->fetchColumn();
    if ($roleId <= 0) {
        continue;
    }
    $exists = $pdo->prepare('SELECT COUNT(*) FROM role_permissions WHERE role_id = ? AND permission_id = ?');
    $exists->execute([$roleId, (int) $permissionId]);
    if ((int) $exists->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO role_permissions (role_id, permission_id) VALUES (?, ?)')->execute([$roleId, (int) $permissionId]);
        echo 'Granted petitions.manage to ' . $roleSlug . PHP_EOL;
    }
}

echo 'Migration complete.' . PHP_EOL;
