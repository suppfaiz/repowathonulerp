# Research & Architectural Decisions: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Feature**: `002-phase2-master-data`  
**Date**: 2026-11-15  
**Goal**: Resolve package choices, shared-hosting constraints, schema normalization, file-upload security, and Phase 1 integration patterns before implementation.

---

## 1. Spreadsheet Import & Export Library (`.xlsx` & `.csv`) on Shared Hosting

- **Decision**: Adopt **`openspout/openspout` (`^4.0`)** for streaming `.xlsx` and `.csv` reading and writing, paired with an internal `SpreadsheetSanitizer` helper for formula-injection protection.
- **Rationale**:
  - Pure PHP using standard PHP extensions already enabled on cPanel (`ext-zip`, `ext-xml`, `ext-mbstring`), with zero Node.js, Python, or OS binary dependencies.
  - True row-by-row streaming architecture keeps peak PHP memory well under `32 MB` even on `1,000+` rows, meeting shared hosting memory limits (`128 MB`) and `SC-004` (`500` rows in `< 30s`).
  - Validates imported rows up front before committing database transactions or writing inside chunked transactions, reporting exact row numbers (`Baris 14: NIS sudah terdaftar`).
  - Protects exported `.csv` and `.xlsx` cells starting with `=`, `+`, `-`, `@`, `\t`, or `\r` by escaping/prefixing so spreadsheet applications cannot execute injected formulas.
- **Alternatives Considered**:
  - `phpoffice/phpspreadsheet` / `maatwebsite/excel`: Loads full spreadsheet object graphs into PHP memory (~100–250 MB for larger sheets), making it prone to `Allowed memory size exhausted` errors on affordable cPanel plans.
  - Native PHP CSV only (`fgetcsv`/`fputcsv`): Insufficient because the specification requires both `.csv` and Excel (`.xlsx`) import/export support.

---

## 2. PDF Generation for Student Biodata & Filtered Directories

- **Decision**: Adopt **`barryvdh/laravel-dompdf` (`^3.0`)** (wrapping pure-PHP `dompdf/dompdf`).
- **Rationale**:
  - Runs completely in-process inside PHP 8.2+ without requiring Chromium/Puppeteer, Node.js, `wkhtmltopdf` binaries, or `proc_open`/`exec` (often disabled on shared hosting).
  - Embeds pondok logo (from `SystemSettingsAudit` `SettingService`) and student private photo directly as base64 data URIs read from `PrivateStorageService`, preventing HTTP loopback deadlocks on single-worker local/cPanel PHP environments.
  - Directory PDF exports enforce a sensible synchronous ceiling (e.g., `500` records max per PDF with an explicit prompt to use streaming Excel/CSV export for larger datasets) so requests finish well within cPanel `max_execution_time`.
- **Alternatives Considered**:
  - `spatie/browsershot`: Requires Node.js and headless Chrome/Chromium — explicitly prohibited by Constitution Principle I.
  - `knplabs/knp-snappy` (`wkhtmltopdf`): Requires native OS binary installation via SSH/root — incompatible with standard shared hosting.

---

## 3. Personnel Schema Design: `staff_members` + `teachers` + `employees`

- **Decision**: Use a normalized shared personnel base table (`staff_members`) paired with role-specific extension tables (`teachers` and `employees`), allowing personnel to hold `guru`, `pegawai`, or `guru_dan_pegawai` classifications without duplicating personal biodata.
- **Rationale**:
  - Directly satisfies Master Prompt Section 13 (`teachers` and `employees` tables exist cleanly for Phase 3 `teaching_assignments.teacher_id` and Phase 6 administration/finance FKs).
  - Avoids duplicating `name`, `nik`, `phone`, `address`, `photo_path`, `public_id`, and `user_id` when a staff member both teaches and holds an administrative role (very common in pesantren, e.g., Kepala TU/Bendahara who also teaches Diniyah).
  - Enforces a single unique `user_id` constraint on `staff_members` so one login account cannot accidentally link to multiple personnel records.
