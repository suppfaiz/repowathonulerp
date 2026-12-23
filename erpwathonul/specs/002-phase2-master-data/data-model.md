# Data Model: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Feature**: `002-phase2-master-data`  
**Database Engine**: MySQL 8.0+ / MariaDB 10.6+ (SQLite compatible for automated tests)  
**Design Principles**: Normalized relational integrity, immutable ULID `public_id` identifiers, indexed search columns, optimistic concurrency via `updated_at`, soft deletion for historical preservation.

---

## Entity Relationship Overview

```text
users (Phase 1)
  ├── 0..1 ────< students.user_id
  ├── 0..1 ────< guardians.user_id
  └── 0..1 ────< staff_members.user_id

education_units
  ├── 1 ────< students.education_unit_id
  └── 1 ────< teachers.primary_education_unit_id

students
  ├── M:N (via student_guardians) ────> guardians
  └── 1 ────< person_documents (polymorphic: documentable)

staff_members
  ├── 0..1 ──── teachers (category: guru | guru_dan_pegawai)
  ├── 0..1 ──── employees (category: pegawai | guru_dan_pegawai)
  └── 1 ────< person_documents (polymorphic: documentable)
```

---

## Table Specifications

### 1. `education_units`
Referensi jenjang / satuan pendidikan resmi di lingkungan pondok (Formal, Diniyah, Tahfidz).

| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | Internal relational FK |
| `public_id` | `char(26)` | Unique, Not Null | Immutable ULID |
| `code` | `varchar(20)` | Unique, Not Null | e.g. `MTs`, `MA`, `MADIN`, `TAHFIDZ` |
| `name` | `varchar(120)` | Not Null | e.g. `Madrasah Tsanawiyah` |
| `category` | `varchar(20)` | Not Null, Indexed | `formal`, `diniyah`, `tahfidz` |
| `level_order` | `smallint unsigned` | Default `100` | Display sort order |
| `description` | `varchar(255)` | Nullable | Short institutional description |
| `is_active` | `boolean` | Default `true`, Indexed | Active selection flag |
| `created_at` / `updated_at` | `timestamp` | Laravel timestamps | |

---

### 2. `students`
Data induk peserta didik pondok pesantren.

| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `public_id` | `char(26)` | Unique, Not Null | Immutable internal identifier (never changes if NIS/unit changes) |
| `user_id` | `bigint unsigned` | Nullable, Unique, FK `users.id` (`null on delete`) | Optional portal account link for `Santri` |
| `education_unit_id` | `bigint unsigned` | Not Null, FK `education_units.id` (`restrict on delete`) | Current jenjang/unit |
| `nis` | `varchar(40)` | Unique, Not Null | Nomor Induk Santri (editable; active & archived uniqueness preserved) |
| `nisn` | `varchar(20)` | Nullable, Unique | Nomor Induk Siswa Nasional (nullable; unique when set) |
| `nik` | `varchar(30)` | Nullable, Indexed | NIK Kependudukan (validated numeric 16 chars if provided) |
| `full_name` | `varchar(150)` | Not Null, Indexed | Nama lengkap santri |
| `nickname` | `varchar(60)` | Nullable | Nama panggilan |
| `gender` | `char(1)` | Not Null, Indexed | `L` (Laki-laki) or `P` (Perempuan) |
| `birth_place` | `varchar(100)` | Nullable | Tempat lahir |
| `birth_date` | `date` | Not Null | Tanggal lahir |
| `child_order` | `tinyint unsigned` | Nullable | Anak ke- |
| `siblings_count` | `tinyint unsigned` | Nullable | Jumlah saudara |
| `blood_type` | `varchar(5)` | Nullable | `A`, `B`, `AB`, `O` |
| `health_notes` | `text` | Nullable | Riwayat alergi / catatan kesehatan |
| `phone` | `varchar(30)` | Nullable | Nomor HP santri bila ada |
| `email` | `varchar(190)` | Nullable | Email santri bila ada |
| `address_line` | `varchar(255)` | Nullable | Jalan / Dusun / Kampung |
| `rt_rw` | `varchar(20)` | Nullable | e.g. `002/005` |
| `village` | `varchar(100)` | Nullable | Desa / Kelurahan |
| `district` | `varchar(100)` | Nullable | Kecamatan |
| `city` | `varchar(100)` | Nullable, Indexed | Kabupaten / Kota |
| `province` | `varchar(100)` | Nullable | Provinsi |
| `postal_code` | `varchar(10)` | Nullable | Kode Pos |
| `previous_school_name` | `varchar(150)` | Nullable | Asal sekolah / madrasah |
| `previous_school_year` | `smallint unsigned` | Nullable | Tahun lulus asal |
| `previous_certificate_number` | `varchar(80)` | Nullable | Nomor ijazah / SKHUN sebelumnya |
| `entry_year` | `smallint unsigned` | Not Null, Indexed | Tahun masuk pondok (e.g. `2026`) |
| `entry_date` | `date` | Nullable | Tanggal mulai masuk |
| `status` | `varchar(20)` | Not Null, Default `'aktif'`, Indexed | `aktif`, `cuti`, `lulus`, `pindah`, `keluar` |
| `status_changed_at` | `timestamp` | Nullable | Last status transition timestamp |
| `current_class_label` | `varchar(80)` | Nullable | Summary class label until Phase 3 full enrollment |
| `current_dormitory_label` | `varchar(80)` | Nullable | Summary dormitory/room label until Phase 6 module |
| `photo_path` | `varchar(255)` | Nullable | Private disk path (`students/photos/...`) |
| `notes` | `text` | Nullable | Catatan administrasi umum |
| `created_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `updated_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `created_at` / `updated_at` / `deleted_at` | `timestamp` | Laravel timestamps + `SoftDeletes` | Archival keeps historical data intact |

