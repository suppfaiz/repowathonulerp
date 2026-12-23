---

description: "Actionable, dependency-ordered task list for Phase 1 — Core Foundation, Authentication, RBAC & Enterprise Shell"
---

# Tasks: Phase 1 — Core Foundation, Authentication, RBAC & Enterprise Shell

**Input**: Design documents from `/specs/001-phase1-foundation/`
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/plan.md), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/spec.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/research.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/data-model.md), [contracts/](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/contracts/routes-and-permissions.md), [quickstart.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/001-phase1-foundation/quickstart.md)

**Tests**: Required by Constitution Principle VII and `SC-007` — automated Feature and Unit tests are included per user story.

**Organization**: Tasks are grouped by Setup, Foundational infrastructure, each User Story (US1–US6 in priority order), and final Polish & cPanel documentation.

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Maps to user story from `spec.md` (`[US1]`..`[US6]`)
- All descriptions include exact repository-relative file paths.

---

## Phase 1: Setup (Shared Project & Asset Initialization)

**Purpose**: Bootstrap Laravel 12 Modular Monolith, install vetted shared-hosting-compatible packages, and configure Tailwind/Vite local asset compilation.

- [X] T001 Initialize Laravel 12 application skeleton (`php: ^8.2`) in repository root (`composer.json`, `bootstrap/app.php`, `config/`, `public/`, `routes/`)
- [X] T002 Install runtime Composer dependencies (`livewire/livewire:^3.5`, `pragmarx/google2fa:^8.0`, `bacon/bacon-qr-code:^3.0`) in `composer.json` and `composer.lock`
- [X] T003 [P] Install frontend dev-only dependencies (`tailwindcss`, `@tailwindcss/vite`, `lucide-static`) in `package.json` and configure local build in `vite.config.js`
- [X] T004 [P] Configure PSR-12 formatting (`pint.json`) and environment templates (`.env.example` with `SESSION_DRIVER=database`, `CACHE_STORE=file`, `FILESYSTEM_DISK=local`, `APP_DEBUG=false` guidance)
- [X] T005 [P] Configure `#142B4B` enterprise design tokens, typography, and Tailwind utilities in `resources/css/app.css` and minimal entry in `resources/js/app.js`
- [X] T006 Create Modular Monolith directory structure (`app/Modules/CoreSystem/`, `app/Modules/SystemSettingsAudit/`, `app/Support/Navigation/`, `storage/app/private/branding/`, `storage/app/private/backups/`) and register module service providers in `bootstrap/providers.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core database schema, base Eloquent models, permission-versioned RBAC resolution, immutable audit logging service, and module routing infrastructure required before any user story.

**⚠️ CRITICAL**: No user story implementation may begin until this phase is complete.

- [X] T007 Create `users`, `password_reset_tokens`, and `sessions` migration in `database/migrations/0001_01_01_000000_create_users_table.php` (`public_id` char(26) unique, `name` varchar(150) not null, `username` varchar(60) unique not null, `email` varchar(190) unique nullable, `phone` varchar(30) nullable indexed, `password` varchar(255) not null, `is_active` boolean default true indexed, `two_factor_secret` text nullable, `two_factor_confirmed_at` timestamp nullable, `last_login_at` timestamp nullable, `last_login_ip` varchar(45) nullable, `must_change_password` boolean default false, `permission_version` bigint unsigned default 1, `softDeletes`, composite index `(is_active, name)`)
- [X] T008 [P] Create RBAC tables migration (`roles`, `permissions`, `role_user`, `permission_role`) in `database/migrations/2026_11_14_000001_create_rbac_tables.php` (`roles.slug` varchar(80) unique, `roles.name` varchar(120), `roles.is_system` boolean default true, `roles.is_super_admin` boolean default false, `roles.sort_order` smallint unsigned default 100; `permissions.slug` varchar(120) unique, `permissions.module` varchar(60) indexed, `permissions.name` varchar(120); composite PKs on pivots with cascade delete)
- [X] T009 [P] Create `user_recovery_codes` migration in `database/migrations/2026_11_14_000002_create_user_recovery_codes_table.php` (`user_id` FK cascade, `code_hash` varchar(255), `used_at` timestamp nullable, composite index `(user_id, used_at)`)
- [X] T010 [P] Create `settings` migration in `database/migrations/2026_11_14_000003_create_settings_table.php` (`group` varchar(50) indexed, `key` varchar(100) unique, `value` text nullable, `value_type` varchar(20) default `'string'`, `is_encrypted` boolean default false, `updated_by` FK `users.id` null on delete)
- [X] T011 [P] Create `audit_logs` migration in `database/migrations/2026_11_14_000004_create_audit_logs_table.php` (`actor_id` FK `users.id` null on delete, `actor_name` varchar(150) nullable, `actor_ip` varchar(45) nullable, `user_agent` varchar(500) nullable, `event` varchar(80) indexed, `module` varchar(60) indexed, `auditable_type` varchar(120) nullable, `auditable_id` varchar(64) nullable, `old_values` json nullable, `new_values` json nullable, `description` varchar(500) not null, `created_at` timestamp not null indexed, composite indexes `(module, event)` and `(auditable_type, auditable_id)`)
- [X] T012 [P] Create `backup_logs` migration in `database/migrations/2026_11_14_000005_create_backup_logs_table.php` (`triggered_by` FK `users.id` null on delete, `trigger_type` varchar(20), `scope` varchar(40), `disk` varchar(40) default `'local'`, `file_path` varchar(255) nullable, `file_size_bytes` bigint unsigned nullable, `status` varchar(20) indexed, `message` text nullable, `expires_at` timestamp nullable indexed, `created_at` timestamp not null indexed)
- [X] T013 [P] Implement `User` model (with ULID `public_id` auto-generation, `SoftDeletes`, encrypted `two_factor_secret` cast, `roles()` relation, `recoveryCodes()` relation, and `permission_version` helpers) in `app/Modules/CoreSystem/Models/User.php` and configure `config/auth.php` provider model
- [X] T014 [P] Implement `Role`, `Permission`, and `UserRecoveryCode` models in `app/Modules/CoreSystem/Models/Role.php`, `app/Modules/CoreSystem/Models/Permission.php`, and `app/Modules/CoreSystem/Models/UserRecoveryCode.php`
- [X] T015 [P] Implement `Setting` and immutable `AuditLog` models (blocking Eloquent `updating`/`deleting` events on `AuditLog`) in `app/Modules/SystemSettingsAudit/Models/Setting.php` and `app/Modules/SystemSettingsAudit/Models/AuditLog.php`
- [X] T016 Implement `AuditLogService` (with sensitive key scrubbing for `password`, `two_factor_secret`, `remember_token`, and request IP/user-agent capture) in `app/Modules/SystemSettingsAudit/Services/AuditLogService.php`
- [X] T017 Implement `AccessControlService` (union permission resolution across all assigned user roles, file/database caching keyed by `user:{id}:v{permission_version}`, and `bumpPermissionVersion` helpers) in `app/Modules/CoreSystem/Services/AccessControlService.php`
- [X] T018 Implement `CoreSystemServiceProvider` (registering `Gate::before`/permission gates, module routes, and views) and `SystemSettingsAuditServiceProvider` in `app/Modules/CoreSystem/CoreSystemServiceProvider.php` and `app/Modules/SystemSettingsAudit/SystemSettingsAuditServiceProvider.php`
- [X] T019 Create baseline database seeders (`RolePermissionSeeder` with all 11 institutional roles and Phase 1 permissions, `PondokSettingSeeder`, `InitialAdminSeeder`, and `DatabaseSeeder`) in `database/seeders/`
- [X] T020 Configure production-safe exception handling (no stack traces leaked when `APP_DEBUG=false`), HTTPS secure cookie defaults (`config/session.php`), and base `/` redirect in `bootstrap/app.php` and `routes/web.php`

**Checkpoint**: Migrations, seeders, core RBAC resolution, and immutable audit logging compile and migrate cleanly on a fresh database.

---

## Phase 3: User Story 1 — Secure Authentication & Account Protection (Priority: P1) 🎯 MVP

**Goal**: Enable secure sign-in (email or username), login throttling (`5` attempts / `15` min), session regeneration, logout, self-service password change/reset, active-account enforcement, and TOTP MFA enrollment & challenge with single-use recovery codes.

**Independent Test**: Sign in with valid/invalid credentials, trigger 5-attempt lockout, verify session ID changes on login, enforce deactivated-user rejection, complete TOTP MFA enrollment and login challenge, and execute password reset/change flows.

### Tests for User Story 1

- [X] T021 [P] [US1] Write Unit tests for `MfaService` (TOTP secret generation, valid/invalid code verification, recovery code generation & single-use consumption) in `tests/Unit/MfaServiceTest.php`
- [X] T022 [P] [US1] Write Feature tests for authentication (`email` and `username` login, generic error message, session regeneration, `5`-attempt/`15`-min throttling, inactive account block, logout, and audit entries) in `tests/Feature/CoreSystem/AuthenticationTest.php`
- [X] T023 [P] [US1] Write Feature tests for TOTP MFA login challenge, mandatory admin MFA enforcement, recovery code fallback, and password reset/change flows in `tests/Feature/CoreSystem/MfaAndPasswordTest.php`

### Implementation for User Story 1

- [X] T024 [P] [US1] Implement `AuthService` (credential verification by `email` or `username`, active status guard, rate limiter key normalization, session regeneration, `last_login_at`/`last_login_ip` update, and audit logging) in `app/Modules/CoreSystem/Services/AuthService.php`
- [X] T025 [P] [US1] Implement `MfaService` (TOTP secret encryption via `pragmarx/google2fa`, inline SVG QR rendering via `bacon/bacon-qr-code`, bcrypt-hashed 8-code recovery generation & single-use verification) in `app/Modules/CoreSystem/Services/MfaService.php`
- [X] T026 [US1] Implement active-account, MFA-verified, and forced-password-change middleware (`EnsureAccountIsActive`, `EnsureMfaVerified`, `EnsurePasswordChanged`) in `app/Modules/CoreSystem/Http/Middleware/` and register aliases in `bootstrap/app.php`
- [X] T027 [P] [US1] Create `LoginRequest`, `UpdateProfileRequest`, and `UpdatePasswordRequest` Form Requests in `app/Modules/CoreSystem/Http/Requests/`
- [X] T028 [US1] Implement `AuthenticatedSessionController`, `MfaChallengeController`, `PasswordResetController`, and `ProfileController` in `app/Modules/CoreSystem/Http/Controllers/`
- [X] T029 [P] [US1] Build guest layout `<x-layouts.guest>` and authentication/MFA/password views (`login`, `forgot-password`, `reset-password`, `mfa-challenge`, `profile`) in `resources/views/components/layouts/guest.blade.php` and `resources/views/modules/core-system/`
- [X] T030 [US1] Register all public, auth, MFA, and self-profile routes with rate-limiting middleware in `app/Modules/CoreSystem/routes.php`

**Checkpoint**: User Story 1 is independently functional, testable, and passes `AuthenticationTest`, `MfaAndPasswordTest`, and `MfaServiceTest`.

---

## Phase 4: User Story 2 — Role-Based Access Control & Permission Enforcement (Priority: P1)

**Goal**: Provide Super Administrator role & permission matrix management across all 11 baseline roles, enforce backend `Policy`/`Gate` checks on every route and action, support multi-role assignments, invalidate cached permissions immediately on change, and prevent privilege escalation or last-Super-Admin lockout.

**Independent Test**: Sign in across multiple seeded roles, confirm unauthorized routes return `403`, assign multiple roles to one user and verify union permissions, update role permissions and verify active sessions reflect changes immediately, and verify last-Super-Admin demotion is rejected.

### Tests for User Story 2

- [X] T031 [P] [US2] Write Unit tests for `AccessControlService` (11-role union permissions, cache hit & immediate invalidation on `permission_version` bump) in `tests/Unit/AccessControlServiceTest.php`
- [X] T032 [P] [US2] Write Feature tests for RBAC matrix enforcement across all 11 roles, mid-session permission updates, non-Super-Admin escalation blocking, and role management CRUD in `tests/Feature/CoreSystem/RbacEnforcementTest.php`

### Implementation for User Story 2

- [X] T033 [P] [US2] Implement `RolePolicy` (restricting role permission edits strictly to `super-administrator`, protecting `is_system` role deletion, and preventing removal of essential admin lockout protections) in `app/Modules/CoreSystem/Policies/RolePolicy.php`
- [X] T034 [P] [US2] Create `UpdateRolePermissionsRequest` Form Request validating permission IDs and protected `super-administrator` invariants in `app/Modules/CoreSystem/Http/Requests/Role/UpdateRolePermissionsRequest.php`
- [X] T035 [US2] Extend `AccessControlService` with transactional `updateRolePermissions(Role $role, array $permissionIds, User $actor)` that bumps `permission_version` for affected users and writes an immutable `role.permissions_updated` audit log in `app/Modules/CoreSystem/Services/AccessControlService.php`
- [X] T036 [US2] Implement `RoleController` (`index`, `edit`, `update`) and `RoleTable` Livewire component in `app/Modules/CoreSystem/Http/Controllers/RoleController.php` and `app/Modules/CoreSystem/Livewire/RoleTable.php`
- [X] T037 [P] [US2] Create role listing and grouped permission-matrix editor Blade views in `resources/views/modules/core-system/roles/index.blade.php` and `resources/views/modules/core-system/roles/edit.blade.php`
- [X] T038 [US2] Register `/system/roles` routes with `RolePolicy` authorization middleware in `app/Modules/CoreSystem/routes.php`

**Checkpoint**: User Stories 1 and 2 work together with full backend RBAC enforcement across all 11 institutional roles.

---

## Phase 5: User Story 3 — User Lifecycle Management (Priority: P2)

**Goal**: Enable authorized administrators to list, search, filter, create, edit, assign multiple roles to, reset passwords for, and activate/deactivate users cleanly while preserving audit history and blocking privilege escalation or self/last-Super-Admin lockout.

**Independent Test**: Create a new user with multiple roles, filter directory by keyword/role/status across paginated pages, trigger an admin password reset (`must_change_password = true`), deactivate the user, confirm login denial, and verify historical audit entries retain actor identity.

### Tests for User Story 3

- [X] T039 [P] [US3] Write Feature tests for `UserDirectory`, user creation/update/deactivation, admin password reset, `Administrator Pondok` vs `Super Administrator` escalation guards, and last-Super-Admin protection in `tests/Feature/CoreSystem/UserManagementTest.php`

### Implementation for User Story 3

- [X] T040 [P] [US3] Implement `UserPolicy` (`viewAny`, `create`, `update`, `deactivate`, enforcing `users.*` permissions and blocking non-Super-Admins from mutating `super-administrator` accounts) in `app/Modules/CoreSystem/Policies/UserPolicy.php`
- [X] T041 [P] [US3] Create `StoreUserRequest` and `UpdateUserRequest` Form Requests (`name` max 150 required, `username` max 60 unique lowercase regex, `email` max 190 nullable unique, `phone` max 30 nullable, `role_ids` array min 1 valid role IDs) in `app/Modules/CoreSystem/Http/Requests/User/`
- [X] T042 [US3] Implement `UserManagementService` (transactional user create/update/role sync, last-active-Super-Admin guard, non-Super-Admin escalation guard, temporary password reset with `must_change_password = true`, `permission_version` bump, and audit entries) in `app/Modules/CoreSystem/Services/UserManagementService.php`
- [X] T043 [US3] Implement `UserDirectory` Livewire component (server-side pagination, search on `name`/`username`/`email`, role and active-status filters, eager-loaded `roles`) and `UserController` in `app/Modules/CoreSystem/Livewire/UserDirectory.php` and `app/Modules/CoreSystem/Http/Controllers/UserController.php`
- [X] T044 [P] [US3] Build user directory, create, and edit Blade views (including role multi-select, confirmation dialog for deactivation/password reset, and empty state) in `resources/views/modules/core-system/users/`
- [X] T045 [US3] Register `/system/users` routes with `UserPolicy` authorization and `public_id` route model binding in `app/Modules/CoreSystem/routes.php`

**Checkpoint**: Authorized admins can manage the full user lifecycle safely without N+1 queries or privilege escalation gaps.

---

## Phase 6: User Story 4 — Pondok Identity & System Configuration (Priority: P2)

**Goal**: Allow authorized administrators to configure pondok identity, upload validated logo/favicon assets into private storage (served safely without requiring `storage:link`), and manage security & backup retention settings with full before/after audit logging.

**Independent Test**: Update pondok name/contact/security/backup settings, upload a valid PNG logo and verify `/branding/logo` streams it cleanly, upload a disguised invalid file and confirm rejection, and verify before/after values appear in `audit_logs`.

### Tests for User Story 4

- [X] T046 [P] [US4] Write Feature tests for Pondok Settings update, MIME/magic-byte rejection of disguised uploads (`.php`/`.exe` renamed to `.png`), authorized branding streaming, and before/after audit logging in `tests/Feature/SystemSettingsAudit/SettingsAndUploadTest.php`

### Implementation for User Story 4

- [X] T047 [P] [US4] Implement `SettingPolicy` (`view`, `update` via `settings.view` / `settings.update` permissions) in `app/Modules/SystemSettingsAudit/Policies/SettingPolicy.php`
- [X] T048 [P] [US4] Implement `PrivateStorageService` (magic-byte `finfo` MIME verification, allowed image constraints for PNG/JPG/WebP/ICO, UUID filenames in `storage/app/private/`, and safe streaming responses) in `app/Modules/SystemSettingsAudit/Services/PrivateStorageService.php`
- [X] T049 [US4] Implement `SettingService` (cached grouped settings retrieval, transactional typed updates, branding asset replacement, cache invalidation, and `setting.updated` before/after audit logging) in `app/Modules/SystemSettingsAudit/Services/SettingService.php`
- [X] T050 [P] [US4] Create `UpdateSettingsRequest` Form Request validating pondok profile fields, `security.session_timeout_minutes`, `security.admin_mfa_policy`, `backup.enabled`, `backup.retention_days`, and image uploads in `app/Modules/SystemSettingsAudit/Http/Requests/UpdateSettingsRequest.php`
- [X] T051 [US4] Implement `SettingController` and `BrandingAssetController` (serving only whitelisted `logo`/`favicon` keys from `storage/app/private/branding/` with HTTP cache headers) in `app/Modules/SystemSettingsAudit/Http/Controllers/`
- [X] T052 [P] [US4] Build categorized Pondok Settings Blade view (Profile, Branding, Security Policy, Backup Preferences) in `resources/views/modules/system-settings-audit/settings/edit.blade.php`
- [X] T053 [US4] Register `/system/settings` and `/branding/{asset}` routes in `app/Modules/SystemSettingsAudit/routes.php`

**Checkpoint**: Institutional identity, security defaults, and symlink-free private branding assets operate cleanly.

---

## Phase 7: User Story 5 — Enterprise Dashboard Shell & Role-Adapted Workspace (Priority: P2)

**Goal**: Deliver the `#142B4B` enterprise dashboard shell with permission-filtered left sidebar, responsive mobile drawer, top navigation bar, breadcrumbs, reusable UI component library (including inline Lucide SVG `<x-icon>`), and role-adapted `/dashboard` overview cards.

