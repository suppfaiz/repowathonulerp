---

description: "Executable task list for Phase 3 — Modul Akademik Pesantren"
---

# Tasks: Phase 3 — Modul Akademik Pesantren

**Input**: Design documents from `/specs/003-phase3-academic/`  
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/plan.md), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/spec.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/research.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/contracts/routes-and-permissions.md), [quickstart.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/003-phase3-academic/quickstart.md)

**Tests**: Automated Unit and Feature tests are mandatory per user story in accordance with Constitution Principle VII (Coding Standards, Testing & Real Functionality).

**Organization**: Tasks are grouped by user story in priority order (`P1` stories `US1`, `US2`, `US4` first, followed by `P2` stories `US3`, `US5`) so each increment can be built and verified independently on top of the Phase 1 + Phase 2 foundation.

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: User story from `spec.md` (`[US1]` through `[US5]`) — omitted on Setup, Foundational, and Polish phases
- Exact workspace-relative file paths are included in every task.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create the Phase 3 `ManajemenAkademik` module skeleton, register its service provider, and wire read-only cross-module Eloquent relations from Phase 2 models.

- [X] T001 Create module directory skeletons under `app/Modules/ManajemenAkademik/{Models,Policies,Http/Controllers,Http/Requests,Livewire,Services}`, `resources/views/modules/academic/`, and `tests/Feature/ManajemenAkademik/`
- [X] T002 Create `app/Modules/ManajemenAkademik/ManajemenAkademikServiceProvider.php` and `app/Modules/ManajemenAkademik/routes.php` skeleton, and register `ManajemenAkademikServiceProvider` in `bootstrap/providers.php`
- [X] T003 [P] Add `homeroomClassrooms()` and `teachingAssignments()` relations in `app/Modules/MasterDataPegawai/Models/Teacher.php` and `enrollments()` relation in `app/Modules/MasterDataSantri/Models/Student.php` (using `class_exists` safety where appropriate)

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Normalized 9-table academic schema, 14-permission RBAC seeding, baseline Academic Year/Semester seeder, core Eloquent models/factories, navigation/dashboard hooks, and UI icons.

**⚠️ CRITICAL**: No user story implementation may begin until this phase is complete.

