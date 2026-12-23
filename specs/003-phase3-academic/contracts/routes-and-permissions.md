# Contracts: Phase 3 Permissions, Policies & Routes

**Feature**: `003-phase3-academic`

---

## 1. Phase 3 Granular Permissions (`AcademicPermissionSeeder`)

All 12 permissions are seeded idempotently via `syncWithoutDetaching` in `AcademicPermissionSeeder` and wired into `DatabaseSeeder`:

1. `academic-calendar.view` — Melihat tahun ajaran & semester
2. `academic-calendar.manage` — Membuat, mengaktifkan, & mengubah tahun ajaran / semester
3. `curricula.view` — Melihat kurikulum & daftar mata pelajaran
4. `curricula.manage` — Mengelola kurikulum & mata pelajaran formal/diniyah/tahfidz
5. `classrooms.view` — Melihat daftar & detail kelas/rombel sesuai cakupan peran
6. `classrooms.manage` — Membuka kelas/rombel & menetapkan wali kelas aktif
7. `teaching-assignments.view` — Melihat penugasan guru mengajar
8. `teaching-assignments.manage` — Menugaskan guru/ustaz ke mata pelajaran & rombel
9. `schedules.view` — Melihat jadwal pelajaran sesuai cakupan peran
10. `schedules.manage` — Menyusun & memperbarui jadwal pelajaran (deteksi bentrok)
11. `schedules.export` — Mencetak/mengunduh jadwal pelajaran PDF
12. `enrollments.view` — Melihat penempatan & riwayat kelas santri sesuai cakupan peran
13. `enrollments.manage` — Menempatkan & memindahkan kelas santri
14. `academic-progression.execute` — Menjalankan kenaikan kelas & kelulusan massal

---

## 2. Role Permission Matrix (11 Institutional Roles)

