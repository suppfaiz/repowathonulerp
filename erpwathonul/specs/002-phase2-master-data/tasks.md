---

description: "Executable task list for Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai"
---

# Tasks: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Input**: Design documents from `/specs/002-phase2-master-data/`  
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/plan.md), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/spec.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/research.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/contracts/routes-and-permissions.md), [import-export-spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/contracts/import-export-spec.md)

**Tests**: Automated Unit and Feature tests are included per user story in accordance with Constitution Principle VII (Coding Standards, Testing & Real Functionality).

**Organization**: Tasks are grouped by user story (`US1`–`US5`) to enable independent implementation and verification of each business increment on top of the Phase 1 foundation.

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: Which user story this task belongs to (`[US1]` through `[US5]`)
- Every task includes exact workspace-relative file paths.

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Install shared-hosting-safe pure-PHP packages (`openspout/openspout`, `barryvdh/laravel-dompdf`), create the Phase 2 Modular Monolith directories and private storage folders, and register providers.

- [X] T001 Install shared-hosting-safe Phase 2 Composer dependencies (`openspout/openspout:^4.0`, `barryvdh/laravel-dompdf:^3.0`) in `composer.json` and `composer.lock`
- [X] T002 Create module directory skeletons (`app/Modules/MasterDataSantri/`, `app/Modules/MasterDataPegawai/`, `app/Support/Spreadsheets/`) and private storage placeholders (`storage/app/private/students/photos/.gitkeep`, `storage/app/private/staff/photos/.gitkeep`, `storage/app/private/documents/.gitkeep`)
- [X] T003 [P] Implement CSV/XLSX formula-injection escaping helper (`=`, `+`, `-`, `@`, `\t`, `\r`) in `app/Support/Spreadsheets/SpreadsheetSanitizer.php`
- [X] T004 Register `MasterDataSantriServiceProvider` and `MasterDataPegawaiServiceProvider` in `bootstrap/providers.php`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core Phase 2 database schema, RBAC permission seeding, baseline `EducationUnit` domain, private photo/document storage extensions, and Phase 1 dashboard/sidebar integration required before user stories begin.

**⚠️ CRITICAL**: No user story implementation may begin until this phase is complete.