- [X] T004 [P] Create `academic_years` and `semesters` migration in `database/migrations/2026_11_16_000001_create_academic_calendar_tables.php` (`academic_years`: `public_id` char(26) unique, `code` varchar(20) unique, `name` varchar(100) not null, `start_date` date not null, `end_date` date not null, `is_active` boolean default false indexed, `notes` text nullable; `semesters`: `public_id` char(26) unique, `academic_year_id` FK cascade, `term` varchar(20) `ganjil|genap`, `name` varchar(100) not null, `start_date` date not null, `end_date` date not null, `is_active` boolean default false indexed, unique `(academic_year_id, term)`)
- [X] T005 [P] Create `curricula` and `subjects` migration in `database/migrations/2026_11_16_000002_create_curricula_and_subjects_tables.php` (`curricula`: `public_id` char(26) unique, `education_unit_id` FK `education_units.id` restrict, `code` varchar(30) unique, `name` varchar(150) not null, `effective_year` smallint unsigned not null, `description` varchar(255) nullable, `is_active` boolean default true indexed; `subjects`: `public_id` char(26) unique, `education_unit_id` FK restrict, `curriculum_id` nullable FK `curricula.id` nullOnDelete, `code` varchar(30) not null, `name` varchar(150) indexed not null, `category` varchar(30) indexed `formal|diniyah|tahfidz|ekstrakurikuler`, `weekly_hours` tinyint unsigned default 2, `default_kkm` decimal(5,2) default 75.00, `description` varchar(255) nullable, `is_active` boolean default true indexed, unique `(education_unit_id, code)`)
- [X] T006 [P] Create `classrooms` and `teaching_assignments` migration in `database/migrations/2026_11_16_000003_create_classrooms_and_teaching_assignments_tables.php` (`classrooms`: `public_id` char(26) unique, `education_unit_id` FK restrict, `academic_year_id` FK restrict, `curriculum_id` nullable FK nullOnDelete, `homeroom_teacher_id` nullable FK `teachers.id` nullOnDelete, `name` varchar(80) not null, `grade_level` smallint unsigned default 1, `gender_policy` varchar(20) default `'campur'` `putra|putri|campur`, `capacity` smallint unsigned default 32, `room_label` varchar(80) nullable, `is_active` boolean default true indexed, `notes` text nullable, `created_by`/`updated_by` nullable FK `users.id` nullOnDelete, `softDeletes`, unique `(education_unit_id, academic_year_id, name)`, indexes `(academic_year_id, education_unit_id, is_active)` & `(homeroom_teacher_id, academic_year_id)`; `teaching_assignments`: `public_id` char(26) unique, `classroom_id` FK cascade, `subject_id` FK restrict, `semester_id` FK restrict, `teacher_id` FK `teachers.id` restrict, `weekly_hours_planned` tinyint unsigned default 2, `notes` varchar(255) nullable, `created_by`/`updated_by` nullable FK, unique `(classroom_id, subject_id, semester_id)`, index `(semester_id, teacher_id)`)
- [X] T007 [P] Create `schedule_slots` migration in `database/migrations/2026_11_16_000004_create_schedule_slots_table.php` (`public_id` char(26) unique, `teaching_assignment_id` FK cascade, `semester_id` FK restrict, `classroom_id` FK cascade, `teacher_id` FK `teachers.id` restrict, `day_of_week` tinyint unsigned `1..7`, `start_time` time not null, `end_time` time not null, `room_label` varchar(80) nullable, `notes` varchar(255) nullable, composite indexes `(semester_id, classroom_id, day_of_week, start_time)` & `(semester_id, teacher_id, day_of_week, start_time)`)
- [X] T008 [P] Create `academic_progression_batches` and `student_enrollments` migration in `database/migrations/2026_11_16_000005_create_student_enrollments_and_progression_tables.php` (`academic_progression_batches`: `public_id` char(26) unique, `type` varchar(20) `promotion|graduation`, `source_academic_year_id` FK restrict, `target_academic_year_id` nullable FK restrict, `source_classroom_id` nullable FK nullOnDelete, `processed_count` int unsigned, `promoted_count`/`retained_count`/`graduated_count` int unsigned default 0, `decree_number` varchar(100) nullable, `notes` text nullable, `executed_by` nullable FK `users.id` nullOnDelete, `executed_at` timestamp not null; `student_enrollments`: `public_id` char(26) unique, `student_id` FK `students.id` restrict, `classroom_id` FK `classrooms.id` restrict, `academic_year_id` FK `academic_years.id` restrict, `education_unit_id` FK `education_units.id` restrict, `active_track_key` varchar(80) nullable unique, `status` varchar(30) indexed `aktif|pindah_kelas|naik_kelas|tinggal_kelas|lulus|keluar`, `enrolled_at` date not null, `ended_at` date nullable, `decision_note` varchar(255) nullable, `progression_batch_id` nullable FK `academic_progression_batches.id` nullOnDelete, `created_by`/`updated_by` nullable FK, composite indexes `(classroom_id, status)` & `(student_id, academic_year_id, status)`)
- [X] T009 [P] Create `AcademicPermissionSeeder` (14 permissions mapped via `syncWithoutDetaching` across all 11 roles per `contracts/routes-and-permissions.md`) and `AcademicBaselineSeeder` (idempotent initial Academic Year `2026/2027` + `Ganjil`/`Genap` semesters when `academic_years` is empty), and wire both into `database/seeders/DatabaseSeeder.php`
- [X] T010 [P] Implement `AcademicYear`, `Semester`, `Curriculum`, and `Subject` Eloquent models (ULID `public_id` immutable, `getRouteKeyName(): 'public_id'`, scopes, casts, relations) and factories `AcademicYearFactory` & `SubjectFactory` in `app/Modules/ManajemenAkademik/Models/` and `database/factories/`
- [X] T011 [P] Implement `Classroom`, `TeachingAssignment`, `ScheduleSlot`, `StudentEnrollment`, and `AcademicProgressionBatch` Eloquent models (`ULID public_id` immutable, `SoftDeletes` on `Classroom`, enums/constants, casts, relations) and `ClassroomFactory` in `app/Modules/ManajemenAkademik/Models/` and `database/factories/ClassroomFactory.php`
- [X] T012 Wire Phase 3 policies, routes, and Livewire components cleanly (with `class_exists` safety guards until story components exist) in `app/Modules/ManajemenAkademik/ManajemenAkademikServiceProvider.php`
- [X] T013 [P] Add Phase 3 `calendar`, `book-open`, and `clock` Lucide icon SVG paths to `resources/views/components/icon.blade.php`
- [X] T014 [P] Update `app/Support/Navigation/SidebarRegistry.php` with permission-filtered `Akademik` navigation group (`Kalender Akademik`, `Kurikulum & Mapel`, `Kelas / Rombel`, `Jadwal Pelajaran`, `Kenaikan & Kelulusan`, `Akademik Saya`) and extend `app/Modules/CoreSystem/Services/DashboardService.php` with active-semester/classroom/scoped-guardian cards (`class_exists` guarded)

