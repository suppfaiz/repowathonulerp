# Data Model & ERD: Phase 1 — Core Foundation

**Date**: 2026-11-14
**Feature**: `001-phase1-foundation`
**Database Engine**: MySQL 8.0+ / MariaDB 10.6+ (InnoDB, `utf8mb4_unicode_ci`)

## Entity-Relationship Diagram

```mermaid
erDiagram
    users ||--o{ role_user : "assigned"
    roles ||--o{ role_user : "held_by"
    roles ||--o{ permission_role : "grants"
    permissions ||--o{ permission_role : "belongs_to"
    users ||--o{ user_recovery_codes : "owns"
    users ||--o{ audit_logs : "performs"
    users ||--o{ settings : "updates"
    users ||--o{ backup_logs : "triggers"

    users {
        bigint id PK
        char public_id UK
        string name
        string username UK
        string email UK
        string phone
        string password
        boolean is_active
        timestamp email_verified_at
        text two_factor_secret
        timestamp two_factor_confirmed_at
        timestamp last_login_at
        string last_login_ip
        boolean must_change_password
        bigint permission_version
        remember_token string
        timestamps created_at_updated_at
        timestamp deleted_at
    }

    roles {
        bigint id PK
        string slug UK
        string name
        string description
        boolean is_system
        boolean is_super_admin
        integer sort_order
        timestamps created_at_updated_at
    }

    permissions {
        bigint id PK
        string slug UK
        string module
        string name
        string description
        timestamps created_at_updated_at
    }

    role_user {
        bigint role_id PK,FK
        bigint user_id PK,FK
        timestamp created_at
    }

    permission_role {
        bigint permission_id PK,FK
        bigint role_id PK,FK
        timestamp created_at
    }

    user_recovery_codes {
        bigint id PK
        bigint user_id FK
        string code_hash
        timestamp used_at
        timestamps created_at_updated_at
    }

    settings {
        bigint id PK
        string group
        string key UK
        text value
        string value_type
        boolean is_encrypted
        bigint updated_by FK
        timestamps created_at_updated_at
    }

    audit_logs {
        bigint id PK
        bigint actor_id FK
        string actor_name
        string actor_ip
        string user_agent
        string event
        string module
        string auditable_type
        string auditable_id
        json old_values
        json new_values
        string description
        timestamp created_at
    }

    backup_logs {
        bigint id PK
        bigint triggered_by FK
        string trigger_type
        string scope
        string disk
        string file_path
        bigint file_size_bytes
        string status
        text message
        timestamp expires_at
        timestamp created_at
    }
```

## Table Specifications & Constraints

### 1. `users`

Represents every authenticated actor across all 11+ roles.

- **Primary Key**: `id` (`bigint unsigned`, auto-increment)
- **Immutable Identifier**: `public_id` (`char(26)` ULID or `char(36)` UUID, `unique`) — safe external/internal reference that never changes if `username` or `email` is updated.
- **Columns & Constraints**:
  - `name` (`varchar(150)`, not null)
  - `username` (`varchar(60)`, unique, not null) — normalized lowercase alphanumeric/dots/underscores/hyphens
  - `email` (`varchar(190)`, unique, nullable or not null — nullable allows future santri accounts without personal email; unique when set)
  - `phone` (`varchar(30)`, nullable, indexed)
  - `password` (`varchar(255)`, not null) — Laravel bcrypt/argon2 hash
  - `is_active` (`boolean`, default `true`, indexed)
  - `email_verified_at` (`timestamp`, nullable)
  - `two_factor_secret` (`text`, nullable) — encrypted via Laravel `Crypt`
  - `two_factor_confirmed_at` (`timestamp`, nullable)
  - `last_login_at` (`timestamp`, nullable)
  - `last_login_ip` (`varchar(45)`, nullable)
  - `must_change_password` (`boolean`, default `false`)
  - `permission_version` (`bigint unsigned`, default `1`) — incremented whenever user's roles or role permissions change to bust cached permission lookups immediately
  - `remember_token` (`varchar(100)`, nullable)
  - `created_at`, `updated_at` (`timestamps`)
  - `deleted_at` (`timestamp`, nullable) — soft-delete archival preserves audit attribution
- **Indexes**: `idx_users_active_name (is_active, name)`, `idx_users_email (email)`, `idx_users_username (username)`

### 2. `roles`

Pre-seeded with the 11 institutional roles; extensible by Super Administrator.

- **Columns**:
  - `id` (`bigint unsigned`, PK)
  - `slug` (`varchar(80)`, unique, not null) — e.g., `super-administrator`, `administrator-pondok`, `pengasuh`, `kepala-sekolah`, `admin-akademik`, `guru-ustaz`, `wali-kelas`, `bendahara`, `pengurus-asrama`, `santri`, `wali-santri`
  - `name` (`varchar(120)`, not null)
  - `description` (`varchar(255)`, nullable)
  - `is_system` (`boolean`, default `true`) — prevents deletion of core institutional roles
  - `is_super_admin` (`boolean`, default `false`) — protected flag checked for escalation/lockout guards
  - `sort_order` (`smallint unsigned`, default `100`)
  - `created_at`, `updated_at`

### 3. `permissions`

Atomic module-scoped capabilities (`<module>.<action>`).

- **Columns**:
  - `id` (`bigint unsigned`, PK)
  - `slug` (`varchar(120)`, unique, not null) — e.g., `users.view`, `users.create`, `users.update`, `users.deactivate`, `roles.manage`, `settings.view`, `settings.update`, `audit-logs.view`, `backups.view`, `backups.run`
  - `module` (`varchar(60)`, not null, indexed)
  - `name` (`varchar(120)`, not null)
  - `description` (`varchar(255)`, nullable)
  - `created_at`, `updated_at`

