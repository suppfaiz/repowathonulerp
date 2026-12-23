---

description: "Executable task list for Phase 4 — Modul Rapor Online & Portal Wali Santri"
---

# Tasks: Phase 4 — Modul Rapor Online & Portal Wali Santri

**Input**: Design documents from `/specs/004-phase4-report-card/`  
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/plan.md), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/spec.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/research.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/contracts/routes-and-permissions.md), [quickstart.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/004-phase4-report-card/quickstart.md)

**Tests**: Automated Unit and Feature tests are mandatory per User Story in accordance with Constitution Principle VII.

**Organization**: Tasks are grouped by user story in priority order (`US1`, `US2`, `US3` `P1` core workflow first, followed by `US4`, `US5` `P2` PDF/QR & Guardian Portal).

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: User story from `spec.md` (`[US1]` through `[US5]`) — omitted on Setup, Foundational, and Polish phases

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create the `RaporOnline` module directory skeleton, register its service provider, and wire cross-module read-only reverse relations.

- [X] T001 Create module directory skeletons under `app/Modules/RaporOnline/{Models,Policies,Http/Controllers,Http/Requests,Livewire,Services}`, `resources/views/modules/report-cards/{schemes,grading/partials,partials,batches/partials,pdf}`, and `tests/Feature/RaporOnline/`
- [X] T002 Create `app/Modules/RaporOnline/RaporOnlineServiceProvider.php` and `app/Modules/RaporOnline/routes.php` skeleton, and register `RaporOnlineServiceProvider::class` in `bootstrap/providers.php`
- [X] T003 [P] Add `reportCards()` `HasMany` relations in `app/Modules/MasterDataSantri/Models/Student.php` and `app/Modules/ManajemenAkademik/Models/StudentEnrollment.php` using `class_exists` safety guards

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Normalized 8-table report card schema, 11-permission RBAC seeding, baseline grading schemes, core models/factories, icons, sidebar navigation, and dashboard integration.

**⚠️ CRITICAL**: Complete this phase before starting any User Story (`US1`–`US5`).