**Checkpoint**: Migrations migrate cleanly, 14 Phase 3 permissions and baseline academic year/semesters seed idempotently, and all Phase 3 models & navigation entries are ready.

---

## Phase 3: User Story 1 — Tahun Ajaran, Semester, Kurikulum, & Mata Pelajaran (Priority: P1) 🎯 MVP

**Goal**: Provide single-active Academic Year and Semester calendar lifecycle management (preventing dual active terms and protecting referenced history from deletion) alongside formal, diniyah, tahfidz, and extracurricular Curricula and Subjects per Education Unit.

**Independent Test**: Create two Academic Years (`2025/2026` & `2026/2027`) with `Ganjil`/`Genap` Semesters, activate one and verify previous terms deactivate atomically, confirm deletion fails when referenced by classrooms, and create Unit-scoped Curricula and Subjects with unique `(education_unit_id, code)` enforcement.

### Tests for User Story 1

- [X] T015 [P] [US1] Write Unit tests verifying single-active Academic Year and Semester atomic deactivation invariants and referenced-history deletion guard in `tests/Unit/AcademicCalendarInvariantTest.php`
- [X] T016 [P] [US1] Write Feature tests covering `/academic/calendar`, `/academic/years*`, `/academic/semesters*`, `/academic/curricula`, `/academic/subjects*`, RBAC rejection for unauthorized roles (`guru-ustaz`, `bendahara`, `wali-santri`), duplicate code prevention, and `audit_logs` records in `tests/Feature/ManajemenAkademik/AcademicCalendarAndCurriculumTest.php`

### Implementation for User Story 1