| Role | Phase 3 Permissions |
|---|---|
| `super-administrator` | All 14 academic permissions |
| `administrator-pondok` | All 14 academic permissions |
| `pengasuh` | `*.view`, `schedules.export` (read-only pondok-wide oversight) |
| `kepala-sekolah` | All `*.view`, `curricula.manage`, `classrooms.manage`, `teaching-assignments.manage`, `schedules.export`, `academic-progression.execute` |
| `admin-akademik` | All 14 academic permissions |
| `guru-ustaz` | `academic-calendar.view`, `curricula.view`, `classrooms.view`, `teaching-assignments.view`, `schedules.view`, `schedules.export`, `enrollments.view` *(scoped strictly to assigned classes/subjects in Policies & Queries)* |
| `wali-kelas` | `academic-calendar.view`, `curricula.view`, `classrooms.view`, `teaching-assignments.view`, `schedules.view`, `schedules.export`, `enrollments.view` *(scoped strictly to homeroom/assigned classes)* |
| `pengurus-asrama` | `academic-calendar.view`, `classrooms.view`, `schedules.view`, `enrollments.view` |
| `bendahara` | `academic-calendar.view` *(read-only reference for active academic year only)* |
| `santri` | `academic-calendar.view`, `schedules.view`, `enrollments.view` *(anti-IDOR: own placement & class schedule only)* |
| `wali-santri` | `academic-calendar.view`, `schedules.view`, `enrollments.view` *(anti-IDOR: linked children's placement & class schedule only)* |

---

## 3. Route Contracts (`Module: ManajemenAkademik`)

All routes reside behind `['web', 'auth', 'verified.active', 'mfa.verified', 'force.password.change']`.

| Method | URI | Route Name | Authorization | Purpose |
|---|---|---|---|---|
| `GET` | `/academic/calendar` | `academic.calendar.index` | `academic-calendar.view` | Kelola Tahun Ajaran & Semester |
| `POST` | `/academic/years` | `academic.years.store` | `academic-calendar.manage` | Buat Tahun Ajaran baru |
| `PUT` | `/academic/years/{academicYear:public_id}` | `academic.years.update` | `academic-calendar.manage` | Ubah Tahun Ajaran |
| `POST` | `/academic/years/{academicYear:public_id}/activate` | `academic.years.activate` | `academic-calendar.manage` | Aktifkan tepat 1 Tahun Ajaran |
| `POST` | `/academic/semesters` | `academic.semesters.store` | `academic-calendar.manage` | Buat Semester (Ganjil/Genap) |
| `POST` | `/academic/semesters/{semester:public_id}/activate` | `academic.semesters.activate` | `academic-calendar.manage` | Aktifkan tepat 1 Semester |
| `GET` | `/academic/curricula` | `academic.curricula.index` | `curricula.view` | Kelola Kurikulum & Mata Pelajaran |
| `POST` | `/academic/curricula` | `academic.curricula.store` | `curricula.manage` | Tambah Kurikulum |
| `POST` | `/academic/subjects` | `academic.subjects.store` | `curricula.manage` | Tambah Mata Pelajaran |
| `PUT` | `/academic/subjects/{subject:public_id}` | `academic.subjects.update` | `curricula.manage` | Ubah Mata Pelajaran |
| `GET` | `/academic/classrooms` | `academic.classrooms.index` | `ClassroomPolicy@viewAny` | Direktori Rombel terpaginasi |
| `GET` | `/academic/classrooms/create` | `academic.classrooms.create` | `ClassroomPolicy@create` | Form buka kelas baru |
| `POST` | `/academic/classrooms` | `academic.classrooms.store` | `ClassroomPolicy@create` | Simpan kelas & wali kelas |
| `GET` | `/academic/classrooms/{classroom:public_id}` | `academic.classrooms.show` | `ClassroomPolicy@view` | Detail Rombel, Pengajar, Jadwal & Santri |
| `GET` | `/academic/classrooms/{classroom:public_id}/edit` | `academic.classrooms.edit` | `ClassroomPolicy@update` | Form ubah Rombel & Wali Kelas |
| `PUT` | `/academic/classrooms/{classroom:public_id}` | `academic.classrooms.update` | `ClassroomPolicy@update` | Simpan perubahan Rombel |
| `POST` | `/academic/classrooms/{classroom:public_id}/assignments` | `academic.assignments.store` | `teaching-assignments.manage` | Tambah Penugasan Guru Mengajar |
| `DELETE` | `/academic/assignments/{assignment:public_id}` | `academic.assignments.destroy` | `teaching-assignments.manage` | Hapus Penugasan Mengajar (jika belum ada nilai) |
| `POST` | `/academic/classrooms/{classroom:public_id}/enrollments` | `academic.enrollments.store` | `enrollments.manage` | Tempatkan santri (satuan/massal) ke kelas |
| `POST` | `/academic/enrollments/{enrollment:public_id}/transfer` | `academic.enrollments.transfer` | `enrollments.manage` | Pindah kelas tengah semester |
| `GET` | `/academic/schedules` | `academic.schedules.index` | `SchedulePolicy@viewAny` | Board Jadwal per Kelas / Guru |
| `POST` | `/academic/schedules` | `academic.schedules.store` | `SchedulePolicy@create` | Tambah slot jadwal (deteksi bentrok) |
| `PUT` | `/academic/schedules/{scheduleSlot:public_id}` | `academic.schedules.update` | `SchedulePolicy@update` | Ubah slot jadwal (deteksi bentrok) |
| `DELETE` | `/academic/schedules/{scheduleSlot:public_id}` | `academic.schedules.destroy` | `SchedulePolicy@delete` | Hapus slot jadwal |
| `GET` | `/academic/schedules/pdf` | `academic.schedules.pdf` | `SchedulePolicy@export` | Unduh PDF Jadwal per Kelas atau Guru |
| `GET` | `/academic/progression` | `academic.progression.index` | `academic-progression.execute` | Antarmuka Kenaikan Kelas & Kelulusan Massal |
| `POST` | `/academic/progression/promote` | `academic.progression.promote` | `academic-progression.execute` | Eksekusi Kenaikan Kelas / Tinggal Kelas Massal |
| `POST` | `/academic/progression/graduate` | `academic.progression.graduate` | `academic-progression.execute` | Eksekusi Kelulusan Massal |
| `GET` | `/academic/my` | `academic.my` | `enrollments.view` / `schedules.view` | Portal Akademik & Jadwal Anak (`Wali Santri` / `Santri`) |

*Routing Precedence Rule*: Static subpaths (`/academic/classrooms/create`, `/academic/schedules/pdf`) MUST be registered BEFORE `{classroom:public_id}` or parameterized wildcards.
