# Phase 0 Research: Phase 1 — Core Foundation, Authentication, RBAC & Enterprise Shell

**Date**: 2026-11-14
**Feature**: `001-phase1-foundation`

## 1. Laravel Version & Shared-Hosting PHP Compatibility

- **Decision**: Target **Laravel 12 (`^12.0`)** with minimum **PHP 8.2+** (tested on PHP 8.2–8.5).
- **Rationale**: Shared hosting environments using cPanel MultiPHP Manager commonly default to PHP 8.2 or 8.3. Laravel 12 provides modern security defaults, streamlined application structure, `local` private disk defaults, and broad shared-hosting compatibility across PHP 8.2–8.5.
- **Alternatives Considered**:
  - *Laravel 13 (PHP 8.3+)*: Viable on newer hosts, but narrows compatibility for cPanel hosts still running PHP 8.2 without adding features needed for Phase 1.

## 2. Modular Monolith Code Organization

- **Decision**: Organize domain modules natively under `app/Modules/<ModuleName>/` using standard PSR-4 autoloading (`App\Modules\...`), with each module registering its own ServiceProvider in `bootstrap/providers.php`, routes (`routes.php`), Blade views (`resources/views/modules/<module>/`), Policies, Form Requests, Models, Livewire components, and Service classes.
- **Rationale**: Zero third-party module-loader package is required, keeping dependencies minimal per Constitution Principle VII. Laravel's native `config:cache`, `route:cache`, and `view:cache` optimizations work reliably in cPanel production without custom filesystem scanners.
- **Alternatives Considered**:
  - *`nwidart/laravel-modules`*: Adds extra configuration, custom artisan stubs, and Composer merge-plugin complexity that can complicate non-SSH cPanel deployments.
  - *Flat `app/Models` + `app/Http/Controllers`*: Becomes tangled quickly once all 14 ERP modules are built.

## 3. Role-Based Access Control (RBAC) Architecture

- **Decision**: Implement a native relational RBAC subsystem (`roles`, `permissions`, `role_user`, `permission_role`) managed by `AccessControlService` and enforced via Laravel `Gate` definitions and resource `Policy` classes, with versioned permission caching using Laravel's `file` or `database` cache driver.
- **Rationale**:
  - Directly matches the relational schema (`roles`, `permissions`) without third-party migration divergence.
  - Supports extra domain metadata (`module`, `description`, `is_protected`) natively on roles and permissions.
  - Versioned cache keys (incremented immediately when a role's permissions or user's roles change) ensure active user sessions evaluate updated permissions on the very next HTTP request, resolving mid-session permission drift.
- **Alternatives Considered**:
  - *`spatie/laravel-permission`*: Mature and well-supported, but introduces extra vendor tables (`model_has_roles`, `model_has_permissions`) and package coupling for straightforward multi-role permission checks easily handled cleanly by ~150 lines of native Eloquent + `Gate`.

## 4. Frontend Stack & Iconography Without Node.js in Production

- **Decision**: Use **Laravel Blade**, **Livewire 3**, **Alpine.js** (bundled with Livewire 3), and **Tailwind CSS** compiled locally with **Vite** (`npm install && npm run build`) to `public/build/`. Render **Lucide Icons** via a lightweight Blade `<x-icon name="..." />` SVG component backed by static Lucide SVG definitions.
- **Rationale**:
  - Compiled `public/build/` assets deploy via cPanel File Manager with zero Node.js runtime on the server.
  - Inline Blade SVG icons require no runtime JavaScript icon-replacement script, never flicker during Livewire DOM morphing, and avoid heavy icon PHP package installations.
- **Alternatives Considered**:
  - *Client-side `lucide.createIcons()` script*: Breaks or flickers after Livewire partial DOM updates unless manually re-invoked on every lifecycle hook.
  - *SPA (React/Vue + API)*: Adds unnecessary build, CORS/token, and maintenance complexity forbidden by cPanel-first simplicity.

## 5. Self-Contained Multi-Factor Authentication (TOTP MFA)

- **Decision**: Use **`pragmarx/google2fa`** (RFC 6238 TOTP) paired with **`bacon/bacon-qr-code`** using its pure-PHP `SvgImageBackEnd` for authenticator enrollment QR codes, plus bcrypt-hashed single-use recovery codes.
- **Rationale**:
  - Works 100% offline/self-contained on shared hosting without SMS gateways, external APIs, or `imagick` PHP extensions.
  - `bacon/bacon-qr-code` is also directly reusable in Phase 4 for Report Card verification QR codes, maximizing dependency efficiency.
- **Alternatives Considered**:
  - *Email OTP on every login*: Depends on shared-hosting SMTP latency/deliverability during login.
  - *Custom TOTP crypto implementation*: Higher risk of subtle RFC 6238 timing/padding bugs compared to `pragmarx/google2fa`.

## 6. Private Storage & Safe File Uploads on cPanel

- **Decision**: Store all uploaded files (including private administrative files, backups, and institutional branding uploads) on Laravel's private `local` disk (`storage/app/private/`), never inside `public/`. Validate uploads via magic-byte MIME detection (`finfo` / Laravel `mimes` + `image` + max size), store under random UUID filenames, and serve allowed branding assets through a safe, read-only controller (`BrandingAssetController`) and private files strictly behind authorized controllers.
- **Rationale**:
  - Many cPanel shared-hosting accounts disable `symlink()`, causing `php artisan storage:link` to fail. Serving whitelisted branding assets from private storage via a controller eliminates symlink dependency while protecting `storage/app/private/` from direct Apache traversal.
- **Alternatives Considered**:
  - *`storage/app/public` + `storage:link`*: Fragile on shared cPanel hosts without SSH or with `symlink()` disabled.

## 7. Shared-Hosting Database Backup Strategy Without Daemon Workers

- **Decision**: Implement `BackupService` invoked by Artisan command `erp:backup-run` (registered in Laravel Scheduler for cPanel Cron execution and triggerable manually by Super Administrator). Attempt `mysqldump` only when `proc_open` and binary exist; otherwise fall back automatically to a pure-PHP PDO chunked SQL schema/data exporter into a temporary stream compressed with `ZipArchive` alongside `storage/app/private/` (excluding the `backups/` directory itself), logging results in `backup_logs` and pruning expired archives by configured retention days.
- **Rationale**: Shared cPanel hosts frequently disable `exec`/`proc_open` or restrict CLI `mysqldump`. A streaming pure-PHP PDO fallback ensures database backups succeed reliably across restrictive shared hosting environments without memory exhaustion.
- **Alternatives Considered**:
  - *`spatie/laravel-backup`*: Relies on `proc_open`/`mysqldump` via `spatie/db-dumper`, which fails on shared hosts where `proc_open` is disabled in `php.ini`.

## 8. cPanel Document Root & Non-SSH Deployment Layout

- **Decision**: Primary deployment places the entire Laravel repository at `/home/<cpaneluser>/pesantren-erp/` and points the domain/subdomain Document Root in cPanel to `/home/<cpaneluser>/pesantren-erp/public`. Provide a documented fallback layout (splitting `public/` contents into `public_html/` with hardened `index.php` paths and `.htaccess` blocking dotfiles) only for hosts that prohibit changing the primary domain's document root.
- **Rationale**: Guarantees `.env`, `app/`, `vendor/`, and `storage/` are unreachable over HTTP while maintaining clean Composer/artisan paths and File Manager uploadability.