**Composite Indexes**:
- `(status, entry_year)`
- `(education_unit_id, status)`
- `(gender, status)`

---

### 3. `guardians`
Data orang tua / wali santri dengan dukungan satu wali untuk banyak santri.

| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `public_id` | `char(26)` | Unique, Not Null | Immutable ULID |
| `user_id` | `bigint unsigned` | Nullable, Unique, FK `users.id` (`null on delete`) | Optional login link for `Wali Santri` role |
| `full_name` | `varchar(150)` | Not Null, Indexed | Nama lengkap wali |
| `nik` | `varchar(30)` | Nullable, Indexed | NIK KTP Wali |
| `gender` | `char(1)` | Nullable | `L` / `P` |
| `phone` | `varchar(30)` | Not Null, Indexed | Nomor HP / WhatsApp utama |
| `alternate_phone` | `varchar(30)` | Nullable | Nomor cadangan |
| `email` | `varchar(190)` | Nullable, Indexed | Email kontak |
| `occupation` | `varchar(100)` | Nullable | Pekerjaan |
| `education_level` | `varchar(60)` | Nullable | Pendidikan terakhir |
| `monthly_income_range` | `varchar(60)` | Nullable | Rentang penghasilan (opsional administrasi/beasiswa) |
| `address_line` | `varchar(255)` | Nullable | |
| `city` | `varchar(100)` | Nullable | |
| `province` | `varchar(100)` | Nullable | |
| `postal_code` | `varchar(10)` | Nullable | |
| `is_active` | `boolean` | Default `true`, Indexed | |
| `notes` | `text` | Nullable | |
| `created_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `updated_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `created_at` / `updated_at` / `deleted_at` | `timestamp` | Laravel timestamps + `SoftDeletes` | |

---

### 4. `student_guardians`
Tabel pivot many-to-many Santri ↔ Wali Santri.

| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `student_id` | `bigint unsigned` | Not Null, FK `students.id` (`cascade on delete`) | |
| `guardian_id` | `bigint unsigned` | Not Null, FK `guardians.id` (`cascade on delete`) | |
| `relationship_type` | `varchar(20)` | Not Null | `ayah`, `ibu`, `wali` |
| `is_primary_contact` | `boolean` | Default `false` | Kontak utama untuk anak ini |
| `is_financial_responsible` | `boolean` | Default `false` | Penanggung biaya/administrasi |
| `lives_with_guardian` | `boolean` | Default `true` | |
| `created_at` / `updated_at` | `timestamp` | | |

**Unique Constraint**: `(student_id, guardian_id, relationship_type)` (atau `(student_id, guardian_id)` — satu wali memiliki satu entri relasi per santri agar bersih dan tidak ambigu). Let's use **Unique `(student_id, guardian_id)`** + `relationship_type`.

---

### 5. `staff_members`, `teachers`, and `employees`

