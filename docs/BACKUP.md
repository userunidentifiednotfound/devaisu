# Backup & restore

Two things must be backed up together: the **database** and the **files** that are not in it
(private documents, public images, logs are optional).

## What to back up

| Item | Path | Why |
|---|---|---|
| Database | MySQL dump | Members, applications, certificates, complaints, content, audit trail |
| Private uploads | `aisu_app/storage/uploads/` | Member documents, affiliation papers, résumés, innovation attachments |
| Public images | `public_html/uploads/` | News covers, gallery photos |
| Configuration | `aisu_app/config/config.local.php` | DB/SMTP credentials and app URL (store encrypted) |
| Application code | `aisu_app/`, `public_html/`, `database/`, `tools/`, `vendor/` | Full restore of the version that matches the data |

Not needed: `aisu_app/storage/cache/` and `aisu_app/storage/logs/` (regenerated; keep logs only
for investigations).

## Automated backup on cPanel

1. cPanel → **Backup** → **Download a Full Account Backup** (weekly) and store it off-server.
2. For a database-only, frequent backup, create a cron job (cPanel → **Cron Jobs**) that runs
   daily at 02:30:

```bash
/usr/bin/mysqldump --single-transaction --routines --triggers \
  -u cpuser_aisuuser -p'PASSWORD' cpuser_aisu \
  | gzip > /home/cpuser/backups/db-$(date +\%F).sql.gz
```

3. Add a second cron job to archive uploads weekly:

```bash
tar -czf /home/cpuser/backups/uploads-$(date +\%F).tar.gz \
  /home/cpuser/aisu_app/storage/uploads /home/cpuser/public_html/uploads
```

4. Keep 14 daily database dumps and 8 weekly upload archives; delete older files:

```bash
find /home/cpuser/backups -name 'db-*.sql.gz' -mtime +14 -delete
find /home/cpuser/backups -name 'uploads-*.tar.gz' -mtime +56 -delete
```

Cron runs in a minimal shell: escape `%` as `\%` (as above) and use absolute paths. Storing the
password in the crontab is a compromise — restrict the backup directory to the account owner
(`chmod 700`) and prefer a MySQL option file (`--defaults-extra-file`) when available.

## Retention and rotation

- **Daily:** database, 14 days.
- **Weekly:** uploads + database, 8 weeks.
- **Monthly:** full account backup, 12 months, stored off-server.
- Test a restore every quarter — an untested backup is not a backup.

## Restore

1. Put the site in maintenance mode (rename `public_html/index.php` to `index.php.off`, or use
   cPanel's **Errors** page) so no writes occur during the restore.
2. Restore the database:

```bash
gunzip -c /home/cpuser/backups/db-2026-12-01.sql.gz | mysql -u cpuser_aisuuser -p cpuser_aisu
```

3. Restore uploads:

```bash
tar -xzf /home/cpuser/backups/uploads-2026-11-28.tar.gz -C /
```

4. Restore `config.local.php` if the account was rebuilt, then clear the cache:

```bash
rm -f /home/cpuser/aisu_app/storage/cache/*
```

5. Sign in, check **Admin → Reports** totals, open one membership, one certificate and one
   complaint, and confirm uploaded documents still open.
6. Remove `index.php.off`.

## Before any upgrade or migration

Take a manual database dump plus an uploads archive and copy both off the server. Schema changes
are not applied by the installer on a live site; apply only the specific `ALTER`/`CREATE`
statements required by the release, inside a transaction where MySQL supports it.

## Security of backups

Backups contain personal data (addresses, phone numbers, identity documents). Keep them
encrypted at rest (`gpg -c` or an encrypted archive), restrict access to the account owner, and
delete them when no longer required. Do not store them inside `public_html`.
