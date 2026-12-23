# Data Model: Phase 3 — Modul Akademik Pesantren

**Feature**: `003-phase3-academic` | **Date**: 2026-11-15

---

## Entity-Relationship Overview

```text
academic_years (1) ──< semesters (N)
academic_years (1) ──< classrooms (N) >── education_units (Phase 2)
                                        └─ homeroom_teacher_id -> teachers.id (Phase 2)
education_units (1) ──< curricula (N) ──< subjects (N)
classrooms (1) + semesters (1) + subjects (1) + teachers (1) ──< teaching_assignments (N)
teaching_assignments (1) ──< schedule_slots (N) [indexed by semester+teacher & semester+classroom]
students (Phase 2) + classrooms + academic_years ──< student_enrollments (N)
academic_progression_batches (1) ──< student_enrollments (N)
```

---

## Table Specifications

### 1. `academic_years`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `code` | `varchar(20)` | Unique, e.g. `2026/2027` |
| `name` | `varchar(100)` | Not null, e.g. `Tahun Ajaran 2026/2027` |
| `start_date` | `date` | Not null |
| `end_date` | `date` | Not null (`> start_date`) |
| `is_active` | `boolean` | Default `false`, indexed (at most 1 `true` enforced atomically) |
| `notes` | `text` | Nullable |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

### 2. `semesters`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `academic_year_id` | `bigint unsigned` | FK -> `academic_years.id` (`cascadeOnDelete`) |
| `term` | `varchar(20)` | `ganjil` or `genap` |
| `name` | `varchar(100)` | Not null, e.g. `Semester Ganjil 2026/2027` |
| `start_date` | `date` | Not null |
| `end_date` | `date` | Not null (`> start_date`) |
| `is_active` | `boolean` | Default `false`, indexed (at most 1 `true` enforced atomically) |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

- **Unique**: `(academic_year_id, term)`

### 3. `curricula`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `education_unit_id` | `bigint unsigned` | FK -> `education_units.id` (`restrictOnDelete`) |
| `code` | `varchar(30)` | Unique, e.g. `KUMER-MTS-2026` |
| `name` | `varchar(150)` | Not null |
| `effective_year` | `smallint unsigned` | Not null |
| `description` | `varchar(255)` | Nullable |
| `is_active` | `boolean` | Default `true`, indexed |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

### 4. `subjects`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `education_unit_id` | `bigint unsigned` | FK -> `education_units.id` (`restrictOnDelete`) |
| `curriculum_id` | `bigint unsigned` | Nullable, FK -> `curricula.id` (`nullOnDelete`) |
| `code` | `varchar(30)` | Not null, unique within `(education_unit_id, code)` |
| `name` | `varchar(150)` | Not null, indexed |
| `category` | `varchar(30)` | Indexed: `formal`, `diniyah`, `tahfidz`, `ekstrakurikuler` |
| `weekly_hours` | `tinyint unsigned` | Default `2` |
| `default_kkm` | `decimal(5,2)` | Default `75.00` (used as default baseline for Phase 4) |
| `description` | `varchar(255)` | Nullable |
| `is_active` | `boolean` | Default `true`, indexed |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

- **Unique**: `(education_unit_id, code)`

### 5. `classrooms`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `education_unit_id` | `bigint unsigned` | FK -> `education_units.id` (`restrictOnDelete`) |
| `academic_year_id` | `bigint unsigned` | FK -> `academic_years.id` (`restrictOnDelete`) |
| `curriculum_id` | `bigint unsigned` | Nullable, FK -> `curricula.id` (`nullOnDelete`) |
| `homeroom_teacher_id` | `bigint unsigned` | Nullable, FK -> `teachers.id` (`nullOnDelete`) |
| `name` | `varchar(80)` | Not null, e.g. `VII-A`, `Ula 1` |
| `grade_level` | `smallint unsigned` | Default `1` (e.g., `7`, `8`, `9` or `1`..`6`) |
| `gender_policy` | `varchar(20)` | Default `'campur'`: `putra`, `putri`, `campur` |
| `capacity` | `smallint unsigned` | Default `32` |
| `room_label` | `varchar(80)` | Nullable |
| `is_active` | `boolean` | Default `true`, indexed |
| `notes` | `text` | Nullable |
| `created_by` / `updated_by` | `bigint unsigned` | Nullable FK -> `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` / `deleted_at` | `timestamp` | Timestamps & SoftDeletes |

- **Unique**: `(education_unit_id, academic_year_id, name)`
- **Indexes**: `(academic_year_id, education_unit_id, is_active)`, `(homeroom_teacher_id, academic_year_id)`

