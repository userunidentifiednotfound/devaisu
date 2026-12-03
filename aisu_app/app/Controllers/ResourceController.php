<?php
declare(strict_types=1);

namespace Aisu\Controllers;

use Aisu\Core\Audit;
use Aisu\Core\Auth;
use Aisu\Core\Controller;
use Aisu\Core\Database;
use Aisu\Core\Paginator;
use Aisu\Core\Spreadsheet;
use Aisu\Core\Upload;
use Aisu\Core\Validator;
use PDOException;

/**
 * Generic CRUD for declaratively configured admin modules
 * (see aisu_app/config/resources.php). Module keys are never taken from user
 * input without a whitelist lookup, and every column used in SQL is validated
 * against the definition or the table itself.
 */
final class ResourceController extends Controller
{
    /** @var array<string, array>|null */
    private static ?array $definitions = null;
    private static array $columnCache = [];

    private function definitions(): array
    {
        return self::$definitions ??= require APP_BASE . '/config/resources.php';
    }

    private function resolve(string $slug, string $action = 'view'): array
    {
        $slug = strtolower(trim($slug));
        $definitions = $this->definitions();
        if (!isset($definitions[$slug])) {
            http_response_code(404);
            $this->view('errors/404', ['title' => 'Module not found']);
            exit;
        }
        $def = $definitions[$slug];
        $def['slug'] = $slug;
        $permission = match ($action) {
            'create' => $def['create_permission'] ?? $def['permission'],
            'edit' => $def['edit_permission'] ?? $def['permission'],
            'delete' => $def['delete_permission'] ?? $def['permission'],
            'export' => 'exports.run',
            default => $def['permission'],
        };
        if (!Auth::can($permission)) {
            http_response_code(403);
            $this->view('errors/403', ['title' => 'Access denied']);
            exit;
        }
        if (!empty($def['read_only']) && in_array($action, ['create', 'edit', 'delete'], true)) {
            http_response_code(403);
            $this->view('errors/403', ['title' => 'Read-only module']);
            exit;
        }
        if (!empty($def['no_create']) && $action === 'create') {
            http_response_code(403);
            $this->view('errors/403', ['title' => 'Records are created from the public form']);
            exit;
        }
        // Columns are declared as a list; key them by their `key` so lists,
        // sorting and exports can read row values by column name.
        $def['columns'] = array_column($def['columns'] ?? [], null, 'key');
        return $def;
    }

    private function tableColumns(string $table): array
    {
        if (isset(self::$columnCache[$table])) {
            return self::$columnCache[$table];
        }
        $columns = [];
        try {
            if (Database::driver() === 'sqlite') {
                foreach (Database::fetchAll('PRAGMA table_info(' . $this->ident($table) . ')') as $row) {
                    $columns[] = (string) $row['name'];
                }
            } else {
                foreach (Database::fetchAll('SHOW COLUMNS FROM ' . $this->ident($table)) as $row) {
                    $columns[] = (string) $row['Field'];
                }
            }
        } catch (\Throwable) {
            $columns = [];
        }
        return self::$columnCache[$table] = $columns;
    }

