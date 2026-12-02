# Event payments (Razorpay)

AISU collects **event registration fees** through Razorpay. Membership fees are
still collected offline — this page is only about events.

## How it works

1. An admin gives an event a fee in **Admin → Events → Registration Fee**. A fee
   of `0` keeps the event free and only shows its registration link.
2. On `/events` a paid event shows **Pay & register**, which opens
   `/events/{slug}/register`.
3. The form (name, e-mail, mobile, institution) is validated on the server. The
   amount is **recalculated from the stored event fee** — the browser never sends
   a price.
4. An unpaid `event_registrations` row is created (`pending`) and a Razorpay
   order is created through the REST API.
5. The customer pays on Razorpay's checkout. The checkout handler posts
   `order_id`, `payment_id` and `signature` to `/events/payment/verify`.
6. The server verifies the HMAC-SHA256 signature with the **key secret**, checks
   the amount with the Razorpay API, marks the registration `paid`, records the
   payment id and sends a confirmation e-mail.
7. The webhook (`/webhooks/razorpay`) reconciles payments if the browser closes
   before the callback completes.

A registration is never marked paid without a valid Razorpay signature. When keys
are missing, the site shows “online payment is not available yet” and refuses to
take money instead of faking a payment.

## Setup

1. Create an account at <https://dashboard.razorpay.com>.
2. Copy the **Key ID** and **Key Secret** from *Account & Settings → API Keys*.
3. In **Admin → Settings → Event payments (Razorpay)** paste the Key ID and Key
   Secret and save. Test keys start with `rzp_test_`; live keys with
   `rzp_live_`. Secrets are stored in the database and never shown again; leave
   the secret field blank to keep the saved value.
4. In Razorpay, add the webhook URL
   `https://your-domain.example/webhooks/razorpay` and a webhook secret, enable
   the `payment.captured` and `payment.failed` events, then paste the same
   webhook secret in Admin → Settings.
5. Run one test payment with test keys and confirm the registration shows
   **Paid** under Admin → Event Payments.

Keys can also be provided through the environment (or
`aisu_app/config/config.local.php`) as `RAZORPAY_KEY_ID`,
`RAZORPAY_KEY_SECRET` and `RAZORPAY_WEBHOOK_SECRET`; values saved in Admin →
Settings take precedence.

## Finance dashboard

**Admin → Finance** shows income and expenditure for a chosen year, with monthly and yearly
totals and recent entries. Paid event registrations are added automatically to income; all other
income and expenditure is entered through **Add entry** (`finance_entries`: type, date, category,
description, amount, reference, notes). Open **All entries** to edit or export the ledger. The
dashboard uses `reports.view`; adding or editing entries requires `settings.manage`.

## Data

`event_registrations` stores one row per registration:

| Column | Meaning |
| --- | --- |
| `registration_no` | Public reference, e.g. `AISUREG2026000001` |
| `amount`, `currency` | Amount charged (INR) |
| `status` | `pending`, `paid`, `failed`, `cancelled`, `refunded` |
| `razorpay_order_id` | Razorpay order created on the server |
| `razorpay_payment_id` | Payment id confirmed by signature |
| `payment_ref` | Registration reference stored with the payment |
| `paid_at` | When the signature was verified |

`Admin → Event Payments` is read-only: status changes come from the gateway, not
from manual editing. Refunds are issued in the Razorpay dashboard; record the
status as `refunded` only after Razorpay confirms the refund.

## Security notes

- Requests to Razorpay are made server-side with cURL; the key secret never
  reaches the browser. Only the public Key ID is used by checkout.
- `script-src`, `frame-src`, `connect-src` and `img-src` in
  `aisu_app/app/Core/Security.php` allow only Razorpay's checkout, API and
  lumberjack hosts.
- `/webhooks/razorpay` is not CSRF-protected because Razorpay calls it; it is
  authenticated by the webhook signature.
- Use test keys until go-live, then replace them with live keys and run one live
  test payment.

## Not covered

- No refunds, invoices, GST receipts or partial payments.
- No payment for membership applications (still offline).