- **Alternatives Considered**:
  - Two unrelated tables (`teachers` and `employees` duplicating biodata): Would duplicate personal data, documents, and `user_id` linkage for dual-role ustaz/staff.
  - Single table without `teachers`/`employees` tables: Would force Phase 3 academic foreign keys (`teaching_assignments`, `homeroom`) to join through type flags instead of strict relational FKs.

---

## 4. Compatibility Bridge Between Phase 2 Placement Summary and Phases 3 & 6

- **Decision**: Include normalized `education_units` table in Phase 2 and store optional `current_class_label` (`varchar(80)`) and `current_dormitory_label` (`varchar(80)`) summary fields on `students`.
- **Rationale**:
  - Allows Phase 2 Master Data (and Excel/CSV imports) to record a student's formal/diniyah unit (`education_unit_id` FK) and current class/dormitory summary immediately without building premature Phase 3 (`classes`, `student_enrollments`) or Phase 6 (`dormitories`, `dormitory_assignments`) workflows out of order.
  - When Phases 3 and 6 are introduced, placement services can keep these summary labels synchronized or supersede them cleanly without breaking Phase 2 records or Student `public_id`.
- **Alternatives Considered**:
  - Omitting class/dormitory fields entirely in Phase 2: Would fail Master Prompt Section 6 ("Penempatan kelas, Penempatan asrama") expectations on the student profile and import template.

---

## 5. Private Document Storage, MIME/Magic-Byte Inspection & Anti-IDOR Access Control

- **Decision**: Extend Phase 1's `PrivateStorageService` with `storePrivatePhoto()` and `storePrivateDocument()` plus a polymorphic `person_documents` table and dedicated download/preview authorization policies (`StudentPolicy`, `GuardianPolicy`, `StaffPolicy`, `PersonDocumentPolicy`).
- **Rationale**:
  - Files are stored exclusively under `storage/app/private/students/...` and `storage/app/private/staff/...` using randomized ULID filenames — never in `public/`.
  - Validation checks actual `finfo(FILEINFO_MIME_TYPE)` signatures:
    - Photos (`<= 2 MB`): `image/jpeg`, `image/png`, `image/webp` verified via `getimagesize()`.
    - Documents (`<= 5 MB`): `application/pdf` (verified to start with `%PDF-` header bytes) plus validated images `image/jpeg`, `image/png`, `image/webp`.
  - Streaming responses include `X-Content-Type-Options: nosniff` and `Content-Security-Policy: default-src 'none'; sandbox` for non-image downloads so uploaded files can never execute scripts in a user's browser.
  - `Wali Santri` authorization checks `guardians.user_id === $user->id` joined through `student_guardians` to `$student->id`, blocking IDOR attempts by URL/ULID manipulation, while `Student` (`santri`) can only view their own linked profile when `students.user_id === $user->id`.

---

## 6. Modular Monolith Structure & Navigation Integration

- **Decision**: Create two first-class modules following Phase 1's convention:
  - `app/Modules/MasterDataSantri/` (Education Units, Students, Guardians, Student Documents, Import/Export, Student Biodata PDF)
  - `app/Modules/MasterDataPegawai/` (Staff Members, Teachers, Employees, Staff Documents & Export)
- **Rationale**:
  - Mirrors Constitution Principle II's explicit module separation (`(3) Master Data Santri` and `(4) Master Data Guru dan Pegawai`), sharing only Phase 1 cross-cutting services (`AccessControlService`, `AuditLogService`, `PrivateStorageService`, `SettingService`) and UI primitives (`<x-layouts.app>`, `<x-ui.*>`).
  - Registers both service providers in `bootstrap/providers.php` and adds permission-guarded navigation sections into `app/Support/Navigation/SidebarRegistry.php`.