**Independent Test**: Sign in under multiple roles (e.g., Super Administrator, Bendahara, Guru / Ustaz, Wali Santri), inspect responsive layout at 1280px and 375px viewports, verify only permitted Phase 1 navigation items appear, and verify toast/modal/confirmation/empty states function properly.

### Tests for User Story 5

- [X] T054 [P] [US5] Write Feature tests verifying `/dashboard` renders role-specific summary cards and permission-filtered sidebar links across Super Administrator, Administrator Pondok, Guru / Ustaz, and Wali Santri roles in `tests/Feature/CoreSystem/DashboardShellTest.php`

### Implementation for User Story 5

- [X] T055 [P] [US5] Create inline Lucide SVG component `<x-icon>` backed by curated SVG paths from `lucide-static` in `resources/views/components/icon.blade.php`
- [X] T056 [P] [US5] Build reusable UI components (`badge`, `button`, `card`, `modal`, `confirm-dialog`, `empty-state`, `form-field`, `toast-container`) under `resources/views/components/ui/` matching `#142B4B` design tokens
- [X] T057 [US5] Implement `SidebarRegistry` returning permission-filtered navigation groups/items for authenticated users in `app/Support/Navigation/SidebarRegistry.php`
- [X] T058 [US5] Implement authenticated enterprise shell layout `<x-layouts.app>` (fixed/collapsible left sidebar, mobile slide-over drawer, top bar with pondok branding & user menu, breadcrumbs, and toast listener) in `resources/views/components/layouts/app.blade.php`
- [X] T059 [US5] Implement `DashboardService` (lightweight indexed counts for admin roles and clean role-specific summary/welcome context for operational/academic/guardian roles) and `DashboardController` in `app/Modules/CoreSystem/Services/DashboardService.php` and `app/Modules/CoreSystem/Http/Controllers/DashboardController.php`
- [X] T060 [P] [US5] Build role-adapted dashboard view in `resources/views/modules/core-system/dashboard/index.blade.php` and register `/dashboard` route in `app/Modules/CoreSystem/routes.php`