- [X] T004 [P] Create `grading_schemes`, `assessment_components`, and `grading_predicates` migration in `database/migrations/2026_11_17_000001_create_grading_schemes_tables.php` (`grading_schemes`: `public_id` char(26) unique, `education_unit_id` FK restrict, `code` varchar(40) unique, `name` varchar(120), `track` varchar(20) nullable, `passing_score` decimal(5,2) default 75.00, `is_active` boolean default false indexed, `softDeletes`; `assessment_components`: `public_id` char(26) unique, `grading_scheme_id` FK cascade, `code` varchar(30), `name` varchar(80), `weight_percent` tinyint unsigned, `sort_order` tinyint unsigned, unique `(grading_scheme_id, code)`; `grading_predicates`: `grading_scheme_id` FK cascade, `letter` varchar(5), `min_score` decimal(5,2), `max_score` decimal(5,2), `description` varchar(120), `sort_order` tinyint unsigned, unique `(grading_scheme_id, letter)`)
- [X] T005 [P] Create `report_cards`, `subject_scores`, and `subject_component_scores` migration in `database/migrations/2026_11_17_000002_create_report_cards_and_scores_tables.php` (`report_cards`: `public_id` char(26) unique, `student_id`/`student_enrollment_id`/`academic_year_id`/`semester_id`/`education_unit_id`/`classroom_id` FKs restrict, `grading_scheme_id` nullable FK nullOnDelete, `status` varchar(20) default `'draft'` indexed, `document_number` varchar(60) nullable unique, `verification_token` varchar(64) nullable unique, `sick_days`/`excused_days`/`unexcused_days` smallint unsigned default 0, `conduct_grade` varchar(30) nullable, `conduct_notes`/`homeroom_notes` text nullable, `final_average` decimal(5,2) nullable, `revision_number` int unsigned default 0, approver user FKs & timestamps, unique `(student_enrollment_id, semester_id)`; `subject_scores`: `public_id` char(26) unique, `report_card_id` FK cascade, `teaching_assignment_id`/`student_enrollment_id`/`student_id`/`semester_id`/`classroom_id`/`subject_id`/`teacher_id`/`grading_scheme_id` FKs restrict, `final_score` decimal(5,2) nullable, `predicate_letter` varchar(5) nullable, `predicate_description` varchar(120) nullable, `competency_notes` text nullable, `is_submitted` boolean default false, unique `(student_enrollment_id, subject_id, semester_id)`; `subject_component_scores`: `subject_score_id` FK cascade, `assessment_component_id` FK restrict, `score` decimal(5,2), `weight_percent_snapshot` tinyint unsigned, unique `(subject_score_id, assessment_component_id)`)
- [X] T006 [P] Create `report_card_revisions` and `report_card_pdf_batches` migration in `database/migrations/2026_11_17_000003_create_report_card_revisions_and_pdf_batches_tables.php` (`report_card_revisions`: `public_id` char(26) unique, `report_card_id` FK cascade, `subject_score_id` nullable FK nullOnDelete, `assessment_component_id` nullable FK nullOnDelete, `revision_number` int unsigned, `field_label` varchar(120), `old_value`/`new_value` text nullable, `reason` text, `revised_by` nullable FK users nullOnDelete, `revised_at` timestamp; `report_card_pdf_batches`: `public_id` char(26) unique, `classroom_id`/`semester_id` FKs cascade, `requested_by` nullable FK users nullOnDelete, `status` varchar(20) default `'pending'`, `chunk_size` tinyint unsigned default 5, `total_count`/`processed_count` int unsigned default 0, `last_processed_report_card_id` bigint unsigned default 0, `archive_path` varchar(255) nullable, `error_message` text nullable, `completed_at` timestamp nullable)
- [X] T007 [P] Create `database/seeders/ReportCardPermissionSeeder.php` (11 permissions mapped across the 11 roles per `contracts/routes-and-permissions.md`) and `database/seeders/ReportCardBaselineSeeder.php` (idempotent starter `GradingScheme` + 4 components `Tugas 25%`, `Praktik 20%`, `PTS 25%`, `PAS 30%` totaling 100% + predicates `A/B/C/D` per active Education Unit), and wire both into `database/seeders/DatabaseSeeder.php`
- [X] T008 [P] Implement `GradingScheme`, `AssessmentComponent`, and `GradingPredicate` models in `app/Modules/RaporOnline/Models/` plus `database/factories/GradingSchemeFactory.php`
- [X] T009 [P] Implement `ReportCard`, `SubjectScore`, `SubjectComponentScore`, `ReportCardRevision`, and `ReportCardPdfBatch` models in `app/Modules/RaporOnline/Models/` (with `HasPublicId`, status constants, typed casts, and relationships)
- [X] T010 Wire policies (`GradingSchemePolicy`, `SubjectScorePolicy`, `ReportCardPolicy`), routes, and Livewire components cleanly (using `class_exists` guards) in `app/Modules/RaporOnline/RaporOnlineServiceProvider.php`
- [X] T011 [P] Add Phase 4 `award`, `clipboard-check`, and `qr-code` Lucide icon SVG paths to `resources/views/components/icon.blade.php`
- [X] T012 [P] Update `app/Support/Navigation/SidebarRegistry.php` with permission-filtered `Rapor Online` navigation group (`Skema Penilaian`, `Input Nilai Guru`, `Verifikasi & Rapor`, `Cetak Massal PDF`, `Rapor Saya`) and extend `app/Modules/CoreSystem/Services/DashboardService.php` with Phase 4 KPI cards (`class_exists` guarded)

**Checkpoint**: Migrations run cleanly, 11 permissions & baseline grading schemes seed idempotently, and navigation/dashboard hooks are wired.

---

## Phase 3: User Story 1 — Konfigurasi Komponen Penilaian, Bobot & Predikat (Priority: P1) 🎯 MVP

**Goal**: Manage assessment components (total weight strictly `100%`) and non-overlapping predicate scales per Education Unit/track with historical protection.

**Independent Test**: Attempt activating a grading scheme totaling 90% and verify rejection; configure 4 components totaling 100% with gapless `0–100` predicates, activate successfully, and confirm audit logs recorded.

### Tests for User Story 1

- [X] T013 [P] [US1] Write Unit tests verifying `sum(weight_percent) === 100` enforcement, gapless/non-overlapping `0.00–100.00` predicate band validation, weighted average calculation, and predicate lookup in `tests/Unit/GradingWeightAndCalculationTest.php`
- [X] T014 [P] [US1] Write Feature tests covering `/report-cards/schemes`, create/update/activate endpoints, invalid weight-sum rejection, optimistic concurrency `expected_updated_at`, and RBAC isolation in `tests/Feature/RaporOnline/GradingSchemeTest.php`

### Implementation for User Story 1