- [X] T005 [P] Create `education_units` migration in `database/migrations/2026_11_15_000001_create_education_units_table.php` (`public_id` char(26) unique, `code` varchar(20) unique, `name` varchar(120) not null, `category` varchar(20) indexed `formal|diniyah|tahfidz`, `level_order` smallint unsigned default 100, `description` varchar(255) nullable, `is_active` boolean default true indexed)
- [X] T006 [P] Create `students` migration in `database/migrations/2026_11_15_000002_create_students_table.php` (`public_id` char(26) unique, `user_id` nullable unique FK `users.id` null on delete, `education_unit_id` FK `education_units.id` restrict on delete, `nis` varchar(40) unique not null, `nisn` varchar(20) nullable unique, `nik` varchar(30) nullable indexed, `full_name` varchar(150) indexed not null, `nickname` varchar(60) nullable, `gender` char(1) `L|P` indexed not null, `birth_place` varchar(100) nullable, `birth_date` date not null, `child_order` tinyint unsigned nullable, `siblings_count` tinyint unsigned nullable, `blood_type` varchar(5) nullable, `health_notes` text nullable, `phone` varchar(30) nullable, `email` varchar(190) nullable, structured address columns, `previous_school_name` varchar(150) nullable, `previous_school_year` smallint unsigned nullable, `previous_certificate_number` varchar(80) nullable, `entry_year` smallint unsigned indexed not null, `entry_date` date nullable, `status` varchar(20) default `'aktif'` indexed, `status_changed_at` timestamp nullable, `current_class_label` varchar(80) nullable, `current_dormitory_label` varchar(80) nullable, `photo_path` varchar(255) nullable, `notes` text nullable, `created_by`/`updated_by` FK `users.id` null on delete, `softDeletes`, composite indexes `(status, entry_year)`, `(education_unit_id, status)`, `(gender, status)`)
- [X] T007 [P] Create `guardians` and `student_guardians` migrations in `database/migrations/2026_11_15_000003_create_guardians_and_links_tables.php` (`guardians`: `public_id` char(26) unique, `user_id` nullable unique FK `users.id` null on delete, `full_name` varchar(150) indexed, `nik` varchar(30) nullable indexed, `gender` char(1) nullable, `phone` varchar(30) indexed not null, `alternate_phone` varchar(30) nullable, `email` varchar(190) nullable indexed, `occupation` varchar(100) nullable, `education_level` varchar(60) nullable, `monthly_income_range` varchar(60) nullable, address fields, `is_active` boolean default true indexed, `notes` text nullable, `created_by`/`updated_by` FK null on delete, `softDeletes`; `student_guardians`: `student_id` FK cascade, `guardian_id` FK cascade, `relationship_type` varchar(20) `ayah|ibu|wali`, `is_primary_contact` boolean default false, `is_financial_responsible` boolean default false, `lives_with_guardian` boolean default true, unique `(student_id, guardian_id)`)
- [X] T008 [P] Create `staff_members`, `teachers`, and `employees` migrations in `database/migrations/2026_11_15_000004_create_staff_members_tables.php` (`staff_members`: `public_id` char(26) unique, `user_id` nullable unique FK `users.id` null on delete, `employee_number` varchar(40) nullable unique, `full_name` varchar(150) indexed not null, `gender` char(1) indexed not null, `birth_place` varchar(100) nullable, `birth_date` date nullable, `nik` varchar(30) nullable indexed, `phone` varchar(30) nullable indexed, `email` varchar(190) nullable indexed, `address` text nullable, `last_education` varchar(100) nullable, `major_field` varchar(120) nullable, `personnel_category` varchar(30) indexed `guru|pegawai|guru_dan_pegawai`, `employment_status` varchar(30) default `'tetap'` indexed `tetap|kontrak|honorer|mengabdi|nonaktif`, `join_date` date nullable, `photo_path` varchar(255) nullable, `notes` text nullable, `softDeletes`; `teachers`: `staff_member_id` unique FK cascade, `primary_education_unit_id` nullable FK `education_units.id` null on delete, `nuptk` varchar(30) nullable unique, `teaching_specialty` varchar(150) nullable, `certification_status` varchar(40) nullable, `is_tahfidz_mentor` boolean default false; `employees`: `staff_member_id` unique FK cascade, `department` varchar(100) nullable indexed, `position_title` varchar(120) nullable, `work_shift` varchar(40) nullable)
- [X] T009 [P] Create `person_documents` migration in `database/migrations/2026_11_15_000005_create_person_documents_table.php` (`public_id` char(26) unique, `documentable_type` varchar(120) not null, `documentable_id` bigint unsigned not null, `category` varchar(40) indexed `kk|akta_kelahiran|ijazah|ktp_wali|surat_kesehatan|sk_pegawai|sertifikat|lainnya`, `title` varchar(150) not null, `document_number` varchar(80) nullable, `file_path` varchar(255) not null, `original_filename` varchar(255) not null, `mime_type` varchar(100) not null, `file_size_bytes` bigint unsigned not null, `is_guardian_visible` boolean default false, `issued_at`/`expires_at` date nullable, `uploaded_by` nullable FK `users.id` null on delete, composite index `(documentable_type, documentable_id, category)`)
- [X] T010 [P] Create `MasterDataPermissionSeeder` (15 granular permissions mapped via `syncWithoutDetaching` to all 11 institutional roles), `EducationUnitSeeder` (`MI`, `MTs`, `MA`, `MADIN`, `TAHFIDZ`), and wire both into `DatabaseSeeder` in `database/seeders/`
- [X] T011 [P] Implement `EducationUnit` model (`public_id` ULID auto-generation, `getRouteKeyName(): 'public_id'`, active scope) and factory in `app/Modules/MasterDataSantri/Models/EducationUnit.php` and `database/factories/EducationUnitFactory.php`
- [X] T012 Implement `MasterDataSantriServiceProvider` and `MasterDataPegawaiServiceProvider` (module routes, Blade view namespace/paths, Policies, Livewire components, and morph map alignment) in `app/Modules/MasterDataSantri/MasterDataSantriServiceProvider.php` and `app/Modules/MasterDataPegawai/MasterDataPegawaiServiceProvider.php`
- [X] T013 Extend `PrivateStorageService` with `storePrivatePhoto()` (JPG/PNG/WebP `<= 2 MB`, `finfo` + `getimagesize`), `storePrivateDocument()` (`application/pdf` `%PDF-` signature + validated raster images `<= 5 MB`), `readPrivateContents()` (for base64 PDF embedding), and sandboxed response headers in `app/Modules/SystemSettingsAudit/Services/PrivateStorageService.php`
- [X] T014 Update `SidebarRegistry` with permission-filtered `Master Data` navigation group (`Unit Pendidikan`, `Data Santri`, `Wali Santri`, `Guru & Pegawai`, `Impor Santri`) and update `DashboardService` with live Phase 2 counts in `app/Support/Navigation/SidebarRegistry.php` and `app/Modules/CoreSystem/Services/DashboardService.php`
- [X] T015 [P] Extend `User` model with optional `studentProfile()`, `guardianProfile()`, and `staffMember()` relationships in `app/Modules/CoreSystem/Models/User.php`, and implement `EducationUnitPolicy`, `StoreEducationUnitRequest`/`UpdateEducationUnitRequest`, `EducationUnitService`, and `EducationUnitController` in `app/Modules/MasterDataSantri/`
- [X] T016 [P] Build Unit Pendidikan management Blade view in `resources/views/modules/master-data-santri/education-units/index.blade.php` and register `/master-data/education-units` routes in `app/Modules/MasterDataSantri/routes.php`

