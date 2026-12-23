# Research & Architecture Decisions: Phase 3 — Modul Akademik

**Feature**: `003-phase3-academic` | **Date**: 2026-11-15

## 1. Single-Active Academic Year & Semester Guarantee Across MySQL & SQLite

- **Decision**: Enforce single-active calendar state via serialized database transactions (`DB::transaction` with `lockForUpdate()` on all rows in `academic_years` or `semesters`), resetting `is_active = false` on all other rows before activating the target record, plus `preventDeleteIfReferenced()` checks before removal.
- **Rationale**: Filtered partial unique indexes (`WHERE is_active = 1`) work in PostgreSQL/SQLite but are not supported natively in MySQL/MariaDB prior to functional/generated column hacks, whereas `DB::transaction` + `lockForUpdate()` behaves identically in both cPanel MySQL/MariaDB production and PHPUnit SQLite tests.
- **Alternatives Considered**: Generated nullable `active_slot` column (`TINYINT` unique `1`/`NULL`) — feasible, optionally usable alongside transaction locking, though row-level `lockForUpdate()` inside `AcademicCalendarService` handles transition + audit logging cleanly in one atomic unit.

## 2. Dual-Track Pesantren Placement Uniqueness (`active_track_key`)

- **Decision**: Add a nullable unique column `active_track_key` (`varchar(80) NULL UNIQUE`) to `student_enrollments`, populated as `"{student_id}:{academic_year_id}:{education_unit_id}"` whenever `status === 'aktif'`, and cleared to `NULL` whenever the enrollment transitions to `pindah_kelas`, `naik_kelas`, `tinggal_kelas`, `lulus`, or `keluar`.
- **Rationale**: Pesantren students frequently enroll in both a formal unit (`MTs` / `MA`) and a pesantren unit (`MADIN` / `TAHFIDZ`) within the same academic year. Standard SQL permits unlimited `NULL` rows in a `UNIQUE` index on both MySQL and SQLite while guaranteeing at database-constraint level that a student can NEVER hold two simultaneous `aktif` enrollments in the exact same `(academic_year, education_unit)` — even under concurrent requests.
- **Alternatives Considered**: Service-only check without a DB constraint — vulnerable to race conditions; unique `(student_id, academic_year_id)` globally — would break pesantren dual-track enrollment (`MTs` + `MADIN`).

## 3. Syncing `students.current_class_label`

- **Decision**: Implement `StudentPlacementService::syncStudentClassSummary(Student $student)` called inside every placement, transfer, promotion, or graduation transaction. It inspects the student's active enrollments for the active (or latest) academic year, orders them prioritizing `education_units.category = 'formal'` first (`level_order` asc), and formats `"UNIT — CLASS"` (or `"VII-A"` / `"MTs: VII-A • MADIN: Ula 1"` kept within `varchar(80)`). When a student has no remaining `aktif` placement (e.g. `lulus`), update/preserve clarity appropriately (e.g., set `current_class_label` to the graduated/ended state or `null`/concise tag while keeping full history in `student_enrollments`). Specifically, upon graduation (`lulus`), update `students.status = 'lulus'`, `status_changed_at = now()`, and clear `active_track_key` on `student_enrollments`.
- **Rationale**: Keeps Phase 2 `students` directory search and Biodata PDF header automatically accurate without breaking existing Phase 2 views or exceeding `varchar(80)`.

## 4. Strict Teacher Validation Against Phase 2 `teachers`

- **Decision**: Reference `teachers.id` directly on `classrooms.homeroom_teacher_id` and `teaching_assignments.teacher_id`. Enforce in `StoreClassroomRequest` / `UpdateClassroomRequest` / `StoreTeachingAssignmentRequest` and Services that the linked `StaffMember` exists, is NOT soft-deleted (`deleted_at IS NULL`), has `employment_status !== 'nonaktif'`, and `isTeacher()` (`personnel_category` in `['guru_ustaz', 'guru_dan_pegawai']`).
- **Rationale**: Directly leverages Phase 2 normalized `staff_members` + `teachers` tables (`data-model.md` of Phase 2 explicitly reserved `teachers.id` for Phase 3 `teaching_assignments.teacher_id`). Denies assigning pure non-teaching staff (`pegawai_tendik`) or archived staff as teachers/homerooms.

## 5. Weekly Timetable Overlap Detection & Pure-PHP PDF Printing

- **Decision**: Denormalize `semester_id`, `classroom_id`, and `teacher_id` onto `schedule_slots` (derived reliably from `teaching_assignments` in `ScheduleService`) alongside `day_of_week` (`1`–`7`), `start_time` (`TIME`), and `end_time` (`TIME`). Detect overlaps using interval intersection `start_time < $newEndTime AND end_time > $newStartTime` for either `classroom_id = $classroomId` OR `teacher_id = $teacherId` within the same `semester_id` and `day_of_week`, excluding `$ignoreSlotId` during edits. Render timetable PDFs using existing `barryvdh/laravel-dompdf` (`SchedulePdfService`).
- **Rationale**: Denormalizing `semester_id`, `classroom_id`, and `teacher_id` on `schedule_slots` allows single-table indexed queries without 3-table joins on every conflict check and timetable render. Zero new Composer packages needed.

## 6. Atomic Batch Promotion & Graduation

- **Decision**: Execute `AcademicProgressionService::processPromotion()` and `processGraduation()` via Two-Phase Validate-Then-Persist:
  - Phase A inspects all selected `student_enrollment_id` rows, verifies target `classroom_id` capacity (`current_active_count + incoming_count <= capacity`), verifies gender compatibility (`putra|putri|campur`), and ensures no target `(student_id, target_academic_year_id, target_unit_id)` already has an active enrollment. Any violation throws a structured `ValidationException` before writing a single record.
  - Phase B runs inside `DB::transaction`, creates an `academic_progression_batches` audit record, transitions source enrollments (`naik_kelas` / `tinggal_kelas` / `lulus`, clearing `active_track_key`), creates target active enrollments (for promotion/retention), updates `students.status` (for graduation), refreshes `students.current_class_label`, and logs a detailed entry in `audit_logs`.
- **Rationale**: Prevents partial dirty state across multi-hundred student transitions at end of academic year.
