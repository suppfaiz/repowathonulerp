# Implementation Plan: Phase 6 — Operational ERP

**Branch**: `006-phase6-operational-erp` | **Date**: 2026-11-17 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/spec.md)  
**Input**: Feature specification from `/specs/006-phase6-operational-erp/spec.md`

## Summary

Phase 6 completes the **14-Module Constitution Architecture** by delivering six cohesive modules:
- **`KeuanganPondok`**: Fee catalog, student invoices with scholarship discounts, overdue arrears tracking, Bendahara manual cashiering, audited voids, DomPDF receipts, and a gateway-extensible `PaymentGatewayDriverInterface`.
- **`ManajemenAsrama`**: Gender-enforced dormitory buildings, capacity-guarded rooms with Musyrif supervisors, atomic placements/transfers synced to `students.current_dormitory_label`.
- **`AbsensiPerizinan`**: Deduplicated daily/session student attendance plus audited leave permission workflow (`pending -> approved | rejected -> returned`) with automatic late-return detection.
- **`TahfidzKeagamaan`**: `Ziyadah` & `Murojaah` Qur'an memorization logging (Juz 1–30, Surah, Ayat bounds, quality evaluation) and pondok religious activities tracking.
- **`ReportingAnalytics`**: Shared-hosting-efficient cross-module financial, occupancy, attendance/permission, and tahfidz analytics with formula-safe CSV and DomPDF export.
- **`PortalSantriWali`**: Anti-IDOR multi-child read-only operational portal (`/portal/operasional`) unifying finance/receipts, dormitory info, leave permissions, attendance, and tahfidz progress.

## Technical Context

**Language/Version**: PHP 8.2+ (tested on PHP 8.5.2), Laravel 12  
**Primary Dependencies**: Livewire 3.8, Alpine.js, Tailwind CSS, `barryvdh/laravel-dompdf` 3.x, `AuditLogService`, `SettingService`, `PrivateStorageService` (zero new Composer/NPM packages)  
**Storage**: MySQL 8+ / MariaDB 10.6+ (production), SQLite (fast local dev/tests); 10 normalized tables across 4 migrations  
**Testing**: PHPUnit 11 (`php artisan test`) + Laravel Pint PSR-12 (`./vendor/bin/pint --test`)  
**Target Platform**: Standard shared hosting cPanel (no Redis, Supervisor, Node.js runtime, or Elasticsearch)  
**Project Type**: Modular Monolith Laravel Web Application  
**Performance Goals**: Paginated operational directories & indexed cross-module SQL aggregations (`< 3s` reporting & exports)  
**Constraints**: Server-side financial balance math (`lockForUpdate()`), strict gender/capacity room invariants, anti-IDOR child ownership checks, formula-injection CSV escaping  
**Scale/Scope**: Complete daily ERP operations across all 11 institutional roles and multi-child guardian families

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

1. **I. Shared-Hosting & cPanel-First Simplicity**: PASS — Pure PHP/Laravel controllers, DomPDF, and streamed CSV without queue daemons or Node.js.
2. **II. Modular Monolith Architecture**: PASS — Implements modules #8–#13 cleanly (`KeuanganPondok`, `ManajemenAsrama`, `AbsensiPerizinan`, `TahfidzKeagamaan`, `PortalSantriWali`, `ReportingAnalytics`) completing all 14 Constitution modules.
3. **III. Security & Child Data Protection**: PASS — Backend Policies on all endpoints, `lockForUpdate()` financial guards, immutable `AuditLogService` trails on payments/voids/permissions/attendance/tahfidz, and strict multi-child anti-IDOR on `/portal/operasional`.
4. **IV. Data Integrity, Historical Preservation & Backup**: PASS — 10 normalized tables, historical `dormitory_placements` preserved on room transfers, non-destructive `void` instead of deletion, gateway-extensible schema fields.
5. **V. Performance & Shared-Hosting Resilience**: PASS — Server-side pagination and indexed SQL aggregates for analytics.
6. **VI. Enterprise UI/UX & Design System Consistency**: PASS — Uses Deep Navy `#142B4B` `<x-layouts.app>` and compact collapsible sidebar navigation.
7. **VII. Coding Standards, Testing & Real Functionality**: PASS — PSR-12 Pint compliance and comprehensive Unit & Feature tests per User Story (`US1`–`US5`).

## Project Structure

### Documentation (this feature)

```text
specs/006-phase6-operational-erp/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
└── contracts/
    └── routes-and-permissions.md
```

### Source Code (repository root)

```text
app/Modules/KeuanganPondok/          # ServiceProvider, routes, Models(FeeType, StudentInvoice, PaymentTransaction), Policies, Requests, Services(FinanceService, FinanceReceiptPdfService, Contracts/PaymentGatewayDriverInterface, ManualCashierGatewayDriver), Livewire(InvoiceDirectory), Controllers
app/Modules/ManajemenAsrama/         # ServiceProvider, routes, Models(DormitoryBuilding, DormitoryRoom, DormitoryPlacement), Policies, Requests, Services(DormitoryService), Controllers
app/Modules/AbsensiPerizinan/        # ServiceProvider, routes, Models(StudentAttendance, StudentPermission), Policies, Requests, Services(AttendanceService, PermissionService), Controllers
app/Modules/TahfidzKeagamaan/        # ServiceProvider, routes, Models(TahfidzRecord, ReligiousActivity), Policies, Requests, Services(TahfidzService), Controllers
app/Modules/ReportingAnalytics/      # ServiceProvider, routes, Services(OperationalReportService), Controllers
app/Modules/PortalSantriWali/        # ServiceProvider, routes, Controllers(PortalOperasionalController)

database/
├── migrations/
│   ├── 2026_11_19_000001_create_finance_tables.php
│   ├── 2026_11_19_000002_create_dormitory_tables.php
│   ├── 2026_11_19_000003_create_attendance_and_permissions_tables.php
│   └── 2026_11_19_000004_create_tahfidz_and_activities_tables.php
└── seeders/
    ├── OperationalErpPermissionSeeder.php
    └── OperationalErpBaselineSeeder.php

resources/views/modules/
├── finance/{index,partials/invoice-directory,show,pdf/receipt}.blade.php
├── dormitories/index.blade.php
├── attendance/index.blade.php
├── permissions/index.blade.php
├── tahfidz/index.blade.php
├── reports/{index,pdf/operational-summary}.blade.php
└── portal/operational.blade.php

tests/
├── Unit/
│   ├── FinanceCalculationAndGatewayTest.php
│   └── DormitoryPlacementInvariantTest.php
└── Feature/
    ├── KeuanganPondok/FinanceCashierAndVoidTest.php
    ├── ManajemenAsrama/DormitoryManagementTest.php
    ├── AbsensiPerizinan/AttendanceAndPermissionFlowTest.php
    ├── TahfidzKeagamaan/TahfidzAndActivityTest.php
    └── ReportingPortal/ReportingExportAndPortalIdorTest.php
```

**Post-Design Constitution Re-Check**: Confirmed zero unjustified deviations and complete 14-module coverage. Ready for `/speckit-tasks`.
