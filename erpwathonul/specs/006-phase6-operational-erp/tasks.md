---

description: "Task list for Phase 6 — Operational ERP"
---

# Tasks: Phase 6 — Operational ERP

**Input**: Design documents from `/specs/006-phase6-operational-erp/`
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/plan.md) (required), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/spec.md) (required), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/contracts/routes-and-permissions.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/research.md), [quickstart.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/006-phase6-operational-erp/quickstart.md)

**Tests**: Unit and Feature tests per User Story are explicitly planned in `plan.md` and `quickstart.md`, and included inside each User Story phase to ensure independent verification of invariants (`SC-001`–`SC-005`).

**Organization**: Tasks are grouped by user story (`US1`–`US5`) to enable independent implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: User story identifier (`[US1]` through `[US5]`) — omitted in Setup, Foundational, and Polish phases
- Exact repository-relative file paths are included in every task

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Scaffold the six Phase 6 modular monolith ServiceProviders, register them with Laravel, and add operational UI icons.

- [X] T001 [P] Create `App\Modules\KeuanganPondok\KeuanganPondokServiceProvider` in `app/Modules/KeuanganPondok/KeuanganPondokServiceProvider.php` and scaffold `app/Modules/KeuanganPondok/{Models,Policies,Services/Contracts,Http/Controllers,Http/Requests,Livewire,routes.php}`
- [X] T002 [P] Create `App\Modules\ManajemenAsrama\ManajemenAsramaServiceProvider` in `app/Modules/ManajemenAsrama/ManajemenAsramaServiceProvider.php` and scaffold `app/Modules/ManajemenAsrama/{Models,Policies,Services,Http/Controllers,Http/Requests,routes.php}`
- [X] T003 [P] Create `App\Modules\AbsensiPerizinan\AbsensiPerizinanServiceProvider` in `app/Modules/AbsensiPerizinan/AbsensiPerizinanServiceProvider.php` and scaffold `app/Modules/AbsensiPerizinan/{Models,Policies,Services,Http/Controllers,Http/Requests,routes.php}`
- [X] T004 [P] Create `App\Modules\TahfidzKeagamaan\TahfidzKeagamaanServiceProvider` in `app/Modules/TahfidzKeagamaan/TahfidzKeagamaanServiceProvider.php` and scaffold `app/Modules/TahfidzKeagamaan/{Models,Policies,Services,Http/Controllers,Http/Requests,routes.php}`
- [X] T005 [P] Create `App\Modules\ReportingAnalytics\ReportingAnalyticsServiceProvider` in `app/Modules/ReportingAnalytics/ReportingAnalyticsServiceProvider.php` and `App\Modules\PortalSantriWali\PortalSantriWaliServiceProvider` in `app/Modules/PortalSantriWali/PortalSantriWaliServiceProvider.php`
- [X] T006 Register all six Phase 6 ServiceProviders in `bootstrap/providers.php` and add `wallet` and `bar-chart-3` SVG paths in `resources/views/components/icon.blade.php`

**Checkpoint**: All 14 Constitution module ServiceProviders exist and boot cleanly with `php artisan route:list`.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Create the 4 normalized Phase 6 database migrations (10 tables) and seed the 17 Phase 6 RBAC permissions across all 11 roles before any user story begins.

**⚠️ CRITICAL**: No user story work can begin until all migrations and permission seeds are in place.

