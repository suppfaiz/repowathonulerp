# Contracts: Phase 2 Routes, Permissions & RBAC Matrix

**Feature**: `002-phase2-master-data`  
**Auth Middleware Baseline**: Every route requires `['auth', 'verified.active', 'mfa.verified', 'force.password.change']` plus backend Laravel Policy / Gate authorization (`403 Forbidden` when denied).

---

## 1. Phase 2 Granular Permissions

Added via `RolePermissionSeeder` (or `MasterDataPermissionSeeder` invoked from it) using `syncWithoutDetaching` so existing customized role mappings remain untouched:

| Permission Slug | Module | Description |
|---|---|---|
| `education-units.view` | `master-data` | Melihat daftar unit pendidikan formal, diniyah, & tahfidz |
| `education-units.manage` | `master-data` | Menambah & mengubah unit pendidikan |
| `students.view` | `students` | Melihat direktori & profil santri (scoped untuk Wali Santri / Santri) |
| `students.create` | `students` | Menambahkan data induk santri baru |
| `students.update` | `students` | Mengubah biodata, status, & penempatan santri |
| `students.archive` | `students` | Mengarsipkan & memulihkan arsip data santri |
| `students.import` | `students` | Mengimpor data santri massal via CSV/Excel |
| `students.export` | `students` | Mengekspor daftar/biodata santri (Excel/CSV/PDF) |
| `guardians.view` | `guardians` | Melihat direktori & profil orang tua/wali santri |
| `guardians.manage` | `guardians` | Menambah, mengubah, & menautkan wali ke santri |
| `documents.view` | `documents` | Melihat & mengunduh foto/dokumen administrasi privat (scoped) |
| `documents.manage` | `documents` | Mengunggah & menghapus foto serta dokumen administrasi |
| `staff.view` | `staff` | Melihat direktori Guru / Ustaz & Pegawai |
| `staff.manage` | `staff` | Menambah, mengubah, mengarsipkan, & menautkan akun SDM |
| `staff.export` | `staff` | Mengekspor daftar SDM (Excel/CSV/PDF) |

---

## 2. Default Role Mapping for Phase 2 Permissions

| Role Slug | Phase 2 Permissions Granted by Default |
|---|---|
| `super-administrator` | All Phase 2 permissions |
| `administrator-pondok` | All Phase 2 permissions |
| `pengasuh` | `education-units.view`, `students.view`, `students.export`, `guardians.view`, `documents.view`, `staff.view`, `staff.export` |
| `kepala-sekolah` | `education-units.view`, `students.view`, `students.export`, `guardians.view`, `documents.view`, `staff.view`, `staff.export` |
| `admin-akademik` | `education-units.view`, `education-units.manage`, `students.view`, `students.create`, `students.update`, `students.archive`, `students.import`, `students.export`, `guardians.view`, `guardians.manage`, `documents.view`, `documents.manage`, `staff.view` |
| `guru-ustaz` | `education-units.view`, `students.view` *(directory read-only)*, `staff.view` *(basic directory)* |
| `wali-kelas` | `education-units.view`, `students.view`, `guardians.view`, `documents.view` |
| `bendahara` | `students.view` *(basic billing identity read-only)*, `guardians.view` |
| `pengurus-asrama` | `education-units.view`, `students.view`, `guardians.view` |
| `santri` | `students.view`, `documents.view` *(strictly scoped by Policy to `$student->user_id === $user->id`)* |
| `wali-santri` | `students.view`, `documents.view` *(strictly scoped by Policy to linked children & `is_guardian_visible` docs)* |

> **Backend Scope Rule**: `students.view` and `documents.view` allow entry into the route/controller for `wali-santri` and `santri`, while `StudentPolicy::view`, `StudentPolicy::viewPhoto`, and `PersonDocumentPolicy::download` strictly isolate records to linked children (`student_guardians` → `guardians.user_id`) or own profile (`students.user_id`). Export routes require explicit `students.export` / `staff.export` (denied to `wali-santri`, `santri`, `guru-ustaz`, `bendahara`, `pengurus-asrama`).

---

## 3. Route Contracts

### Module: `MasterDataSantri`