**Checkpoint**: Every authenticated view shares the consistent enterprise layout, responsive navigation, and reusable interaction primitives.

---

## Phase 8: User Story 6 — Security Audit Trail & Backup Readiness Visibility (Priority: P3)

**Goal**: Provide an immutable, searchable, filterable Audit Log viewer for authorized leadership and an automated/manual shared-hosting backup engine (`mysqldump` + pure-PHP PDO streaming fallback + `ZipArchive`) with retention pruning, `backup_logs` visibility, and secure private download.

**Independent Test**: Filter `/system/audit-logs` by actor/module/event/date range and verify no edit/delete endpoints exist; trigger `php artisan erp:backup-run` (and UI manual run), verify `.zip` archive creation under `storage/app/private/backups/`, verify retention pruning, and verify authorized-only download.

### Tests for User Story 6

- [X] T061 [P] [US6] Write Unit tests for `BackupService` (pure-PHP PDO SQL dump generation, ZipArchive packaging, `backup_logs` recording, and retention pruning) in `tests/Unit/BackupServiceTest.php`
- [X] T062 [P] [US6] Write Feature tests for `AuditLogViewer` filtering, audit record immutability (no update/delete routes or model mutation), `BackupController` access boundaries, manual backup trigger, and private `.zip` download authorization in `tests/Feature/SystemSettingsAudit/AuditAndBackupTest.php`