- [X] T015 [P] [US1] Implement `GradingSchemePolicy.php` (`viewAny`, `manage`) and `StoreGradingSchemeRequest.php` (`education_unit_id`, `code` max 40, `name` max 120, `passing_score` `0..100`, `components` array min 1, `predicates` array min 1, `expected_updated_at`) in `app/Modules/RaporOnline/`
- [X] T016 [US1] Implement `GradingSchemeService.php` (atomic CRUD, `100%` weight validation, gapless `0–100` predicate validation, destructive-edit guard when referenced by finalized scores, `AuditLogService` logging) in `app/Modules/RaporOnline/Services/`
- [X] T017 [US1] Implement `GradingSchemeController.php` (`index`, `store`, `update`, `activate`) in `app/Modules/RaporOnline/Http/Controllers/`
- [X] T018 [P] [US1] Build Blade management view `resources/views/modules/report-cards/schemes/index.blade.php` using `#142B4B` Enterprise UI tokens
- [X] T019 [US1] Register `/report-cards/schemes*` routes in `app/Modules/RaporOnline/routes.php`

---

## Phase 4: User Story 2 — Input Nilai Guru Berbasis Penugasan & Perhitungan Otomatis (Priority: P1)

**Goal**: Restrict teacher grade entry exclusively to active assigned `(classroom, subject, semester)` rows, auto-calculate weighted scores/predicates, validate `0–100` bounds, and lock edits once a report card leaves editable draft state.

**Independent Test**: Sign in as `Guru / Ustaz` assigned only to Class 7A Fikih; verify Class 7B and unassigned subjects return `403`, save component scores `0–100`, verify automatic weighted `final_score` & predicate, submit scores, and verify `audit_logs` records.

### Tests for User Story 2

- [X] T020 [P] [US2] Write Feature tests verifying teacher assignment scoping (`403` for unassigned classes/subjects), `0–100` component bounds, automatic weighted score & predicate computation, submission flag, lock rejection after verification/finalization, and audit trail in `tests/Feature/RaporOnline/TeacherGradeEntryIsolationTest.php`

### Implementation for User Story 2

