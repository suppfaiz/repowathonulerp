# Implementation Plan: Phase 1 — Core Foundation, Authentication, RBAC & Enterprise Shell

**Branch**: `001-phase1-foundation` | **Date**: 2026-11-14 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/spec.md)

**Input**: Feature specification from `/specs/001-phase1-foundation/spec.md`

## Summary

Deliver Phase 1 of the **ERP Pondok Pesantren** as a secure, cPanel-ready Laravel 12 Modular Monolith providing credential and TOTP MFA authentication, backend-enforced RBAC across all 11 core pesantren roles, full user lifecycle management, institutional pondok/security/backup configuration, a `#142B4B` enterprise dashboard shell built with Blade + Livewire 3 + Alpine.js + Tailwind CSS + inline Lucide SVGs, an immutable security audit log, and a Cron-compatible pure-PHP/mysqldump backup engine writing encrypted/private archives under `storage/app/private/backups/`.

## Technical Context

**Language/Version**: PHP 8.2+ (Laravel 12 `^12.0`, tested locally on PHP 8.5.2; cPanel MultiPHP 8.2/8.3+ compatible)
**Primary Dependencies**: `laravel/framework:^12.0`, `livewire/livewire:^3.5` (includes Alpine.js), `pragmarx/google2fa:^8.0` (RFC 6238 TOTP), `bacon/bacon-qr-code:^3.0` (pure-PHP SVG QR rendering, also reusable in Phase 4); dev/build only: `tailwindcss`, `vite`, `lucide-static`
**Storage**: MySQL 8.0+ / MariaDB 10.6+ (InnoDB, `utf8mb4_unicode_ci`) for relational data; SQLite `:memory:` / test DB for automated PHPUnit execution; Laravel private `local` disk (`storage/app/private/`) for branding assets and backup archives; `file` or `database` driver for sessions and cache
**Testing**: PHPUnit 11 (`php artisan test`) with Feature and Unit test suites covering auth, rate limiting, TOTP MFA, 11-role RBAC/IDOR boundaries, user management, MIME/content upload validation, audit logs, and backup execution
**Target Platform**: Shared hosting Apache + cPanel (`public/` as domain document root, HTTPS/SSL-TLS, cPanel Cron Jobs for Laravel Scheduler); zero VPS, Docker, Redis, Supervisor, WebSocket, or Node.js runtime in production
**Project Type**: Modular Monolith Web Application (Server-rendered Blade + Livewire 3)
**Performance Goals**: Paginated directories and audit logs (`1,000+` rows) search/filter under `<2s`; zero N+1 queries via eager loading; chunked PDO backup streaming to stay within shared-hosting PHP memory/execution limits
**Constraints**: PSR-12, business logic strictly in Service classes, backend-enforced Policies & Gates, `APP_DEBUG=false` in production, no `chmod 777`, no `storage:link` dependency, no HTTP Artisan/Composer endpoints, cPanel File Manager deployable
**Scale/Scope**: Single Pondok Pesantren institution (Phase 1 covers `CoreSystem` & `SystemSettingsAudit` modules across 9 database tables, 11 baseline roles, and 16 functional requirements)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Constitution Principle / Gate | Pre-Design | Post-Design | Verification Summary |
|---|---|---|---|
| **I. Shared-Hosting & cPanel-First Simplicity** | PASS | PASS | Uses Laravel 12 + PHP 8.2+, file/database session & cache, local Vite build (`npm run build`), cPanel Cron `schedule:run`, private disk controller avoiding `storage:link`, and pure-PHP PDO backup fallback. Zero Redis/Docker/Node/Supervisor runtime dependencies. |
| **II. Modular Monolith Architecture** | PASS | PASS | Organizes code natively under `app/Modules/` (`CoreSystem` and `SystemSettingsAudit` in Phase 1, establishing the pattern for all 14 modules) with dedicated `Services/`, `Policies/`, `Http/Requests/`, `Http/Controllers/`, `Livewire/`, and `Models/`. Zero business logic in controllers or Livewire components. |
| **III. Security & Child Data Protection** | PASS | PASS | Enforces backend `Gate` & `Policy` checks on every route, login throttling (`5/15m`), session regeneration, Secure/HttpOnly cookies, TOTP MFA + recovery codes, escalation & last-Super-Admin guards, MIME/content validation, private storage, immutable `audit_logs`, and `APP_DEBUG=false`. |
| **IV. Data Integrity, Historical Preservation & Backup** | PASS | PASS | Normalized InnoDB schema with `public_id` ULIDs, soft deletes on `users` to preserve audit attribution, DB transactions on multi-step mutations, `erp:backup-run` with retention pruning and `backup_logs`, plus documented off-host & restore testing guidance. |
| **V. Performance & Shared-Hosting Resilience** | PASS | PASS | Server-side Livewire pagination, indexed search/filter columns, eager loading (`with('roles')`), versioned permission caching, and chunked streaming in `BackupService`. |
| **VI. Enterprise UI/UX & Design System** | PASS | PASS | Implements `#142B4B` primary navy + `#FFFFFF`/`#F8FAFC` surfaces, left sidebar filtered by backend permissions, top nav, breadcrumbs, role-adapted dashboard cards, modals, confirm dialogs, toasts, empty states, and inline Lucide SVGs. |
| **VII. Coding Standards, Testing & Real Functionality** | PASS | PASS | Minimal vetted dependencies (`livewire`, `google2fa`, `bacon-qr-code`), zero placeholder/fake features (only Phase 1 real working modules appear in navigation), comprehensive PHPUnit Feature & Unit tests, and full local + cPanel setup docs. |

