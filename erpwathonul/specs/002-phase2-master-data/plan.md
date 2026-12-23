# Implementation Plan: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Branch**: `002-phase2-master-data` | **Date**: 2026-11-15 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/spec.md)

**Input**: Feature specification from `/specs/002-phase2-master-data/spec.md`

## Summary

Phase 2 delivers normalized Master Data modules (`MasterDataSantri` and `MasterDataPegawai`) on top of the Phase 1 Foundation: education units (`education_units`), student profiles (`students`) with immutable ULID `public_id` identifiers, multi-child guardian links (`guardians` + `student_guardians`) enforced by strict backend anti-IDOR policies, shared personnel profiles with teacher/employee extensions (`staff_members`, `teachers`, `employees`), MIME/magic-byte validated private document & photo storage (`person_documents`), atomic streaming CSV/XLSX import & formula-safe export (`openspout/openspout`), and shared-hosting-safe Biodata & directory PDF rendering (`barryvdh/laravel-dompdf`).

## Technical Context

**Language/Version**: PHP `8.2+` (Laravel `12.x`)  
**Primary Dependencies**:
- Existing Phase 1: `laravel/framework:^12.0`, `livewire/livewire:^3.5`, `tailwindcss` + `lucide-static` (local Vite dev build only)
- New Phase 2 (pure PHP, cPanel shared-hosting safe): `openspout/openspout:^4.0` (streaming `.xlsx`/`.csv` import & export with low memory overhead), `barryvdh/laravel-dompdf:^3.0` (pure-PHP PDF generation with no Chrome/Node binary)  
**Storage**: MySQL `8.0+` / MariaDB `10.6+` (SQLite `:memory:` for PHPUnit test suite); `local` private disk (`storage/app/private/students/`, `storage/app/private/staff/`, `storage/app/private/documents/`) with zero public symlinks  
**Testing**: PHPUnit `11.5+` via `php artisan test`, Laravel Pint (`pint.json` PSR-12)  
**Target Platform**: Shared hosting cPanel (Apache + PHP 8.2/8.3 + MySQL/MariaDB), HTTPS, no VPS/root/Node runtime/Redis/Docker  
**Project Type**: Laravel Modular Monolith Web Application (`CoreSystem`, `SystemSettingsAudit`, `MasterDataSantri`, `MasterDataPegawai`)  
**Performance Goals**: Paginated directories (`2,000+` students, `300+` staff) respond `< 2s` with eager-loaded relations (`N+1` free); `500`-row spreadsheet import completes `< 30s` inside single-request shared-hosting execution limits  
**Constraints**: Pure-PHP dependencies (`ext-zip`, `ext-xml`, `ext-gd`/`fileinfo` already standard on cPanel), strict backend Policies/Gates + anti-IDOR scoping, immutable audit trail on mutations/imports/exports/sensitive document downloads, optimistic concurrency (`expected_updated_at`)  
**Scale/Scope**: Initial target pondok `500`–`5,000` students, `50`–`500` teachers/staff, `10,000+` private documents, integrated across all `11` RBAC roles

## Constitution Check

*GATE: Verified before research and re-checked post-design.*

| Principle | Compliance Verification | Status |
|---|---|---|
| **I. Shared-Hosting & cPanel-First** | Pure-PHP `openspout/openspout` and `barryvdh/laravel-dompdf` require no Node.js runtime, Chromium, Redis, or queue daemons; Vite builds static assets locally; private files served via Laravel controller without `storage:link`. | PASS |
| **II. Modular Monolith** | Distinct `MasterDataSantri` and `MasterDataPegawai` modules with separate `Models`, `Services`, `Policies`, `Http/Controllers`, `Http/Requests`, `Livewire`, `routes.php`, and Service Providers; zero business logic in controllers/Livewire. | PASS |
| **III. Security & Child Data Protection** | Backend Policies (`StudentPolicy`, `GuardianPolicy`, `StaffPolicy`, `PersonDocumentPolicy`) enforce role + guardian-child IDOR isolation; `finfo` magic-byte upload validation; private disk storage with `nosniff`/`sandbox` headers; formula-injection sanitization; export access restrictions & audit logs. | PASS |
| **IV. Data Integrity & Historical Preservation** | Normalized schema (`students`, `guardians`, `student_guardians`, `education_units`, `staff_members`, `teachers`, `employees`, `person_documents`) with FKs, unique constraints, immutable ULID `public_id`, `SoftDeletes` archival, DB transactions, optimistic concurrency (`expected_updated_at`), and before/after audit logging. | PASS |
| **V. Performance & Resilience** | Indexed search/filter columns, server-side pagination, eager-loading (`with(...)`), streaming spreadsheet I/O (`openspout`), capped PDF list export (`<= 500` rows), base64 local file reading in PDFs (no HTTP loopback). | PASS |
| **VI. Enterprise UI/UX** | Reuses Phase 1 `#142B4B` enterprise shell (`<x-layouts.app>`), `<x-ui.*>` components, `<x-icon>`, permission-filtered `SidebarRegistry`, confirmation modals, validation feedback, empty/loading states, and toasts. | PASS |
| **VII. Coding Standards & Testing** | PSR-12 verified by Pint; real services/UI/routes only (no placeholders); comprehensive Unit + Feature tests covering RBAC, anti-IDOR, concurrent edit conflict, MIME-spoofing rejection, 2,000-row directory pagination, 500-row import, and PDF/XLSX export. | PASS |

