# Implementation Plan: Phase 3 — Modul Akademik Pesantren

**Branch**: `003-phase3-academic` | **Date**: 2026-11-15 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/spec.md)

**Input**: Feature specification from `/specs/003-phase3-academic/spec.md`

## Summary

Phase 3 implements the **Manajemen Akademik** (`App\Modules\ManajemenAkademik`) module on top of the Phase 1 (`CoreSystem`, `SystemSettingsAudit`) and Phase 2 (`MasterDataSantri`, `MasterDataPegawai`) Modular Monolith baseline. It provides single-active Academic Year and Semester calendar management, Unit-scoped Curricula and formal/diniyah/tahfidz Subjects, Classroom (`Rombel`) management with validated Phase 2 active-teacher (`teachers`) homeroom and subject-teaching assignments, weekly Timetable (`schedule_slots`) authoring with strict teacher/classroom overlap detection and pure-PHP PDF printouts, dual-track pesantren Student Placements (`student_enrollments`) synchronized back to `students.current_class_label`, and atomic bulk Class Transfer, Promotion (`Kenaikan Kelas`), and Graduation (`Kelulusan`) workflows with full audit logging and anti-IDOR role scoping.

## Technical Context

**Language/Version**: PHP 8.2+ (tested on PHP 8.5.2), Laravel 12 (`laravel/framework:^12.0`), Livewire `^3.5`, Tailwind CSS v4, Alpine.js

**Primary Dependencies**: Existing stack only — no new Composer or NPM packages required; reuses `barryvdh/laravel-dompdf` (`^3.0`, hardened in Phase 2 `config/dompdf.php`) for pure-PHP Class/Teacher Timetable PDF generation, `AuditLogService` for immutable audit trails, and existing UI component kit (`x-ui.*`, `x-layouts.app`, `#142B4B` theme).

**Storage**: MySQL 8.0+ / MariaDB 10.6+ in cPanel production (SQLite `:memory:` / local file in automated tests & dev); 9 normalized tables in primary ERP database; zero `storage:link` or external file stores.

**Testing**: PHPUnit 11 (`php artisan test`), covering Unit tests (calendar invariants, overlap detection math, dual-track placement rules) and Feature tests (RBAC & anti-IDOR isolation across all 11 roles, homeroom/teacher validation against Phase 2 `teachers`, conflict rejection, bulk progression atomicity, timetable PDF export, and audit logging).

**Target Platform**: Shared hosting Apache + cPanel (`PHP 8.2+`), browser access via Blade + Livewire + Alpine.js + Vite-built static assets (`public/build/*`).

**Project Type**: Modular Monolith Laravel Web Application (`app/Modules/ManajemenAkademik/`).

**Performance Goals**: Paginated server-side directories (20 rows/page) for classrooms, subjects, enrollments, and schedules; eager loading (`with(...)`) preventing N+1 queries; indexed timetable conflict lookups and atomic 50+ student batch placement/promotion completing in `< 5s`.