### 4. `role_user` & `permission_role`

- `role_user`: composite PK `(role_id, user_id)`, FK `role_id -> roles.id` (cascade delete), FK `user_id -> users.id` (cascade delete), `created_at`.
- `permission_role`: composite PK `(permission_id, role_id)`, FK `permission_id -> permissions.id` (cascade delete), FK `role_id -> roles.id` (cascade delete), `created_at`.

### 5. `user_recovery_codes`

Single-use backup codes for TOTP MFA recovery.

- **Columns**: `id` (PK), `user_id` (FK `users.id` cascade), `code_hash` (`varchar(255)`), `used_at` (`timestamp`, nullable), `created_at`, `updated_at`.
- **Indexes**: `idx_recovery_user_used (user_id, used_at)`.

### 6. `settings`

Key-value institutional and operational configuration partitioned by group.

- **Columns**:
  - `id` (PK)
  - `group` (`varchar(50)`, not null, indexed) — `pondok`, `branding`, `security`, `backup`
  - `key` (`varchar(100)`, unique, not null) — e.g., `pondok.name`, `pondok.short_name`, `pondok.address`, `pondok.phone`, `pondok.email`, `pondok.motto`, `pondok.pengasuh_name`, `branding.logo_path`, `branding.favicon_path`, `security.session_timeout_minutes`, `security.admin_mfa_policy`, `backup.enabled`, `backup.retention_days`, `backup.schedule_time`
  - `value` (`text`, nullable)
  - `value_type` (`varchar(20)`, default `'string'`) — `string`, `integer`, `boolean`, `json`, `file`
  - `is_encrypted` (`boolean`, default `false`)
  - `updated_by` (`bigint unsigned`, nullable, FK `users.id` null on delete)
  - `created_at`, `updated_at`

### 7. `audit_logs`

Append-only, immutable audit log table. Application service exposes read and create methods only (no update or delete actions).

- **Columns**:
  - `id` (PK)
  - `actor_id` (`bigint unsigned`, nullable, FK `users.id` null on delete)
  - `actor_name` (`varchar(150)`, nullable) — snapshot preserved even if actor is archived/renamed
  - `actor_ip` (`varchar(45)`, nullable)
  - `user_agent` (`varchar(500)`, nullable)
  - `event` (`varchar(80)`, not null, indexed) — e.g., `auth.login`, `auth.login_failed`, `auth.rate_limited`, `auth.logout`, `auth.mfa_enabled`, `user.created`, `user.updated`, `user.deactivated`, `role.permissions_updated`, `setting.updated`, `backup.completed`, `backup.failed`
  - `module` (`varchar(60)`, not null, indexed)
  - `auditable_type` (`varchar(120)`, nullable)
  - `auditable_id` (`varchar(64)`, nullable)
  - `old_values` (`json`, nullable) — scrubbed of `password`, `two_factor_secret`, `remember_token`
  - `new_values` (`json`, nullable) — scrubbed of secrets
  - `description` (`varchar(500)`, not null)
  - `created_at` (`timestamp`, not null, indexed)
- **Indexes**: `idx_audit_module_event (module, event)`, `idx_audit_auditable (auditable_type, auditable_id)`, `idx_audit_created_at (created_at)`.

### 8. `backup_logs`

Tracks automated and manual backup jobs and retention pruning.

- **Columns**:
  - `id` (PK)
  - `triggered_by` (`bigint unsigned`, nullable, FK `users.id` null on delete)
  - `trigger_type` (`varchar(20)`, not null) — `scheduled`, `manual`
  - `scope` (`varchar(40)`, not null) — `full` (database + private storage) or `database`
  - `disk` (`varchar(40)`, not null, default `'local'`)
  - `file_path` (`varchar(255)`, nullable) — relative path under `storage/app/private/backups/`
  - `file_size_bytes` (`bigint unsigned`, nullable)
  - `status` (`varchar(20)`, not null, indexed) — `running`, `completed`, `failed`, `pruned`
  - `message` (`text`, nullable)
  - `expires_at` (`timestamp`, nullable, indexed)
  - `created_at` (`timestamp`, not null, indexed)

### 9. Laravel Infrastructure Tables

- `password_reset_tokens` (`email` PK, `token`, `created_at`)
- `sessions` (`id` PK, `user_id` indexed, `ip_address`, `user_agent`, `payload`, `last_activity` indexed) — supports database session driver cleanly on cPanel
- `cache` & `cache_locks` — optional fallback if administrator selects database cache driver instead of file cache driver

## Validation & State Transitions

### Account Lifecycle State

`Active (is_active = true, deleted_at = null)` ↔ `Inactive (is_active = false)` → `Archived (deleted_at != null)`
- Transitions to `Inactive` or `Archived` MUST block if target is the last active `super-administrator` user.
- Inactive or archived users MUST be denied authentication and existing sessions invalidated.

### Authentication & MFA Flow

`Unauthenticated` → `Credentials Verified` → (if `two_factor_confirmed_at != null` OR admin MFA policy requires setup) → `MFA Challenge / Enrollment` → `Authenticated (Session Regenerated)`
- `Failed Login` increments rate-limiter bucket (`5` attempts / `15` minutes keyed by normalized login + IP) and writes `auth.login_failed` / `auth.rate_limited` audit entries.

### Backup Job State

`running` → `completed` (sets `file_path`, `file_size_bytes`, `expires_at`) OR `failed` (captures sanitized error summary)
- Retention pruning marks expired records `pruned` after removing expired archive files from private disk.