#### 5a. `staff_members` (Shared SDM Identity)
| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `public_id` | `char(26)` | Unique, Not Null | Immutable ULID |
| `user_id` | `bigint unsigned` | Nullable, Unique, FK `users.id` (`null on delete`) | Optional login link (`Guru / Ustaz`, `Wali Kelas`, `Bendahara`, etc.) |
| `employee_number` | `varchar(40)` | Nullable, Unique | NIY / NIP yayasan/pondok |
| `full_name` | `varchar(150)` | Not Null, Indexed | Nama lengkap beserta gelar bila perlu |
| `gender` | `char(1)` | Not Null, Indexed | `L` / `P` |
| `birth_place` | `varchar(100)` | Nullable | |
| `birth_date` | `date` | Nullable | |
| `nik` | `varchar(30)` | Nullable, Indexed | |
| `phone` | `varchar(30)` | Nullable, Indexed | |
| `email` | `varchar(190)` | Nullable, Indexed | |
| `address` | `text` | Nullable | |
| `last_education` | `varchar(100)` | Nullable | Pendidikan terakhir (S1, S2, Lc., Aliyah, Ma'had Aly) |
| `major_field` | `varchar(120)` | Nullable | Jurusan / bidang keilmuan |
| `personnel_category` | `varchar(30)` | Not Null, Indexed | `guru`, `pegawai`, `guru_dan_pegawai` |
| `employment_status` | `varchar(30)` | Not Null, Default `'tetap'`, Indexed | `tetap`, `kontrak`, `honorer`, `mengabdi`, `nonaktif` |
| `join_date` | `date` | Nullable | Tanggal mulai bertugas |
| `photo_path` | `varchar(255)` | Nullable | Private disk path (`staff/photos/...`) |
| `notes` | `text` | Nullable | |
| `created_by` / `updated_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `created_at` / `updated_at` / `deleted_at` | `timestamp` | Laravel timestamps + `SoftDeletes` | |

#### 5b. `teachers` (Guru / Ustaz Extension Profile)
| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | Referenced by Phase 3 `teaching_assignments.teacher_id` |
| `staff_member_id` | `bigint unsigned` | Unique, Not Null, FK `staff_members.id` (`cascade on delete`) | 1-to-1 with base SDM |
| `primary_education_unit_id` | `bigint unsigned` | Nullable, FK `education_units.id` (`null on delete`) | Home unit (Formal/Diniyah/Tahfidz) |
| `nuptk` | `varchar(30)` | Nullable, Unique | NUPTK / PegID Kemenag |
| `teaching_specialty` | `varchar(150)` | Nullable | Bidang ajar utama (e.g., Nahwu & Sharaf, Matematika) |
| `certification_status` | `varchar(40)` | Nullable | `belum`, `sudah_serdik`, `inpassing` |
| `is_tahfidz_mentor` | `boolean` | Default `false` | Penanda pembimbing tahfidz |
| `created_at` / `updated_at` | `timestamp` | | |

#### 5c. `employees` (Pegawai / Tenaga Kependidikan Extension Profile)
| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `staff_member_id` | `bigint unsigned` | Unique, Not Null, FK `staff_members.id` (`cascade on delete`) | 1-to-1 with base SDM |
| `department` | `varchar(100)` | Nullable, Indexed | Unit kerja (`Tata Usaha`, `Keuangan`, `Kesantrian`, `Sarpras`, `IT`) |
| `position_title` | `varchar(120)` | Nullable | Jabatan struktural/fungsional |
| `work_shift` | `varchar(40)` | Nullable | `reguler`, `asrama_penuh`, `paruh_waktu` |
| `created_at` / `updated_at` | `timestamp` | | |

---

### 6. `person_documents`
Metadata dokumen administrasi privat milik `Student` maupun `StaffMember`.

| Column | Type | Constraints & Defaults | Notes |
|---|---|---|---|
| `id` | `bigint unsigned` | PK, Auto Increment | |
| `public_id` | `char(26)` | Unique, Not Null | Immutable ULID |
| `documentable_type` | `varchar(120)` | Not Null | `Student` or `StaffMember` class/morph key |
| `documentable_id` | `bigint unsigned` | Not Null | Parent record ID |
| `category` | `varchar(40)` | Not Null, Indexed | `kk`, `akta_kelahiran`, `ijazah`, `ktp_wali`, `surat_kesehatan`, `sk_pegawai`, `sertifikat`, `lainnya` |
| `title` | `varchar(150)` | Not Null | Nama/label dokumen |
| `document_number` | `varchar(80)` | Nullable | Nomor surat / dokumen resmi |
| `file_path` | `varchar(255)` | Not Null | Private disk path (`documents/...`) |
| `original_filename` | `varchar(255)` | Not Null | Sanitized display filename |
| `mime_type` | `varchar(100)` | Not Null | Verified MIME (`application/pdf`, `image/png`, etc.) |
| `file_size_bytes` | `bigint unsigned` | Not Null | |
| `is_guardian_visible` | `boolean` | Default `false` | Controls whether linked `Wali Santri` can view/download |
| `issued_at` / `expires_at` | `date` | Nullable | |
| `uploaded_by` | `bigint unsigned` | Nullable, FK `users.id` (`null on delete`) | |
| `created_at` / `updated_at` | `timestamp` | | |

**Composite Index**: `(documentable_type, documentable_id, category)`

---

## Validation & State Transition Rules

1. **Student Status Transitions**: Valid statuses are `aktif`, `cuti`, `lulus`, `pindah`, `keluar`. All status updates record `status_changed_at` and write an `audit_logs` entry capturing old and new status.
2. **Archival (`SoftDeletes`) vs Permanent Removal**: Deleting a student/guardian/staff member via UI triggers `softDelete` (`Archive`) rather than physical SQL delete. Guardian archival/deletion is blocked if the guardian is still linked to active (`deleted_at IS NULL`) students.
3. **Immutable `public_id`**: Automatically generated via `Str::ulid()` in model `creating` hook; guarded from mass assignment and never overwritten during updates.
4. **Optimistic Concurrency**: Update requests submit `expected_updated_at`; services compare against current `updated_at->toIso8601String()` inside transaction and reject stale writes (`ConflictHttpException` / validation redirect with toast error).