**Checkpoint**: Migrations, Phase 2 RBAC permissions, baseline `EducationUnit` management, private file validators, and navigation links compile and migrate cleanly on a fresh database.

---

## Phase 3: User Story 1 — Pengelolaan Data Induk Santri & Identitas Permanen (Priority: P1) 🎯 MVP

**Goal**: Provide searchable, filterable, paginated student directory management (`2,000+` rows `< 2s`), student CRUD with immutable ULID `public_id`, private student photo upload/streaming, soft-delete archival & restoration, optimistic concurrency protection, and before/after audit logging.

**Independent Test**: Sign in as Admin Akademik/Administrator Pondok, create a student with biodata and unit pendidikan, verify `public_id` stays unchanged when `nis` and `education_unit_id` are updated, verify concurrent edit conflict handling, test archive and restore preserving history, verify `2,000+` row search/filter performance, and confirm `audit_logs` records before/after diffs.

### Tests for User Story 1

- [X] T017 [P] [US1] Write Feature tests for student lifecycle (`StudentDirectory` 2,000+ row pagination/filtering without N+1, CRUD, immutable `public_id` on NIS/unit change, `expected_updated_at` concurrency conflict, archive/restore, RBAC denial, and `audit_logs` diffs) in `tests/Feature/MasterDataSantri/StudentLifecycleTest.php`

### Implementation for User Story 1

- [X] T018 [P] [US1] Implement `Student` model (ULID `public_id` immutable, `SoftDeletes`, `user()`, `educationUnit()`, `guardians()`, `documents()`, `getRouteKeyName(): 'public_id'`) and `StudentFactory` in `app/Modules/MasterDataSantri/Models/Student.php` and `database/factories/StudentFactory.php`
- [X] T019 [P] [US1] Implement `StudentPolicy` (`viewAny`, `view` with guardian-child and self-student IDOR scope, `create`, `update`, `archive`, `restore`, `export`, `exportBiodata`, `viewPhoto`) in `app/Modules/MasterDataSantri/Policies/StudentPolicy.php`
- [X] T020 [P] [US1] Create `StoreStudentRequest` and `UpdateStudentRequest` Form Requests (`nis` varchar(40) unique required, `nisn` varchar(20) nullable unique, `nik` varchar(30) nullable, `full_name` max 150 required, `gender` `L|P` required, `birth_date` date required, `education_unit_id` exists, `entry_year` integer 1950–2100 required, `status` `aktif|cuti|lulus|pindah|keluar`, `user_id` unique nullable on `students`, `current_class_label`/`current_dormitory_label` max 80 nullable, `expected_updated_at` on update, `photo` image max 2048 KB) in `app/Modules/MasterDataSantri/Http/Requests/Student/`
- [X] T021 [US1] Implement `StudentService` (transactional create/update/archive/restore, immutable `public_id` protection, `status_changed_at` updates, `expected_updated_at` optimistic concurrency check, photo lifecycle via `PrivateStorageService`, and `AuditLogService` logging) in `app/Modules/MasterDataSantri/Services/StudentService.php`
- [X] T022 [US1] Implement `StudentDirectory` Livewire component (server-side pagination `15`, search `full_name`/`nis`/`nisn`, filters `unitFilter`/`genderFilter`/`entryYearFilter`/`statusFilter`/`archivedFilter`, eager-loaded `educationUnit` & `guardians`, scoped for `wali-santri` and `santri`) in `app/Modules/MasterDataSantri/Livewire/StudentDirectory.php`
- [X] T023 [US1] Implement `StudentController` (`index`, `create`, `store`, `show`, `edit`, `update`, `archive`, `restore`, `photo`) in `app/Modules/MasterDataSantri/Http/Controllers/StudentController.php`
- [X] T024 [P] [US1] Build Student directory, create, edit, and profile detail Blade views (`index.blade.php`, `partials/student-directory.blade.php`, `create.blade.php`, `edit.blade.php`, `show.blade.php`, `partials/form.blade.php`) using `#142B4B` UI components in `resources/views/modules/master-data-santri/students/`
- [X] T025 [US1] Register `/master-data/students` lifecycle and private photo routes in `app/Modules/MasterDataSantri/routes.php`