- [X] T007 [P] Create `database/migrations/2026_11_19_000001_create_finance_tables.php` defining `fee_types` (`public_id char(26) unique`, `education_unit_id nullable FK -> education_units.id nullOnDelete`, `code varchar(40) unique`, `name varchar(120)`, `billing_cycle varchar(20) default 'bulanan'`, `default_amount decimal(14,2)`, `description text nullable`, `is_active boolean default true index`, `created_by`/`updated_by nullable FK -> users.id nullOnDelete`, `timestamps`, `softDeletes`), `student_invoices` (`public_id char(26) unique`, `invoice_number varchar(50) unique`, `student_id FK -> students.id restrictOnDelete`, `fee_type_id FK -> fee_types.id restrictOnDelete`, `academic_year_id nullable FK -> academic_years.id nullOnDelete`, `billing_period varchar(40) nullable`, `due_date date index`, `gross_amount decimal(14,2)`, `discount_amount decimal(14,2) default 0`, `discount_note varchar(200) nullable`, `net_amount decimal(14,2)`, `paid_amount decimal(14,2) default 0`, `status varchar(20) default 'unpaid' index`, `external_reference varchar(120) nullable unique`, `notes text nullable`, `void_reason text nullable`, `voided_by nullable FK -> users.id nullOnDelete`, `voided_at timestamp nullable`, index `['student_id', 'status']`, `softDeletes`), and `payment_transactions` (`public_id char(26) unique`, `receipt_number varchar(50) unique`, `student_invoice_id FK -> student_invoices.id restrictOnDelete`, `student_id FK -> students.id restrictOnDelete`, `amount decimal(14,2)`, `payment_method varchar(30) default 'tunai'`, `channel varchar(30) default 'manual_cashier'`, `gateway_code varchar(50) nullable`, `gateway_transaction_id varchar(120) nullable unique`, `gateway_payload json nullable`, `reference_number varchar(100) nullable`, `paid_at timestamp index`, `received_by nullable FK -> users.id nullOnDelete`, `status varchar(20) default 'valid' index`, `void_reason text nullable`, `voided_by nullable FK -> users.id nullOnDelete`, `voided_at timestamp nullable`, `notes text nullable`, `timestamps`)
- [X] T008 [P] Create `database/migrations/2026_11_19_000002_create_dormitory_tables.php` defining `dormitory_buildings` (`public_id char(26) unique`, `code varchar(40) unique`, `name varchar(120)`, `gender_policy varchar(10)`, `supervisor_staff_id nullable FK -> staff_members.id nullOnDelete`, `description text nullable`, `is_active boolean default true index`, `created_by`/`updated_by`, `timestamps`, `softDeletes`), `dormitory_rooms` (`public_id char(26) unique`, `dormitory_building_id FK -> dormitory_buildings.id restrictOnDelete`, `code varchar(40) unique`, `name varchar(120)`, `floor varchar(20) nullable`, `capacity unsignedSmallInteger`, `musyrif_staff_id nullable FK -> staff_members.id nullOnDelete`, `is_active boolean default true index`, `notes text nullable`, `timestamps`, `softDeletes`), and `dormitory_placements` (`public_id char(26) unique`, `student_id FK -> students.id restrictOnDelete`, `dormitory_room_id FK -> dormitory_rooms.id restrictOnDelete`, `status varchar(20) default 'active' index`, `started_at date`, `ended_at date nullable`, `notes text nullable`, `created_by`/`updated_by`, `timestamps`, indexes `['student_id', 'status']` and `['dormitory_room_id', 'status']`)
- [X] T009 [P] Create `database/migrations/2026_11_19_000003_create_attendance_and_permissions_tables.php` defining `student_attendances` (`public_id char(26) unique`, `student_id FK -> students.id cascadeOnDelete`, `attendance_date date index`, `session_type varchar(30) default 'harian'`, `scope_key varchar(60) default 'pondok'`, `status varchar(20)`, `notes text nullable`, `recorded_by nullable FK -> users.id nullOnDelete`, `timestamps`, composite unique `['student_id', 'attendance_date', 'session_type', 'scope_key']` named `sa_student_date_session_unique`) and `student_permissions` (`public_id char(26) unique`, `permission_number varchar(40) unique`, `student_id FK -> students.id cascadeOnDelete`, `permission_type varchar(30)`, `reason text`, `destination varchar(180)`, `pickup_person_name varchar(140) nullable`, `pickup_person_phone varchar(30) nullable`, `departure_at timestamp`, `expected_return_at timestamp`, `actual_returned_at timestamp nullable`, `status varchar(20) default 'pending' index`, `is_late boolean default false index`, `approval_notes text nullable`, `requested_by`/`approved_by`/`return_recorded_by nullable FK -> users.id nullOnDelete`, `approved_at timestamp nullable`, `timestamps`)
- [X] T010 [P] Create `database/migrations/2026_11_19_000004_create_tahfidz_and_activities_tables.php` defining `tahfidz_records` (`public_id char(26) unique`, `student_id FK -> students.id cascadeOnDelete`, `mentor_user_id nullable FK -> users.id nullOnDelete`, `record_date date index`, `record_type varchar(20)`, `juz_number unsignedTinyInteger`, `surah_name varchar(80)`, `ayah_start unsignedSmallInteger`, `ayah_end unsignedSmallInteger`, `quality_grade varchar(30)`, `notes text nullable`, `created_by`/`updated_by nullable FK -> users.id nullOnDelete`, `timestamps`) and `religious_activities` (`public_id char(26) unique`, `title varchar(160)`, `activity_type varchar(40)`, `activity_date date index`, `location varchar(120) nullable`, `education_unit_id nullable FK -> education_units.id nullOnDelete`, `dormitory_building_id nullable FK -> dormitory_buildings.id nullOnDelete`, `participant_count unsignedInteger default 0`, `summary text nullable`, `recorded_by nullable FK -> users.id nullOnDelete`, `timestamps`)
- [X] T011 Create `database/seeders/OperationalErpPermissionSeeder.php` seeding all 17 Phase 6 permissions (`finance.view`, `finance.manage_fees`, `finance.collect_payment`, `finance.void`, `dormitories.view`, `dormitories.manage`, `attendance.view`, `attendance.manage`, `permissions.view`, `permissions.request`, `permissions.approve`, `tahfidz.view`, `tahfidz.manage`, `religious-activities.manage`, `reports.view`, `reports.export`, `portal.operational.view`) across the 11 institutional roles per `contracts/routes-and-permissions.md`, and register it in `database/seeders/DatabaseSeeder.php`