- [X] T017 [P] [US1] Implement `AcademicCalendarPolicy` (`viewAny`, `manage`) and `CurriculumPolicy` (`viewAny`, `manage`) in `app/Modules/ManajemenAkademik/Policies/`
- [X] T018 [P] [US1] Create `StoreAcademicYearRequest`, `UpdateAcademicYearRequest`, `StoreSemesterRequest`, `StoreCurriculumRequest`, `StoreSubjectRequest`, and `UpdateSubjectRequest` (enforcing `code` max 20/30, `end_date > start_date`, `term` `ganjil|genap`, `category` `formal|diniyah|tahfidz|ekstrakurikuler`, `weekly_hours` integer 1..40, `default_kkm` numeric 0..100, unique `(education_unit_id, code)` ignoring current subject) in `app/Modules/ManajemenAkademik/Http/Requests/`
- [X] T019 [US1] Implement `AcademicCalendarService` (serialized `lockForUpdate` activation for `AcademicYear` and `Semester`, audit logging) and `CurriculumSubjectService` (curriculum & subject CRUD, unit active check, audit logging) in `app/Modules/ManajemenAkademik/Services/`
- [X] T020 [US1] Implement `AcademicCalendarController` (`index`, `storeYear`, `updateYear`, `activateYear`, `storeSemester`, `activateSemester`) and `CurriculumSubjectController` (`index`, `storeCurriculum`, `storeSubject`, `updateSubject`) in `app/Modules/ManajemenAkademik/Http/Controllers/`
- [X] T021 [P] [US1] Build Blade management views `resources/views/modules/academic/calendar/index.blade.php` and `resources/views/modules/academic/curricula/index.blade.php` adhering to `#142B4B` Enterprise UI design tokens
- [X] T022 [US1] Register `/academic/calendar`, `/academic/years*`, `/academic/semesters*`, `/academic/curricula`, and `/academic/subjects*` routes in `app/Modules/ManajemenAkademik/routes.php`

**Checkpoint**: Academic calendar, curricula, and formal/diniyah subjects operate end-to-end with strict single-active enforcement and RBAC.

---

## Phase 4: User Story 2 — Kelas / Rombel, Wali Kelas, & Penugasan Guru Mengajar (Priority: P1)

**Goal**: Enable Classroom (`Rombel`) management scoped to Education Unit + Academic Year, strict Phase 2 active-teacher (`teachers`) validation for Homeroom Teacher and Subject Teaching Assignments, and role-scoped visibility for `Guru / Ustaz` and `Wali Kelas`.

**Independent Test**: Open a Classroom `VII-A` under `MTs` in active `2026/2027`, assign an active Phase 2 `Guru / Ustaz` as Wali Kelas, verify pure `pegawai_tendik` or inactive/archived staff cannot be assigned, attach Subject Teaching Assignments for `Semester Ganjil`, and verify `Guru / Ustaz` only views assigned classes.

### Tests for User Story 2

- [X] T023 [P] [US2] Write Feature tests verifying Classroom CRUD, unique `(education_unit_id, academic_year_id, name)`, active-teacher validation rejecting non-teacher/archived staff, Teaching Assignment uniqueness per `(classroom_id, subject_id, semester_id)`, `expected_updated_at` conflict detection, and `guru-ustaz`/`wali-kelas` scoped visibility in `tests/Feature/ManajemenAkademik/ClassroomAndTeacherAssignmentTest.php`

### Implementation for User Story 2

- [X] T024 [P] [US2] Implement `ClassroomPolicy` (`viewAny`, `view` checking broad access OR homeroom/assigned `Teacher`, `create`, `update`, `manageAssignments`) in `app/Modules/ManajemenAkademik/Policies/ClassroomPolicy.php`
- [X] T025 [P] [US2] Create `StoreClassroomRequest`, `UpdateClassroomRequest`, and `StoreTeachingAssignmentRequest` (validating unique classroom per unit+year, `gender_policy` `putra|putri|campur`, `capacity` 1..200, `expected_updated_at` on update, and validating `Teacher` belongs to non-trashed active `StaffMember` with `isTeacher()`) in `app/Modules/ManajemenAkademik/Http/Requests/`
- [X] T026 [US2] Implement `ClassroomService` and `TeachingAssignmentService` (transactional CRUD, active-teacher assertion, optimistic concurrency check, safe assignment deletion blocked if schedule slots exist, audit logging) in `app/Modules/ManajemenAkademik/Services/`
- [X] T027 [US2] Implement `ClassroomDirectory` Livewire component (server-side pagination `20`, filter by `academicYearFilter`, `unitFilter`, `search`, role-scoped for `guru-ustaz`/`wali-kelas`, eager-loaded `educationUnit`, `academicYear`, `homeroomTeacher.staffMember`, active `enrollments` count), `ClassroomController`, and `TeachingAssignmentController` in `app/Modules/ManajemenAkademik/`
- [X] T028 [P] [US2] Build Classroom Blade views (`index.blade.php`, `partials/classroom-directory.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php`, `partials/form.blade.php`) in `resources/views/modules/academic/classrooms/`
- [X] T029 [US2] Register `/academic/classrooms*` and `/academic/assignments*` routes (registering `/academic/classrooms/create` before `{classroom:public_id}`) in `app/Modules/ManajemenAkademik/routes.php`

