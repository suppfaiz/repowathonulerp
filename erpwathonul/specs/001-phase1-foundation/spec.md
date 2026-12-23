# Feature Specification: Phase 1 — Core Foundation, Authentication, RBAC & Enterprise Shell

**Feature Branch**: `001-phase1-foundation`

**Created**: 2026-11-14

**Status**: Draft

**Input**: User description: "Phase 1 — Foundation: Authentication, RBAC (11+ roles), enterprise dashboard layout, pondok configuration, user management, and core security/audit foundation"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Secure Authentication & Account Protection (Priority: P1)

Staff, teachers, guardians, and students sign in through a secure portal using their assigned credentials so they can access only the functions authorized for their role while protecting institutional and child data from unauthorized access.

**Why this priority**: Without secure authentication and session protection, no administrative, academic, or guardian capability can safely operate.

**Independent Test**: Can be fully tested by signing in with valid credentials, verifying failed-login throttling, checking password change/reset flows, confirming session termination on logout, and verifying unauthenticated users are blocked from protected pages.

**Acceptance Scenarios**:

1. **Given** an active user with valid credentials, **When** they submit the sign-in form, **Then** their session is established with a fresh session identifier, their login event is recorded in the audit trail, and they are directed to their role-appropriate dashboard.
2. **Given** an actor entering an incorrect password repeatedly, **When** the failed attempt threshold is reached within the lockout window, **Then** further sign-in attempts from that account/source are temporarily throttled with a clear wait-time notice, without revealing whether the account exists.
3. **Given** an administrator whose role or preference requires multi-factor verification, **When** they pass primary credential checks, **Then** they must complete secondary one-time code verification before gaining access to privileged screens.
4. **Given** an authenticated user who signs out or whose account is deactivated by an administrator, **When** they attempt to access any protected view afterward, **Then** their session is invalidated and access is denied.

---

### User Story 2 - Role-Based Access Control & Permission Enforcement (Priority: P1)

A Super Administrator configures and assigns institutional roles and granular permissions across the 11 core pesantren roles, and the system enforces those permissions on every screen and action so users cannot view or modify unauthorized data even by manipulating addresses or requests.

**Why this priority**: Enforcing backend authorization across all 11 roles prevents privilege escalation and protects sensitive santri and financial records from day one.

**Independent Test**: Can be fully tested by signing in as users across different roles (e.g., Super Administrator, Bendahara, Guru / Ustaz, Wali Santri), inspecting visible navigation, and attempting direct access to restricted management actions to confirm denial and audit logging.

**Acceptance Scenarios**:

1. **Given** the default system setup, **When** a Super Administrator opens the role management screen, **Then** all 11 baseline roles (Super Administrator, Administrator Pondok, Pengasuh / Pimpinan Pondok, Kepala Sekolah / Madrasah, Admin Akademik, Guru / Ustaz, Wali Kelas, Bendahara, Pengurus Asrama, Santri, and Wali Santri) are present with clearly grouped permissions.
2. **Given** a user assigned a non-administrative role such as Guru / Ustaz or Wali Santri, **When** they navigate the portal or directly request a user-management or settings address, **Then** unauthorized menu items are hidden and the direct request is rejected at the authorization boundary.
3. **Given** a staff member holding multiple institutional responsibilities (for example, Guru / Ustaz and Wali Kelas), **When** an administrator assigns both roles to their account, **Then** their effective permissions reflect the combined authorized capabilities of both roles.
4. **Given** a Super Administrator modifies role permissions or attempts to remove the final Super Administrator role, **When** the change is submitted, **Then** valid permission updates are saved with an audit entry, while removing the last active Super Administrator is blocked to prevent administrative lockout.

---

### User Story 3 - User Lifecycle Management (Priority: P2)

Authorized administrators create, search, filter, update, activate, deactivate, and reset passwords for user accounts so institutional personnel, students, and guardians can be onboarded and offboarded cleanly without losing historical attribution.

**Why this priority**: The institution needs a reliable way to provision and deactivate accounts before onboarding master data and operational modules in later phases.

**Independent Test**: Can be fully tested by creating a new user account, assigning roles, editing profile details, triggering a forced password reset, deactivating the user, and verifying historical audit references remain intact.