**Checkpoint**: Running `php artisan migrate:fresh --seed` creates all 10 Phase 6 tables and seeds all 17 permissions cleanly.

---

## Phase 3: User Story 1 — Keuangan Pondok: Tagihan, Beasiswa, Kasir Manual, Tunggakan & Kuitansi PDF (Priority: P1) 🎯 MVP

**Goal**: Bendahara and authorized administrators manage fee types, generate single/batch student invoices with scholarship discounts, collect partial/full manual cashier payments with gateway-ready records, void erroneous entries with audit trails, monitor overdue arrears, and download official DomPDF receipts.

**Independent Test**: Sign in as `bendahara`, create `Syahriah` Rp500.000 fee type, issue invoice with Rp100.000 scholarship discount (`net_amount = 400000`, `status = unpaid`), record Rp250.000 partial payment (`status = partial`, remaining `150000`), settle remaining Rp150.000 (`status = paid`), download PDF receipt, void a test payment with mandatory reason verifying balance recalculates, and verify non-finance roles (`guru-ustaz`, `santri`) receive `403`.

### Implementation for User Story 1

- [X] T012 [P] [US1] Create `FeeType` model in `app/Modules/KeuanganPondok/Models/FeeType.php` with ULID `public_id` auto-generation/immutability, `BILLING_CYCLES = ['bulanan', 'semester', 'tahunan', 'sekali']`, `educationUnit` relation, `SoftDeletes`, and route key `public_id`
- [X] T013 [P] [US1] Create `StudentInvoice` model in `app/Modules/KeuanganPondok/Models/StudentInvoice.php` with ULID `public_id`, `STATUSES = ['unpaid', 'partial', 'paid', 'void']`, `student`/`feeType`/`academicYear`/`payments` relations, `remaining_balance` & `is_overdue` accessors, `SoftDeletes`, and route key `public_id`
- [X] T014 [P] [US1] Create `PaymentTransaction` model in `app/Modules/KeuanganPondok/Models/PaymentTransaction.php` with ULID `public_id`, `PAYMENT_METHODS = ['tunai', 'transfer_manual', 'virtual_account', 'qris', 'gateway_other']`, `CHANNELS = ['manual_cashier', 'payment_gateway']`, `STATUSES = ['valid', 'voided']`, `gateway_payload` array cast, relations to `invoice`/`student`/`receiver`, and route key `public_id`
- [X] T015 [P] [US1] Create `PaymentGatewayDriverInterface` in `app/Modules/KeuanganPondok/Services/Contracts/PaymentGatewayDriverInterface.php` and `ManualCashierGatewayDriver` in `app/Modules/KeuanganPondok/Services/ManualCashierGatewayDriver.php` returning `manual_cashier` channel metadata without modifying historical schema
- [X] T016 [P] [US1] Create Policies `FeeTypePolicy.php`, `StudentInvoicePolicy.php`, and `PaymentTransactionPolicy.php` in `app/Modules/KeuanganPondok/Policies/` (enforcing `finance.view`, `finance.manage_fees`, `finance.collect_payment`, `finance.void`, plus owner/guardian read access for `portal.operational.view` on own/linked-child receipt downloads), and register them in `app/Modules/KeuanganPondok/KeuanganPondokServiceProvider.php`
- [X] T017 [P] [US1] Create Form Requests in `app/Modules/KeuanganPondok/Http/Requests/`: `StoreFeeTypeRequest.php` (`code` max 40 unique, `name` max 120, `billing_cycle` in `BILLING_CYCLES`, `default_amount >= 0`), `UpdateFeeTypeRequest.php`, `StoreStudentInvoiceRequest.php` (`discount_amount >= 0`, `discount_note` max 200), `GenerateBatchInvoicesRequest.php`, `RecordPaymentRequest.php` (`amount > 0`, `payment_method` in `PAYMENT_METHODS`), and `VoidFinanceRecordRequest.php` (`void_reason` required string min 5)
- [X] T018 [US1] Implement `FinanceService` in `app/Modules/KeuanganPondok/Services/FinanceService.php` handling fee type CRUD, single & batch active-student invoice generation (`net_amount = max(0, gross_amount - discount_amount)`, unique `invoice_number`), transactional `lockForUpdate()` manual cashier collection rejecting `amount <= 0` or `amount > remaining_balance`, partial/paid transitions, audited invoice/payment voids recalculating `paid_amount`/`status`, and immutable `AuditLogService` entries (depends on T012–T015)
- [X] T019 [P] [US1] Implement `FinanceReceiptPdfService` in `app/Modules/KeuanganPondok/Services/FinanceReceiptPdfService.php` and official receipt template in `resources/views/modules/finance/pdf/receipt.blade.php` using `barryvdh/laravel-dompdf` + pondok header settings
- [X] T020 [US1] Create Livewire `InvoiceDirectory` component (`app/Modules/KeuanganPondok/Livewire/InvoiceDirectory.php` + `resources/views/modules/finance/partials/invoice-directory.blade.php`) with server-side pagination and filters (search NIS/nama/no tagihan, status `unpaid|partial|paid|void`, overdue arrears toggle, fee type)
- [X] T021 [US1] Implement `FinanceController` (`app/Modules/KeuanganPondok/Http/Controllers/FinanceController.php`), routes in `app/Modules/KeuanganPondok/routes.php` (`finance.index`, `finance.fee-types.*`, `finance.invoices.*`, `finance.payments.*` per `contracts/routes-and-permissions.md`), and views (`resources/views/modules/finance/index.blade.php`, `resources/views/modules/finance/show.blade.php`)
- [X] T022 [P] [US1] Write Unit test `tests/Unit/FinanceCalculationAndGatewayTest.php` and Feature test `tests/Feature/KeuanganPondok/FinanceCashierAndVoidTest.php` verifying discount net math, partial/full cashier payments, over-payment/zero/negative rejection, audited void balance recalculation, overdue filtering, PDF receipt download, gateway driver metadata, and RBAC denial for non-finance roles

