# Quickstart & Validation Guide: Phase 1 — Core Foundation

**Date**: 2026-11-14
**Feature**: `001-phase1-foundation`

## Prerequisites (Local Development)

- PHP 8.2+ (with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`)
- Composer 2.x
- Node.js 20+ & NPM (development asset build only)
- MySQL 8.0+ / MariaDB 10.6+ (or SQLite for automated test execution)

## 1. Local Initialization & Build

1. Install PHP dependencies: `composer install`
2. Configure environment: copy `.env.example` to `.env`, set `APP_KEY` (`php artisan key:generate`), and configure `DB_*` credentials.
3. Build static frontend assets: `npm install && npm run build`
4. Run database migrations and seed Phase 1 baseline data (11 roles, permissions, default pondok settings, and initial Super Administrator): `php artisan migrate --seed`
5. Start local server: `php artisan serve` (no queue worker, Redis, or Node.js runtime process required).

## 2. Automated Verification Suite

Run the Phase 1 Feature & Unit tests:

- `php artisan test`

Expected coverage in `tests/Feature/` and `tests/Unit/`:
- Authentication login/logout, session regeneration, deactivated user rejection, and rate-limiting lockout (`5` failures / `15` min).
- TOTP MFA enrollment, challenge verification, and single-use recovery code consumption.
- Backend RBAC enforcement across all 11 seeded roles, multi-role union permissions, mid-session permission-version cache invalidation, privilege escalation blocking, and last-Super-Administrator protection.
- User lifecycle CRUD, search/filtering pagination, and password reset flag enforcement.
- Pondok settings update, MIME/content upload validation rejection for disguised files, and private storage serving.
- Immutable audit log creation and read-only enforcement.
- Scheduled/manual `erp:backup-run` archive creation, pure-PHP PDO fallback, `backup_logs` persistence, and retention pruning.

## 3. End-to-End Manual Smoke Scenarios

1. **Seeded Sign-In & Branding (US1, US4, US5)**:
   - Open `/login`, verify pondok name/branding renders cleanly in `#142B4B` enterprise styling.
   - Sign in as seeded Super Administrator (`superadmin@pesantren.test` / seeded dev credential), confirm redirect to `/dashboard` with role summary widgets and left sidebar.
2. **RBAC Boundary & Escalation Guard (US2)**:
   - Create a `Guru / Ustaz` user and an `Administrator Pondok` user via `/system/users/create`.
   - Sign in as `Guru / Ustaz`, confirm `/system/users`, `/system/roles`, `/system/settings`, and `/system/audit-logs` are hidden from navigation and return HTTP `403` when requested directly.
   - Sign in as `Administrator Pondok`, attempt to assign `super-administrator` to a user, verify rejection and audit log record.
3. **Pondok Settings & Upload Safety (US4)**:
   - On `/system/settings`, upload a valid PNG/WebP pondok logo and update pondok address; verify logo renders via `/branding/logo` without requiring `storage:link`.
   - Attempt to upload an `.exe` or `.php` file renamed to `.png`; verify rejection at MIME/content validation.
4. **Audit Trail & Backup Verification (US6)**:
   - Open `/system/audit-logs`, filter by user/event, and confirm all login, user, role, and settings mutations appear chronologically with no edit/delete controls.
   - Trigger a manual backup on `/system/backups` (or run `php artisan erp:backup-run`), verify `.zip` archive appears under `storage/app/private/backups/` with a `completed` entry in `backup_logs`, and confirm direct URL access to `storage/` is denied.

## 4. cPanel Production Deployment Checklist

1. Build production assets locally (`npm run build`) and install production PHP vendor packages (`composer install --no-dev --optimize-autoloader`).
2. Upload the project to `/home/<cpaneluser>/pesantren-erp/` via cPanel File Manager (or Git/SSH), ensuring `storage/` and `bootstrap/cache/` are writable (`755` directories, `644` files — never `777`).
3. Point the domain/subdomain Document Root in cPanel to `/home/<cpaneluser>/pesantren-erp/public`.
4. Create database & user in **MySQL Database Wizard**, import schema/seed or run migrations once via cPanel Terminal (or import prepared SQL via **phpMyAdmin** if SSH is disabled).
5. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `SESSION_SECURE_COOKIE=true`, `SESSION_DRIVER=database` (or `file`), and `CACHE_STORE=file` (or `database`) in `.env`.
6. Enable AutoSSL / HTTPS in cPanel **SSL/TLS** and verify PHP 8.2+ in **MultiPHP Manager**.
7. Register cPanel **Cron Job**: `* * * * * /usr/local/bin/php /home/<cpaneluser>/pesantren-erp/artisan schedule:run >> /dev/null 2>&1` to run scheduled private backups and pruning.
8. Download and test-restore a generated private backup archive to an isolated test database periodically per Constitution Principle IV.
