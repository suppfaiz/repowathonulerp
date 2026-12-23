# Phase 0 Research: Phase 4 — Modul Rapor Online & Portal Wali Santri

**Feature**: `specs/004-phase4-report-card/spec.md`  
**Date**: 2026-11-15

## 1. Module Isolation & Cross-Module Dependencies

- **Decision**: Implement Phase 4 inside `App\Modules\RaporOnline` (`RaporOnlineServiceProvider`), reusing Phase 3 (`TeachingAssignment`, `Classroom`, `StudentEnrollment`, `Semester`, `AcademicYear`, `Subject`) and Phase 2 (`Student`, `Guardian`, `Teacher`, `EducationUnit`) via Eloquent relations and service queries. Keep reverse relations on Phase 2/3 models (`StudentEnrollment::reportCards()`, `Student::reportCards()`) guarded with `class_exists(...)` where needed.
- **Rationale**: Preserves the Modular Monolith boundary defined in Constitution Principle II with zero circular dependencies.
- **Alternatives considered**: Embedding report card controllers inside `ManajemenAkademik` — rejected because grading, report card workflows, chunked PDFs, and public QR verification constitute an independent module (#6 Rapor Online) in the constitution.

## 2. Grading Scheme & Weighted Score Calculation

- **Decision**: Model grading rules with `grading_schemes` (per `education_unit_id`, optional `track`/`curriculum_id`, `passing_score` / KKM default, `is_active`), normalized child `assessment_components` (`name`, `code`, `weight_percent` integer 1..100, `sort_order`), and normalized child `grading_predicates` (`letter`, `min_score`, `max_score`, `description`, `sort_order`). Enforce exact `sum(weight_percent) === 100` and gapless/non-overlapping `0.00–100.00` predicate ranges inside `GradingSchemeService` before a scheme can be activated.
- **Rationale**: Normalized tables honor Constitution Principle IV, avoid JSON query portability issues between SQLite and MySQL, and allow `subject_scores` and `report_cards` to store a `grading_scheme_id` snapshot so future weight edits never corrupt finalized historical report cards.
- **Alternatives considered**: Storing weights as a raw JSON column on `subjects` — rejected because relational integrity, atomic weight-sum validation, and per-component score foreign keys require structured component rows.

## 3. Teacher Grade Entry Authorization & Workflow Locking

- **Decision**: Enforce backend authorization in `SubjectScorePolicy` + `GradeEntryService`: a `guru-ustaz` user may only view and edit `SubjectScore` rows matching an active `TeachingAssignment` where `teacher.staffMember.user_id === auth()->id()`. Any score mutation validates `[0, 100]`, checks `expected_updated_at`, verifies the student is actively enrolled in that classroom/academic year, and aborts if the student's `ReportCard` for that `(student_enrollment_id, semester_id)` has reached `approved`, `finalized`, or `published` (or `verified` unless reopened to `draft` by Homeroom/Admin).
- **Rationale**: Meets Constitution Principle III ("Guru / Ustaz MUST enter grades only for their assigned subjects and classes") and Principle IV (workflow locking).
- **Alternatives considered**: Locking only on `published` — rejected because post-finalization edits must go exclusively through the audited revision workflow.

## 4. Report Card Lifecycle State Machine & Post-Finalization Revisions

- **Decision**: Enforce sequential status transitions in `ReportCardWorkflowService` using `DB::transaction()` + `lockForUpdate()`:
  - `draft` -> `verified` (`report-cards.verify`, scoped for `wali-kelas` to own homeroom classrooms)
  - `verified` -> `approved` (`report-cards.approve`, Kepala Sekolah / Pengasuh / Admin) or `verified` -> `draft` (`returnToDraft` when Homeroom/Approver detects missing grades before finalization)
  - `approved` -> `finalized` (`report-cards.finalize`, generates cryptographically unique `verification_token` & `document_number`, sets `finalized_at`/`finalized_by`)
  - `finalized` -> `published` (`report-cards.publish`)
  Once `finalized` or `published`, modifications use `ReportCardRevisionService` (`report-cards.revise`), requiring a non-empty `reason`, saving immutable `ReportCardRevision` rows (`old_value`, `new_value`, `reason`, `revised_by`, `revised_at`), incrementing `report_cards.revision_number`, recalculating subject final score & predicate, and writing to `AuditLogService`.
- **Rationale**: Prevents stage skipping and guarantees every post-finalization change is permanently auditable.
- **Alternatives considered**: Direct `PUT` updates on finalized report cards — rejected because silent overrides violate Constitution Principle IV.

## 5. Pure-PHP QR Code & Shared-Hosting Chunked PDF Batch Export

- **Decision**:
  - **QR Code**: Reuse already-installed `bacon/bacon-qr-code` (`SvgImageBackEnd` -> base64 `data:image/svg+xml;base64,...`) embedded in DomPDF report card templates so zero new Composer packages or `imagick` extensions are needed.
  - **Chunked Batch PDF**: Store job progress in `report_card_pdf_batches` (`total_count`, `processed_count`, `chunk_size = 5`, `last_enrollment_id`, `status`, `archive_path`). Each HTTP/Livewire chunk call processes up to 5 finalized/published report cards, appends rendered PDFs to a ZIP archive in `storage/app/private/report-cards/batches/{public_id}.zip` using native PHP `ZipArchive`, commits progress, and yields to the client until `status === 'completed'`.
- **Rationale**: Shared hosting cPanel limits PHP execution time (typically 30–60s) and memory, and lacks background queue daemons. Processing 5 DomPDF documents per request stays well within cPanel limits and survives browser interrupts safely.
- **Alternatives considered**: Generating one combined 40-student PDF in a single synchronous HTTP request — rejected due to timeout/OOM risk (`Constitution Principle V`). Requiring Supervisor queue workers — rejected (`Constitution Principle I`).

## 6. Public QR Verification & Multi-Child Portal Anti-IDOR

- **Decision**:
  - **Public QR Verification (`GET /verify/report-card/{token}`)**: Unauthenticated, rate-limited (`throttle:30,1`), returns minimal verification metadata only (`valid`, `document_number`, student full name + masked NIS e.g. `2026****01`, unit, classroom, academic year/semester, finalized/published status, `revision_number`, `finalized_at`, signatory name). Zero grades, zero addresses, zero guardian contacts.
  - **Portal (`GET /report-cards/my`, `GET /report-cards/{reportCard:public_id}/pdf`)**: `santri` sees only `student.user_id === $user->id`; `wali-santri` sees only students linked via `student_guardians` (`user_id === $user->id`) with child selector tabs. Query and Policy BOTH enforce `status === 'published'`.
- **Rationale**: Satisfies strict child-data privacy (`Constitution Principle III`) and public document authenticity without exposing sensitive records.
- **Alternatives considered**: Returning subject averages on QR verification page — rejected to maintain strict zero-grade exposure on unauthenticated links.