**Checkpoint**: `US1` Keuangan Pondok works end-to-end and passes `FinanceCalculationAndGatewayTest` and `FinanceCashierAndVoidTest`.

---

## Phase 4: User Story 2 — Manajemen Asrama: Gedung, Kamar, Musyrif & Penempatan Santri (Priority: P1)

**Goal**: Pengurus Asrama and Administrators manage gender-separated dormitory buildings, rooms with capacity & Musyrif supervisors, and place/transfer active students with strict server-side gender and capacity enforcement while preserving placement history and syncing `students.current_dormitory_label`.

**Independent Test**: Sign in as `pengurus-asrama`, create Asrama Putra building and Room Umar-01 (capacity 1), verify placing a female student (`P`) is rejected, place one male student (`L`) verifying `students.current_dormitory_label` updates, verify placing a second male student overflows capacity and is rejected, then transfer student 1 to another Putra room verifying old placement gets `status = moved` + `ended_at` and Umar-01 capacity frees up.

### Implementation for User Story 2

- [X] T023 [P] [US2] Create Models in `app/Modules/ManajemenAsrama/Models/`: `DormitoryBuilding.php` (ULID `public_id`, `GENDER_POLICIES = ['putra', 'putri']`, `code` max 40 unique, `name` max 120, `supervisor` -> `StaffMember`, `SoftDeletes`), `DormitoryRoom.php` (ULID `public_id`, `capacity` unsigned integer >= 1, `building`/`musyrif`/`activePlacements` relations, `SoftDeletes`), and `DormitoryPlacement.php` (ULID `public_id`, `STATUSES = ['active', 'moved', 'completed']`, `started_at`/`ended_at`, `student`/`room` relations)
- [X] T024 [P] [US2] Create Policies `DormitoryBuildingPolicy.php`, `DormitoryRoomPolicy.php`, and `DormitoryPlacementPolicy.php` in `app/Modules/ManajemenAsrama/Policies/` (enforcing `dormitories.view` and `dormitories.manage`) and register them in `app/Modules/ManajemenAsrama/ManajemenAsramaServiceProvider.php`
- [X] T025 [P] [US2] Create Form Requests in `app/Modules/ManajemenAsrama/Http/Requests/`: `StoreDormitoryBuildingRequest.php`, `UpdateDormitoryBuildingRequest.php`, `StoreDormitoryRoomRequest.php`, `UpdateDormitoryRoomRequest.php` (`capacity >= activeOccupants`), and `PlaceStudentInDormitoryRequest.php`
- [X] T026 [US2] Implement `DormitoryService` in `app/Modules/ManajemenAsrama/Services/DormitoryService.php` enforcing `lockForUpdate()` on `DormitoryRoom`, active room/building checks, strict gender policy validation (`putra` requires `student.gender === 'L'`, `putri` requires `student.gender === 'P'`), capacity overflow rejection, atomic closing of prior active placements (`status = moved`, `ended_at`), helper `closeActivePlacementsForStudent(Student $student)` when graduating/leaving, syncing `students.current_dormitory_label`, and `AuditLogService` logging (depends on T023)
- [X] T027 [US2] Implement `DormitoryController` in `app/Modules/ManajemenAsrama/Http/Controllers/DormitoryController.php`, routes in `app/Modules/ManajemenAsrama/routes.php` (`dormitories.index`, `dormitories.buildings.*`, `dormitories.rooms.*`, `dormitories.placements.store`), and view `resources/views/modules/dormitories/index.blade.php`
- [X] T028 [P] [US2] Write Unit test `tests/Unit/DormitoryPlacementInvariantTest.php` and Feature test `tests/Feature/ManajemenAsrama/DormitoryManagementTest.php` verifying building/room CRUD, gender mismatch rejection, capacity overflow rejection, room transfer historical preservation, `students.current_dormitory_label` sync, and RBAC denial for unauthorized roles

