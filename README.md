# E. O. Smith Reunion Website

A small, no-WordPress, no-framework PHP site that replaces the broken
WordPress site at eos-reunion.org. Mobile-first, plain PHP 8 + PDO —
runs on Hostinger shared hosting (MySQL/MariaDB) and locally on PHP's
built-in server with SQLite. No Composer, no dependencies.

## Features

- **Public:** upcoming events list; one reusable event detail page
  (`event.php?id=`) populated from the database; past events view;
  contact-the-organizer form saved to the database.
- **Registration:** one checkout covering multiple events at once, with
  separate adult and under-18 guest counts per event. Under-18 guests
  are always **free** — totals charge adults only. One order record with
  per-event line items.
- **Payments (Venmo, manual confirmation):** each order gets one payment
  record (method = Venmo) starting at **Pending**. The payer pays on
  Venmo, then enters their Venmo handle + transaction reference on the
  site. An admin verifies the payment in Venmo and marks it
  **Confirmed**. **No card or bank data is stored anywhere.**
- **Accounts:** alumni can sign up, log in, and see *only their own*
  orders ("My Orders": events, adult/under-18 counts, amount, payment
  status). Guest checkout works too — registering later with the same
  email shows those orders.
- **Admin:** separate login at `/admin/`. Create/edit events,
  archive/unarchive events, view orders and contact messages, and change
  payment statuses: Confirmed / Refunded / Duplicate-Voided.
  Corrections require a reason and write an **audit log** entry (who,
  what changed, from → to, when, why). Voided/refunded payments count
  $0 in totals; records are **not** hard-deleted (one clearly-marked
  delete exists for spam/test orders only).
- **Archiving:** events past their date automatically leave the
  upcoming list and appear under Past events; the admin Archive keeps
  past/archived events with all their registrations and payments.

## Project structure

```
index.php            Home — upcoming events
event.php            Event detail (reusable template, from DB)
past.php             Past events
register.php         Multi-event registration checkout + confirmation
pay-update.php       Payer saves Venmo handle / txn reference
contact.php          Contact organizer (saved to DB)
signup.php login.php logout.php   Alumni accounts
my-orders.php        "My Orders" (own orders only)
admin/               Admin login, dashboard, events, event-edit,
                     orders/payments, messages, archive, audit log
inc/                 functions.php (config, PDO, CSRF, auth, audit),
                     header.php, footer.php
assets/              style.css (maroon/gold), app.js (live totals)
database/            schema.sql (MySQL) · schema-sqlite.sql (local dev)
tools/               create-admin.php (CLI only)
config.sample.php    Copy to config.php for production settings
data/                SQLite file lives here (local dev; web-denied)
```

## Run it locally (SQLite)

Requires PHP 8 with `pdo_sqlite`.

```bash
cp config.sample.php config.php   # optional locally — defaults already use SQLite
php tools/create-admin.php organizer 'a-long-password'
php -S localhost:8000
# open http://localhost:8000  ·  admin at http://localhost:8000/admin/
```

With no database present, the SQLite schema is created and the three
real June 2027 reunion events are seeded automatically on first load.
Delete `data/eos.sqlite` to start over.

## Deploy to Hostinger (MySQL)

1. **Create the database:** hPanel → MySQL Databases → create a database
   and a user with a strong password; assign the user to the database
   with all privileges. Keep Remote MySQL **off**.
2. **Import the schema:** hPanel → phpMyAdmin → select the database →
   Import → upload `database/schema.sql`. This creates all tables and
   seeds the three June 2027 events.
3. **Upload the site:** copy this whole project into the domain's
   `public_html` (File Manager or FTP). The SQLite file in `data/` is
   not used in production.
4. **Configure:** copy `config.sample.php` to `config.php` and set
   `db_driver` to `mysql` plus the database name/user/password from
   step 1. Set `venmo_handle` to the organizer's Venmo handle so it
   shows at checkout. `config.php` is git-ignored — never commit it.
5. **Create the first admin** (no default password exists): from a
   terminal with PHP, run
   `php tools/create-admin.php organizer 'a-long-password'`,
   or temporarily upload/run an equivalent one-off script and delete it.
   Then log in at `https://eos-reunion.org/admin/`.
6. **Check:** confirm HTTPS is on (Hostinger free SSL), visit the home
   page, place a test registration, and confirm it appears in admin.

## What's NOT live (by design)

- **Venmo is manual.** "Venmo-confirmed" means an organizer looked at
  Venmo and flipped the status. There is no Venmo API integration, and
  the site never charges anything.
- **Refunds happen in Venmo itself.** The site only records a payment
  as Refunded (with a reason) so totals reconcile. 30-day refund policy.
- **Email sending is not configured.** No confirmation emails are sent,
  and account email verification is token-ready but inactive: accounts
  are created active, with the verification token stored and a TODO at
  the top of `signup.php`. Wire up SMTP before relying on either.
- **Bot protection** is a honeypot field on the signup/contact/
  registration forms — add a CAPTCHA service before public launch if
  spam appears (the old WordPress site attracted bot registrations).

## Data & privacy notes

Stored data is minimal: names, emails, a Venmo handle, a transaction
reference, guest counts, and payment *statuses*. Passwords are stored
only as `password_hash()` digests. All SQL uses PDO prepared
statements; all output is escaped with `htmlspecialchars`; all forms
carry CSRF tokens. Users can only ever see orders placed under their
own email.