| Method | URI | Route Name | Policy / Ability | Purpose |
|---|---|---|---|---|
| `GET` | `/master-data/education-units` | `master-data.education-units.index` | `education-units.view` | Kelola & daftar unit pendidikan |
| `POST` | `/master-data/education-units` | `master-data.education-units.store` | `education-units.manage` | Tambah unit pendidikan |
| `PUT` | `/master-data/education-units/{educationUnit:public_id}` | `master-data.education-units.update` | `education-units.manage` | Ubah unit pendidikan |
| `GET` | `/master-data/students` | `master-data.students.index` | `students.view` | Direktori santri terpaginasi (ter-filter per peran/anak wali) |
| `GET` | `/master-data/students/create` | `master-data.students.create` | `students.create` | Form tambah santri |
| `POST` | `/master-data/students` | `master-data.students.store` | `students.create` | Simpan santri baru |
| `GET` | `/master-data/students/import` | `master-data.students.import.form` | `students.import` | Halaman impor CSV/XLSX & laporan validasi |
| `GET` | `/master-data/students/import/template` | `master-data.students.import.template` | `students.import` | Unduh templat impor CSV/XLSX resmi |
| `POST` | `/master-data/students/import` | `master-data.students.import.store` | `students.import` | Validasi & proses impor massal |
| `GET` | `/master-data/students/export` | `master-data.students.export` | `students.export` | Ekspor daftar terfilter (`format=xlsx\|csv\|pdf`) |
| `GET` | `/master-data/students/{student:public_id}` | `master-data.students.show` | `StudentPolicy@view` | Profil detail santri, relasi wali, & tab dokumen |
| `GET` | `/master-data/students/{student:public_id}/edit` | `master-data.students.edit` | `StudentPolicy@update` | Form edit santri |
| `PUT` | `/master-data/students/{student:public_id}` | `master-data.students.update` | `StudentPolicy@update` | Simpan perubahan santri (dengan `expected_updated_at`) |
| `DELETE` | `/master-data/students/{student:public_id}` | `master-data.students.archive` | `StudentPolicy@archive` | Arsipkan santri (`SoftDeletes`) |
| `POST` | `/master-data/students/{publicId}/restore` | `master-data.students.restore` | `StudentPolicy@restore` | Pulihkan santri terarsip |
| `GET` | `/master-data/students/{student:public_id}/biodata-pdf` | `master-data.students.biodata-pdf` | `StudentPolicy@exportBiodata` | Unduh Biodata Santri PDF |
| `GET` | `/master-data/students/{student:public_id}/photo` | `master-data.students.photo` | `StudentPolicy@viewPhoto` | Stream foto santri dari private storage |
| `POST` | `/master-data/students/{student:public_id}/guardians` | `master-data.students.guardians.attach` | `guardians.manage` | Tautkan wali ke santri |
| `DELETE` | `/master-data/students/{student:public_id}/guardians/{guardian:public_id}` | `master-data.students.guardians.detach` | `guardians.manage` | Lepas tautan wali dari santri |
| `GET` | `/master-data/guardians` | `master-data.guardians.index` | `guardians.view` | Direktori wali santri terpaginasi |
| `GET` | `/master-data/guardians/create` | `master-data.guardians.create` | `guardians.manage` | Form tambah wali |
| `POST` | `/master-data/guardians` | `master-data.guardians.store` | `guardians.manage` | Simpan wali baru |
| `GET` | `/master-data/guardians/{guardian:public_id}` | `master-data.guardians.show` | `GuardianPolicy@view` | Detail wali & daftar anak tertaut |
| `GET` | `/master-data/guardians/{guardian:public_id}/edit` | `master-data.guardians.edit` | `GuardianPolicy@update` | Edit wali & tautan user |
| `PUT` | `/master-data/guardians/{guardian:public_id}` | `master-data.guardians.update` | `GuardianPolicy@update` | Simpan perubahan wali |
| `DELETE` | `/master-data/guardians/{guardian:public_id}` | `master-data.guardians.destroy` | `GuardianPolicy@delete` | Arsipkan wali (diblokir jika masih ada anak aktif) |
| `POST` | `/master-data/documents/{ownerType}/{publicId}` | `master-data.documents.store` | `PersonDocumentPolicy@upload` | Unggah dokumen privat untuk `student` atau `staff` |
| `GET` | `/master-data/documents/{document:public_id}/download` | `master-data.documents.download` | `PersonDocumentPolicy@download` | Unduh/preview dokumen privat (dengan audit log) |
| `DELETE` | `/master-data/documents/{document:public_id}` | `master-data.documents.destroy` | `PersonDocumentPolicy@delete` | Hapus dokumen privat (dengan audit log) |

### Module: `MasterDataPegawai`

| Method | URI | Route Name | Policy / Ability | Purpose |
|---|---|---|---|---|
| `GET` | `/master-data/staff` | `master-data.staff.index` | `staff.view` | Direktori Guru / Ustaz & Pegawai |
| `GET` | `/master-data/staff/create` | `master-data.staff.create` | `staff.manage` | Form tambah Guru / Pegawai |
| `POST` | `/master-data/staff` | `master-data.staff.store` | `staff.manage` | Simpan Guru / Pegawai baru |
| `GET` | `/master-data/staff/export` | `master-data.staff.export` | `staff.export` | Ekspor daftar SDM terfilter (`xlsx\|csv\|pdf`) |
| `GET` | `/master-data/staff/{staffMember:public_id}` | `master-data.staff.show` | `StaffPolicy@view` | Profil detail Guru / Pegawai & dokumen |
| `GET` | `/master-data/staff/{staffMember:public_id}/edit` | `master-data.staff.edit` | `StaffPolicy@update` | Form edit Guru / Pegawai |
| `PUT` | `/master-data/staff/{staffMember:public_id}` | `master-data.staff.update` | `StaffPolicy@update` | Simpan perubahan Guru / Pegawai |
| `DELETE` | `/master-data/staff/{staffMember:public_id}` | `master-data.staff.archive` | `StaffPolicy@archive` | Nonaktifkan / arsipkan SDM |
| `GET` | `/master-data/staff/{staffMember:public_id}/photo` | `master-data.staff.photo` | `StaffPolicy@viewPhoto` | Stream foto SDM dari private storage |