**Checkpoint**: `US2` Manajemen Asrama passes all unit & feature tests independently.

---

## Phase 5: User Story 3 — Absensi Santri & Alur Perizinan Pulang/Keluar Pondok (Priority: P1)

**Goal**: Teachers, Pengurus Asrama, and Academic Admins record deduplicated daily/session student attendance (`hadir`, `sakit`, `izin`, `alpa`) and manage audited student leave permissions (`pending -> approved | rejected -> returned`) with automatic late-return detection.

**Independent Test**: Sign in as `guru-ustaz`, save batch class attendance twice for the same date/session/scope verifying row upsert updates cleanly without duplicate `(student_id, attendance_date, session_type, scope_key)` rows; submit a leave permission request, sign in as `pengurus-asrama` to approve it, record return timestamp past `expected_return_at` confirming `status = returned` and `is_late = true` with `AuditLogService` trail, and verify unauthorized roles (`santri`, `bendahara`) get `403`.

### Implementation for User Story 3

- [X] T029 [P] [US3] Create Models in `app/Modules/AbsensiPerizinan/Models/`: `StudentAttendance.php` (ULID `public_id`, `SESSION_TYPES = ['harian', 'sekolah', 'asrama', 'shalat']`, `STATUSES = ['hadir', 'sakit', 'izin', 'alpa']`, `scope_key` max 60, `student`/`recorder` relations) and `StudentPermission.php` (ULID `public_id`, `permission_number` unique, `PERMISSION_TYPES = ['pulang', 'keluar_kompleks', 'sakit_pulang', 'keperluan_keluarga']`, `STATUSES = ['pending', 'approved', 'rejected', 'returned']`, `is_late` boolean cast, `departure_at`/`expected_return_at`/`actual_returned_at`/`approved_at` datetime casts, route key `public_id`)
- [X] T030 [P] [US3] Create Policies `StudentAttendancePolicy.php` and `StudentPermissionPolicy.php` in `app/Modules/AbsensiPerizinan/Policies/` (`attendance.view`, `attendance.manage`, `permissions.view`, `permissions.request`, `permissions.approve`) and register them in `app/Modules/AbsensiPerizinan/AbsensiPerizinanServiceProvider.php`
- [X] T031 [P] [US3] Create Form Requests in `app/Modules/AbsensiPerizinan/Http/Requests/`: `StoreAttendanceBatchRequest.php` (`attendance_date`, `session_type` in `SESSION_TYPES`, `scope_key` max 60, `records.*.status` in `STATUSES`), `StoreStudentPermissionRequest.php` (`permission_type` in `PERMISSION_TYPES`, `destination` max 180, `pickup_person_name` max 140, `pickup_person_phone` max 30, `expected_return_at > departure_at`), `ReviewStudentPermissionRequest.php`, and `RecordPermissionReturnRequest.php`
- [X] T032 [US3] Implement `AttendanceService` (`app/Modules/AbsensiPerizinan/Services/AttendanceService.php`) performing composite-key idempotent batch upsert (`updateOrCreate` on `student_id`, `attendance_date`, `session_type`, `scope_key`) + audit logging on edits, and `PermissionService` (`app/Modules/AbsensiPerizinan/Services/PermissionService.php`) enforcing status transitions (`pending -> approved | rejected`, `approved -> returned`), computing `is_late = actual_returned_at->greaterThan(expected_return_at)`, and logging immutable `AuditLogService` trails (depends on T029)
- [X] T033 [US3] Implement `AttendanceController` (`app/Modules/AbsensiPerizinan/Http/Controllers/AttendanceController.php`) and `PermissionController` (`app/Modules/AbsensiPerizinan/Http/Controllers/PermissionController.php`), routes in `app/Modules/AbsensiPerizinan/routes.php`, and views `resources/views/modules/attendance/index.blade.php` and `resources/views/modules/permissions/index.blade.php`
- [X] T034 [P] [US3] Write Feature test `tests/Feature/AbsensiPerizinan/AttendanceAndPermissionFlowTest.php` verifying deduplicated batch attendance upsert & summary counts, permission request -> approve -> late return flagging (`is_late = true`), rejection flow, audit log creation, and RBAC denial for unauthorized roles

