# Deployment on cPanel

Target: a standard cPanel shared-hosting account (Apache, PHP 8.1+, MySQL 8/MariaDB, SSH or
Terminal access). No root access is needed.

## 1. Prepare the package

Build the upload set from the project folder:

```
public_html/      → contents go into the account's public_html
aisu_app/         → /home/<user>/aisu_app
database/         → /home/<user>/database
tools/            → /home/<user>/tools
vendor/           → /home/<user>/vendor   (after composer install)
```

`aisu_app`, `database`, `tools` and `vendor` **must stay outside** `public_html`. The front
controller loads `../aisu_app/bootstrap.php`, so that relative layout matters.

Exclude from the upload: `aisu_app/storage/database.sqlite`, `aisu_app/storage/logs/*`,
`aisu_app/storage/uploads/*`, any `.env`, `.git` and editor files.

## 2. Create the database

cPanel → **MySQL® Databases**:

1. Create a database, e.g. `cpuser_aisu`.
2. Create a user with a strong password.
3. Add the user to the database with **ALL PRIVILEGES**.

Note the full names cPanel assigns (`cpuser_aisu`, `cpuser_aisuuser`).

## 3. Set the PHP version and extensions

cPanel → **MultiPHP Manager** → select PHP 8.2 for the domain.
cPanel → **Select PHP Version** → enable: `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `dom`,
`zip`, `openssl`, `json`. Set `upload_max_filesize` ≥ 10M and `post_max_size` ≥ 12M.

## 4. Upload and configure

1. Upload the files (File Manager → Upload, or SFTP).
2. Create `aisu_app/config/config.local.php` from the example in
   [INSTALL.md](INSTALL.md#4-configuration) with the real database credentials, `app.url`
   (`https://your-domain`), `app.env = production`, `app.debug = false`, a random `app.key`
   and the SMTP mailbox.
3. Create `aisu_app/storage/logs`, `aisu_app/storage/uploads`, `aisu_app/storage/cache` if the
   upload omitted them, and make `aisu_app/storage` and `public_html/uploads` writable (775).

## 5. Install the schema

Via cPanel **Terminal** (or SSH):

```bash
cd ~
php tools/install.php --driver=mysql --host=localhost --port=3306 \
  --database=cpuser_aisu --username=cpuser_aisuuser --password='…' \
  --admin-email=admin@yourdomain.org --admin-name='National Administrator' \
  --admin-password='A-long-unique-password'
```

Without Terminal, import `database/schema.sql` in phpMyAdmin, then run
`tools/create_admin.php` after uploading it — or import through phpMyAdmin and create the
administrator with the same script through a one-off cron job (`php /home/<user>/tools/create_admin.php …`).

**Never re-run the installer on a live database:** it drops every table.

## 6. Domain, SSL and HTTPS

1. Point the domain (or addon domain) at the account; confirm the document root is `public_html`.
2. cPanel → **SSL/TLS Status** → run AutoSSL; wait for the certificate to be active.
3. Uncomment the HTTPS redirect block in `public_html/.htaccess`. Production cookies are
   `Secure`, so login will not work over plain HTTP.
4. Confirm `https://your-domain/` loads and `http://` redirects.

## 7. Mail

Create the mailbox `no-reply@yourdomain.org` and use its SMTP credentials in `config.local.php`.
SPF, DKIM and DMARC records should be enabled in cPanel → **Email Deliverability** before sending
membership or certificate e-mail; otherwise messages land in spam.

While the mailbox is being set up, `transport = log` keeps every message in
`aisu_app/storage/logs/mail.log` and in **Admin → E-mail Logs**, so nothing is lost.

## 8. Protect the application folders

The included `.htaccess` files already deny direct access to `aisu_app`, `database`, `tools` and
`storage`. Verify by requesting `https://your-domain/../aisu_app/config/config.local.php`
(normalised by the browser) and `https://your-domain/uploads/.htaccess` — both must be denied.
Uploaded documents live in `aisu_app/storage/uploads` and are served only through authenticated
controller routes.

## 9. Go-live checklist

- [ ] Home, About, Team, News, Gallery, Results, Contact load over HTTPS.
- [ ] Administrator can sign in; `/admin` shows the dashboard and pending counts.
- [ ] A test membership application reaches **Admin → Membership Applications**.
- [ ] Approving it creates a membership number and an activation e-mail (check E-mail Logs).
- [ ] A test certificate can be issued, downloaded as PDF and verified at `/verify`.
- [ ] A quiz room can be joined and an attempt submitted with a score.
- [ ] CSV/XLSX export downloads a file that opens correctly.
- [ ] `aisu_app/storage/logs/php-error.log` is empty of new errors.
- [ ] Demo data removed (reinstall without `--demo`) or `demo.mode` set to `0`.
- [ ] Backup schedule configured ([BACKUP.md](BACKUP.md)).
- [ ] Default passwords changed; each office bearer has their own account.

## 10. Updates

1. Back up the database and `aisu_app/storage` first.
2. Upload changed application files; never overwrite `config.local.php` or `storage/`.
3. If the schema changed, apply the new `database/schema.sql` statements manually or through a
   dedicated migration script — do **not** run the installer.
4. Re-run the go-live checklist for the affected modules.