**Checkpoint**: Classrooms, homeroom teachers, and subject teaching assignments are wired directly to Phase 2 active teachers and role-scoped cleanly.

---

## Phase 5: User Story 4 — Penempatan Kelas Santri, Sinkronisasi Ringkasan, & Anti-IDOR (Priority: P1)

**Goal**: Place active students (single or bulk multi-select) into Classrooms enforcing capacity, gender policy, and one-active-placement-per-unit-per-academic-year (`active_track_key`) supporting dual-track pesantren programs (`MTs` + `MADIN`/`TAHFIDZ`), auto-sync `students.current_class_label`, preserve placement history, and provide strict anti-IDOR `/academic/my` access for `Wali Santri` and `Santri`.

**Independent Test**: Place a Putra student into `MTs VII-A` and `MADIN Ula 1` in the same year, reject placing him into a second `MTs` class without transferring, reject gender mismatch or full classroom capacity, confirm `students.current_class_label` updates automatically, and confirm `wali-santri` sees only linked children on `/academic/my` while getting `403` on `/academic/classrooms`.

### Tests for User Story 4

- [X] T030 [P] [US4] Write Unit tests verifying `active_track_key` dual-track rules, capacity enforcement, gender policy validation, and `current_class_label` formatting prioritizing `formal` units in `tests/Unit/StudentPlacementRulesTest.php`
- [X] T031 [P] [US4] Write Feature tests verifying single/batch student placement, transfer (`pindah_kelas`), duplicate same-unit rejection, capacity & gender mismatch errors, `students.current_class_label` synchronization, `audit_logs`, and strict `wali-santri` / `santri` anti-IDOR isolation on `/academic/my` vs `/academic/classrooms` in `tests/Feature/ManajemenAkademik/StudentPlacementAndIdorTest.php`

### Implementation for User Story 4

- [X] T032 [P] [US4] Implement `StudentEnrollmentPolicy` (`viewAny`, `viewForStudent`, `manage`) and Form Requests `StoreStudentEnrollmentRequest` (`student_ids` array min 1, `enrolled_at` date, `decision_note` max 255 nullable) & `TransferStudentEnrollmentRequest` (`target_classroom_id` required distinct, `effective_date` date, `decision_note` max 255 nullable) in `app/Modules/ManajemenAkademik/`
- [X] T033 [US4] Implement `StudentPlacementService` (transactional `placeStudents()`, `transferStudent()`, `syncStudentClassSummary(Student $student)` updating `students.current_class_label` with `varchar(80)` truncation safety, quota & gender assertions, and `AuditLogService` logging) in `app/Modules/ManajemenAkademik/Services/StudentPlacementService.php`
- [X] T034 [US4] Implement `EnrollmentRoster` Livewire component (paginated roster inside classroom detail with search & transfer triggers) and `StudentEnrollmentController` (`store`, `transfer`, `myAcademic`) in `app/Modules/ManajemenAkademik/`
- [X] T035 [P] [US4] Wire the enrollment roster & multi-select placement panel into `resources/views/modules/academic/classrooms/show.blade.php`, create `resources/views/modules/academic/my-academic.blade.php` for `Wali Santri` & `Santri`, and show academic enrollment history on `resources/views/modules/master-data-santri/students/show.blade.php`
- [X] T036 [US4] Register `/academic/classrooms/{classroom:public_id}/enrollments`, `/academic/enrollments/{enrollment:public_id}/transfer`, and `/academic/my` routes in `app/Modules/ManajemenAkademik/routes.php`