**Checkpoint**: `US3` Absensi & Perizinan passes `AttendanceAndPermissionFlowTest` independently.

---

## Phase 6: User Story 4 — Tahfidz Al-Qur'an, Evaluasi Hafalan & Kegiatan Keagamaan (Priority: P1)

**Goal**: Authorized teachers and dormitory supervisors log `Ziyadah` & `Murojaah` Qur'an memorization progress (Juz 1–30, Surah, Ayat bounds, quality grades) with audit trails and record pesantren religious activities and participation summaries.

**Independent Test**: Sign in as `guru-ustaz`, record a `ziyadah` entry (Juz 30, Surah `An-Naba`, Ayat `1..40`, grade `mumtaz`) and a `murojaah` entry (Juz 29), verify invalid ranges (`juz_number = 31` or `ayah_end < ayah_start`) fail validation, log a religious activity (`kajian_kitab`), verify cumulative summary updates and `AuditLogService` captures the tahfidz mutation, and confirm `santri`/`bendahara` are denied (`403`).

### Implementation for User Story 4

- [X] T035 [P] [US4] Create Models in `app/Modules/TahfidzKeagamaan/Models/`: `TahfidzRecord.php` (ULID `public_id`, `RECORD_TYPES = ['ziyadah', 'murojaah']`, `QUALITY_GRADES = ['mumtaz', 'jayyid_jiddan', 'jayyid', 'maqbul', 'perlu_bimbingan']`, `student`/`mentor` relations) and `ReligiousActivity.php` (ULID `public_id`, `ACTIVITY_TYPES = ['kajian_kitab', 'shalat_jamaah', 'muhadhoroh', 'khataman', 'bakti_sosial', 'lainnya']`, `title` max 160, `location` max 120, `educationUnit`/`dormitoryBuilding`/`recorder` relations)
- [X] T036 [P] [US4] Create Policies `TahfidzRecordPolicy.php` and `ReligiousActivityPolicy.php` in `app/Modules/TahfidzKeagamaan/Policies/` (`tahfidz.view`, `tahfidz.manage`, `religious-activities.manage`) and register them in `app/Modules/TahfidzKeagamaan/TahfidzKeagamaanServiceProvider.php`
- [X] T037 [P] [US4] Create Form Requests in `app/Modules/TahfidzKeagamaan/Http/Requests/`: `StoreTahfidzRecordRequest.php` (`record_type` in `RECORD_TYPES`, `juz_number` int between `1..30`, `surah_name` max 80, `ayah_start` int >= 1, `ayah_end` int `gte:ayah_start`, `quality_grade` in `QUALITY_GRADES`) and `StoreReligiousActivityRequest.php` (`title` max 160, `activity_type` in `ACTIVITY_TYPES`, `participant_count` int >= 0)
- [X] T038 [US4] Implement `TahfidzService` in `app/Modules/TahfidzKeagamaan/Services/TahfidzService.php` recording tahfidz logs with `AuditLogService` entries, computing per-student cumulative Juz/setoran totals, and recording religious activities (depends on T035)
- [X] T039 [US4] Implement `TahfidzController` in `app/Modules/TahfidzKeagamaan/Http/Controllers/TahfidzController.php`, routes in `app/Modules/TahfidzKeagamaan/routes.php` (`tahfidz.index`, `tahfidz.records.store`, `tahfidz.activities.store`), and view `resources/views/modules/tahfidz/index.blade.php`
- [X] T040 [P] [US4] Write Feature test `tests/Feature/TahfidzKeagamaan/TahfidzAndActivityTest.php` verifying valid `ziyadah`/`murojaah` logging, rejection of `juz_number` outside `1..30` and `ayah_end < ayah_start`, religious activity recording, audit log entries, and RBAC denial

