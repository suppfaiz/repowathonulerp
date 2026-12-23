# Phase 1 Data Model: Phase 6 — Operational ERP

**Feature**: `specs/006-phase6-operational-erp/spec.md`  
**Date**: 2026-11-17

## Entity Overview & Relationships

```text
KeuanganPondok:
  FeeType ──< StudentInvoice ──< PaymentTransaction
  Student (Phase 2) ──^

ManajemenAsrama:
  DormitoryBuilding ──< DormitoryRoom ──< DormitoryPlacement >── Student (Phase 2)

AbsensiPerizinan:
  Student (Phase 2) ──< StudentAttendance
  Student (Phase 2) ──< StudentPermission

TahfidzKeagamaan:
  Student (Phase 2) ──< TahfidzRecord
  EducationUnit / DormitoryBuilding ──< ReligiousActivity
```

---

## Tables & Columns

### 1. `fee_types`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `education_unit_id` (`nullable FK -> education_units.id nullOnDelete`)
- `code` (`varchar(40) unique`), `name` (`varchar(120)`)
- `billing_cycle` (`varchar(20) default 'bulanan'`) — `bulanan | semester | tahunan | sekali`
- `default_amount` (`decimal(14,2)`)
- `description` (`text nullable`)
- `is_active` (`boolean default true index`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`, `softDeletes`

### 2. `student_invoices`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `invoice_number` (`varchar(50) unique`)
- `student_id` (`FK -> students.id restrictOnDelete`)
- `fee_type_id` (`FK -> fee_types.id restrictOnDelete`)
- `academic_year_id` (`nullable FK -> academic_years.id nullOnDelete`)
- `billing_period` (`varchar(40) nullable`)
- `due_date` (`date index`)
- `gross_amount` (`decimal(14,2)`)
- `discount_amount` (`decimal(14,2) default 0`)
- `discount_note` (`varchar(200) nullable`)
- `net_amount` (`decimal(14,2)`) — `max(0, gross_amount - discount_amount)`
- `paid_amount` (`decimal(14,2) default 0`)
- `status` (`varchar(20) default 'unpaid' index`) — `unpaid | partial | paid | void`
- `external_reference` (`varchar(120) nullable unique`) — gateway-extensibility reference
- `notes` (`text nullable`), `void_reason` (`text nullable`)
- `voided_by` (`nullable FK -> users.id nullOnDelete`), `voided_at` (`timestamp nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`, `softDeletes`
- **Index**: `['student_id', 'status']`

### 3. `payment_transactions`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `receipt_number` (`varchar(50) unique`)
- `student_invoice_id` (`FK -> student_invoices.id restrictOnDelete`)
- `student_id` (`FK -> students.id restrictOnDelete`)
- `amount` (`decimal(14,2)`) — validated `> 0` and `<= invoice remaining balance`
- `payment_method` (`varchar(30) default 'tunai'`) — `tunai | transfer_manual | virtual_account | qris | gateway_other`
- `channel` (`varchar(30) default 'manual_cashier'`) — `manual_cashier | payment_gateway`
- `gateway_code` (`varchar(50) nullable`), `gateway_transaction_id` (`varchar(120) nullable unique`), `gateway_payload` (`json nullable`)
- `reference_number` (`varchar(100) nullable`)
- `paid_at` (`timestamp index`)
- `received_by` (`nullable FK -> users.id nullOnDelete`)
- `status` (`varchar(20) default 'valid' index`) — `valid | voided`
- `void_reason` (`text nullable`), `voided_by` (`nullable FK -> users.id nullOnDelete`), `voided_at` (`timestamp nullable`)
- `notes` (`text nullable`), `timestamps`

### 4. `dormitory_buildings`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `code` (`varchar(40) unique`), `name` (`varchar(120)`)
- `gender_policy` (`varchar(10)`) — `putra | putri`
- `supervisor_staff_id` (`nullable FK -> staff_members.id nullOnDelete`)
- `description` (`text nullable`), `is_active` (`boolean default true index`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`, `softDeletes`

### 5. `dormitory_rooms`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `dormitory_building_id` (`FK -> dormitory_buildings.id restrictOnDelete`)
- `code` (`varchar(40) unique`), `name` (`varchar(120)`)
- `floor` (`varchar(20) nullable`), `capacity` (`unsignedSmallInteger`)
- `musyrif_staff_id` (`nullable FK -> staff_members.id nullOnDelete`)
- `is_active` (`boolean default true index`), `notes` (`text nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`, `softDeletes`

### 6. `dormitory_placements`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `student_id` (`FK -> students.id restrictOnDelete`)
- `dormitory_room_id` (`FK -> dormitory_rooms.id restrictOnDelete`)
- `status` (`varchar(20) default 'active' index`) — `active | moved | completed`
- `started_at` (`date`), `ended_at` (`date nullable`), `notes` (`text nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`
- **Index**: `['student_id', 'status']`, `['dormitory_room_id', 'status']`

### 7. `student_attendances`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `student_id` (`FK -> students.id cascadeOnDelete`)
- `attendance_date` (`date index`)
- `session_type` (`varchar(30) default 'harian'`) — `harian | sekolah | asrama | shalat`
- `scope_key` (`varchar(60) default 'pondok'`)
- `status` (`varchar(20)`) — `hadir | sakit | izin | alpa`
- `notes` (`text nullable`), `recorded_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`
- **Unique**: `['student_id', 'attendance_date', 'session_type', 'scope_key']` (`sa_student_date_session_unique`)

### 8. `student_permissions`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `permission_number` (`varchar(40) unique`)
- `student_id` (`FK -> students.id cascadeOnDelete`)
- `permission_type` (`varchar(30)`) — `pulang | keluar_kompleks | sakit_pulang | keperluan_keluarga`
- `reason` (`text`), `destination` (`varchar(180)`)
- `pickup_person_name` (`varchar(140) nullable`), `pickup_person_phone` (`varchar(30) nullable`)
- `departure_at` (`timestamp`), `expected_return_at` (`timestamp`), `actual_returned_at` (`timestamp nullable`)
- `status` (`varchar(20) default 'pending' index`) — `pending | approved | rejected | returned`
- `is_late` (`boolean default false index`)
- `approval_notes` (`text nullable`)
- `requested_by`, `approved_by`, `return_recorded_by` (`nullable FK -> users.id nullOnDelete`)
- `approved_at` (`timestamp nullable`), `timestamps`

### 9. `tahfidz_records`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `student_id` (`FK -> students.id cascadeOnDelete`)
- `mentor_user_id` (`nullable FK -> users.id nullOnDelete`)
- `record_date` (`date index`), `record_type` (`varchar(20)`) — `ziyadah | murojaah`
- `juz_number` (`unsignedTinyInteger`) — `1..30`
- `surah_name` (`varchar(80)`)
- `ayah_start` (`unsignedSmallInteger`), `ayah_end` (`unsignedSmallInteger`) — `ayah_end >= ayah_start`
- `quality_grade` (`varchar(30)`) — `mumtaz | jayyid_jiddan | jayyid | maqbul | perlu_bimbingan`
- `notes` (`text nullable`), `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`

### 10. `religious_activities`
- `id` (`bigint PK`), `public_id` (`char(26) unique`)
- `title` (`varchar(160)`)
- `activity_type` (`varchar(40)`) — `kajian_kitab | shalat_jamaah | muhadhoroh | khataman | bakti_sosial | lainnya`
- `activity_date` (`date index`), `location` (`varchar(120) nullable`)
- `education_unit_id` (`nullable FK -> education_units.id nullOnDelete`)
- `dormitory_building_id` (`nullable FK -> dormitory_buildings.id nullOnDelete`)
- `participant_count` (`unsignedInteger default 0`)
- `summary` (`text nullable`), `recorded_by` (`nullable FK -> users.id nullOnDelete`), `timestamps`
