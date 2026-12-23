<!--
SYNC IMPACT REPORT
==================
Version change: [UNINITIALIZED_TEMPLATE] -> 1.0.0
Modified principles:
- [PRINCIPLE_1_NAME] -> I. Shared-Hosting & cPanel-First Simplicity
- [PRINCIPLE_2_NAME] -> II. Modular Monolith Architecture
- [PRINCIPLE_3_NAME] -> III. Security & Child Data Protection (NON-NEGOTIABLE)
- [PRINCIPLE_4_NAME] -> IV. Data Integrity, Historical Preservation & Backup
- [PRINCIPLE_5_NAME] -> V. Performance & Shared-Hosting Resilience
- (Added) VI. Enterprise UI/UX & Design System Consistency
- (Added) VII. Coding Standards, Testing & Real Functionality
Added sections:
- Technology Stack & Infrastructure Constraints
- Phased Delivery & Quality Gates
Removed sections:
- None (template sections [SECTION_2_NAME] and [SECTION_3_NAME] populated)
Follow-up TODOs:
- None
-->

# ERP Pondok Pesantren Constitution

## Core Principles

### I. Shared-Hosting & cPanel-First Simplicity

The application MUST run reliably on standard shared hosting with cPanel without requiring a VPS, root access, Docker, Redis, Supervisor, WebSocket servers, permanent queue workers, or a Node.js production runtime. Frontend assets MUST be compiled locally during development (`npm install && npm run build`) and deployed as static production artifacts. Deployment MUST support cPanel File Manager, placing the Laravel application root outside the web root (for example `/home/<cpaneluser>/pesantren-erp/`) with the domain document root pointed to `public/`; where a host restricts changing the document root, a documented safe layout MUST be used without exposing source code or `.env`. Sessions and caches MUST use file or database drivers, scheduled jobs MUST run through cPanel Cron Jobs invoking Laravel Scheduler, and database migrations MUST NOT execute automatically on HTTP requests.

### II. Modular Monolith Architecture

The system MUST be structured as a Modular Monolith using one Laravel application and one primary MySQL/MariaDB database partitioned into 14 logically independent modules: (1) Core System & Authentication, (2) Website CMS, (3) Master Data Santri, (4) Master Data Guru dan Pegawai, (5) Manajemen Akademik, (6) Rapor Online, (7) PPDB Online, (8) Keuangan Pondok, (9) Manajemen Asrama, (10) Absensi dan Perizinan, (11) Tahfidz dan Kegiatan Keagamaan, (12) Portal Santri dan Wali Santri, (13) Reporting & Analytics, and (14) System Settings & Audit Log. Each module MUST maintain clear separation across routes, controllers or Livewire components, Eloquent models, Form Requests, Policies/Gates, Service classes, and Blade/Livewire views. Business logic MUST reside in dedicated Service classes and MUST NOT be placed inside controllers or Livewire components.

### III. Security & Child Data Protection (NON-NEGOTIABLE)

Because the platform stores minors' personal data, family documents, and educational records, security controls MUST be enforced at the backend and MUST NOT rely solely on hiding frontend UI elements. Role-Based Access Control (RBAC) via Laravel Policies and Gates MUST cover at least: Super Administrator, Administrator Pondok, Pengasuh / Pimpinan Pondok, Kepala Sekolah / Madrasah, Admin Akademik, Guru / Ustaz, Wali Kelas, Bendahara, Pengurus Asrama, Santri, and Wali Santri. Every query and route MUST enforce strict IDOR protection: Wali Santri MUST access only their linked children (and only published report cards), and Guru / Ustaz MUST enter grades only for their assigned subjects and classes. All grade edits, post-finalization report card revisions, and sensitive data mutations MUST write immutable audit logs. The application MUST enforce Laravel password hashing, CSRF protection, server-side validation, Eloquent/parameterized queries, XSS escaping, login rate limiting, post-login session regeneration, Secure and HttpOnly cookies over HTTPS, administrator MFA where feasible, MIME/content-verified file uploads stored in private storage served only via authorized controllers (never storing KTP, KK, health records, or student files in `public/`), `APP_DEBUG=false` in production, restricted exports of sensitive data, no `777` file permissions, no HTTP endpoints executing Artisan or Composer commands, and safe error handling that never leaks internal details.

### IV. Data Integrity, Historical Preservation & Backup

The database MUST be properly normalized in MySQL/MariaDB with primary keys, foreign keys, unique constraints, and indexes on search and relational columns. Student records MUST use an immutable internal identifier so academic, financial, dormitory, and tahfidz histories remain intact if a student's NIS or class changes. Historical academic data MUST NEVER be overwritten during class promotion or graduation; student enrollments, scores, and report cards MUST remain versioned per academic year and semester. Report card workflows MUST enforce `Draft Nilai -> Verifikasi Wali Kelas -> Persetujuan Kepala Sekolah/Pengasuh -> Finalisasi -> Publikasi`, locking finalized report cards so later changes require an audited revision workflow, and QR code verification MUST expose only limited verification metadata rather than full personal student data. Critical multi-step operations MUST execute inside database transactions. Database dumps and private documents MUST be backed up periodically to private storage via cPanel Cron Jobs with configurable retention, success/failure logging, documented off-host backup guidance (never relying on a single copy on the same host), and tested restore procedures.

### V. Performance & Shared-Hosting Resilience