### Implementation for User Story 6

- [X] T063 [P] [US6] Implement `AuditLogPolicy` and `BackupLogPolicy` (`audit-logs.view`, `backups.view`, `backups.run`, `backups.download`) in `app/Modules/SystemSettingsAudit/Policies/`
- [X] T064 [P] [US6] Implement `BackupLog` model in `app/Modules/SystemSettingsAudit/Models/BackupLog.php`
- [X] T065 [US6] Implement `BackupService` (`mysqldump` when permitted with automatic pure-PHP PDO chunked SQL dumper fallback, `ZipArchive` packaging of DB dump + `storage/app/private/` excluding `backups/`, retention pruning, and `backup.completed`/`backup.failed` audit logs) in `app/Modules/SystemSettingsAudit/Services/BackupService.php`
- [X] T066 [US6] Implement `RunBackupCommand` (`erp:backup-run`) and register scheduled execution in `app/Modules/SystemSettingsAudit/Console/Commands/RunBackupCommand.php` and `routes/console.php`
- [X] T067 [US6] Implement `AuditLogViewer` Livewire component (paginated, filtered by actor/module/event/date) and `AuditLogController` in `app/Modules/SystemSettingsAudit/Livewire/AuditLogViewer.php` and `app/Modules/SystemSettingsAudit/Http/Controllers/AuditLogController.php`
- [X] T068 [US6] Implement `BackupController` (`index`, `run`, `download` streaming exclusively from private disk) in `app/Modules/SystemSettingsAudit/Http/Controllers/BackupController.php`
- [X] T069 [P] [US6] Build read-only Audit Log viewer and Backup Status & cPanel Cron/Restore guide Blade views in `resources/views/modules/system-settings-audit/audit-logs/index.blade.php` and `resources/views/modules/system-settings-audit/backups/index.blade.php`
- [X] T070 [US6] Register `/system/audit-logs` and `/system/backups` routes in `app/Modules/SystemSettingsAudit/routes.php`