**Checkpoint**: `US4` Tahfidz & Kegiatan Keagamaan passes `TahfidzAndActivityTest` independently.

---

## Phase 7: User Story 5 — Reporting & Analytics Lintas Modul & Portal Santri/Wali Santri Multi-Anak (Priority: P2)

**Goal**: Pesantren leaders access lightweight cross-module analytics (`/reports`) with formula-safe CSV and DomPDF exports, while `Santri` and multi-child `Wali Santri` access a strictly anti-IDOR read-only operational portal (`/portal/operasional`) covering their own/linked children's finance/receipts, dormitory room, permissions, attendance, and tahfidz records.

**Independent Test**: Sign in as `pengasuh`, filter `/reports` by period/unit and download CSV + PDF verifying cross-module aggregates and spreadsheet formula neutralization (`=SUM(...)` escaped cleanly); sign in as multi-child `wali-santri`, switch between Child A and Child B on `/portal/operasional`, download Child A's PDF receipt, and assert `403` when tampering query/route parameters to access an unlinked Child C's portal view or receipt PDF.

### Implementation for User Story 5

- [X] T041 [US5] Implement `OperationalReportService` in `app/Modules/ReportingAnalytics/Services/OperationalReportService.php` executing indexed SQL aggregates across Finance (collected, unpaid/partial arrears, overdue count), Dormitory occupancy per building, Attendance rates, Late Permissions, and Tahfidz/Activity totals filtered by date range & optional `education_unit_id`/`dormitory_building_id`, plus formula-injection-safe CSV cell escaping (`=`, `+`, `-`, `@`, `\t`, `\r` prefixed with `'`)
- [X] T042 [US5] Implement `OperationalReportController` in `app/Modules/ReportingAnalytics/Http/Controllers/OperationalReportController.php`, routes in `app/Modules/ReportingAnalytics/routes.php` (`reports.index` gated `reports.view`, `reports.export-csv` and `reports.export-pdf` gated `reports.export`), and views `resources/views/modules/reports/index.blade.php` and `resources/views/modules/reports/pdf/operational-summary.blade.php` (depends on T041)
- [X] T043 [US5] Implement `PortalOperasionalController` in `app/Modules/PortalSantriWali/Http/Controllers/PortalOperasionalController.php` resolving linked student scope (`student.user_id === $user->id` or `student_guardians.user_id === $user->id`), denying tampered `?student=` selection with `403`, authorizing `/portal/operasional/payments/{paymentTransaction:public_id}/receipt` strictly for own/linked-child valid transactions (`403` otherwise), and serving read-only operational summary in `resources/views/modules/portal/operational.blade.php` + routes in `app/Modules/PortalSantriWali/routes.php`
- [X] T044 [P] [US5] Write Feature test `tests/Feature/ReportingPortal/ReportingExportAndPortalIdorTest.php` verifying cross-module KPI accuracy, CSV formula-injection neutralization, DomPDF report stream, role gates (`guru-ustaz`/`santri` blocked from `/reports`), multi-child `wali-santri` switching, linked receipt PDF download, and `403` anti-IDOR isolation on unrelated students

**Checkpoint**: `US5` Reporting & Analytics and Multi-Child Operational Portal pass `ReportingExportAndPortalIdorTest` independently.

---

## Phase 8: Polish & Cross-Cutting Concerns

**Purpose**: Seed realistic demo/baseline Phase 6 operational data, integrate sidebar navigation & dashboard KPI cards cleanly across all 11 roles, and run full verification.