**Constraints**: Strict Constitution compliance — shared-hosting compatible (no Node runtime, no Redis, no Chromium, no permanent queue workers), backend RBAC + anti-IDOR (`Wali Santri`/`Santri` scoped strictly to own/linked children's schedules and placements; `Guru`/`Wali Kelas` scoped to assigned classes/schedules), immutable historical enrollments, optimistic concurrency checks (`expected_updated_at`), and PSR-12 (`./vendor/bin/pint --test`).

**Scale/Scope**: Supports multi-unit pesantren (`MI`, `MTs`, `MA`, `MADIN`, `TAHFIDZ`), 2,000+ active students across multiple parallel tracks (formal + diniyah/tahfidz), 100+ classes/rombels per academic year, and multi-year historical progression records.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Gate Check & Design Alignment | Status |
|---|---|---|
| **I. Shared-Hosting & cPanel-First Simplicity** | Uses pure PHP + Laravel + DomPDF + DB transactions; zero Redis, Supervisor, Node SSR, or Playwright/Chrome; static Vite bundle pre-built locally. | PASS |
| **II. Modular Monolith Architecture** | Encapsulated under `app/Modules/ManajemenAkademik/` (`ManajemenAkademikServiceProvider`, Models, Policies, Form Requests, Services, Controllers, Livewire, `routes.php`); views under `resources/views/modules/academic/`. Zero business logic in Controllers/Livewire. | PASS |
| **III. Security & Child Data Protection** | Backend Policies (`AcademicCalendarPolicy`, `CurriculumPolicy`, `ClassroomPolicy`, `TeachingAssignmentPolicy`, `SchedulePolicy`, `StudentEnrollmentPolicy`, `AcademicProgressionPolicy`) + permission gates across all 11 roles. Anti-IDOR scopes `Wali Santri` & `Santri` to linked/own records and restricts `Guru / Ustaz` & `Wali Kelas` to assigned classes/subjects. All sensitive mutations audited via `AuditLogService`. | PASS |
| **IV. Data Integrity, Historical Preservation & Backup** | Normalized FKs referencing Phase 2 `education_units`, `students`, `teachers`, and `users`. Historical years/semesters cannot be hard-deleted once referenced. Enrollments preserve versioned history per academic year/unit via status transitions + batch log; graduation syncs `students.status = 'lulus'`. Multi-step state updates execute inside `DB::transaction`. | PASS |
| **V. Performance & Shared-Hosting Resilience** | Indexed queries (`semester_id`, `classroom_id`, `teacher_id`, `day_of_week`), server-side pagination, eager-loaded counts/relations, chunk-safe atomic batch operations. | PASS |
| **VI. Enterprise UI/UX & Design System Consistency** | Reuses `x-layouts.app`, `#142B4B` primary navy palette, `x-ui.card`, `x-ui.badge`, `x-ui.button`, breadcrumb navigation, empty/loading states, flash alerts, and confirmation modals. | PASS |
| **VII. Coding Standards, Testing & Real Functionality** | PSR-12 enforced with Pint; comprehensive Unit and Feature test suites covering every acceptance scenario and edge case. | PASS |

**Post-Design Re-check**: Verified after Phase 1 schema & contract creation — no new dependencies introduced, no unindexed N+1 loops, SQLite + MySQL compatible nullable `active_track_key` uniqueness strategy preserves multi-track pesantren rules cleanly, and Phase 4 Report Card hooks (`curricula`, `subjects.default_kkm`, `teaching_assignments`, `student_enrollments`) align cleanly.

## Project Structure

### Documentation (this feature)

```text
specs/003-phase3-academic/
├── plan.md                                 # This file (/speckit-plan output)
├── research.md                             # Phase 0 architectural & schema decisions
├── data-model.md                           # Phase 1 9-table academic schema & invariants
├── quickstart.md                           # Phase 1 E2E verification scenarios
├── contracts/
│   └── routes-and-permissions.md           # Routes, policies & 11-role permission map
└── checklists/
    └── requirements.md                     # Spec quality checklist (16/16 passed)
```

### Source Code (repository root)

```text
app/
├── Modules/
│   ├── CoreSystem/
│   │   ├── Models/User.php                 # (Check/extend helper relations if needed)
│   │   └── Services/DashboardService.php   # Add Phase 3 active term/classroom/schedule metrics
│   ├── MasterDataPegawai/
│   │   └── Models/Teacher.php              # Referenced by Classroom & TeachingAssignment FKs
│   ├── MasterDataSantri/
│   │   ├── Models/EducationUnit.php        # Referenced by Curricula, Subjects, Classrooms
│   │   └── Models/Student.php              # Synced current_class_label & status on graduation
│   └── ManajemenAkademik/
│       ├── ManajemenAkademikServiceProvider.php
│       ├── routes.php
│       ├── Models/
│       │   ├── AcademicYear.php
│       │   ├── Semester.php
│       │   ├── Curriculum.php
│       │   ├── Subject.php
│       │   ├── Classroom.php
│       │   ├── TeachingAssignment.php
│       │   ├── ScheduleSlot.php
│       │   ├── StudentEnrollment.php
│       │   └── AcademicProgressionBatch.php
│       ├── Policies/
│       │   ├── AcademicCalendarPolicy.php
│       │   ├── CurriculumPolicy.php
│       │   ├── ClassroomPolicy.php
│       │   ├── SchedulePolicy.php
│       │   └── StudentEnrollmentPolicy.php
│       ├── Http/
│       │   ├── Controllers/
│       │   │   ├── AcademicCalendarController.php
│       │   │   ├── CurriculumSubjectController.php
│       │   │   ├── ClassroomController.php
│       │   │   ├── TeachingAssignmentController.php
│       │   │   ├── ScheduleController.php
│       │   │   ├── StudentEnrollmentController.php
│       │   │   └── AcademicProgressionController.php
│       │   └── Requests/
│       │       ├── StoreAcademicYearRequest.php / UpdateAcademicYearRequest.php
│       │       ├── StoreSemesterRequest.php
│       │       ├── StoreCurriculumRequest.php / StoreSubjectRequest.php / UpdateSubjectRequest.php
│       │       ├── StoreClassroomRequest.php / UpdateClassroomRequest.php
│       │       ├── StoreTeachingAssignmentRequest.php
│       │       ├── StoreScheduleSlotRequest.php / UpdateScheduleSlotRequest.php
│       │       ├── StoreStudentEnrollmentRequest.php / TransferStudentEnrollmentRequest.php
│       │       └── ProcessPromotionRequest.php / ProcessGraduationRequest.php
│       ├── Livewire/
│       │   ├── ClassroomDirectory.php
│       │   ├── ScheduleBoard.php
│       │   └── EnrollmentRoster.php
│       └── Services/
│           ├── AcademicCalendarService.php
│           ├── CurriculumSubjectService.php
│           ├── ClassroomService.php
│           ├── TeachingAssignmentService.php
│           ├── ScheduleService.php
│           ├── SchedulePdfService.php
│           ├── StudentPlacementService.php
│           └── AcademicProgressionService.php
├── Support/
│   └── Navigation/SidebarRegistry.php      # Add Akademik navigation section

bootstrap/providers.php                     # Register ManajemenAkademikServiceProvider

database/
├── migrations/
│   ├── 2026_11_16_000001_create_academic_calendar_tables.php
│   ├── 2026_11_16_000002_create_curricula_and_subjects_tables.php
│   ├── 2026_11_16_000003_create_classrooms_and_teaching_assignments_tables.php
│   ├── 2026_11_16_000004_create_schedule_slots_table.php
│   └── 2026_11_16_000005_create_student_enrollments_and_progression_tables.php
├── factories/
│   ├── AcademicYearFactory.php
│   ├── ClassroomFactory.php
│   └── SubjectFactory.php
└── seeders/
    ├── AcademicPermissionSeeder.php        # Wired into DatabaseSeeder
    └── AcademicBaselineSeeder.php          # Optional/initial current academic year + 2 semesters if none seeded, wired into DatabaseSeeder

resources/views/modules/academic/
├── calendar/index.blade.php
├── curricula/index.blade.php
├── classrooms/{index,create,edit,show,partials/classroom-directory,partials/form}.blade.php
├── schedules/{index,pdf/timetable}.blade.php
├── progression/index.blade.php
└── my-academic.blade.php                   # Guardian/Student child-scoped academic & schedule view

tests/
├── Unit/
│   ├── AcademicCalendarInvariantTest.php
│   ├── ScheduleConflictDetectionTest.php
│   └── StudentPlacementRulesTest.php
└── Feature/ManajemenAkademik/
    ├── AcademicCalendarAndCurriculumTest.php
    ├── ClassroomAndTeacherAssignmentTest.php
    ├── ScheduleConflictAndPdfTest.php
    ├── StudentPlacementAndIdorTest.php
    └── AcademicProgressionBatchTest.php
```

**Structure Decision**: Continues the established Phase 1 & Phase 2 Modular Monolith layout under `app/Modules/ManajemenAkademik/` paired with feature-scoped migrations, policies, services, and Livewire views.

## Complexity Tracking

No Constitution violations or extra runtime dependencies required. Zero complexity exceptions.