**Checkpoint**: All 6 user stories are complete, auditable, recoverable, and independently testable.

---

## Phase 9: Polish, Documentation & Full Verification

**Purpose**: Finalize production build, cPanel shared-hosting documentation, security/PSR-12 verification, and end-to-end validation.

- [X] T071 [P] Write local setup and test execution guide in `docs/local-setup.md`
- [X] T072 [P] Write comprehensive cPanel shared-hosting deployment, non-SSH local-Composer alternative, MySQL Wizard/phpMyAdmin, SSL/TLS, Cron Job, off-host backup, and restore testing guide in `docs/cpanel-deployment.md`
- [X] T073 [P] Add Apache hardening `.htaccess` rules (blocking `.env`, dotfiles, and direct storage exposure if fallback public layout is used) in `public/.htaccess`
- [X] T074 Run local production asset compilation (`npm run build`), PSR-12 lint check (`./vendor/bin/pint --test`), and full automated test suite (`php artisan test`)
- [X] T075 Execute all smoke validation steps in `specs/001-phase1-foundation/quickstart.md` on a freshly migrated & seeded database

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Starts immediately — blocks Foundational (Phase 2).
- **Foundational (Phase 2)**: Depends on Phase 1 — **BLOCKS** all User Stories (Phases 3–8).
- **User Stories (Phases 3–8)**: All depend on Phase 2 completion.
  - **US1 (P1)** & **US2 (P1)**: Core security/RBAC MVP; US2 builds cleanly on `AccessControlService` from Phase 2 and can run in parallel with US1 once Phase 2 finishes.
  - **US3 (P2)** & **US4 (P2)** & **US5 (P2)**: Depend on Phase 2 (and share `<x-layouts.app>` from US5 for final page rendering, though models/services/Livewire/tests can be developed in parallel).
  - **US6 (P3)**: Depends on Phase 2 (`AuditLogService`, `Setting` retention values).