**Checkpoint**: User Story 1 is independently usable as the Master Data Santri MVP with full RBAC, search/pagination, archival, and audit history.

---

## Phase 4: User Story 2 — Relasi Orang Tua / Wali Santri & Isolasi Akses Multi-Anak (Priority: P1)

**Goal**: Enable centralized guardian (`Wali Santri`) management supporting many-to-many multi-child relationships (`ayah`, `ibu`, `wali`), optional linkage to a `Wali Santri` user account, active-child deletion protection, and strict backend anti-IDOR isolation across siblings and unrelated students.

**Independent Test**: Create a `Guardian` linked to two students (`Anak A` primary contact, `Anak B` secondary) and attach a `Wali Santri` login account; sign in as that guardian and verify `/master-data/students` lists only those two children while direct access to a third unrelated student returns `403 Forbidden`; verify guardian deletion is blocked while active linked students exist.

### Tests for User Story 2

- [X] T026 [P] [US2] Write Feature tests for multi-child guardian management and strict anti-IDOR isolation (`Guardian` linking/detaching, blocking active-child deletion, `wali-santri` seeing only linked children and getting `403` on unrelated student URL/photo/edit) in `tests/Feature/MasterDataSantri/GuardianIsolationTest.php`

### Implementation for User Story 2

- [X] T027 [P] [US2] Implement `Guardian`, `StudentGuardian`, and `GuardianFactory` (with ULID `public_id`, `SoftDeletes`, `students()` many-to-many with pivot attributes, `user()`, `getRouteKeyName(): 'public_id'`) in `app/Modules/MasterDataSantri/Models/Guardian.php`, `app/Modules/MasterDataSantri/Models/StudentGuardian.php`, and `database/factories/GuardianFactory.php`
- [X] T028 [P] [US2] Implement `GuardianPolicy` (`viewAny`, `view`, `create`, `update`, `delete`) in `app/Modules/MasterDataSantri/Policies/GuardianPolicy.php`
- [X] T029 [P] [US2] Create `StoreGuardianRequest`, `UpdateGuardianRequest`, and `AttachStudentGuardianRequest` Form Requests (`full_name` max 150 required, `phone` max 30 required, `nik` max 30 nullable, `user_id` unique nullable on `guardians`, `relationship_type` `ayah|ibu|wali` required on link, `is_primary_contact`/`is_financial_responsible` boolean, `expected_updated_at` on update) in `app/Modules/MasterDataSantri/Http/Requests/Guardian/`
- [X] T030 [US2] Implement `GuardianService` (transactional CRUD, attach/detach `student_guardians`, active-student guard blocking archival/delete, optimistic concurrency check, and `AuditLogService` logging) in `app/Modules/MasterDataSantri/Services/GuardianService.php`
- [X] T031 [US2] Implement `GuardianDirectory` Livewire component (server-side pagination, search on `full_name`/`phone`/`nik`, eager-loaded `students` count & `user`) and `GuardianController` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `attachStudent`, `detachStudent`) in `app/Modules/MasterDataSantri/`
- [X] T032 [P] [US2] Build Guardian directory, create, edit, and detail Blade views in `resources/views/modules/master-data-santri/guardians/` and wire the guardian attach/detach panel into `resources/views/modules/master-data-santri/students/show.blade.php`
- [X] T033 [US2] Register `/master-data/guardians` and student-guardian attachment routes in `app/Modules/MasterDataSantri/routes.php`