- [X] T021 [P] [US2] Implement `SubjectScorePolicy.php` (`viewAny`, `enterForAssignment` verifying active `TeachingAssignment->teacher->staffMember->user_id === $user->id`) and `SaveSubjectScoresRequest.php` (`scores` array `0..100`, `competency_notes` max 1000, `expected_updated_at`) in `app/Modules/RaporOnline/`
- [X] T022 [US2] Implement `GradeEntryService.php` (ensures active `GradingScheme` & `ReportCard` row exists, enforces teacher ownership & editable `draft` state, computes weighted `final_score` & `predicate_letter`, records before/after `AuditLogService` entries, handles `submitAssignmentScores`) in `app/Modules/RaporOnline/Services/`
- [X] T023 [US2] Implement `GradingSheet.php` Livewire component (semester/assignment selector strictly scoped to teacher's active `TeachingAssignment`s, student roster with component inputs) and `GradeEntryController.php` (`index`, `save`, `submit`) in `app/Modules/RaporOnline/`
- [X] T024 [P] [US2] Build teacher grading views `resources/views/modules/report-cards/grading/index.blade.php` and `partials/grading-sheet.blade.php`
- [X] T025 [US2] Register `/report-cards/grading*` routes in `app/Modules/RaporOnline/routes.php`

---

## Phase 5: User Story 3 — Verifikasi Wali Kelas, Persetujuan Pimpinan, Finalisasi & Revisi Teraudit (Priority: P1)

**Goal**: Enforce `draft -> verified -> approved -> finalized -> published`, homeroom attendance/notes scoped per homeroom teacher, cryptographic QR token minting on `finalized`, and audited post-finalization revisions (`ReportCardRevision`).

**Independent Test**: Transition a classroom from `draft` to `published`, confirm skipping directly from `draft` to `finalized` fails, confirm teacher regular grading locks after `finalized`, and execute an audited post-finalization score revision confirming `revision_number` increment + immutable `report_card_revisions` and `audit_logs` records.

### Tests for User Story 3

- [X] T026 [P] [US3] Write Unit tests verifying report card workflow state machine transitions (`draft -> verified -> approved -> finalized -> published`), invalid skip-stage rejection, `returnToDraft`, and post-finalization lock guard in `tests/Unit/ReportCardWorkflowStateMachineTest.php`
- [X] T027 [P] [US3] Write Feature tests verifying homeroom teacher scoping (`403` on other classrooms), single & classroom bulk transitions, QR token generation on `finalized`, lock on regular teacher edits, and audited post-finalization `revise` flow in `tests/Feature/RaporOnline/ReportCardWorkflowAndRevisionTest.php`

### Implementation for User Story 3

- [X] T028 [P] [US3] Implement `ReportCardPolicy.php` (scoped `wali-kelas` homeroom check, leadership approval/finalization/publish/revise gates, strict `santri`/`wali-santri` child & `published` check) and Form Requests `UpdateHomeroomReportCardRequest.php` (`sick_days`/`excused_days`/`unexcused_days` `0..180`, `conduct_grade`, `conduct_notes`, `homeroom_notes`, `expected_updated_at`) & `ReviseReportCardRequest.php` (`subject_score_id`, `assessment_component_id`, `new_score` `0..100`, `reason` min 10 chars)
- [X] T029 [US3] Implement `ReportCardWorkflowService.php` (auto-initialize report cards for classroom+semester, compute `final_average`, update homeroom summary, single & classroom bulk transitions `verify`, `returnToDraft`, `approve`, `finalize` minting unique `document_number` & `verification_token`, `publish`) in `app/Modules/RaporOnline/Services/`
- [X] T030 [US3] Implement `ReportCardRevisionService.php` (post-finalization score revision inside `DB::transaction`, mandatory reason, recomputes `final_score` & `predicate_letter` + `final_average`, increments `revision_number`, inserts `ReportCardRevision`, records `AuditLogService`) in `app/Modules/RaporOnline/Services/`
- [X] T031 [US3] Implement `ReportCardDirectory.php` Livewire component (filter by semester/unit/classroom/status, role-scoped) and `ReportCardWorkflowController.php` (`index`, `show`, `updateHomeroom`, `verify`, `returnDraft`, `approve`, `finalize`, `publish`, `revise`, bulk classroom actions, single `pdf`) in `app/Modules/RaporOnline/`
- [X] T032 [P] [US3] Build homeroom & leadership workflow views `resources/views/modules/report-cards/{index,partials/report-card-directory,show}.blade.php`
- [X] T033 [US3] Register classroom bulk & report card workflow routes (`/report-cards`, `/report-cards/classrooms/{classroom:public_id}/*`, `/report-cards/{reportCard:public_id}/*`) in `app/Modules/RaporOnline/routes.php`

---

## Phase 6: User Story 4 — Cetak PDF Rapor Massal Chunked & Verifikasi QR Code Publik Terbatas (Priority: P2)

**Goal**: Generate pure-PHP DomPDF individual and chunked-ZIP classroom PDFs (`bacon/bacon-qr-code` embedded SVG QR) safe for cPanel execution limits, plus a rate-limited public verification endpoint exposing minimal validity metadata only.

**Independent Test**: Run chunked batch PDF export step-by-step for a classroom until `completed` and verify valid ZIP archive containing `%PDF-` files; open `/verify/report-card/{token}` anonymously and confirm valid limited metadata is returned with zero grades, addresses, or guardian contacts.

### Tests for User Story 4

- [X] T034 [P] [US4] Write Feature tests covering single report card DomPDF stream, chunked batch start/chunk/download ZIP workflow, draft/unfinalized rejection on QR verification, and anonymous `/verify/report-card/{token}` metadata-only leakage guard in `tests/Feature/RaporOnline/ChunkedPdfAndQrVerificationTest.php`

### Implementation for User Story 4

- [X] T035 [P] [US4] Create `StartPdfBatchRequest.php` (`classroom_id`, `semester_id`, `chunk_size` integer `1..10`) in `app/Modules/RaporOnline/Http/Requests/`
- [X] T036 [US4] Implement `ReportCardPdfService.php` (DomPDF A4 portrait with pondok letterhead, subject table, attendance, conduct, homeroom notes, and embedded SVG QR via `bacon/bacon-qr-code`) and `ReportCardVerificationService.php` (public token verification returning masked NIS & non-sensitive metadata only) in `app/Modules/RaporOnline/Services/`
- [X] T037 [US4] Implement `ReportCardPdfBatchService.php` (`startBatch`, `processNextChunk` building `storage/app/private/report-cards/batches/{public_id}.zip` via `ZipArchive`, progress tracking, `AuditLogService` logging) in `app/Modules/RaporOnline/Services/`
- [X] T038 [US4] Implement `ChunkedPdfExporter.php` Livewire component, `ReportCardBatchPdfController.php` (`index`, `start`, `processChunk`, `download`), and `PublicReportCardVerificationController.php` (`show`) in `app/Modules/RaporOnline/`
- [X] T039 [P] [US4] Build PDF & QR views `resources/views/modules/report-cards/pdf/report-card.blade.php`, `batches/{index,partials/chunked-exporter}.blade.php`, and `verify-public.blade.php`
- [X] T040 [US4] Register `/report-cards/batches*` and public rate-limited `/verify/report-card/{token}` routes in `app/Modules/RaporOnline/routes.php`

---

## Phase 7: User Story 5 — Portal Rapor Santri & Wali Santri Multi-Anak (Priority: P2)

**Goal**: Deliver isolated Student & Multi-Child Guardian Report Card Portal displaying and streaming PDFs strictly for `published` report cards belonging to the student or guardian's linked children.

**Independent Test**: Log in as `Wali Santri` with two linked children (one `published`, one `finalized` unpublished) plus a third unrelated child (`published`); confirm `/report-cards/my` renders and downloads PDFs exclusively for the `published` linked child and returns `403` for the others.

### Tests for User Story 5

- [X] T041 [P] [US5] Write Feature tests verifying multi-child child switcher on `/report-cards/my`, strict `published`-only filtering, `403` denial when accessing unpublished or unlinked student report cards or PDF downloads, and `santri`/`wali-santri` blocking on admin grading/workflow routes in `tests/Feature/RaporOnline/GuardianPortalReportCardIdorTest.php`

### Implementation for User Story 5

- [X] T042 [US5] Implement `ReportCardPortalController.php` (`myReportCards` strictly scoped to authenticated `santri` or `wali-santri` linked children with `status = 'published'`) and enforce portal `published` + ownership guard on `ReportCardWorkflowController@pdf`
- [X] T043 [P] [US5] Build `resources/views/modules/report-cards/my-report-cards.blade.php` with multi-child selector tabs, published semester report summaries, revision badges, and PDF download buttons
- [X] T044 [US5] Register `/report-cards/my` route (before `{reportCard:public_id}`!) in `app/Modules/RaporOnline/routes.php`

---

## Phase 8: Polish, Documentation & Full Verification

**Purpose**: Update setup/cPanel documentation, verify cross-module dashboard/sidebar integration, enforce PSR-12 formatting, and execute full Phase 1–4 verification.

- [X] T045 [P] Update `docs/local-setup.md` and `docs/cpanel-deployment.md` with Phase 4 seeders (`ReportCardPermissionSeeder`, `ReportCardBaselineSeeder`), private batch PDF storage directory notes, and public QR verification endpoint
- [X] T046 [P] Verify `DashboardService` KPI cards and `SidebarRegistry` items across all 11 roles
- [X] T047 Run `npm run build`, `./vendor/bin/pint --test`, and full `php artisan test` covering Phase 1, Phase 2, Phase 3, and Phase 4 with zero failures or skipped assertions
- [X] T048 Execute `php artisan migrate:fresh --seed`, verify `php artisan route:list --path=report-cards` & `php artisan route:list --path=verify`, and validate `specs/004-phase4-report-card/quickstart.md` scenarios

---

## Dependencies & Execution Order

- **Phase 1 & Phase 2 (`T001`–`T012`)**: Complete first — blocks all user stories.
- **US1 (`T013`–`T019`)**: Depends on Phase 2 — establishes active `GradingScheme` and `AssessmentComponent` weights.
- **US2 (`T020`–`T025`)**: Depends on US1 (`GradingScheme` & `AssessmentComponent` resolution).
- **US3 (`T026`–`T033`)**: Depends on US2 (`SubjectScore` aggregation & status locking).
- **US4 (`T034`–`T040`)**: Depends on US3 (`finalized` status & `verification_token` generation).
- **US5 (`T041`–`T044`)**: Depends on US3 (`published` status) and US4 (`ReportCardPdfService`).
- **Polish (`T045`–`T048`)**: Depends on Phases 3–7 completion.

---

## Parallel Example: Foundational & US1

```bash
# Run Phase 2 schema migrations in parallel:
Task: "Create grading_schemes, assessment_components, and grading_predicates migration in database/migrations/2026_11_17_000001_create_grading_schemes_tables.php"
Task: "Create report_cards, subject_scores, and subject_component_scores migration in database/migrations/2026_11_17_000002_create_report_cards_and_scores_tables.php"
Task: "Create report_card_revisions and report_card_pdf_batches migration in database/migrations/2026_11_17_000003_create_report_card_revisions_and_pdf_batches_tables.php"
```

---

## Implementation Strategy

1. **MVP Core (`US1` + `US2` + `US3`)**: Complete grading scheme setup, teacher assignment-scoped grade entry, and homeroom/leadership workflow + audited post-finalization revisions first.
2. **Incremental P2 Delivery (`US4` + `US5`)**: Add chunked DomPDF ZIP batch export + limited public QR verification, then deliver the anti-IDOR multi-child Student & Guardian Report Card Portal.