- **Polish (Phase 9)**: Depends on Phases 3–8 completion.

### User Story Dependency Graph

```text
Phase 1 (Setup)
  └── Phase 2 (Foundational: Schema, Models, AccessControlService, AuditLogService, Seeders)
        ├── Phase 3: US1 (Auth, Rate Limiting, TOTP MFA, Password Reset) [P1 MVP]
        ├── Phase 4: US2 (11-Role RBAC Matrix & Enforcement) [P1]
        ├── Phase 5: US3 (User Lifecycle Management) [P2]
        ├── Phase 6: US4 (Pondok Settings & Safe Private Branding Uploads) [P2]
        ├── Phase 7: US5 (Enterprise #142B4B Shell, Sidebar & Role Dashboard) [P2]
        └── Phase 8: US6 (Audit Log Viewer & Shared-Hosting Backup Engine) [P3]
              └── Phase 9 (cPanel Docs, Production Build, Full Test & Quickstart Verification)
```

### Parallel Opportunities per Story

- **Phase 2**: `T008`–`T012` (migrations) and `T013`–`T015` (Eloquent models) can be implemented in parallel across separate files.
- **US1**: `T021`–`T023` (tests), `T024` (`AuthService`) + `T025` (`MfaService`), and `T027` (Form Requests) + `T029` (auth Blade views) can run in parallel.
- **US2**: `T031`–`T032` (tests), `T033` (`RolePolicy`), `T034` (Form Request), and `T037` (role views) can run in parallel.
- **US3**: `T040` (`UserPolicy`), `T041` (Form Requests), and `T044` (user views) can run in parallel.
- **US4**: `T047` (`SettingPolicy`), `T048` (`PrivateStorageService`), `T050` (Form Request), and `T052` (settings view) can run in parallel.
- **US5**: `T055` (`<x-icon>`) and `T056` (`<x-ui.*>` components) can be built in parallel before `T058` (`<x-layouts.app>`).
- **US6**: `T061`–`T062` (tests), `T063` (policies), `T064` (`BackupLog`), and `T069` (audit/backup views) can run in parallel.

