# Phase 1 Data Model: Phase 4 — Modul Rapor Online & Portal Wali Santri

**Feature**: `specs/004-phase4-report-card/spec.md`  
**Date**: 2026-11-15

## Entity Overview & Relationships

```text
EducationUnit (Phase 2) ──< GradingScheme ──< AssessmentComponent
                                    └──────────< GradingPredicate

TeachingAssignment (Phase 3) ──< SubjectScore ──< SubjectComponentScore >── AssessmentComponent
StudentEnrollment (Phase 3)  ──< SubjectScore
StudentEnrollment (Phase 3)  ──< ReportCard ──< ReportCardRevision
Semester (Phase 3)           ──< ReportCard
Classroom + Semester         ──< ReportCardPdfBatch
```

---

## Tables & Columns

### 1. `grading_schemes`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`) — immutable ULID route key
- `education_unit_id` (`FK -> education_units.id restrictOnDelete`)
- `code` (`varchar(40) unique`)
- `name` (`varchar(120)`)
- `track` (`varchar(20) nullable`) — `formal | diniyah | tahfidz | null` (optional track specialization)
- `passing_score` (`decimal(5,2) default 75.00`) — KKM / ketuntasan minimal
- `is_active` (`boolean default false index`)
- `description` (`text nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`, `softDeletes`

**Invariants**:
- Scheme cannot be activated (`is_active = true`) unless child `assessment_components` have `SUM(weight_percent) === 100` AND child `grading_predicates` cover `0.00..100.00` without overlap or gap.

### 2. `assessment_components`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `grading_scheme_id` (`FK -> grading_schemes.id cascadeOnDelete`)
- `code` (`varchar(30)`)
- `name` (`varchar(80)`) — e.g. `Tugas`, `Praktik`, `PTS`, `PAS`
- `weight_percent` (`unsignedTinyInteger`) — `1..100`
- `sort_order` (`unsignedTinyInteger default 1`)
- `timestamps`
- **Unique**: `['grading_scheme_id', 'code']`

### 3. `grading_predicates`
- `id` (`bigint PK`)
- `grading_scheme_id` (`FK -> grading_schemes.id cascadeOnDelete`)
- `letter` (`varchar(5)`) — e.g. `A`, `B`, `C`, `D`
- `min_score` (`decimal(5,2)`) — `0.00..100.00`
- `max_score` (`decimal(5,2)`) — `0.00..100.00`
- `description` (`varchar(120)`) — e.g. `Sangat Baik`, `Baik`, `Cukup`, `Perlu Bimbingan`
- `sort_order` (`unsignedTinyInteger default 1`)
- `timestamps`
- **Unique**: `['grading_scheme_id', 'letter']`

### 4. `report_cards`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `student_id` (`FK -> students.id restrictOnDelete`)
- `student_enrollment_id` (`FK -> student_enrollments.id restrictOnDelete`)
- `academic_year_id` (`FK -> academic_years.id restrictOnDelete`)
- `semester_id` (`FK -> semesters.id restrictOnDelete`)
- `education_unit_id` (`FK -> education_units.id restrictOnDelete`)
- `classroom_id` (`FK -> classrooms.id restrictOnDelete`)
- `grading_scheme_id` (`nullable FK -> grading_schemes.id nullOnDelete`)
- `status` (`varchar(20) default 'draft' index`) — `draft | verified | approved | finalized | published`
- `document_number` (`varchar(60) nullable unique`) — assigned upon finalization
- `verification_token` (`varchar(64) nullable unique`) — cryptographic token embedded in QR Code upon finalization
- `sick_days` (`unsignedSmallInteger default 0`)
- `excused_days` (`unsignedSmallInteger default 0`)
- `unexcused_days` (`unsignedSmallInteger default 0`)
- `conduct_grade` (`varchar(30) nullable`) — e.g. `Sangat Baik`, `Baik`
- `conduct_notes` (`text nullable`)
- `homeroom_notes` (`text nullable`)
- `final_average` (`decimal(5,2) nullable`) — computed average across semester subjects
- `revision_number` (`unsignedInteger default 0`)
- `verified_by`, `approved_by`, `finalized_by`, `published_by`, `last_revised_by` (`nullable FK -> users.id nullOnDelete`)
- `verified_at`, `approved_at`, `finalized_at`, `published_at`, `last_revised_at` (`timestamp nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`
- **Unique**: `['student_enrollment_id', 'semester_id']`
- **Index**: `['classroom_id', 'semester_id', 'status']`
- **Index**: `['student_id', 'status']`

**State Transitions**:
- `draft` -> `verified` -> `approved` -> `finalized` -> `published`
- Backward return before lock: `verified` -> `draft` (by Homeroom/Approver); `approved` -> `verified` (by Approver)
- Post-lock (`finalized`, `published`): NO direct grade/note edits; only `ReportCardRevisionService` may modify values.

### 5. `subject_scores`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `report_card_id` (`FK -> report_cards.id cascadeOnDelete`)
- `teaching_assignment_id` (`FK -> teaching_assignments.id restrictOnDelete`)
- `student_enrollment_id` (`FK -> student_enrollments.id restrictOnDelete`)
- `student_id` (`FK -> students.id restrictOnDelete`)
- `semester_id` (`FK -> semesters.id restrictOnDelete`)
- `classroom_id` (`FK -> classrooms.id restrictOnDelete`)
- `subject_id` (`FK -> subjects.id restrictOnDelete`)
- `teacher_id` (`FK -> teachers.id restrictOnDelete`)
- `grading_scheme_id` (`FK -> grading_schemes.id restrictOnDelete`)
- `final_score` (`decimal(5,2) nullable`) — weighted sum `0.00..100.00`
- `predicate_letter` (`varchar(5) nullable`)
- `predicate_description` (`varchar(120) nullable`)
- `competency_notes` (`text nullable`)
- `is_submitted` (`boolean default false`)
- `submitted_at` (`timestamp nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`
- **Unique**: `['student_enrollment_id', 'subject_id', 'semester_id']` (`ss_enrollment_subject_sem_unique`)
- **Index**: `['teaching_assignment_id', 'semester_id']`

### 6. `subject_component_scores`
- `id` (`bigint PK`)
- `subject_score_id` (`FK -> subject_scores.id cascadeOnDelete`)
- `assessment_component_id` (`FK -> assessment_components.id restrictOnDelete`)
- `score` (`decimal(5,2)`) — `0.00..100.00`
- `weight_percent_snapshot` (`unsignedTinyInteger`) — snapshot from component at save time
- `timestamps`
- **Unique**: `['subject_score_id', 'assessment_component_id']` (`scs_score_component_unique`)

### 7. `report_card_revisions`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `report_card_id` (`FK -> report_cards.id cascadeOnDelete`)
- `subject_score_id` (`nullable FK -> subject_scores.id nullOnDelete`)
- `assessment_component_id` (`nullable FK -> assessment_components.id nullOnDelete`)
- `revision_number` (`unsignedInteger`)
- `field_label` (`varchar(120)`) — e.g. `Fikih — PAS`, `Catatan Wali Kelas`
- `old_value` (`text nullable`)
- `new_value` (`text nullable`)
- `reason` (`text`)
- `revised_by` (`nullable FK -> users.id nullOnDelete`)
- `revised_at` (`timestamp`)
- `timestamps`

### 8. `report_card_pdf_batches`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `classroom_id` (`FK -> classrooms.id cascadeOnDelete`)
- `semester_id` (`FK -> semesters.id cascadeOnDelete`)
- `requested_by` (`nullable FK -> users.id nullOnDelete`)
- `status` (`varchar(20) default 'pending'`) — `pending | processing | completed | failed`
- `chunk_size` (`unsignedTinyInteger default 5`)
- `total_count` (`unsignedInteger default 0`)
- `processed_count` (`unsignedInteger default 0`)
- `last_processed_report_card_id` (`unsignedBigInteger default 0`)
- `archive_path` (`varchar(255) nullable`) — private relative path `report-cards/batches/{public_id}.zip`
- `error_message` (`text nullable`)
- `completed_at` (`timestamp nullable`)
- `timestamps`
- **Index**: `['classroom_id', 'semester_id', 'status']`