**Checkpoint**: Phase 3 Core MVP (`US1` + `US2` + `US4`) delivers complete calendar, curriculum, classrooms, teacher assignments, and child-safe student placements.

---

## Phase 6: User Story 3 — Jadwal Pelajaran, Deteksi Bentrok, & PDF (Priority: P2)

**Goal**: Provide weekly timetable authoring per Semester and Teaching Assignment with deterministic server-side interval overlap rejection for both Teacher and Classroom, filterable class/teacher schedule boards, guardian/student child schedule integration, and pure-PHP DomPDF timetable exports.

**Independent Test**: Schedule Ustadz A in `VII-A` on `Senin 07:30–09:00` (`Ganjil`), assert overlapping teacher slot in `VIII-B` (`Senin 08:30–10:00`) is rejected with exact conflict message, assert overlapping classroom slot in `VII-A` (`Senin 08:00–09:30`) is rejected, assert editing the existing slot (`07:30–09:15`) ignores self-conflict, and download `/academic/schedules/pdf` returning valid `%PDF-` bytes.

### Tests for User Story 3

- [X] T037 [P] [US3] Write Unit tests verifying time-interval overlap detection (`start_a < end_b && end_a > start_b`), adjacent non-overlapping slots (`09:00` boundary), cross-semester non-conflict, and self-ID exclusion in `tests/Unit/ScheduleConflictDetectionTest.php`
- [X] T038 [P] [US3] Write Feature tests verifying schedule creation, update, deletion, teacher & classroom conflict rejection, `schedules.pdf` DomPDF output + `audit_logs`, `guru-ustaz` scoped schedule view, and `wali-santri` child schedule isolation in `tests/Feature/ManajemenAkademik/ScheduleConflictAndPdfTest.php`

### Implementation for User Story 3

- [X] T039 [P] [US3] Implement `SchedulePolicy` (`viewAny`, `create`, `update`, `delete`, `export`) and Form Requests `StoreScheduleSlotRequest` & `UpdateScheduleSlotRequest` (`teaching_assignment_id` exists, `day_of_week` integer 1..7, `start_time` `H:i`, `end_time` `H:i` `after:start_time`, `room_label` max 80 nullable) in `app/Modules/ManajemenAkademik/`
- [X] T040 [US3] Implement `ScheduleService` (transactional overlap validation for teacher + classroom with `lockForUpdate` and descriptive Indonesian conflict error messages, CRUD + audit log) and `SchedulePdfService` (DomPDF landscape weekly grid for a Classroom or Teacher with pondok letterhead + audit log) in `app/Modules/ManajemenAkademik/Services/`
- [X] T041 [US3] Implement `ScheduleBoard` Livewire component (semester selector, view mode `by_classroom` / `by_teacher`, role-scoped for `guru-ustaz`/`wali-kelas`, conflict error surfacing) and `ScheduleController` (`index`, `store`, `update`, `destroy`, `pdf`) in `app/Modules/ManajemenAkademik/`
- [X] T042 [P] [US3] Build timetable views `resources/views/modules/academic/schedules/{index,partials/schedule-board,pdf/timetable}.blade.php` and embed classroom weekly timetable & linked child timetable into `classrooms/show.blade.php` and `my-academic.blade.php`
- [X] T043 [US3] Register `/academic/schedules`, `/academic/schedules/pdf`, and `/academic/schedules/{scheduleSlot:public_id}` routes (placing `/academic/schedules/pdf` BEFORE `{scheduleSlot:public_id}`) in `app/Modules/ManajemenAkademik/routes.php`

**Checkpoint**: Conflict-free weekly timetabling and pure-PHP PDF printouts work cleanly across admin, teacher, and guardian portals.

---

## Phase 7: User Story 5 — Kenaikan Kelas & Kelulusan Massal Teraudit (Priority: P2)

**Goal**: Execute atomic, audited end-of-year bulk Promotion (`naik_kelas` / `tinggal_kelas` per student into target Academic Year Classrooms) and bulk Graduation (`lulus`, transitioning both enrollment and `students.status` to `lulus`) with upfront two-phase validation preventing partial dirty writes.

