# Interface Contract: Routes, Middleware & RBAC Matrix (Phase 1)

**Date**: 2026-11-14
**Feature**: `001-phase1-foundation`

## Route & Middleware Contracts

All authenticated routes enforce `['auth', 'verified.active', 'mfa.verified', 'force.password.change']` (where `verified.active` checks `user->is_active === true` on every request and logs out deactivated users immediately, `mfa.verified` ensures pending TOTP challenges or mandatory admin MFA enrollments are completed before reaching ERP screens, and `force.password.change` redirects users flagged with `must_change_password` to `/profile/password` until updated).

### Public & Authentication Routes (`guest` / `auth`)

| Method | URI | Name | Access / Middleware | Purpose |
|---|---|---|---|---|
| `GET` | `/` | `home` | public | Redirects authenticated users to `/dashboard`, guests to `/login` (Phase 5 attaches public Website CMS here) |
| `GET` | `/branding/{asset}` | `branding.asset` | `asset` in `['logo', 'favicon']` | Streams validated branding asset safely from `storage/app/private/branding/` |
| `GET` | `/login` | `login` | `guest` | Renders sign-in page with pondok branding |
| `POST` | `/login` | `login.store` | `guest`, `throttle:login` | Authenticates by `email` or `username`, regenerates session, handles MFA challenge |
| `GET` | `/forgot-password` | `password.request` | `guest` | Password reset request screen |
| `POST` | `/forgot-password` | `password.email` | `guest`, `throttle:password-reset` | Dispatches reset token notification |
| `GET` | `/reset-password/{token}` | `password.reset` | `guest` | Password reset submission form |
| `POST` | `/reset-password` | `password.update` | `guest` | Completes reset and writes audit entry |
| `GET` | `/mfa/challenge` | `mfa.challenge` | `mfa.pending` | TOTP 6-digit or recovery code prompt during login |
| `POST` | `/mfa/challenge` | `mfa.verify` | `mfa.pending`, `throttle:mfa` | Verifies TOTP / consumes single-use recovery code, completes login |
| `POST` | `/logout` | `logout` | `auth` | Logs event, invalidates session, regenerates CSRF token |

### Core Authenticated Workspace (`auth`, `verified.active`)

| Method | URI | Name | Authorization Gate / Policy | Purpose |
|---|---|---|---|---|
| `GET` | `/dashboard` | `dashboard` | Authenticated active user | Role-adapted enterprise overview & quick actions |
| `GET` | `/profile` | `profile.edit` | Authenticated active user (`self`) | View own profile, roles, and active MFA status |
| `PUT` | `/profile` | `profile.update` | Authenticated active user (`self`) | Update own name, phone, email |
| `GET/PUT` | `/profile/password` | `profile.password.*` | Authenticated active user (`self`) | Change password (validates current password) |
| `GET/POST/DELETE` | `/profile/mfa` | `profile.mfa.*` | Authenticated active user (`self`) | Enroll TOTP QR, confirm code, regenerate recovery codes, disable MFA (blocked if policy requires MFA for user's role) |

### Core System, Users, Roles, Settings, Audit & Backup Routes

| Method | URI | Name | Authorization Gate / Policy | Purpose |
|---|---|---|---|---|
| `GET` | `/system/users` | `system.users.index` | `UserPolicy::viewAny` (`users.view`) | Paginated, searchable, role/status-filtered Livewire directory |
| `GET` | `/system/users/create` | `system.users.create` | `UserPolicy::create` (`users.create`) | Create user form |
| `POST` | `/system/users` | `system.users.store` | `UserPolicy::create` (`users.create`) | Validates via `StoreUserRequest`, blocks non-SuperAdmin escalation |
| `GET` | `/system/users/{user:public_id}/edit` | `system.users.edit` | `UserPolicy::update` (`users.update`) | Edit user profile and assigned roles |
| `PUT` | `/system/users/{user:public_id}` | `system.users.update` | `UserPolicy::update` (`users.update`) | Updates user via `UserManagementService` with escalation & last-admin guards |
| `PATCH` | `/system/users/{user:public_id}/toggle-status` | `system.users.toggle-status` | `UserPolicy::deactivate` (`users.deactivate`) | Activates/deactivates user (blocks last Super Administrator lockout) |
| `POST` | `/system/users/{user:public_id}/reset-password` | `system.users.reset-password` | `UserPolicy::update` (`users.update`) | Generates temporary password with `must_change_password = true` or sends reset link |
| `GET` | `/system/roles` | `system.roles.index` | `RolePolicy::viewAny` (`roles.view`) | Lists all 11+ roles with user counts and permission summaries |
| `GET` | `/system/roles/{role:slug}/edit` | `system.roles.edit` | `RolePolicy::update` (`roles.manage`) | Permission matrix editor grouped by module |
| `PUT` | `/system/roles/{role:slug}` | `system.roles.update` | `RolePolicy::update` (`roles.manage`) | Updates role permissions, bumps `permission_version`, writes audit log |
| `GET` | `/system/settings` | `system.settings.edit` | `Gate::allows('settings.view')` | Pondok profile, branding upload, security & backup preferences |
| `PUT` | `/system/settings` | `system.settings.update` | `Gate::allows('settings.update')` | Validates MIME/size, saves settings, writes before/after audit log |
| `GET` | `/system/audit-logs` | `system.audit-logs.index` | `Gate::allows('audit-logs.view')` | Read-only searchable/filterable immutable audit log viewer |
| `GET` | `/system/backups` | `system.backups.index` | `Gate::allows('backups.view')` | Backup execution logs, retention policy, cPanel Cron instructions & restore guide |
| `POST` | `/system/backups/run` | `system.backups.run` | `Gate::allows('backups.run')` | Triggers manual `BackupService` snapshot immediately |
| `GET` | `/system/backups/{backupLog}/download` | `system.backups.download` | `Gate::allows('backups.download')` | Streams private backup `.zip` exclusively to authorized Super Administrator |

## Baseline RBAC Seed Matrix (Phase 1)

| Role Slug | Display Name | Phase 1 Permissions |
|---|---|---|
| `super-administrator` | Super Administrator | All permissions (`*`, enforced via explicit permission seeding + protected Super Admin policy checks) |
| `administrator-pondok` | Administrator Pondok | `dashboard.view`, `users.view`, `users.create`, `users.update`, `users.deactivate`, `roles.view`, `settings.view`, `settings.update`, `audit-logs.view`, `backups.view` |
| `pengasuh` | Pengasuh / Pimpinan Pondok | `dashboard.view`, `users.view`, `roles.view`, `settings.view`, `audit-logs.view`, `backups.view` |
| `kepala-sekolah` | Kepala Sekolah / Madrasah | `dashboard.view`, `users.view` |
| `admin-akademik` | Admin Akademik | `dashboard.view`, `users.view` |
| `guru-ustaz` | Guru / Ustaz | `dashboard.view` |
| `wali-kelas` | Wali Kelas | `dashboard.view` |
| `bendahara` | Bendahara | `dashboard.view` |
| `pengurus-asrama` | Pengurus Asrama | `dashboard.view` |
| `santri` | Santri | `dashboard.view` |
| `wali-santri` | Wali Santri | `dashboard.view` |

*(Note: Phases 2–6 extend the `permissions` table with module-specific slugs—such as `students.*`, `academics.*`, `reports.*`, `finance.*`, `dormitory.*`, `tahfidz.*`, `cms.*`—without altering the RBAC engine.)*