*Result*: **ALL GATES PASSED** — zero Constitution violations requiring Complexity Tracking exceptions.

## Project Structure

### Documentation (this feature)

```text
specs/001-phase1-foundation/
├── plan.md                              # This file (/speckit-plan output)
├── research.md                          # Phase 0 architectural decisions
├── data-model.md                        # Phase 1 ERD, tables, indexes, state transitions
├── quickstart.md                        # Local verification & cPanel deployment checklist
├── contracts/
│   ├── routes-and-permissions.md        # HTTP routes, middleware, Policy/Gate & 11-role matrix
│   └── ui-design-system.md              # Enterprise tokens, layout & Blade component contracts
└── tasks.md                             # Phase 2 output (/speckit-tasks - not created here)
```

### Source Code (repository root)

```text
app/
├── Modules/
│   ├── CoreSystem/                      # Module 1: Auth, MFA, RBAC, Users, Dashboard
│   │   ├── CoreSystemServiceProvider.php
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── Auth/
│   │   │   │   │   ├── AuthenticatedSessionController.php
│   │   │   │   │   ├── MfaChallengeController.php
│   │   │   │   │   └── PasswordResetController.php
│   │   │   │   ├── DashboardController.php
│   │   │   │   ├── ProfileController.php
│   │   │   │   ├── RoleController.php
│   │   │   │   └── UserController.php
│   │   │   ├── Middleware/
│   │   │   │   ├── EnsureAccountIsActive.php
│   │   │   │   ├── EnsureMfaVerified.php
│   │   │   │   └── EnsurePasswordChanged.php
│   │   │   └── Requests/
│   │   │       ├── Auth/LoginRequest.php
│   │   │       ├── Profile/UpdatePasswordRequest.php
│   │   │       ├── Profile/UpdateProfileRequest.php
│   │   │       ├── Role/UpdateRolePermissionsRequest.php
│   │   │       ├── User/StoreUserRequest.php
│   │   │       └── User/UpdateUserRequest.php
│   │   ├── Livewire/
│   │   │   ├── RoleTable.php
│   │   │   └── UserDirectory.php
│   │   ├── Models/
│   │   │   ├── Permission.php
│   │   │   ├── Role.php
│   │   │   ├── User.php
│   │   │   └── UserRecoveryCode.php
│   │   ├── Policies/
│   │   │   ├── RolePolicy.php
│   │   │   └── UserPolicy.php
│   │   ├── Services/
│   │   │   ├── AccessControlService.php
│   │   │   ├── AuthService.php
│   │   │   ├── DashboardService.php
│   │   │   ├── MfaService.php
│   │   │   └── UserManagementService.php
│   │   └── routes.php
│   │
│   └── SystemSettingsAudit/             # Module 14: Pondok Settings, Audit Logs, Backups
│       ├── SystemSettingsAuditServiceProvider.php
│       ├── Console/
│       │   └── Commands/
│       │       └── RunBackupCommand.php
│       ├── Http/
│       │   ├── Controllers/
│       │   │   ├── AuditLogController.php
│       │   │   ├── BackupController.php
│       │   │   ├── BrandingAssetController.php
│       │   │   └── SettingController.php
│       │   └── Requests/
│       │       └── UpdateSettingsRequest.php
│       ├── Livewire/
│       │   └── AuditLogViewer.php
│       ├── Models/
│       │   ├── AuditLog.php
│       │   ├── BackupLog.php
│       │   └── Setting.php
│       ├── Policies/
│       │   ├── AuditLogPolicy.php
│       │   ├── BackupLogPolicy.php
│       │   └── SettingPolicy.php
│       ├── Services/
│       │   ├── AuditLogService.php
│       │   ├── BackupService.php
│       │   ├── PrivateStorageService.php
│       │   └── SettingService.php
│       └── routes.php
│
├── Support/
│   └── Navigation/
│       └── SidebarRegistry.php          # Permission-filtered module navigation registry

bootstrap/
└── providers.php                        # Registers CoreSystem & SystemSettingsAudit providers

database/
├── migrations/                          # Ordered Phase 1 InnoDB migrations
└── seeders/
    ├── DatabaseSeeder.php
    ├── InitialAdminSeeder.php
    ├── PondokSettingSeeder.php
    └── RolePermissionSeeder.php

docs/
├── local-setup.md                       # Local development setup & verification guide
└── cpanel-deployment.md                 # Shared hosting File Manager, DB Wizard, Cron & backup/restore guide

resources/
├── css/
│   └── app.css                          # Tailwind CSS + #142B4B enterprise design tokens
├── js/
│   └── app.js                           # Minimal Vite entry (Livewire supplies Alpine)
└── views/
    ├── components/
    │   ├── icon.blade.php               # Inline Lucide SVG component
    │   ├── layouts/
    │   │   ├── app.blade.php            # Authenticated sidebar + topbar + breadcrumbs + toasts
    │   │   └── guest.blade.php          # Auth card layout
    │   └── ui/                          # Reusable badge, button, card, modal, confirm-dialog, empty-state, form-field, toast
    └── modules/
        ├── core-system/                 # Auth, MFA, dashboard, profile, users, roles views
        └── system-settings-audit/       # Settings, audit-logs, backups views

routes/
├── console.php                          # Schedules erp:backup-run per pondok setting
└── web.php                              # Base fallback / health redirect

storage/app/private/
├── branding/                            # Validated pondok logo & favicon (served via BrandingAssetController)
└── backups/                             # Private backup .zip archives (never web-accessible)

tests/
├── Feature/
│   ├── CoreSystem/                      # Auth, MFA, RBAC, escalation, user CRUD, dashboard tests
│   └── SystemSettingsAudit/             # Settings, MIME upload rejection, audit immutability, backup tests
└── Unit/
    ├── AccessControlServiceTest.php
    ├── BackupServiceTest.php
    └── MfaServiceTest.php
```

**Structure Decision**: A native Laravel 12 Modular Monolith under `app/Modules/` provides logical isolation across the 14 planned modules (starting with `CoreSystem` and `SystemSettingsAudit` in Phase 1) with zero external module-loader dependencies, clean PSR-4 namespaces, and full compatibility with Laravel's `route:cache`, `config:cache`, and `view:cache` on shared cPanel hosting. Future phases add sibling folders (`WebsiteCms`, `MasterSantri`, `Academic`, `OnlineReportCard`, `Finance`, etc.) registered cleanly via `bootstrap/providers.php` and `SidebarRegistry`.

## Complexity Tracking

*No Constitution violations. No justification rows required.*