All queries and views MUST be optimized for constrained shared-hosting PHP and memory limits. Lists MUST use server-side pagination rather than loading entire tables into memory, relationships MUST use eager loading to prevent N+1 queries, and dashboard widgets MUST avoid heavy unindexed aggregations. Heavy batch operations—especially bulk PDF report card generation—MUST execute in staged/chunked steps so requests do not trigger PHP execution timeouts. Frontend components MUST avoid excessive polling, and images/assets MUST be minified, compressed, and lazy-loaded where appropriate.

### VI. Enterprise UI/UX & Design System Consistency

The administrative portal and Wali Santri portal MUST implement a clean, responsive enterprise UI built with reusable Blade/Livewire components, Tailwind CSS, Alpine.js, and Lucide Icons, avoiding visual clutter and excessive gradients. All interfaces MUST adhere to the defined color tokens: Primary Navy `#142B4B`, Background `#FFFFFF`, Secondary Background `#F8FAFC`, Text Primary `#111827`, Text Secondary `#64748B`, Border `#E2E8F0`, Success `#16A34A`, Warning `#F59E0B`, and Danger `#DC2626`. Dashboards MUST adapt to the authenticated role and consistently provide a left sidebar, top navigation, breadcrumbs, summary statistics, searchable/filterable/paginated data tables, modal dialogs, form validation feedback, toast notifications, confirmation dialogs, empty states, and loading states. The public Website CMS MUST remain SEO-friendly, responsive, and lightweight.

### VII. Coding Standards, Testing & Real Functionality

All PHP code MUST follow PSR-12, Laravel best practices, consistent naming conventions, and proportional SOLID principles. Third-party packages MUST be kept minimal, vetted, and justified for shared-hosting compatibility. Developers MUST NOT ship dummy or placeholder features that appear integrated without real backing behavior. Every development phase MUST be locally runnable and verified by automated Feature and Unit tests covering authorization policies, validation rules, data isolation, and critical business services before advancing to the next phase.

## Technology Stack & Infrastructure Constraints

- **Backend**: Laravel 12 (PHP 8.2+) or Laravel 13 (PHP 8.3+) selected for target cPanel PHP compatibility; MySQL or MariaDB; Eloquent ORM; Laravel Form Requests; Laravel Policies and Gates; Service Layer for business logic; database migrations and seeders.
- **Frontend**: Laravel Blade, stable compatible Livewire, Alpine.js, Tailwind CSS, and Lucide Icons; Vite MUST be used solely as a local development asset bundler.
- **Hosting & Operations**: Apache on cPanel with HTTPS/SSL-TLS; file or database session and cache drivers; Laravel Scheduler triggered by cPanel Cron Jobs; private disk storage for sensitive documents and backups; deployment documentation covering cPanel File Manager, MySQL Database Wizard, phpMyAdmin, MultiPHP Manager, SSL/TLS, Cron Jobs, optional SSH, and a non-SSH local-Composer deployment path.
- **Payment Extensibility**: Keuangan Pondok MUST implement manual payment recording by Bendahara in Phase 6 while structuring invoice and payment models/services so external payment gateways can be integrated in a future release without schema breakage.

## Phased Delivery & Quality Gates

Development MUST proceed sequentially across six defined phases, completing, running, and testing each phase before starting the next:

1. **Phase 1 — Foundation**: Laravel setup, authentication, RBAC, enterprise dashboard layout, core database migrations, pondok configuration, and user management.
2. **Phase 2 — Master Data**: Student (`Santri`), guardian (`Wali`), teacher (`Guru`), and staff master data, Excel/CSV import, Excel/PDF export, private document handling, and historical data change tracking.
3. **Phase 3 — Academic**: Academic years, semesters, education units, curricula, classes/rombel, formal and diniyah subjects, teaching assignments, homeroom assignments, schedules, student placements, promotions, and graduation.
4. **Phase 4 — Online Report Card**: Configurable grade components and weights, teacher grading, homeroom verification, principal/pengasuh approval, finalization/locking, audited revisions, chunked PDF generation with QR verification, and Portal Wali Santri (supporting multiple children per guardian).
5. **Phase 5 — Website & PPDB**: Public Pondokan website CMS (profile, history, vision/mission, pengasuh welcome, organization, programs, facilities, news, gallery, announcements, contact/location) and PPDB Online.
6. **Phase 6 — Operational ERP**: Finance (`Keuangan Pondok` with manual cashiering, discounts/scholarships, arrears, PDF receipts, and gateway-ready interfaces), Dormitory (`Asrama`), Attendance & Permissions (`Absensi dan Perizinan`), `Tahfidz` & religious activities, and Reporting & Analytics.

Every new dependency MUST be documented with its purpose and shared-hosting compatibility, and every phase MUST include updated local setup and production cPanel deployment documentation.

## Governance

This Constitution supersedes all ad-hoc technical choices, feature specifications, implementation plans, and code reviews in this repository. Any deviation (such as introducing an external runtime service or bypassing a security control) requires a documented Constitution amendment before implementation. Amendments MUST update the version number semantically—MAJOR for backward-incompatible governance removals or redefinitions, MINOR for new principles or materially expanded constraints, and PATCH for clarifications or non-semantic refinements—and update the `Last Amended` date. All Spec Kit artifacts (`spec.md`, `plan.md`, `tasks.md`) and pull requests MUST verify compliance with these principles, especially cPanel compatibility, backend RBAC/IDOR enforcement, historical data preservation, and non-placeholder completion.

**Version**: 1.0.0 | **Ratified**: 2026-11-14 | **Last Amended**: 2026-11-14