**Checkpoint**: Multi-child guardian modeling and anti-IDOR child data isolation operate reliably across User Stories 1 and 2.

---

## Phase 5: User Story 3 — Dokumen Administrasi & Foto Santri pada Penyimpanan Privat (Priority: P2)

**Goal**: Provide private document upload, categorized metadata (`kk`, `akta_kelahiran`, `ijazah`, `ktp_wali`, `surat_kesehatan`, `sk_pegawai`, `sertifikat`, `lainnya`), content/MIME-verified uploads, guardian visibility control, authorized controller streaming with anti-XSS headers, and sensitive download audit logging.

**Independent Test**: Upload a valid PDF KK and JPG photo to a student profile, reject disguised scripts renamed to `.png`/`.pdf`, confirm unauthenticated and cross-family `Wali Santri` download attempts fail (`302`/`403`), and confirm authorized download succeeds and logs an entry in `audit_logs`.

### Tests for User Story 3

- [X] T034 [P] [US3] Write Unit tests in `tests/Unit/PrivateDocumentValidationTest.php` and Feature tests in `tests/Feature/MasterDataSantri/PersonDocumentSecurityTest.php` covering magic-byte MIME spoof rejection, size caps, private disk storage, `is_guardian_visible` scoping, anti-IDOR rejection, and download audit entries

### Implementation for User Story 3

- [X] T035 [P] [US3] Implement `PersonDocument` model (ULID `public_id`, `morphTo('documentable')`, `uploader()`, `getRouteKeyName(): 'public_id'`) in `app/Modules/MasterDataSantri/Models/PersonDocument.php`
- [X] T036 [P] [US3] Implement `PersonDocumentPolicy` (`upload`, `download`, `delete` enforcing owner scope + `is_guardian_visible` for linked guardians) and `StorePersonDocumentRequest` (`category` required enum, `title` max 150 required, `document_number` max 80 nullable, `is_guardian_visible` boolean, `issued_at`/`expires_at` date nullable, `file` required `pdf,jpg,jpeg,png,webp` max 5120 KB) in `app/Modules/MasterDataSantri/`
- [X] T037 [US3] Implement `PersonDocumentService` (safe polymorphic owner lookup for `student` and `staff`, magic-byte storage via `PrivateStorageService`, audited upload/download/delete) in `app/Modules/MasterDataSantri/Services/PersonDocumentService.php`
- [X] T038 [US3] Implement `PersonDocumentController` (`store`, `download` streaming with `X-Content-Type-Options: nosniff` and `Content-Security-Policy: default-src 'none'; sandbox`, `destroy`) in `app/Modules/MasterDataSantri/Http/Controllers/PersonDocumentController.php`
- [X] T039 [P] [US3] Build reusable private Documents panel partial (`resources/views/modules/master-data-santri/documents/_panel.blade.php`) and embed it in `resources/views/modules/master-data-santri/students/show.blade.php`
- [X] T040 [US3] Register `/master-data/documents/{ownerType}/{publicId}` and document download/delete routes in `app/Modules/MasterDataSantri/routes.php`

**Checkpoint**: All sensitive family and personnel documents reside outside web-accessible storage and enforce strict authorization and audit logging.

---

## Phase 6: User Story 4 — Master Data Guru / Ustaz, Pegawai, & Unit Pendidikan (Priority: P2)

**Goal**: Deliver normalized Guru / Ustaz and Pegawai master data (`staff_members`, `teachers`, `employees`) supporting single or dual-role personnel without duplicating personal biodata, optional 1-to-1 linkage to Phase 1 user accounts, private staff photos and documents, search/filter/pagination, and concurrent edit protection.