    private function ident(string $name): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
            throw new \RuntimeException('Invalid identifier');
        }
        return Database::driver() === 'sqlite' ? '"' . $name . '"' : '`' . $name . '`';
    }

    public function index(string $slug): string
    {
        $def = $this->resolve($slug);
        [$whereSql, $params] = $this->buildWhere($def);
        $table = $def['table'];

        $allowedSort = array_merge(['id'], array_keys($def['columns'] ?? []));
        $sort = (string) ($_GET['sort'] ?? '');
        $direction = strtoupper((string) ($_GET['dir'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $order = $def['order'] ?? 'id DESC';
        if ($sort !== '' && preg_match('/^[A-Za-z0-9_]+$/', $sort) && in_array($sort, $allowedSort, true)) {
            $order = $this->ident($sort) . ' ' . $direction;
        }

        $pager = Paginator::make(
            'SELECT COUNT(*) FROM ' . $this->ident($table) . ' WHERE ' . $whereSql,
            'SELECT * FROM ' . $this->ident($table) . ' WHERE ' . $whereSql . ' ORDER BY ' . $order,
            $params,
            $this->page(),
            20
        );

        return $this->admin('resource/index', [
            'title'    => $def['title'],
            'def'      => $def,
            'slug'     => $slug,
            'pager'    => $pager,
            'lookups'  => $this->lookups($def, $pager['items']),
            'filters'  => $this->filterValues($def),
            'query'    => (string) ($_GET['q'] ?? ''),
            'sort'     => $sort,
            'dir'      => strtolower($direction),
        ]);
    }

    public function create(string $slug): string
    {
        $def = $this->resolve($slug, 'create');
        return $this->admin('resource/form', [
            'title'  => 'Add ' . $def['singular'],
            'def'    => $def,
            'slug'   => $slug,
            'row'    => [],
            'errors' => $this->takeErrors(),
            'action' => url('admin/' . $slug),
        ]);
    }

    public function store(string $slug): string
    {
        $def = $this->resolve($slug, 'create');
        [$data, $errors] = $this->collect($def, null);
        if ($errors) {
            return $this->failed($errors, 'admin/' . $slug . '/create');
        }
        try {
            $id = Database::insert($def['table'], $data);
        } catch (PDOException $e) {
            return $this->failed(['_form' => $this->friendlyError($e)], 'admin/' . $slug . '/create');
        }
        Audit::log(Auth::id(), 'created', $slug, $id, 'Created via admin panel');
        flash('success', $def['singular'] . ' created.');
        return redirect('admin/' . $slug);
    }

    public function edit(string $slug, string $id): string
    {
        $def = $this->resolve($slug, 'edit');
        $row = Database::fetch('SELECT * FROM ' . $this->ident($def['table']) . ' WHERE id = ?', [(int) $id]);
        if (!$row) {
            flash('error', 'Record not found.');
            return redirect('admin/' . $slug);
        }
        return $this->admin('resource/form', [
            'title'  => 'Edit ' . $def['singular'],
            'def'    => $def,
            'slug'   => $slug,
            'row'    => $row,
            'errors' => $this->takeErrors(),
            'action' => url('admin/' . $slug . '/' . $id),
        ]);
    }

    public function update(string $slug, string $id): string
    {
        $def = $this->resolve($slug, 'edit');
        $row = Database::fetch('SELECT * FROM ' . $this->ident($def['table']) . ' WHERE id = ?', [(int) $id]);
        if (!$row) {
            flash('error', 'Record not found.');
            return redirect('admin/' . $slug);
        }
        [$data, $errors] = $this->collect($def, $row);
        if ($errors) {
            return $this->failed($errors, 'admin/' . $slug . '/' . $id . '/edit');
        }
        try {
            if ($data !== []) {
                Database::update($def['table'], $data, 'id = ?', [(int) $id]);
            }
        } catch (PDOException $e) {
            return $this->failed(['_form' => $this->friendlyError($e)], 'admin/' . $slug . '/' . $id . '/edit');
        }
        Audit::log(Auth::id(), 'updated', $slug, (int) $id, 'Updated via admin panel');
        flash('success', $def['singular'] . ' updated.');
        return redirect('admin/' . $slug);
    }

    public function destroy(string $slug, string $id): string
    {
        $def = $this->resolve($slug, 'delete');
        $row = Database::fetch('SELECT * FROM ' . $this->ident($def['table']) . ' WHERE id = ?', [(int) $id]);
        if (!$row) {
            flash('error', 'Record not found.');
            return redirect('admin/' . $slug);
        }
        try {
            if ($def['table'] === 'users') {
                Database::update('users', ['deleted_at' => now(), 'status' => 'inactive'], 'id = ?', [(int) $id]);
            } else {
                Database::delete($def['table'], 'id = ?', [(int) $id]);
            }
            Audit::log(Auth::id(), 'deleted', $slug, (int) $id, 'Deleted via admin panel');
            flash('success', $def['singular'] . ' deleted.');
        } catch (PDOException $e) {
            flash('error', 'Could not delete: the record is referenced by other data.');
        }
        return redirect('admin/' . $slug);
    }

    public function export(string $slug): string
    {
        $def = $this->resolve($slug, 'export');
        [$whereSql, $params] = $this->buildWhere($def);
        $rows = Database::fetchAll(
            'SELECT * FROM ' . $this->ident($def['table']) . ' WHERE ' . $whereSql . ' ORDER BY ' . ($def['order'] ?? 'id DESC'),
            $params
        );
        $headers = [];
        $keys = [];
        foreach ($def['columns'] as $key => $column) {
            $keys[] = (string) $key;
            $headers[] = $column['label'];
        }
        $exportRows = [];
        foreach ($rows as $row) {
            $line = [];
            foreach ($keys as $key) {
                $value = $row[$key] ?? '';
                $line[] = is_scalar($value) || $value === null ? (string) $value : json_encode($value);
            }
            $exportRows[] = $line;
        }
        Audit::log(Auth::id(), 'exported', $slug, null, count($exportRows) . ' rows');
        Spreadsheet::download($slug . '-' . date('Ymd-His'), $headers, $exportRows);
        return '';
    }

    /** @return array{0: array, 1: array} */
    private function collect(array $def, ?array $existing): array
    {
        $data = [];
        $errors = [];
        $tableColumns = $this->tableColumns($def['table']);

        foreach ($def['fields'] ?? [] as $field) {
            $name = (string) $field['name'];
            $type = $field['type'] ?? 'text';
            if ($type === 'image') {
                $file = $this->file($name);
                if ($file !== null) {
                    $result = Upload::storePublic($file, $field['folder'] ?? 'media', ['jpg', 'jpeg', 'png', 'webp'], 3145728);
                    if ($result['ok']) {
                        $data[$name] = $result['path'];
                        if (!empty($existing[$name])) {
                            Upload::delete((string) $existing[$name]);
                        }
                    } else {
                        $errors[$name] = $result['error'];
                    }
                } elseif (empty($existing[$name]) && !empty($field['required'])) {
                    $errors[$name] = 'Please choose an image.';
                }
                continue;
            }

            $value = $this->post($name, '');
            if ($type === 'checkbox') {
                $data[$name] = !empty($_POST[$name]) ? 1 : 0;
                continue;
            }
            if ($type === 'password') {
                if ((string) $value !== '') {
                    if (strlen((string) $value) < 8) {
                        $errors[$name] = 'Password must be at least 8 characters.';
                    } else {
                        $data['password_hash'] = password_hash((string) $value, PASSWORD_DEFAULT);
                    }
                } elseif ($existing === null) {
                    $errors[$name] = 'Password is required.';
                }
                continue;
            }
            if (!empty($field['required']) && trim((string) $value) === '') {
                $errors[$name] = $field['label'] . ' is required.';
                continue;
            }
            if ($type === 'email' && trim((string) $value) !== '') {
                if (Validator::email($value)) {
                    $errors[$name] = 'Enter a valid e-mail address.';
                    continue;
                }
            }
            if ($type === 'number' || $type === 'int') {
                $data[$name] = $value === '' ? null : (int) $value;
                continue;
            }
            if ($type === 'datetime') {
                $data[$name] = trim((string) $value) === '' ? null : date('Y-m-d H:i:s', strtotime((string) $value));
                continue;
            }
            if ($type === 'date') {
                $data[$name] = trim((string) $value) === '' ? null : date('Y-m-d', strtotime((string) $value));
                continue;
            }
            $data[$name] = (string) $value === '' ? null : (string) $value;
        }

        // Slug handling for content tables.
        if (in_array('slug', $tableColumns, true)) {
            $source = $data['title'] ?? $data['name'] ?? '';
            $slugValue = trim((string) ($data['slug'] ?? ''));
            if ($slugValue === '' && $source !== '') {
                $slugValue = str_slug((string) $source);
            }
            if ($slugValue !== '') {
                $data['slug'] = $slugValue;
            }
        }

        if ($def['table'] === 'users' && isset($data['email'])) {
            $duplicate = Database::value(
                'SELECT id FROM users WHERE LOWER(email) = ? AND id <> ?',
                [strtolower((string) $data['email']), $existing['id'] ?? 0]
            );
            if ($duplicate) {
                $errors['email'] = 'That e-mail is already registered.';
            }
        }

        if ($existing === null) {
            if (in_array('created_at', $tableColumns, true)) {
                $data['created_at'] = now();
            }
        }
        if (in_array('updated_at', $tableColumns, true)) {
            $data['updated_at'] = now();
        }

        $data = array_intersect_key($data, array_flip($tableColumns));
        return [$data, $errors];
    }

    private function buildWhere(array $def): array
    {
        $where = ['1 = 1'];
        $params = [];
        $searchable = $def['search'] ?? [];
        $query = trim((string) ($_GET['q'] ?? ''));
        if ($query !== '' && $searchable !== []) {
            $parts = [];
            foreach ($searchable as $column) {
                if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $column)) {
                    continue;
                }
                $parts[] = $this->ident((string) $column) . ' LIKE ?';
                $params[] = '%' . $query . '%';
            }
            if ($parts !== []) {
                $where[] = '(' . implode(' OR ', $parts) . ')';
            }
        }
        foreach ($def['filters'] ?? [] as $column => $options) {
            $value = $_GET['filter'][$column] ?? '';
            if (!is_string($value) || $value === '' || !preg_match('/^[A-Za-z0-9_]+$/', (string) $column)) {
                continue;
            }
            $where[] = $this->ident((string) $column) . ' = ?';
            $params[] = $value;
        }
        return [implode(' AND ', $where), $params];
    }

    private function filterValues(array $def): array
    {
        $values = [];
        foreach (array_keys($def['filters'] ?? []) as $column) {
            $values[$column] = (string) ($_GET['filter'][$column] ?? '');
        }
        return $values;
    }

    private function lookups(array $def, array $rows): array
    {
        $maps = [];
        foreach ($def['columns'] as $column) {
            $type = $column['type'] ?? '';
            if ($type === 'lookup') {
                $table = (string) $column['lookup'];
                if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || isset($maps[$table])) {
                    continue;
                }
                $labelColumn = 'name';
                try {
                    $columns = $this->tableColumns($table);
                    foreach (['name', 'title', 'full_name', 'membership_no'] as $candidate) {
                        if (in_array($candidate, $columns, true)) {
                            $labelColumn = $candidate;
                            break;
                        }
                    }
                    $maps[$table] = array_column(
                        Database::fetchAll('SELECT id, ' . $this->ident($labelColumn) . ' AS label FROM ' . $this->ident($table) . ' ORDER BY ' . $this->ident($labelColumn) . ' ASC'),
                        'label',
                        'id'
                    );
                } catch (\Throwable) {
                    $maps[$table] = [];
                }
            }
            if ($type === 'user') {
                if (!isset($maps['__users'])) {
                    $maps['__users'] = array_column(Database::fetchAll('SELECT id, name AS label FROM users ORDER BY name ASC'), 'label', 'id');
                }
            }
        }
        return $maps;
    }

    private function friendlyError(PDOException $e): string
    {
        $message = $e->getMessage();
        if (str_contains($message, 'UNIQUE') || str_contains($message, 'Duplicate')) {
            return 'A record with these values already exists. Check unique fields such as e-mail, code or slug.';
        }
        if (str_contains($message, 'NOT NULL')) {
            return 'A required field was missing. Please fill every required field.';
        }
        error_log('[AISU] admin save error: ' . $message);
        return 'The record could not be saved. Check the values and try again.';
    }
}
