# Implementation Plan: Phase 4 — Modul Rapor Online & Portal Wali Santri

**Branch**: `004-phase4-report-card` | **Date**: 2026-11-15 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/spec.md)  
**Input**: Feature specification from `/specs/004-phase4-report-card/spec.md`

## Summary

Phase 4 adds **Modul Rapor Online & Portal Wali Santri** inside `App\Modules\RaporOnline`: configurable assessment component weights (`sum = 100%`) and predicate scales per Education Unit, assignment-scoped teacher grade entry with automatic weighted calculation and immutable audit trails, the strict 5-stage report card workflow (`draft -> verified -> approved -> finalized -> published`), an audited post-finalization revision mechanism, shared-hosting-safe chunked DomPDF + `ZipArchive` batch exports with embedded pure-PHP SVG QR codes (`bacon/bacon-qr-code`), a rate-limited limited-metadata public QR verification page, and an anti-IDOR multi-child Portal Rapor for `Santri` and `Wali Santri`.

## Technical Context

**Language/Version**: PHP 8.2+ (tested on PHP 8.5.2), Laravel 12  
**Primary Dependencies**: Livewire 3.8, Alpine.js, Tailwind CSS, `barryvdh/laravel-dompdf` 3.x, `bacon/bacon-qr-code` 3.x, native PHP `ZipArchive` (zero new Composer or NPM packages)  
**Storage**: MySQL 8+ / MariaDB 10.6+ (production), SQLite (fast local dev/tests); private disk `storage/app/private/report-cards/` for chunked ZIP archives  
**Testing**: PHPUnit 11 (`php artisan test`) + Laravel Pint PSR-12 (`./vendor/bin/pint --test`)  
**Target Platform**: Standard shared hosting cPanel (Apache + PHP-FPM/CGI, no Node.js/Redis/Supervisor/Puppeteer)  
**Project Type**: Modular Monolith Laravel Web Application  
**Performance Goals**: Scheme/workflow transitions & QR verification `< 2s`; chunked PDF generation executes 5 students per HTTP step (`< 10s` per chunk) so 35–40 student classes complete cleanly inside cPanel timeouts  
**Constraints**: Zero silent post-finalization edits; strict backend RBAC/IDOR enforcement on teacher assignments, homeroom classrooms, linked guardian children, and `published`-only portal exposure  
**Scale/Scope**: Multiple education units (Formal, Diniyah, Tahfidz), multi-year versioned report cards, multi-child guardians

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

1. **I. Shared-Hosting & cPanel-First Simplicity**: PASS — Pure PHP DomPDF + `bacon/bacon-qr-code` SVG + `ZipArchive` chunked per HTTP step; zero Redis/Supervisor/Node runtime needed on production.
2. **II. Modular Monolith Architecture**: PASS — Self-contained `App\Modules\RaporOnline` (`RaporOnlineServiceProvider`), clean separation of Policies, Form Requests, Services, Livewire, Controllers, and Blade views.
3. **III. Security & Child Data Protection**: PASS — Backend-enforced assignment scoping (`scores.enter`), homeroom scoping (`report-cards.verify`), `published` + guardian/student ownership scoping (`/report-cards/my`, PDF downloads), rate-limited minimal-metadata public QR verification (`/verify/report-card/{token}`), and immutable `AuditLogService` trails.
4. **IV. Data Integrity, Historical Preservation & Backup**: PASS — Normalized 8 tables with foreign keys, scheme snapshots, sequential state machine (`draft -> verified -> approved -> finalized -> published`), `ReportCardRevision` audit rows, and `DB::transaction()` + `lockForUpdate()`.
5. **V. Performance & Shared-Hosting Resilience**: PASS — Eager loading on grading sheets & homeroom summaries, server-side pagination, and 5-student chunked PDF ZIP assembly.
6. **VI. Enterprise UI/UX & Design System Consistency**: PASS — Reuses Deep Navy `#142B4B` Enterprise UI tokens (`<x-layouts.app>`, `<x-ui.*>`).
7. **VII. Coding Standards, Testing & Real Functionality**: PASS — PSR-12 Pint compliance and comprehensive Unit & Feature tests per User Story (`US1`–`US5`).

## Project Structure

### Documentation (this feature)

```text
specs/004-phase4-report-card/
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
app/Modules/RaporOnline/
├── RaporOnlineServiceProvider.php
├── routes.php
├── Models/
│   ├── GradingScheme.php
│   ├── AssessmentComponent.php
│   ├── GradingPredicate.php
│   ├── ReportCard.php
│   ├── SubjectScore.php
│   ├── SubjectComponentScore.php
│   ├── ReportCardRevision.php
│   └── ReportCardPdfBatch.php
├── Policies/
│   ├── GradingSchemePolicy.php
│   ├── SubjectScorePolicy.php
│   └── ReportCardPolicy.php
├── Http/
│   ├── Controllers/
│   │   ├── GradingSchemeController.php
│   │   ├── GradeEntryController.php
│   │   ├── ReportCardWorkflowController.php
│   │   ├── ReportCardBatchPdfController.php
│   │   ├── ReportCardPortalController.php
│   │   └── PublicReportCardVerificationController.php
│   └── Requests/
│       ├── StoreGradingSchemeRequest.php
│       ├── SaveSubjectScoresRequest.php
│       ├── UpdateHomeroomReportCardRequest.php
│       ├── ReviseReportCardRequest.php
│       └── StartPdfBatchRequest.php
├── Livewire/
│   ├── GradingSheet.php
│   ├── ReportCardDirectory.php
│   └── ChunkedPdfExporter.php
└── Services/
    ├── GradingSchemeService.php
    ├── GradeEntryService.php
    ├── ReportCardWorkflowService.php
    ├── ReportCardRevisionService.php
    ├── ReportCardPdfService.php
    ├── ReportCardPdfBatchService.php
    └── ReportCardVerificationService.php

database/
├── migrations/
│   ├── 2026_11_17_000001_create_grading_schemes_tables.php
│   ├── 2026_11_17_000002_create_report_cards_and_scores_tables.php
│   └── 2026_11_17_000003_create_report_card_revisions_and_pdf_batches_tables.php
└── seeders/
    ├── ReportCardPermissionSeeder.php
    └── ReportCardBaselineSeeder.php

resources/views/modules/report-cards/
├── schemes/index.blade.php
├── grading/index.blade.php
├── grading/partials/grading-sheet.blade.php
├── index.blade.php
├── partials/report-card-directory.blade.php
├── show.blade.php
├── batches/index.blade.php
├── batches/partials/chunked-exporter.blade.php
├── my-report-cards.blade.php
├── pdf/report-card.blade.php
└── verify-public.blade.php

tests/
├── Unit/
│   ├── GradingWeightAndCalculationTest.php
│   └── ReportCardWorkflowStateMachineTest.php
└── Feature/RaporOnline/
    ├── GradingSchemeAndTeacherIsolationTest.php
    ├── ReportCardWorkflowAndRevisionTest.php
    ├── ChunkedPdfAndQrVerificationTest.php
    └── GuardianPortalReportCardIdorTest.php
```

**Post-Design Constitution Re-Check**: Confirmed zero unjustified deviations and full shared-hosting compatibility. Ready for `/speckit-tasks`.