**Independent Test**: Create a `guru`, a `pegawai`, and a `guru_dan_pegawai` record with optional user linkage; confirm linking the same `user_id` to a second staff record is rejected; upload a private SK Pegawai document; search/filter the staff directory by category, employment status, and unit; and verify RBAC enforcement and audit logs.

### Tests for User Story 4

- [X] T041 [P] [US4] Write Feature tests covering `guru`/`pegawai`/`guru_dan_pegawai` creation across `staff_members`/`teachers`/`employees`, duplicate `user_id` link rejection, filtering/search, private staff photo & document upload, `expected_updated_at` conflict detection, archival, and RBAC guards in `tests/Feature/MasterDataPegawai/StaffManagementTest.php`

### Implementation for User Story 4

- [X] T042 [P] [US4] Implement `StaffMember`, `Teacher`, and `Employee` models (ULID `public_id` on `StaffMember`, `SoftDeletes`, `user()`, `teacher()`, `employee()`, `documents()`, `getRouteKeyName(): 'public_id'`) and `StaffMemberFactory` in `app/Modules/MasterDataPegawai/Models/` and `database/factories/StaffMemberFactory.php`
- [X] T043 [P] [US4] Implement `StaffPolicy` (`viewAny`, `view`, `create`, `update`, `archive`, `export`, `viewPhoto`) in `app/Modules/MasterDataPegawai/Policies/StaffPolicy.php`
- [X] T044 [P] [US4] Create `StoreStaffRequest` and `UpdateStaffRequest` Form Requests (`employee_number` max 40 nullable unique, `full_name` max 150 required, `gender` `L|P` required, `personnel_category` `guru|pegawai|guru_dan_pegawai` required, `employment_status` `tetap|kontrak|honorer|mengabdi|nonaktif` required, `user_id` unique nullable on `staff_members`, conditional teacher/employee fields `nuptk` max 30 nullable unique, `teaching_specialty` max 150, `department` max 100, `position_title` max 120, `expected_updated_at` on update, `photo` image max 2048 KB) in `app/Modules/MasterDataPegawai/Http/Requests/`
- [X] T045 [US4] Implement `StaffService` (transactional upsert of `staff_members` + synchronized `teachers`/`employees` extension rows, private photo lifecycle, optimistic concurrency check, archival, and `AuditLogService` logging) in `app/Modules/MasterDataPegawai/Services/StaffService.php`
- [X] T046 [US4] Implement `StaffDirectory` Livewire component (server-side pagination `15`, search `full_name`/`employee_number`/`phone`, filters `categoryFilter`/`statusFilter`/`unitFilter`, eager-loaded `teacher.primaryEducationUnit`, `employee`, `user`) and `StaffController` (`index`, `create`, `store`, `show`, `edit`, `update`, `archive`, `photo`) in `app/Modules/MasterDataPegawai/`
- [X] T047 [P] [US4] Build Staff directory, create, edit, and detail Blade views (embedding the shared private Documents panel) in `resources/views/modules/master-data-pegawai/staff/`
- [X] T048 [US4] Register `/master-data/staff` CRUD, archival, and private photo routes in `app/Modules/MasterDataPegawai/routes.php`

**Checkpoint**: Master Data Guru / Ustaz & Pegawai is normalized, auditable, linked cleanly to Phase 1 accounts, and ready for Phase 3 teaching assignments.

---

## Phase 7: User Story 5 — Impor Massal CSV/Excel, Ekspor Terbatas, & Laporan Biodata PDF (Priority: P2)

**Goal**: Deliver shared-hosting-safe streaming CSV/XLSX import with per-row validation error reporting and atomic persistence, formula-injection-sanitized filtered exports (`xlsx`, `csv`, `pdf`), individual Student Biodata PDF printing with embedded pondok branding and private photo, and strict backend export RBAC + audit logs.

**Independent Test**: Download the official student import template, submit a spreadsheet with intentional errors (duplicate NIS / invalid unit code) to confirm zero partial inserts and exact row error messages, import a valid 500-row batch `< 30s`, export filtered student/staff lists (`xlsx`/`csv`/`pdf`), download a Student Biodata PDF, confirm formula escaping, and verify `403` for unauthorized roles plus `audit_logs` records.

### Tests for User Story 5

