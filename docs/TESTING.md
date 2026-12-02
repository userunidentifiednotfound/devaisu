# Testing checklist

The table records what was actually exercised during development. The local run used **SQLite**
(`aisu_app/storage/database.sqlite`) because the machine's MySQL root password was unavailable;
the MySQL schema was generated from the same definition but was **not imported** on this machine.
Re-run the unchecked rows on the target cPanel database.

## Verified locally

| Area | What was done | Result |
|---|---|---|
| Syntax | `php -l` on every PHP file in `aisu_app/`, `public_html/`, `tools/` | No syntax errors |
| Schema | `tools/install.php --driver=sqlite … --demo` | 54 tables, 215 statements, admin + base + demo seeded |
| Public pages | `GET / /about /team /join /join/primary /competitions /news /gallery /results /complaints /internships /verify /contact /quiz /login /register` | All HTTP 200, no PHP errors |
| 404 | `GET /nonexistent` | Styled 404 page |
| Admin guard | `GET /admin` while signed out | 302 to `/login` |
| Login | POST credentials as administrator | 302 to `/admin`, session established |
| RBAC | 19 admin pages (dashboard, applications, members, states, competitions, quiz, reports, settings, content, certificates, users, roles, news, audit logs, gallery, internships) | All 200 after fixing the super-admin permission lookup; non-permitted users get 403 |
| Generic CRUD | Create a news article from `/admin/news/create` | Row stored, slug generated, article visible at `/news/{slug}` |
| Membership workflow | `POST /join/primary` → approve in admin | Application `AISUAPPDL2026000002`; approval issued `AISUDL20260002` valid to 2029-12-02, created the inactive user, logged the approval e-mail and wrote role history |
| Certificate | Issue in admin → verify → download | `AISUCERTQUIZ20260002` issued; `/verify` reports "Authentic certificate"; download is a real PDF (`%PDF-1.7`) |
| PDF fallback | Download before Composer was installed | Printable HTML with an explicit notice (no fake PDF) |
| Export | `GET /admin/export/primary-members` | Real `.xlsx` (`PK…`) via PhpSpreadsheet |
| Quiz | Join room `AISU2026`, save an answer by JSON POST, submit | Attempt stored with 10 questions, 1 attempted, 1 correct, score 1, status `submitted` |
| Complaint | `POST /complaints` | Reference `AISU-HV4GTT` shown and stored |
| Contact | `POST /contact` | Message stored, thank-you page shown |
| Affiliation | `POST /join/affiliation` | Application stored as `submitted` |
| Innovation | `POST /join/innovation` (signed-in member) | Proposal `AISUIC20260002` stored |
| Internship | `POST /internships/research-policy-internship/apply` with a PDF résumé | `AISUINT202600001` stored; file written to `aisu_app/storage/uploads/resumes/…` outside the web root |
| Demo data | Home page and team page | Seeded competition and team member render from the database |
| Admin creation tool | `php tools/create_admin.php --email=… --role=state-president` | User created and role assigned without touching existing data |

## Not verified here — must be checked on the target host

| Area | Why / how |
|---|---|
| MySQL import | Local MySQL root password unknown. Import `database/schema.sql` and run the full workflow once. |
| SMTP delivery | No mailbox configured; messages are in the log transport. Send a test from **Admin → Settings**. |
| Browser rendering | Pages were exercised over HTTP, not reviewed visually in a browser at multiple sizes. |
| CSRF rejection | Tokens are required by middleware, but the negative case (missing/invalid token → 403) was not executed. |
| Rate limiting / lockout | Not exercised; verify with six failed logins, then a correct one during the lockout window. |
| IDOR / cross-account access | Not exercised; sign in as member A and request member B's document or attempt URL — expect 403/404. |
| File-type rejection | Not exercised; upload a `.php` renamed to `.pdf` — expect "content does not match". |
| Renewals, membership card, quiz result e-mail | Present in code; not exercised end to end. |
| Accessibility | Not audited; labels, focus styles and contrast were written in, but no automated audit was run. |

## Manual test script (production)

1. Register a primary member, attach a PDF, submit; confirm the reference number.
2. As administrator, open the application, approve it; confirm the membership number, the
   activation e-mail (E-mail Logs) and role history.
3. Activate the account from the e-mail link, set a password, sign in, open **My Membership**.
4. Submit a student application, reject it with a reason, confirm the status e-mail.
5. Join the quiz room as the member, answer some questions, reload mid-attempt (answers persist),
   submit, confirm the score and the audit events in **Admin → Quiz Attempts**.
6. Issue a certificate for that member, verify it at `/verify`, download the PDF.
7. File a complaint while signed out with the anonymous option; confirm the reference is shown
   once and that the complaint appears in admin without the complainant's identity.
8. Submit an affiliation request and an internship application with a résumé; open both documents
   as administrator.
9. Export members and applications; open the XLSX in Excel/LibreOffice.
10. Try to open another member's document URL while signed in as a different member — expect denial.
11. Sign out, request a password reset, complete it, and confirm the old password no longer works.
12. Check `aisu_app/storage/logs/php-error.log` is empty.

## Quiz integrity — what the system does and does not do

Server-side timing and scoring, one attempt per room per user, autosaved answers, submission
audit events and `focus_lost` / `visibility_hidden` counters are recorded. These are deterrents
and evidence for review. The platform **cannot** prevent a candidate from using a second device,
a search engine or another person, and no claim of "cheat-proof" testing is made.