**Independent Test**: Run `Kenaikan Kelas Massal` on a classroom in `2025/2026` with mixed `naik_kelas` & `tinggal_kelas` decisions to `2026/2027`, confirm invalid target capacity aborts the entire batch with 0 rows modified, confirm valid batch updates history + creates new active enrollments + logs `academic_progression_batches` and `audit_logs`, and run `Kelulusan Massal` confirming `students.status` becomes `'lulus'`.

### Tests for User Story 5

- [X] T044 [P] [US5] Write Feature tests verifying atomic `promotion` (mixed `naik_kelas`/`tinggal_kelas`), upfront target capacity/duplicate rollback with zero partial inserts, `graduation` updating `students.status = 'lulus'` and `status_changed_at`, `academic_progression_batches` & `audit_logs` records, and RBAC denial (`guru-ustaz` receives `403`) in `tests/Feature/ManajemenAkademik/AcademicProgressionBatchTest.php`

### Implementation for User Story 5

- [X] T045 [P] [US5] Create `ProcessPromotionRequest` (`source_classroom_id`, `target_academic_year_id`, `decisions` array mapping `enrollment_id` -> `outcome` `naik_kelas|tinggal_kelas` & `target_classroom_id`, `decree_number` nullable max 100) and `ProcessGraduationRequest` (`source_classroom_id`, `enrollment_ids` array min 1, `graduated_at` date, `decree_number` nullable max 100, `notes` nullable) in `app/Modules/ManajemenAkademik/Http/Requests/`
- [X] T046 [US5] Implement `AcademicProgressionService` (two-phase validate-then-persist atomic execution for `promoteBatch()` and `graduateBatch()`, clearing `active_track_key` on old rows, updating `students.status` & `current_class_label`, creating `AcademicProgressionBatch` + `AuditLogService` entries) in `app/Modules/ManajemenAkademik/Services/AcademicProgressionService.php`
- [X] T047 [US5] Implement `AcademicProgressionController` (`index`, `promote`, `graduate` authorizing `academic-progression.execute`) in `app/Modules/ManajemenAkademik/Http/Controllers/AcademicProgressionController.php`
- [X] T048 [P] [US5] Build bulk progression & graduation console view `resources/views/modules/academic/progression/index.blade.php` with source classroom loader, per-student `Naik Kelas` / `Tinggal Kelas` / `Lulus` selectors, capacity indicators, and confirmation dialog
- [X] T049 [US5] Register `/academic/progression`, `/academic/progression/promote`, and `/academic/progression/graduate` routes in `app/Modules/ManajemenAkademik/routes.php`

**Checkpoint**: All 5 Phase 3 user stories are independently functional, atomic, child-safe, and audited.

---

## Phase 8: Polish, Documentation & Full Verification

**Purpose**: Align setup/deployment documentation, verify cross-module dashboard & student detail integration, enforce PSR-12 formatting, and validate all Phase 1–3 tests and smoke flows cleanly.