- [X] T049 [P] [US5] Write Unit tests for `StudentImportService` and `SpreadsheetSanitizer` (`.xlsx`/`.csv` template generation, valid row parsing, row-indexed error collection without partial DB writes, formula-injection escaping) in `tests/Unit/StudentImportServiceTest.php`
- [X] T050 [P] [US5] Write Feature tests covering template download, 500-row atomic import speed/audit logging, rejected invalid import rollback, filtered `xlsx`/`csv`/`pdf` exports for students & staff, individual Student Biodata PDF generation, formula-injection sanitization, and `403` denial for unauthorized roles in `tests/Feature/MasterDataSantri/StudentImportExportPdfTest.php`

### Implementation for User Story 5

- [X] T051 [P] [US5] Implement `StudentImportService` (official `.xlsx`/`.csv` template export, OpenSpout streaming reader enforcing `<= 1,000` rows, MIME check, 2-phase row-by-row validation with 1-based line numbers + atomic `DB::transaction` insert and optional guardian auto-linking, `students.imported` audit log) in `app/Modules/MasterDataSantri/Services/StudentImportService.php`
- [X] T052 [P] [US5] Implement `StudentExportService` and `StaffExportService` (OpenSpout streaming `.xlsx`/`.csv` with `SpreadsheetSanitizer`, DomPDF filtered directory export capped at `500` rows, and `students.exported`/`staff.exported` audit logs) in `app/Modules/MasterDataSantri/Services/StudentExportService.php` and `app/Modules/MasterDataPegawai/Services/StaffExportService.php`
- [X] T053 [US5] Implement `StudentBiodataPdfService` (DomPDF rendering with embedded base64 pondok logo from `SettingService` + `PrivateStorageService` and student private photo, plus biodata/guardian layout) and Blade PDF views in `app/Modules/MasterDataSantri/Services/StudentBiodataPdfService.php`, `resources/views/modules/master-data-santri/students/pdf/`, and `resources/views/modules/master-data-pegawai/staff/pdf/`
- [X] T054 [US5] Implement `ImportStudentsRequest`, `StudentImportExportController` (`importForm`, `downloadTemplate`, `importStore`, `export`, `biodataPdf`), and `StaffController@export` in `app/Modules/MasterDataSantri/Http/` and `app/Modules/MasterDataPegawai/Http/Controllers/StaffController.php`
- [X] T055 [P] [US5] Build Student Import UI (`resources/views/modules/master-data-santri/students/import.blade.php`) and add permission-gated export & Biodata PDF action buttons to `students/index.blade.php`, `students/show.blade.php`, and `staff/index.blade.php`
- [X] T056 [US5] Register student import, export, Biodata PDF, and staff export routes in `app/Modules/MasterDataSantri/routes.php` and `app/Modules/MasterDataPegawai/routes.php`

**Checkpoint**: All 5 Phase 2 user stories are complete, shared-hosting safe, audited, and independently testable.

---

## Phase 8: Polish, Documentation & Full Verification

**Purpose**: Finalize DomPDF shared-hosting configuration, private backup inclusion, documentation updates, PSR-12 checks, and full quickstart validation.