**Acceptance Scenarios**:

1. **Given** an Administrator Pondok or Super Administrator on the user directory, **When** they create a new user with name, unique login identifier/email, status, and one or more roles, **Then** the account is created, the user receives initial credentials or a secure activation/password setup link, and the creation is logged.
2. **Given** a large directory of users, **When** an administrator searches by name/identifier or filters by role and account status, **Then** matching results are displayed in a paginated table with accurate counts and without loading unrequested records.
3. **Given** an employee leaves the pesantren, **When** an administrator deactivates their account, **Then** the user can no longer sign in, active sessions are rejected, and past audit logs continue to display their historical identity accurately.
4. **Given** a non-Super Administrator attempts to create or elevate a Super Administrator account, **When** they submit the form, **Then** the system rejects the escalation attempt and logs the unauthorized action.

---

### User Story 4 - Pondok Identity & System Configuration (Priority: P2)

An Administrator Pondok or Super Administrator configures core pesantren profile information, operational defaults, security policies, and private backup preferences so the entire ERP reflects accurate institutional identity and compliant operational rules.

**Why this priority**: Subsequent modules (website, report cards, official receipts, and notifications) depend on central institutional identity and consistent system settings.

**Independent Test**: Can be fully tested by updating pondok name, address, contact details, institutional logo, and security/backup preferences, then verifying updated branding appears in the header/portal and changes appear in the audit log.

**Acceptance Scenarios**:

1. **Given** an authorized administrator in System Settings, **When** they update the pondok's official name, address, phone, email, motto, or upload an official emblem/logo within allowed image size and format rules, **Then** the validated configuration is saved and reflected across the portal header and sign-in screen.
2. **Given** an administrator uploads a disguised or oversized file as the institutional logo, **When** the file is validated by actual content type and size, **Then** the upload is rejected with a clear validation message and no unsafe file is stored.
3. **Given** an administrator updates security or backup settings (such as session timeout duration, MFA enforcement policy for admins, or backup retention days), **When** saved, **Then** the previous and new values are recorded in the audit trail.

---

### User Story 5 - Enterprise Dashboard Shell & Role-Adapted Workspace (Priority: P2)

Every authenticated user interacts with a consistent, clean, responsive enterprise dashboard featuring a permission-filtered left sidebar, top navigation bar, breadcrumbs, role-tailored overview cards, and standardized feedback components so daily operations feel intuitive and predictable.

**Why this priority**: Establishing the shared navigation shell, design system, and reusable interaction patterns in Phase 1 ensures every subsequent module inherits a uniform enterprise experience.

**Independent Test**: Can be fully tested by signing in under different roles, resizing between desktop and mobile viewports, navigating breadcrumb trails, triggering validation/confirmation/toast states, and verifying empty states.

**Acceptance Scenarios**:

1. **Given** an authenticated user on desktop or mobile, **When** they view the dashboard, **Then** they see a collapsible left sidebar filtered to their permitted modules, a top bar showing pondok branding and account menu, breadcrumbs indicating current location, and role-relevant summary cards.
2. **Given** a user performs a destructive or sensitive action (such as deactivating a user or revoking a role), **When** they click the action trigger, **Then** a confirmation dialog explains the impact before execution, followed by a clear toast notification upon completion.
3. **Given** a table or list has no matching records for a search or filter, **When** results render, **Then** a structured empty state guides the user on how to clear filters or create the first record.

---

### User Story 6 - Security Audit Trail & Backup Readiness Visibility (Priority: P3)

A Super Administrator or Pengasuh reviews an immutable audit log of authentication and administrative changes and monitors automated backup execution status so the institution maintains accountability and operational recoverability.

**Why this priority**: Auditability and backup visibility establish institutional trust and verify data protection controls from the very first phase.

**Independent Test**: Can be fully tested by performing sign-ins, failed logins, user edits, and settings updates, then filtering the audit log viewer by actor, action, or date range and verifying read-only immutability.

**Acceptance Scenarios**:

1. **Given** security and administrative events have occurred, **When** an authorized administrator opens the Audit Log screen and filters by user, event type, or date range, **Then** chronological entries appear showing timestamp, actor, target record, action summary, source IP, and before/after attribute changes.
2. **Given** any user, including a Super Administrator, views the audit log interface, **When** they inspect available actions, **Then** no interface action exists to edit or delete existing audit records.
3. **Given** scheduled database/system backup routines are configured, **When** an administrator checks the Backup Status panel, **Then** they can view recent backup timestamps, success/failure logs, configured retention period, and clear restoration instructions without exposing backup files publicly.

---

### Edge Cases

- What happens when a user's roles or permissions are changed while they have an active session? Their next request MUST immediately re-evaluate backend permissions rather than trusting stale cached menu state.
- What happens when two administrators edit the same user account or system setting concurrently? The system validates data integrity cleanly and surfaces a clear conflict or updated state without corrupting records.
- What happens when an uploaded file has a valid extension (e.g., `.png`) but invalid or malicious file contents? Content-based file inspection MUST reject the file before persistence.
- What happens when a user attempts to deactivate or demote their own currently logged-in Super Administrator account? The system MUST prevent self-lockout if doing so would leave the system without an active Super Administrator.
- What happens when an unexpected system failure occurs in production? The user sees a polite, non-technical error page with a reference identifier while full details are captured privately in protected logs.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: System MUST provide secure credential-based authentication (email or unique username plus password) with generic failure messages that do not disclose whether an account exists.
- **FR-002**: System MUST enforce login rate limiting and temporary lockout after consecutive failed sign-in attempts, logging throttling events to the security audit log.
- **FR-003**: System MUST regenerate the user session identifier upon successful sign-in, invalidate sessions completely on sign-out, and enforce secure, script-inaccessible session cookies over encrypted connections.
- **FR-004**: System MUST support password self-update for authenticated users (requiring current password verification) and secure time-limited password reset workflows.
- **FR-005**: System MUST support optional or policy-enforced two-factor authentication using time-based one-time verification codes (TOTP) with recovery codes for administrative roles.
- **FR-006**: System MUST pre-seed and maintain the 11 core pesantren roles: Super Administrator, Administrator Pondok, Pengasuh / Pimpinan Pondok, Kepala Sekolah / Madrasah, Admin Akademik, Guru / Ustaz, Wali Kelas, Bendahara, Pengurus Asrama, Santri, and Wali Santri, while allowing permission inspection and role-permission configuration by Super Administrators.
- **FR-007**: System MUST enforce authorization checks on every protected route, form submission, and action at the server boundary, independent of sidebar or UI visibility.
- **FR-008**: System MUST allow users to hold one or more roles simultaneously and prevent privilege escalation (non-Super Administrators MUST NOT create, edit, or assign Super Administrator privileges, and the last active Super Administrator MUST NOT be deactivated or stripped of that role).
- **FR-009**: System MUST provide full user lifecycle management for authorized administrators: paginated listing, keyword search, filtering by role and status, creation, editing, role assignment, password reset initiation, and activation/deactivation (archiving without deleting audit history).
- **FR-010**: System MUST provide a Pondok Configuration module allowing authorized administrators to manage institutional profile details (official name, short name, address, contact channels, leadership greeting metadata, official logo/favicon) and operational defaults (active timezone, locale, session timeout, admin MFA policy, backup retention window).
- **FR-011**: System MUST validate all uploaded files by actual MIME/content signature and size limits, store sensitive or private administrative files outside publicly browsable web directories, and serve private files only through authorized access checks.
- **FR-012**: System MUST provide a responsive enterprise dashboard layout with a consistent visual design system (primary navy `#142B4B`, white `#FFFFFF` and slate `#F8FAFC` surfaces, semantic success/warning/danger indicators), permission-filtered left sidebar, top navigation bar, breadcrumbs, role-adapted summary cards, modal dialogs, confirmation prompts, toast alerts, inline validation errors, empty states, and loading indicators.
- **FR-013**: System MUST record an immutable audit trail for sign-in successes, sign-in failures/lockouts, sign-outs, MFA changes, user account mutations, role/permission updates, and pondok configuration changes, including actor, timestamp, IP/user-agent context, and changed values (excluding secret credentials).
- **FR-014**: System MUST provide a read-only, searchable, filterable, and paginated Audit Log viewer accessible only to authorized leadership/administrators (Super Administrator, Administrator Pondok, Pengasuh / Pimpinan Pondok).
- **FR-015**: System MUST include scheduled backup readiness configuration and execution status logging (recording backup timestamps, outcomes, retention pruning, and private storage paths) designed to operate cleanly under standard shared-hosting scheduled tasks without requiring permanent background worker processes.
- **FR-016**: System MUST never expose debug stack traces, environment secrets, or unauthenticated maintenance/command endpoints in production.

