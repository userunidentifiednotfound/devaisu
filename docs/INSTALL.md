# Installation

## 1. Requirements

- PHP **8.1+** (8.2 recommended) with: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `dom`, `zip`,
  `openssl`, `json`.
- MySQL 8.0+ or MariaDB 10.4+, `utf8mb4`.
- Apache with `mod_rewrite` and `AllowOverride All`.
- Composer (optional): `phpmailer/phpmailer`, `dompdf/dompdf`, `phpoffice/phpspreadsheet`.

Check the PHP version and extensions:

```bash
php -v
php -m | grep -E 'pdo_mysql|mbstring|fileinfo|gd|dom|zip'
```

## 2. Local development (SQLite)

SQLite lets the whole application run without a MySQL server; it is used only for evaluation.

```bash
composer install
php -d extension=pdo_sqlite tools/install.php \
    --driver=sqlite --database=aisu_app/storage/database.sqlite \
    --admin-email=admin@aisu4india.org --admin-password='Admin@12345' --demo
php -d extension=pdo_sqlite -S 127.0.0.1:8080 -t public_html tools/router.php
```

`tools/install.php`:

1. runs `database/schema.sqlite.sql` (54 tables),
2. creates the administrator and assigns the `national-administrator` role,
3. seeds roles, permissions and the 36 states/UTs plus sample districts,
4. with `--demo`, loads `tools/seed_demo.php`.

The generated database lives at `aisu_app/storage/database.sqlite`. Local configuration is in
`aisu_app/config/config.local.php` (SQLite, `log` mail transport, `http://127.0.0.1:8080`).

## 3. MySQL installation

Create the database and user in cPanel (**MySQL® Databases**), grant **ALL PRIVILEGES**, then:

```bash
php tools/install.php \
  --driver=mysql --host=localhost --port=3306 \
  --database=cpuser_aisu4india --username=cpuser_aisu --password='StrongPassw0rd!' \
  --admin-email=admin@yourdomain.org --admin-name='National Administrator' \
  --admin-password='A-long-unique-password'
```

The installer creates the schema itself (`CREATE DATABASE IF NOT EXISTS` needs the privilege;
when the database is pre-created by cPanel, importing is enough).

**Warning:** the schema begins with `DROP TABLE` statements. Running the installer a second time
**erases all data**. Add further administrators with `tools/create_admin.php` instead.

### Manual import (alternative)

1. phpMyAdmin → select the database → **Import** → `database/schema.sql` (utf8mb4).
2. Create the first administrator without dropping data:

```bash
php tools/create_admin.php --email=admin@yourdomain.org --password='…' --name='National Administrator'
php tools/seed_base.php     # roles, permissions, states (idempotent)
```

## 4. Configuration

`aisu_app/config/config.php` holds defaults and reads environment variables. Anything in
`aisu_app/config/config.local.php` overrides it. Production example:

```php
<?php
return [
    'app' => [
        'env'   => 'production',
        'debug' => false,
        'url'   => 'https://aisu4india.org',
        'key'   => 'paste-a-64-character-random-string',
    ],
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'database' => 'cpuser_aisu4india',
        'username' => 'cpuser_aisu',
        'password' => '…',
        'charset'  => 'utf8mb4',
        'prefix'   => '',
    ],
    'mail' => [
        'transport'    => 'smtp',
        'host'         => 'smtp.yourprovider.com',
        'port'         => 587,
        'username'     => 'no-reply@aisu4india.org',
        'password'     => '…',
        'encryption'   => 'tls',
        'from_address' => 'no-reply@aisu4india.org',
        'from_name'    => 'AISU4India',
        'reply_to'     => 'info@aisu4india.org',
    ],
];
```

Keep `debug` disabled in production: errors are logged to
`aisu_app/storage/logs/php-error.log` and visitors see a generic error page.

Configuration can also come from environment variables (`APP_URL`, `APP_ENV`, `APP_DEBUG`,
`DB_*`, `MAIL_*`); `config.local.php` takes precedence.

## 5. Permissions

```bash
find aisu_app/storage -type d -exec chmod 775 {} \;
find aisu_app/storage -type f -exec chmod 664 {} \;
find public_html/uploads -type d -exec chmod 775 {} \;
chmod 644 aisu_app/config/config.local.php
```

Directories should not be world-writable. The web server user must be able to write to
`aisu_app/storage` (SQLite, logs, private uploads) and `public_html/uploads` (public images).

## 6. Verify the installation

1. `https://your-domain/` loads the home page with no PHP notice.
2. `https://your-domain/login` accepts the administrator account and lands on `/admin`.
3. `/admin/settings` saves a value and keeps it after reload.
4. `/verify` returns "not found" for an unknown number (correct behaviour).
5. `aisu_app/storage/logs/php-error.log` has no new entries after these steps.

## 7. Demo data

`--demo` inserts fictional members, applications, competitions, quiz questions, certificates,
complaints, news, events, testimonials, internships and programmes. It also sets
`demo.mode = 1`, which shows a **Demo data** badge in the admin bar.

To evaluate and then start clean: re-run the installer without `--demo`. To keep real data and
only hide the badge, change `demo.mode` to `0` in **Admin → Settings**.

## 8. Troubleshooting

| Symptom | Cause / fix |
|---|---|
| 500 on every page | Check `aisu_app/storage/logs/php-error.log`; usually DB credentials or a missing PHP extension. |
| "Database connection failed" | `config.local.php` credentials; confirm the DB user is attached to the database. |
| CSS/JS missing, links 404 | `mod_rewrite` disabled or `.htaccess` not honoured (`AllowOverride`). |
| Login loops back | `app.url` must match the real scheme/host; cookies are `Secure` in production, so use HTTPS. |
| Mail not delivered | `mail.transport` must be `smtp` with valid credentials; check **Admin → E-mail Logs**. |
| PDF shows a printable HTML page | Composer libraries are missing — run `composer install` (or use Print → Save as PDF). |
