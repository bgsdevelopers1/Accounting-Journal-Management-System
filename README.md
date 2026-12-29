# Accounting Journal Management System (AJMS)

A web-based **Accounting Journal Management System** built with **PHP 8.2 (Docker/Apache)** and **Cloudflare D1 (SQLite)** for managing account groups, chart of accounts, double-entry journal entries, trial balance reports, working trial balance reports, system settings, and user roles.

## Features

- **Cloudflare D1 (SQLite) Backend**: Parameterized REST API client (`includes/D1Client.php`) with atomic batch writes, cURL + TLS stream fallback, and live `/health.php` check.
- **Role-Based Access Control**:
  - **Administrator (`type = 1`)**: Full access to Dashboard, Journal Entries (all users), Reports, Account Groups, Accounts List, User Management, and System Settings.
  - **Staff (`type = 2`)**: Manage and report on their own Journal Entries and update their own profile.
- **Double-Entry Validation**: Enforces balanced journal entries (`Total Debit === Total Credit`) on both frontend and server-side before committing to D1.
- **Reports & Printing**: Date-filtered **Trial Balance** and **Working Trial Balance** reports with printable views.
- **Security Hardening**:
  - `password_hash()` (bcrypt) & `password_verify()` authentication with `session_regenerate_id(true)`.
  - Proxy-aware secure session cookies (`HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS).
  - Strict `?page=` allowlist routing (no LFI) and server-side role/ownership checks on every endpoint.
  - `htmlspecialchars` output escaping (`e()`), parameterized SQLite queries, validated image uploads (PNG/JPEG/WebP re-encoded via GD), and `.htaccess` protection for `.env`, `schema.sql`, `includes/`, and `database/`.

## Default Seed Accounts

> Change these passwords immediately after deploying to production.

| Role | Username | Password |
| --- | --- | --- |
| Administrator | `admin` | `admin123` |
| Staff | `cblake` | `staff123` |

## Project Structure

```text
├── admin/                  # Admin & staff dashboard, CRUD modules, reports, login
│   ├── accounts/           # Chart of Accounts CRUD
│   ├── groups/             # Account Groups (Debit/Credit) CRUD
│   ├── inc/                # Header, footer, sidebar, topbar, auth guard
│   ├── journals/           # Double-entry Journal Entries CRUD & details modal
│   ├── reports/            # Trial Balance & Working Trial Balance reports
│   ├── system_info/        # System branding & settings
│   └── user/               # Profile & admin user management
├── classes/                # DBConnection (D1), Login, Master, SystemSettings, Users
├── dist/                   # AdminLTE CSS/JS and app scripts
├── includes/               # env.php, D1Client.php, security.php
├── plugins/                # Bundled frontend vendor libraries (jQuery, Bootstrap, DataTables, Select2, FontAwesome, SweetAlert2)
├── uploads/                # Logo, cover, and user avatars (PHP execution blocked)
├── health.php              # JSON health check endpoint pinging Cloudflare D1
├── schema.sql              # Cloudflare D1 SQLite schema & current sample seed data
├── Dockerfile              # PHP 8.2 Apache image with dynamic $PORT binding
├── .dockerignore           # Excludes .git and .env files from image
└── render.yaml             # Render Docker Blueprint
```

## Local Development

1. Copy `.env.example` to `.env` and fill in your Cloudflare D1 credentials:
   ```env
   CF_ACCOUNT_ID=your_cloudflare_account_id
   API_TOKEN=your_cloudflare_api_token
   CF_D1_DATABASE_ID=your_cloudflare_d1_database_id
   APP_ENV=development
   ```
   *(Both `CF_*` and `CLOUDFLARE_*` variable names are supported, as well as `API_TOKEN` / `CF_API_TOKEN` / `CLOUDFLARE_API_TOKEN`.)*

2. Execute `schema.sql` against your Cloudflare D1 database (Dashboard Console or Wrangler CLI — do **not** add `BEGIN TRANSACTION`/`COMMIT`).

3. Start the built-in PHP server from the repository root:
   ```bash
   php -S 127.0.0.1:8080
   ```
   - Health check: `http://127.0.0.1:8080/health.php`
   - Login page: `http://127.0.0.1:8080/admin/login.php`

## Deploy on Render (Docker)

1. Push this repository to GitHub (`main` branch).
2. In Render, click **New +** -> **Web Service** (or **Blueprint** using `render.yaml`).
3. Connect the GitHub repository and select **Docker** as the runtime.
4. Set Health Check Path to `/health.php`.
5. Under **Environment**, click **Add from .env** and paste your Cloudflare D1 credentials:
   - `CF_ACCOUNT_ID`
   - `API_TOKEN`
   - `CF_D1_DATABASE_ID`
   - `APP_ENV=production`
6. Click **Create Web Service** and wait for the deploy and `/health.php` check to turn green.