### 6. `teaching_assignments`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `classroom_id` | `bigint unsigned` | FK -> `classrooms.id` (`cascadeOnDelete`) |
| `subject_id` | `bigint unsigned` | FK -> `subjects.id` (`restrictOnDelete`) |
| `semester_id` | `bigint unsigned` | FK -> `semesters.id` (`restrictOnDelete`) |
| `teacher_id` | `bigint unsigned` | FK -> `teachers.id` (`restrictOnDelete`) |
| `weekly_hours_planned` | `tinyint unsigned` | Default `2` |
| `notes` | `varchar(255)` | Nullable |
| `created_by` / `updated_by` | `bigint unsigned` | Nullable FK -> `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

- **Unique**: `(classroom_id, subject_id, semester_id)` (one subject per classroom per semester has one primary assignment; reassigning updates `teacher_id` cleanly)
- **Index**: `(semester_id, teacher_id)`

### 7. `schedule_slots`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `teaching_assignment_id` | `bigint unsigned` | FK -> `teaching_assignments.id` (`cascadeOnDelete`) |
| `semester_id` | `bigint unsigned` | FK -> `semesters.id` (`restrictOnDelete`), synced from assignment |
| `classroom_id` | `bigint unsigned` | FK -> `classrooms.id` (`cascadeOnDelete`), synced from assignment |
| `teacher_id` | `bigint unsigned` | FK -> `teachers.id` (`restrictOnDelete`), synced from assignment |
| `day_of_week` | `tinyint unsigned` | `1` (Senin) .. `7` (Ahad) |
| `start_time` | `time` | Format `HH:MM:SS` |
| `end_time` | `time` | Format `HH:MM:SS` (`> start_time`) |
| `room_label` | `varchar(80)` | Nullable |
| `notes` | `varchar(255)` | Nullable |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

- **Composite Indexes**:
  - `(semester_id, classroom_id, day_of_week, start_time)`
  - `(semester_id, teacher_id, day_of_week, start_time)`

### 8. `academic_progression_batches`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `type` | `varchar(20)` | `promotion` or `graduation` |
| `source_academic_year_id` | `bigint unsigned` | FK -> `academic_years.id` (`restrictOnDelete`) |
| `target_academic_year_id` | `bigint unsigned` | Nullable FK -> `academic_years.id` (`restrictOnDelete`) |
| `source_classroom_id` | `bigint unsigned` | Nullable FK -> `classrooms.id` (`nullOnDelete`) |
| `processed_count` | `int unsigned` | Total rows processed |
| `promoted_count` | `int unsigned` | Default `0` |
| `retained_count` | `int unsigned` | Default `0` |
| `graduated_count` | `int unsigned` | Default `0` |
| `decree_number` | `varchar(100)` | Nullable SK Kelulusan / Kenaikan |
| `notes` | `text` | Nullable |
| `executed_by` | `bigint unsigned` | Nullable FK -> `users.id` (`nullOnDelete`) |
| `executed_at` | `timestamp` | Not null |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

### 9. `student_enrollments`
| Column | Type | Constraints / Notes |
|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment |
| `public_id` | `char(26)` | Unique ULID |
| `student_id` | `bigint unsigned` | FK -> `students.id` (`restrictOnDelete`) |
| `classroom_id` | `bigint unsigned` | FK -> `classrooms.id` (`restrictOnDelete`) |
| `academic_year_id` | `bigint unsigned` | FK -> `academic_years.id` (`restrictOnDelete`) |
| `education_unit_id` | `bigint unsigned` | FK -> `education_units.id` (`restrictOnDelete`) |
| `active_track_key` | `varchar(80)` | Nullable, Unique (`"{student_id}:{academic_year_id}:{education_unit_id}"` while `status = 'aktif'`, `NULL` otherwise) |
| `status` | `varchar(30)` | Indexed: `aktif`, `pindah_kelas`, `naik_kelas`, `tinggal_kelas`, `lulus`, `keluar` |
| `enrolled_at` | `date` | Not null |
| `ended_at` | `date` | Nullable |
| `decision_note` | `varchar(255)` | Nullable |
| `progression_batch_id` | `bigint unsigned` | Nullable FK -> `academic_progression_batches.id` (`nullOnDelete`) |
| `created_by` / `updated_by` | `bigint unsigned` | Nullable FK -> `users.id` (`nullOnDelete`) |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps |

- **Composite Indexes**:
  - `(classroom_id, status)`
  - `(student_id, academic_year_id, status)`

## State Transitions (`student_enrollments.status`)

- **Initial Placement**: `aktif` (`active_track_key` set).
- **Transfer (`Pindah Kelas`)**: Old row `aktif` → `pindah_kelas` (`ended_at` set, `active_track_key = NULL`); New row created in target classroom with `status = 'aktif'`.
- **Promotion (`Kenaikan Kelas`)**: Old row `aktif` → `naik_kelas` or `tinggal_kelas` (`ended_at` set, `active_track_key = NULL`, linked to `progression_batch_id`); New row created in target Academic Year classroom with `status = 'aktif'`.
- **Graduation (`Kelulusan`)**: Old row `aktif` → `lulus` (`ended_at` set, `active_track_key = NULL`, linked to `progression_batch_id`); `students.status` updated to `lulus`.