---

## Parallel Example: User Story 1 (MVP)

```text
# Parallel test authoring:
- T021 [P] [US1] Unit tests for MfaService in tests/Unit/MfaServiceTest.php
- T022 [P] [US1] Feature tests for auth & throttling in tests/Feature/CoreSystem/AuthenticationTest.php
- T023 [P] [US1] Feature tests for MFA & password reset in tests/Feature/CoreSystem/MfaAndPasswordTest.php

# Parallel service & request implementation:
- T024 [P] [US1] AuthService in app/Modules/CoreSystem/Services/AuthService.php
- T025 [P] [US1] MfaService in app/Modules/CoreSystem/Services/MfaService.php
- T027 [P] [US1] Login/Profile Form Requests in app/Modules/CoreSystem/Http/Requests/
```

---

## Implementation Strategy

### MVP First (Phase 1 + Phase 2 + US1 + US2)

1. Complete **Phase 1 (Setup)** and **Phase 2 (Foundational)**.
2. Deliver **US1 (Auth & MFA)** and **US2 (11-Role RBAC)** as the security-critical MVP core.
3. **STOP & VERIFY**: Run `php artisan test` on auth, MFA, throttling, and 11-role RBAC boundaries.

### Incremental Phase 1 Completion

4. Deliver **US5 (Enterprise Shell)** + **US3 (User Management)** + **US4 (Pondok Settings & Branding)**.
5. Deliver **US6 (Audit Log Viewer & Shared-Hosting Backup Engine)**.
6. Complete **Phase 9 (cPanel Deployment Docs, Production Build & Full Verification)** so Phase 1 is 100% runnable locally and deployable to cPanel before advancing to Phase 2 (`Master Data Santri`).

---

## Notes

- `[P]` tasks operate on distinct files with no unmet dependency on incomplete sibling tasks.
- Never place business logic inside controllers or Livewire components; delegate to `Services/`.
- Never store uploaded files or backup `.zip` archives inside `public/`.
- Ensure `npm run build` compiles clean static assets to `public/build/` with zero Node.js required in production.