### Key Entities

- **User**: Represents an authenticated person interacting with the ERP (staff, teacher, guardian, student, or administrator); holds identity attributes, unique login identifier/email, securely hashed credential, account status (active/inactive), optional MFA enrollment state, and last-login metadata.
- **Role**: Represents an institutional responsibility profile (the 11 core pesantren roles plus any future custom roles); carries a unique machine key, display label, description, and protection flag for system-critical roles.
- **Permission**: Represents an atomic, module-scoped capability (e.g., view users, manage settings, view audit logs) assigned to one or more Roles.
- **PondokSetting**: Represents categorized institutional configuration records (general profile, branding assets, security policies, backup retention preferences) with typed values and change history.
- **AuditLog**: Represents an immutable security and compliance event record linking an optional acting User, event category, target entity type/identifier, before/after state snapshots, timestamp, and request metadata.
- **BackupLog**: Represents a historical record of automated or triggered system backups, capturing backup scope (database/private files), storage location reference, file size, execution status, message, and retention expiry.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Authorized administrators can create a new user account, assign roles, and verify the user's initial sign-in in under 2 minutes with zero manual database edits.
- **SC-002**: 100% of unauthorized access attempts across all 11 roles (via hidden routes, tampered identifiers, or privilege escalation payloads) are blocked at the server boundary during verification testing.
- **SC-003**: Automated brute-force throttling triggers accurately after the configured failed sign-in limit (default: 5 failed attempts within 15 minutes), preventing further attempts during the lockout window.
- **SC-004**: 100% of user lifecycle changes, role/permission updates, and pondok configuration changes generate complete, tamper-resistant audit log entries displaying actor, timestamp, and changed attributes.
- **SC-005**: Paginated user lists and audit logs (tested with 1,000+ records) render search and filter results in under 2 seconds on standard shared-hosting-equivalent resource limits.
- **SC-006**: The dashboard shell, navigation, tables, and forms operate cleanly across desktop (1280px+) and mobile (375px) viewports without horizontal page overflow or inaccessible controls.
- **SC-007**: A fresh installation can be initialized from scratch (schema setup, 11 roles, permissions, default pondok settings, and initial Super Administrator) and pass the full automated verification suite locally without external background daemons or specialized runtime servers.

## Assumptions

- **Account Provisioning**: In Phase 1, user accounts are provisioned by authorized administrators (plus an initial seeded Super Administrator for bootstrap); public self-registration is deferred to PPDB Online (Phase 5).
- **Multi-Role Assignment**: A single user account can hold multiple roles simultaneously (for example, a *Guru / Ustaz* who also serves as *Wali Kelas* or *Pengurus Asrama*), and effective access is the union of assigned role permissions.
- **Authentication Method**: Users sign in with email or unique username plus password; password reset links rely on standard configurable email delivery, with administrator-assisted password reset available as an operational fallback if email is not yet configured on hosting.
- **MFA Mechanism**: Two-factor authentication uses self-contained time-based one-time passwords (TOTP compatible with standard authenticator apps) and single-use recovery codes so it requires no external paid SMS or third-party auth service on shared hosting.
- **Single-Institution Scope**: Phase 1 models a single Pondok Pesantren institution (which may later contain multiple education units in Phase 3) rather than a multi-tenant SaaS across unrelated institutions.
- **Hosting Compatibility**: All Phase 1 capabilities, including scheduled backup logs and session/cache management, operate within standard shared web hosting limits without persistent worker daemons or runtime asset-build tools.