- [X] T050 [P] Update `docs/local-setup.md` and `docs/cpanel-deployment.md` with Phase 3 Academic seeders (`AcademicPermissionSeeder`, `AcademicBaselineSeeder`) and verification notes
- [X] T051 [P] Verify `DashboardService` role cards and `students/show.blade.php` academic enrollment history integration work seamlessly across Phase 1, Phase 2, and Phase 3 test suites
- [X] T052 Run `npm run build`, `./vendor/bin/pint --test`, and full `php artisan test` covering all Phase 1, Phase 2, and Phase 3 tests with zero failures or skipped assertions
- [X] T053 Execute `php artisan migrate:fresh --seed`, verify `php artisan route:list --path=academic` route ordering, and validate every scenario in `specs/003-phase3-academic/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Starts immediately — creates `ManajemenAkademik` skeleton and attaches `Teacher`/`Student` reverse relations.
- **Foundational (Phase 2)**: Depends on Setup (`T001`–`T003`) — **BLOCKS** all User Stories (`US1`–`US5`).
- **User Stories (Phases 3–7)**: All depend on Foundational completion (`T004`–`T014`):
  - **US1 (P1)**: Academic Calendar, Curricula, & Subjects (`T015`–`T022`) — independent foundation for all academic terms/subjects.
  - **US2 (P1)**: Classrooms, Homeroom, & Teaching Assignments (`T023`–`T029`) — integrates with US1 Years/Semesters/Subjects and Phase 2 `teachers`.
  - **US4 (P1)**: Student Placement, Summary Sync, & Anti-IDOR (`T030`–`T036`) — links Phase 2 `students` to US2 `classrooms`.
  - **US3 (P2)**: Weekly Timetables, Overlap Detection, & PDF (`T037`–`T043`) — attaches time slots to US2 `teaching_assignments`.
  - **US5 (P2)**: Bulk Class Promotion & Graduation (`T044`–`T049`) — transitions US4 `student_enrollments` across Academic Years.
- **Polish (Phase 8)**: Depends on Phases 3–7 completion.

### Parallel Opportunities per Story

- **Phase 2**: Migrations `T004`–`T008`, seeders `T009`, model groups `T010`–`T011`, and UI helpers `T013`–`T014` run cleanly in parallel.
- **US1**: `T015`–`T016` (tests), `T017` (policies), and `T018` (Form Requests) run in parallel.
- **US2**: `T023` (tests), `T024` (Policy), and `T025` (Form Requests) run in parallel.
- **US4**: `T030`–`T031` (tests) and `T032` (Policy & Requests) run in parallel.
- **US3**: `T037`–`T038` (tests) and `T039` (Policy & Requests) run in parallel.
- **US5**: `T044` (tests) and `T045` (Form Requests) run in parallel.

---

## Parallel Example: Foundational & US1 Start

```bash
# Run all Phase 3 schema migrations in parallel:
Task: "Create academic_years and semesters migration in database/migrations/2026_11_16_000001_create_academic_calendar_tables.php"
Task: "Create curricula and subjects migration in database/migrations/2026_11_16_000002_create_curricula_and_subjects_tables.php"
Task: "Create classrooms and teaching_assignments migration in database/migrations/2026_11_16_000003_create_classrooms_and_teaching_assignments_tables.php"
Task: "Create schedule_slots migration in database/migrations/2026_11_16_000004_create_schedule_slots_table.php"
Task: "Create academic_progression_batches and student_enrollments migration in database/migrations/2026_11_16_000005_create_student_enrollments_and_progression_tables.php"
```

---

## Implementation Strategy

### MVP First (P1 Stories: US1 + US2 + US4)

1. Complete Phase 1 (Setup) and Phase 2 (Foundational).
2. Complete **US1** (Calendar, Curricula, Subjects) → verify `AcademicCalendarInvariantTest` & `AcademicCalendarAndCurriculumTest`.
3. Complete **US2** (Classrooms, Wali Kelas, Teaching Assignments) → verify `ClassroomAndTeacherAssignmentTest`.
4. Complete **US4** (Dual-track Student Placements, `current_class_label` sync, `/academic/my` anti-IDOR) → verify `StudentPlacementRulesTest` & `StudentPlacementAndIdorTest`.
5. **STOP & VALIDATE**: Phase 3 Core Academic MVP is ready for students, teachers, and guardians.

### Incremental Delivery

1. Add **US3** (Weekly Timetables, Conflict Detection & DomPDF Printout) → verify `ScheduleConflictDetectionTest` & `ScheduleConflictAndPdfTest`.
2. Add **US5** (Bulk Promotion, Retention & Graduation) → verify `AcademicProgressionBatchTest`.
3. Complete **Phase 8** (Documentation, `npm run build`, `./vendor/bin/pint --test`, full `php artisan test`, and `quickstart.md` validation).