- [X] T045 Create `database/seeders/OperationalErpBaselineSeeder.php` seeding representative fee types, student invoices/payments, Putra/Putri dormitory buildings/rooms/placements (synced to `students.current_dormitory_label`), sample attendance, leave permissions, tahfidz records, and religious activities, and register it in `database/seeders/DatabaseSeeder.php`
- [X] T046 Update `app/Support/Navigation/SidebarRegistry.php` to add permission-gated sidebar groups/items for `Keuangan Pondok` (`finance.index`), `Asrama & Kesantrian` (`dormitories.index`, `attendance.index`, `permissions.index`, `tahfidz.index`), `Laporan & Analitik` (`reports.index`), and `Portal Operasional Saya` (`portal.operational.index` scoped `roles => ['santri', 'wali-santri']`), and update `app/Modules/CoreSystem/Services/DashboardService.php` with Phase 6 operational KPIs per authorized role
- [X] T047 Run full Phase 6 verification per `quickstart.md`: `./vendor/bin/pint --test`, `php artisan migrate:fresh --seed`, `npm run build`, `php artisan test`, and route checks for `finance`, `dormitories`, `attendance`, `permissions`, `tahfidz`, `reports`, and `portal`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Starts immediately — zero dependencies.
- **Foundational (Phase 2)**: Depends on Phase 1 (provider registration) — **BLOCKS** all user stories (`US1`–`US5`).
- **User Stories (`US1`–`US4`, Priority P1)**: All depend on Foundational (Phase 2); `US1`, `US2`, `US3`, and `US4` operate on independent tables/modules and can execute in parallel once Phase 2 finishes.
- **User Story 5 (`US5`, Priority P2)**: Depends on models/tables from `US1`–`US4` (for cross-module aggregations, receipt download reuse, and unified portal queries).
- **Polish (Phase 8)**: Depends on completion of `US1`–`US5`.

### Parallel Opportunities

- **Phase 1**: `T001`–`T005` can run in parallel (separate module directories).
- **Phase 2**: `T007`–`T010` (4 migration files) can run in parallel before `T011`.
- **Phase 3 (`US1`)**: `T012`–`T017` can run in parallel, followed by `T018`–`T019`, then `T020`–`T022`.
- **Phase 4 (`US2`)**: `T023`–`T025` can run in parallel before `T026`–`T028`.
- **Phase 5 (`US3`)**: `T029`–`T031` can run in parallel before `T032`–`T034`.
- **Phase 6 (`US4`)**: `T035`–`T037` can run in parallel before `T038`–`T040`.
- **Cross-Story Parallelism**: After Phase 2, separate team members/agents can implement `US1`, `US2`, `US3`, and `US4` concurrently without file conflicts.

---

## Parallel Example: User Story 1 (`US1` — Keuangan Pondok)

```bash
# Run independent models, contract, policies, and requests together:
Task: T012 Create FeeType model in app/Modules/KeuanganPondok/Models/FeeType.php
Task: T013 Create StudentInvoice model in app/Modules/KeuanganPondok/Models/StudentInvoice.php
Task: T014 Create PaymentTransaction model in app/Modules/KeuanganPondok/Models/PaymentTransaction.php
Task: T015 Create PaymentGatewayDriverInterface & ManualCashierGatewayDriver
Task: T016 Create Finance Policies in app/Modules/KeuanganPondok/Policies/
Task: T017 Create Finance Form Requests in app/Modules/KeuanganPondok/Http/Requests/
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (`T001`–`T006`).
2. Complete Phase 2: Foundational (`T007`–`T011`).
3. Complete Phase 3: User Story 1 (`T012`–`T022` — Keuangan Pondok).
4. **STOP & VALIDATE**: Run `php artisan test --filter=Finance` to verify MVP cashiering, discounts, voids, and PDF receipts independently.

### Incremental Delivery

1. Setup + Foundational → Migrations & 17 RBAC permissions ready.
2. Add `US1` (Finance) → Test independently.
3. Add `US2` (Dormitory) → Test independently.
4. Add `US3` (Attendance & Permissions) → Test independently.
5. Add `US4` (Tahfidz & Religious Activities) → Test independently.
6. Add `US5` (Reporting & Multi-Child Portal) → Test independently.
7. Polish (`T045`–`T047`) → Seeders, `SidebarRegistry`, `DashboardService`, Pint, Vite build, full test suite.

---

## Notes

- All 10 database tables reuse Phase 1–5 foundations (`students`, `staff_members`, `education_units`, `academic_years`, `users`, `AuditLogService`, `SettingService`, `barryvdh/laravel-dompdf`) with zero new Composer or NPM packages.
- Every task includes exact file paths and field constraints from `data-model.md` so each task is immediately executable.