*Post-Design Re-Check*: Data model, route/permission contracts, and import/export specs satisfy all seven principles with zero deviations or justified exceptions needed.

## Project Structure

### Documentation (this feature)

```text
specs/002-phase2-master-data/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
└── contracts/
    ├── routes-and-permissions.md
    └── import-export-spec.md
```

### Source Code (repository root)

```text
app/
├── Modules/
│   ├── CoreSystem/                      # Existing Phase 1 (User, Role, Permission, Auth, Dashboard)
│   ├── SystemSettingsAudit/             # Existing Phase 1 (AuditLogService, PrivateStorageService extended, SettingService, BackupService)
│   ├── MasterDataSantri/                # NEW Phase 2 Module
│   │   ├── MasterDataSantriServiceProvider.php
│   │   ├── routes.php
│   │   ├── Models/
│   │   │   ├── EducationUnit.php
│   │   │   ├── Student.php
│   │   │   ├── Guardian.php
│   │   │   ├── StudentGuardian.php
│   │   │   └── PersonDocument.php
│   │   ├── Policies/
│   │   │   ├── EducationUnitPolicy.php
│   │   │   ├── StudentPolicy.php
│   │   │   ├── GuardianPolicy.php
│   │   │   └── PersonDocumentPolicy.php
│   │   ├── Services/
│   │   │   ├── EducationUnitService.php
│   │   │   ├── StudentService.php
│   │   │   ├── GuardianService.php
│   │   │   ├── PersonDocumentService.php
│   │   │   ├── StudentImportService.php
│   │   │   ├── StudentExportService.php
│   │   │   └── StudentBiodataPdfService.php
│   │   ├── Http/
│   │   │   ├── Controllers/
│   │   │   │   ├── EducationUnitController.php
│   │   │   │   ├── StudentController.php
│   │   │   │   ├── StudentImportExportController.php
│   │   │   │   ├── GuardianController.php
│   │   │   │   └── PersonDocumentController.php
│   │   │   └── Requests/
│   │   │       ├── EducationUnit/
│   │   │       ├── Student/
│   │   │       ├── Guardian/
│   │   │       └── Document/
│   │   └── Livewire/
│   │       ├── StudentDirectory.php
│   │       └── GuardianDirectory.php
│   └── MasterDataPegawai/               # NEW Phase 2 Module
│       ├── MasterDataPegawaiServiceProvider.php
│       ├── routes.php
│       ├── Models/
│       │   ├── StaffMember.php
│       │   ├── Teacher.php
│       │   └── Employee.php
│       ├── Policies/
│       │   └── StaffPolicy.php
│       ├── Services/
│       │   ├── StaffService.php
│       │   └── StaffExportService.php
│       ├── Http/
│       │   ├── Controllers/
│       │   │   └── StaffController.php
│       │   └── Requests/
│       └── Livewire/
│           └── StaffDirectory.php
└── Support/
    ├── Navigation/
    │   └── SidebarRegistry.php          # Extended with Master Data section links
    └── Spreadsheets/
        └── SpreadsheetSanitizer.php     # CSV/XLSX formula-injection escaping helper

database/
├── migrations/
│   ├── 2026_11_15_000001_create_education_units_table.php
│   ├── 2026_11_15_000002_create_students_table.php
│   ├── 2026_11_15_000003_create_guardians_and_links_tables.php
│   ├── 2026_11_15_000004_create_staff_members_tables.php
│   └── 2026_11_15_000005_create_person_documents_table.php
├── factories/
│   ├── EducationUnitFactory.php
│   ├── StudentFactory.php
│   ├── GuardianFactory.php
│   └── StaffMemberFactory.php
└── seeders/
    ├── MasterDataPermissionSeeder.php
    └── EducationUnitSeeder.php

resources/views/modules/
├── master-data-santri/
│   ├── education-units/
│   ├── students/                        # index, create, edit, show, import, pdf/{directory,biodata}
│   └── guardians/                       # index, create, edit, show
└── master-data-pegawai/
    └── staff/                           # index, create, edit, show, pdf/directory

tests/
├── Unit/
│   ├── StudentImportServiceTest.php
│   └── PrivateDocumentValidationTest.php
└── Feature/
    ├── MasterDataSantri/
    │   ├── StudentLifecycleTest.php
    │   ├── GuardianIsolationTest.php
    │   ├── PersonDocumentSecurityTest.php
    │   └── StudentImportExportPdfTest.php
    └── MasterDataPegawai/
        └── StaffManagementTest.php
```

**Structure Decision**: Extends the established Phase 1 Laravel Modular Monolith cleanly by adding `MasterDataSantri` and `MasterDataPegawai` modules alongside `CoreSystem` and `SystemSettingsAudit`, reusing `AccessControlService`, `AuditLogService`, `PrivateStorageService`, `SettingService`, and `<x-layouts.app>`.

## Complexity Tracking

No Constitution violations or complexity exceptions required.
