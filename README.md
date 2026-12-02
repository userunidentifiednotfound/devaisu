# AISU4India — Website & Management Platform

A complete PHP/MySQL platform for the **All India Students Union (AISU4India)**: the public
website, membership and affiliation intake, competitions and a timed quiz portal, verifiable
certificates, confidential complaints, internships, the innovation cell and a role-based
administration console.

Built with PHP 8.1+ and MySQL 8 / MariaDB on cPanel-compatible shared hosting. No Node, React,
Docker or Redis is required.

---

## Highlights

- **Public site** — home, about, five-level team directory, news, events, gallery, results,
  contact, certificate verification and the Join Us flows.
- **Membership** — primary and student applications, document upload, review workflow, approval
  that issues the membership number (e.g. `AISUDL20260002`), three-year validity, renewals and
  printable membership cards.
- **Competitions & quiz** — programme registration, submissions, evaluation and a server-timed
  quiz with per-question autosave, attempt logging and a focus/visibility audit trail.
- **Certificates** — issue from the console, verify publicly by number, download a real PDF
  (Dompdf) on a single A4 landscape page with your logo, and print a QR-linked verification page.
- **Finance** — income and expenditure entries with a dashboard of monthly and yearly totals;
  paid event registrations are counted as income automatically.
- **Branding** — upload the organisation logo in Admin → Settings; it is used in the header,
  footer, dashboard and certificates.
- **Complaints** — confidential intake with anonymous option, tracking reference, assignment,
  resolution notes and status e-mail.
- **Admin console** — 30+ modules with server-side permission checks, search, filters, sorting,
  pagination, CSV/XLSX export, audit logs, e-mail logs and login-attempt history.
- **Security** — PDO prepared statements everywhere, CSRF tokens on every mutating form,
  `password_hash`/`password_verify`, session regeneration and secure cookies, login throttling
  and lockout, RBAC, validated uploads stored **outside** the web root, audit trail, generic
  error pages and security headers.

---

## Requirements

| Requirement | Notes |
|---|---|
| PHP 8.1 or newer (8.2+ recommended) | `pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `dom`, `zip`, `openssl` |
| MySQL 8.0+ / MariaDB 10.4+ | `utf8mb4` |
| Apache with `mod_rewrite` | `.htaccess` files are included |
| Composer (optional but recommended) | installs PHPMailer, Dompdf, PhpSpreadsheet |

Without Composer the app still runs: e-mail is written to `aisu_app/storage/logs/mail.log`,
certificates fall back to printable HTML and exports fall back to CSV. With the libraries
installed, mail goes over SMTP, certificates are real PDFs and exports are real `.xlsx` files.

---

## Folder layout

```
public_html/            ← web root (point the domain here)
  index.php             front controller
  .htaccess             rewrite + hardening
  assets/               CSS, JS, logo, favicon
  uploads/              public images only (news, gallery)
aisu_app/               ← outside the web root
  app/                  Core, Controllers, Views
  config/               config.php, config.local.php, routes.php, resources.php
  database/schema.php   single schema definition (55 tables)
  storage/              SQLite DB (local), private uploads, logs
database/               schema.sql (MySQL), schema.sqlite.sql
tools/                  install.php, seed_base.php, seed_demo.php, create_admin.php
vendor/                 Composer dependencies (when installed)
docs/                   INSTALL, DEPLOYMENT, BACKUP, TESTING, PAYMENTS
```

---

## Quick start (local, SQLite — no MySQL needed)

```bash
composer install                       # optional, enables PDF/XLSX/SMTP
php -d extension=pdo_sqlite tools/install.php \
    --driver=sqlite --database=aisu_app/storage/database.sqlite \
    --admin-email=admin@aisu4india.org --admin-password='Admin@12345' --demo
php -d extension=pdo_sqlite -S 127.0.0.1:8080 -t public_html tools/router.php
```

Open <http://127.0.0.1:8080>. `aisu_app/config/config.local.php` already points at SQLite,
logs e-mail and sets the local URL.

**Demo sign-in**

| Role | E-mail | Password |
|---|---|---|
| National administrator | `admin@aisu4india.org` | `Admin@12345` |
| Primary member | `rohit.kumar@example.com` | `Demo@12345` |

The demo seed is clearly marked: it writes `demo.mode = 1` in settings, an amber **Demo data**
badge appears in the admin top bar, and every seeded record is fictional. Start a clean install
by re-running the installer **without** `--demo` (this drops and recreates all tables).

---

## Production (MySQL / cPanel)

Read **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)** for the full walkthrough: database creation,
`config.local.php`, importer, SSL, permissions and post-deploy checks. The short version:

```bash
php tools/install.php --driver=mysql --host=localhost --database=aisu4india \
    --username=aisu_user --password='…' \
    --admin-email=you@yourdomain.org --admin-password='…'
```

The installer **drops existing tables**, so never run it against a database that holds live data.

---

## Documentation

- [docs/INSTALL.md](docs/INSTALL.md) — requirements, local and MySQL install, configuration.
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) — cPanel deployment and go-live checklist.
- [docs/BACKUP.md](docs/BACKUP.md) — backup, restore and retention.
- [docs/TESTING.md](docs/TESTING.md) — what was verified and what to test on the target host.
- [docs/PAYMENTS.md](docs/PAYMENTS.md) — Razorpay event registration payments: setup, flow, webhook.

---

## Honest limitations

- **Quiz integrity:** timing, attempt logging and focus events are server-recorded deterrents and
  evidence. Browser controls cannot prevent a determined candidate from using a second device;
  the system does not claim otherwise.
- **QR codes** on certificates are rendered by `api.qrserver.com`; the verification page itself
  works without the QR image.
- **Local verification used SQLite.** The generated MySQL schema was not imported on this
  machine (the local MySQL root password was unavailable), so run the importer and the checklist
  in `docs/TESTING.md` on the real cPanel database.
- **Razorpay serves event fees only.** Paid event registrations were tested end to end with
  locally signed requests (valid, tampered, repeated and webhook), but no live Razorpay API call
  was made from this machine: it needs your account keys and the local network intercepts TLS.
  Run one test-mode payment after adding keys, per `docs/PAYMENTS.md`. Membership fees are still
  collected offline.
- **Branding** uses the orange `#F47716` / navy `#202D4C` / burnt orange `#A64B12` palette with a
  provisional SVG logo. Upload the official logo in **Admin → Settings → Branding** for the site
  and certificates; replace `public_html/assets/img/logo.svg` and the favicon for the browser tab.
- **Finance is a manual ledger plus event payments.** There is no bank or Razorpay settlement
  sync: record other income and expenditure by hand. Membership fees remain offline.
- No deployment was performed; nothing was pushed to a remote repository.