- [X] T057 [P] Update `docs/local-setup.md` and `docs/cpanel-deployment.md` with Phase 2 extensions (`ext-zip`, `ext-xml`, `ext-gd` verification for OpenSpout & DomPDF), new private directories, and Phase 2 seeders
- [X] T058 [P] Publish/configure `config/dompdf.php` (shared-hosting writable `font_cache`/`temp_dir` inside `storage/framework/cache` and `isRemoteEnabled = false` security lock) and verify `BackupService` includes `students/`, `staff/`, and `documents/` subdirectories under `storage/app/private/`
- [X] T059 Run local production build (`npm run build`), PSR-12 lint check (`./vendor/bin/pint --test`), and full automated test suite (`php artisan test`) covering Phase 1 and Phase 2
- [X] T060 Execute all end-to-end smoke validation steps in `specs/002-phase2-master-data/quickstart.md` on `php artisan migrate:fresh --seed`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Starts immediately — installs `openspout/openspout` and `barryvdh/laravel-dompdf` and creates module folders.
- **Foundational (Phase 2)**: Depends on Setup (`T001`–`T004`) — **BLOCKS** all User Stories (`US1`–`US5`).
- **User Stories (Phases 3–7)**: All depend on Foundational completion (`T005`–`T016`):
  - **US1 (P1)**: Core `Student` MVP (`T017`–`T025`) — independent once Phase 2 finishes.
  - **US2 (P1)**: `Guardian` & anti-IDOR (`T026`–`T033`) — builds directly alongside `Student` from US1 (`StudentPolicy` & `StudentController@show` enforce guardian-child visibility).
  - **US3 (P2)**: `PersonDocument` (`T034`–`T040`) — can begin models/policies in parallel after Phase 2 and embeds into Student (`US1`) & Staff (`US4`) detail pages.
  - **US4 (P2)**: `StaffMember`, `Teacher`, `Employee` (`T041`–`T048`) — independent of US1–US3 once Phase 2 finishes; reuses `_panel.blade.php` from US3 if available.
  - **US5 (P2)**: Import/Export/PDF (`T049`–`T056`) — depends on `Student`/`Guardian` (`US1`/`US2`) and `StaffMember` (`US4`) models/services.
- **Polish (Phase 8)**: Depends on Phases 3–7 completion.

### Parallel Opportunities per Story

- **Phase 2**: `T005`–`T009` (migrations) and `T010`–`T011` (seeders + `EducationUnit`) run cleanly in parallel.
- **US1**: `T017` (tests), `T018` (`Student` model/factory), `T019` (`StudentPolicy`), and `T020` (Form Requests) run in parallel.
- **US2**: `T026` (tests), `T027` (`Guardian` models/factory), `T028` (`GuardianPolicy`), and `T029` (Form Requests) run in parallel.
- **US3**: `T034` (tests), `T035` (`PersonDocument` model), and `T036` (Policy & Request) run in parallel.
- **US4**: `T041` (tests), `T042` (Models/Factory), `T043` (`StaffPolicy`), and `T044` (Form Requests) run in parallel.
- **US5**: `T049`–`T050` (tests) and `T051`–`T052` (Import & Export services) run in parallel.

---

## Parallel Example: Foundational & US1 Start

```bash
# Run all Phase 2 schema migrations in parallel:
Task: "Create education_units migration in database/migrations/2026_11_15_000001_create_education_units_table.php"
Task: "Create students migration in database/migrations/2026_11_15_000002_create_students_table.php"
Task: "Create guardians and student_guardians migrations in database/migrations/2026_11_15_000003_create_guardians_and_links_tables.php"
Task: "Create staff_members, teachers, and employees migrations in database/migrations/2026_11_15_000004_create_staff_members_tables.php"
Task: "Create person_documents migration in database/migrations/2026_11_15_000005_create_person_documents_table.php"

# Launch US1 independent components together:
Task: "Implement Student model and factory in app/Modules/MasterDataSantri/Models/Student.php"
Task: "Implement StudentPolicy in app/Modules/MasterDataSantri/Policies/StudentPolicy.php"
Task: "Create StoreStudentRequest and UpdateStudentRequest in app/Modules/MasterDataSantri/Http/Requests/Student/"
```

---

## Implementation Strategy

### MVP First (User Story 1 + User Story 2)

1. Complete Phase 1 (Setup) and Phase 2 (Foundational).
2. Complete Phase 3 (US1 — Santri CRUD, immutable `public_id`, paginated search, archival) and verify `StudentLifecycleTest`.
3. Complete Phase 4 (US2 — Multi-child Wali Santri & anti-IDOR) and verify `GuardianIsolationTest`.
4. **STOP & VALIDATE**: Master Data Santri & Wali is usable and child-safe end-to-end.

### Incremental Delivery

1. Add US3 (Private Documents & Photos) → Verify `PrivateDocumentValidationTest` & `PersonDocumentSecurityTest`.
2. Add US4 (Master Data Guru / Ustaz & Pegawai) → Verify `StaffManagementTest`.
3. Add US5 (Bulk CSV/XLSX Import, Formula-Safe Export, & Biodata PDF) → Verify `StudentImportServiceTest` & `StudentImportExportPdfTest`.
4. Complete Phase 8 (Docs, DomPDF hardening, Pint, full test suite, and Quickstart validation).
