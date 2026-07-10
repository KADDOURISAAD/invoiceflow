# InvoiceFlow

**Create professional invoices in seconds.**

A complete Invoice Generator SaaS built with plain HTML5, CSS3, vanilla JavaScript, and PHP 8+ / MySQL — no frameworks. Designed to run on ordinary shared hosting (cPanel) or a local XAMPP/MAMP stack.

This build was tested end-to-end: user registration, login, invoice creation with live totals, real PDF generation (verified by rendering the output), the free-plan invoice cap, and the admin panel all work against a live MySQL database. A couple of pieces genuinely can't be verified without your own credentials — see **"What needs your configuration"** below.

---

## ✅ What's fully working out of the box

- Registration / login / logout / forgot-password / reset-password, with hashed passwords, CSRF protection, and "remember me"
- Dashboard with live stats (total invoices, this month, total paid, plan)
- Invoice builder: dynamic product rows, live JS totals, server-side recalculated totals (never trusts client input), logo upload, multi-currency (USD/EUR/DZD/GBP)
- **Real PDF generation** via the bundled FPDF library — includes logo, company/client info, itemized table, totals, and a "Generated using InvoiceFlow Free" watermark on the Free plan
- Invoice history with search + pagination, duplicate, delete, print
- Free plan capped at 5 invoices (enforced server-side); Premium unlocks unlimited invoices, saved history, no watermark, and emailing invoices to clients
- Settings page (company info, logo, default currency, invoice prefix)
- Simple admin panel (user list, activate/deactivate, payment log, stats)
- Landing page, pricing page, 404 page
- `.htaccess` hardening for `config/`, `uploads/`, and `vendor/`

## ⚙️ What needs your configuration

These pieces are **fully coded and integrated**, but need real credentials to actually send email or take payment — that's true of any SaaS and can't be faked:

- **SMTP (PHPMailer)** — welcome emails, password resets, subscription confirmations, and "email invoice to client" need real `SMTP_*` values in `config/.env`. Until then, these actions fail gracefully (the app doesn't crash — `send_email()` just returns `false` and logs the error).
- **Chargily Pay** — `subscription/checkout.php` calls the real Chargily v2 API (`chargily_create_checkout()` in `includes/chargily.php`) and `subscription/webhook.php` verifies Chargily's HMAC signature and activates the subscription on `checkout.paid`. You must set `CHARGILY_API_KEY` and `CHARGILY_WEBHOOK_SECRET` in `config/.env`, and register the webhook URL in your Chargily dashboard. I was not able to test a live payment (that requires a real Chargily merchant account), but the request/response handling follows their documented v2 Checkout API shape — double check field names against `https://dev.chargily.com` before going live, since third-party APIs occasionally change.

---

## 📦 Requirements

- PHP 8.1+ with `pdo_mysql`, `mbstreams`/`mbstring`, `curl`, `fileinfo` extensions (all standard on shared hosting)
- MySQL 5.7+ / MariaDB 10.3+
- An SMTP account (Gmail, SendGrid, Mailgun, your host's SMTP, etc.) for email
- A Chargily Pay merchant account for subscriptions (optional — the app works fully without it, subscriptions just won't activate)

No Composer required — FPDF and PHPMailer are already vendored in `vendor/`.

---

## 🚀 Installation (shared hosting / cPanel)

1. **Upload** the entire `invoiceflow/` folder to your hosting (e.g. `public_html/`).
2. **Create a MySQL database** in cPanel, then import the schema:
   ```
   database/invoiceflow.sql
   ```
   (phpMyAdmin → Import, or `mysql -u USER -p DBNAME < database/invoiceflow.sql`)
3. **Copy the environment file** and fill in your real values:
   ```
   cp .env.example config/.env
   ```
   Edit `config/.env`:
   ```env
   DB_HOST=localhost
   DB_NAME=your_db_name
   DB_USER=your_db_user
   DB_PASS=your_db_password

   APP_URL=https://yourdomain.com
   APP_NAME=InvoiceFlow

   SMTP_HOST=smtp.yourhost.com
   SMTP_PORT=587
   SMTP_USER=you@yourdomain.com
   SMTP_PASS=your_smtp_password
   SMTP_FROM=you@yourdomain.com
   SMTP_FROM_NAME=InvoiceFlow

   CHARGILY_API_KEY=sk_test_xxx
   CHARGILY_PUBLIC_KEY=pk_test_xxx
   CHARGILY_MODE=test
   CHARGILY_WEBHOOK_SECRET=whsec_xxx
   ```
4. **Set folder permissions** so PHP can write uploaded logos:
   ```
   chmod 755 uploads/logo
   ```
5. **Make yourself an admin** (run once, via SSH or your host's terminal/cron-once feature):
   ```
   php database/make_admin.php you@yourdomain.com
   ```
   (Register your account through the site first, then run this.)
6. **Register the Chargily webhook** in your Chargily dashboard pointing to:
   ```
   https://yourdomain.com/subscription/webhook.php
   ```
7. Visit your domain — you should see the InvoiceFlow landing page.

## 💻 Installation (local / XAMPP)

1. Copy the `invoiceflow` folder into `htdocs/`.
2. Start Apache + MySQL in XAMPP.
3. Create a database named `invoiceflow` in phpMyAdmin and import `database/invoiceflow.sql`.
4. `cp .env.example config/.env` and set:
   ```
   DB_HOST=localhost
   DB_USER=root
   DB_PASS=
   APP_URL=http://localhost/invoiceflow
   ```
5. Visit `http://localhost/invoiceflow/`.

SMTP/Chargily can be left blank for local testing — everything except outbound email and live payments will work.

---

## 🗂 Folder structure

```
invoiceflow/
├── assets/            CSS, JS, images
├── auth/               login, register, logout, password reset
├── admin/               admin panel
├── config/              .env loader, DB connection, app bootstrap
├── database/            invoiceflow.sql schema + make_admin.php CLI helper
├── includes/            shared header/footer, functions, mailer, PDF builder, Chargily client
├── invoice/             invoice builder, save handler, view, list, pdf, email, duplicate, delete
├── settings/             company settings page
├── subscription/         pricing, Chargily checkout, webhook, success/cancel pages
├── uploads/logo/         uploaded company logos (writable)
├── vendor/fpdf/          bundled FPDF PDF library
├── vendor/phpmailer/     bundled PHPMailer library
├── index.php             landing page
├── pricing.php           standalone pricing page
├── login.php / register.php / dashboard.php   thin entry points
├── 404.php
├── .htaccess
└── .env.example
```

---

## 🔒 Security notes

- Passwords hashed with `password_hash()` (bcrypt)
- All queries use PDO prepared statements
- CSRF tokens on every state-changing form
- Output escaped with `htmlspecialchars()` everywhere user data is rendered
- Sessions regenerated on login; `remember_token` stored hashed, never in plaintext
- `config/.env`, `vendor/`, and PHP files under `uploads/` are blocked from direct browser access via `.htaccess`
- Chargily webhook signature is verified with `hash_equals()` before trusting any payload

---

## Known limitations / honest notes

- **Dark mode** is listed as a bonus feature in the spec; the Settings page stores a `theme` preference in the database, but only the Light theme is styled in this build — wiring up a dark stylesheet is a small follow-up if you want it.
- **Chargily integration is untested against a live account** (I don't have one), though the request/response handling follows their documented v2 Checkout API. Test with a Chargily *test* API key before going live, and watch your error logs on the first real webhook call.
- **Invoice statuses** (`paid` / `pending` / `overdue`) are stored and displayed, but nothing yet auto-flips a `pending` invoice to `overdue` when the due date passes — that would need a scheduled cron hitting a small script, which isn't included.
