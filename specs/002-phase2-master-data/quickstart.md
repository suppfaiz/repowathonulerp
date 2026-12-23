# Quickstart Validation Guide: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Feature**: `002-phase2-master-data`  
**References**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/spec.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/contracts/routes-and-permissions.md), [import-export-spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/002-phase2-master-data/contracts/import-export-spec.md)

---

## 1. Prerequisites & Setup

```bash
composer install
npm install
npm run build
php artisan migrate:fresh --seed
```

Ensure `database/seeders/DatabaseSeeder` seeds:
- Phase 1 roles (`11` institutional roles), settings, and `superadmin` (set `SEED_ADMIN_PASSWORD` in `.env` before seeding)
- Phase 2 permissions (`MasterDataPermissionSeeder`) attached cleanly to corresponding roles
- Default `EducationUnitSeeder` units (`MI/SD`, `MTs/SMP`, `MA/SMA`, `MADIN`, `TAHFIDZ`)

---

## 2. Automated Verification Commands

```bash
# PSR-12 coding standard check
./vendor/bin/pint --test

# Full Unit & Feature test suite (Phase 1 + Phase 2)
php artisan test

# Focused Phase 2 suites
php artisan test tests/Feature/MasterDataSantri tests/Feature/MasterDataPegawai
```

Expected: `0` failures, `0` skipped assertions, Pint exits `0`, Vite build succeeds cleanly.

---

## 3. End-to-End Smoke Validation Scenarios

1. **Education Units & Student CRUD with Immutable `public_id`**
   - Sign in as `Admin Akademik` or `Super Administrator`.
   - Open `/master-data/education-units` and verify seeded units (`MTs`, `MA`, `MADIN`, `TAHFIDZ`).
   - Open `/master-data/students/create`, create a student (`NIS: 2026001`, unit `MTs`, status `aktif`), verify `public_id` is generated.
   - Edit the student's `NIS` to `2026999` and change unit to `MA`: confirm `public_id` stays unchanged and `audit_logs` records both old and new values.
   - Archive and restore the student; confirm status and historical records remain intact.

2. **Multi-Child Guardian Linking & Strict Anti-IDOR Isolation**
   - Create a `Guardian` linked to two students (`Anak A` as `ayah`, primary contact; `Anak B` as `wali`) and attach a `Wali Santri` user account.
   - Sign in as that `Wali Santri` user:
     - `/master-data/students` shows only `Anak A` and `Anak B`.
     - Direct navigation to a third unrelated student's `/master-data/students/{public_id}` or photo/document URL returns `403 Forbidden`.

3. **Private Photo & Document Uploads + Magic-Byte Rejection**
   - Upload a valid PNG student photo and a valid PDF KK document (`is_guardian_visible = true`).
   - Rename a PHP/text script to `fake.png` and `fake.pdf` and upload -> both are rejected by MIME/content validation.
   - Log out and hit `/master-data/students/{public_id}/photo` or `/master-data/documents/{doc_id}/download` -> redirected to login; download by authorized admin records an audit log entry.

4. **Teacher / Staff Profiles & Optional User Account Linking**
   - Open `/master-data/staff/create`, create a dual-role `guru_dan_pegawai` profile linked to a `Guru / Ustaz` user account.
   - Attempt to link the same `user_id` to a second staff profile -> rejected by validation.
   - Filter `/master-data/staff` by category and employment status.

5. **Bulk CSV/XLSX Import, Filtered Export, & Biodata PDF**
   - Download template from `/master-data/students/import/template`.
   - Upload a file with one invalid row (duplicate NIS or unknown unit code) -> verify detailed per-row error message and zero partial inserts.
   - Fix the file and re-upload -> verify atomic import success + `students.imported` audit entry.
   - Export filtered students (`xlsx`, `csv`, `pdf`) and open `/master-data/students/{public_id}/biodata-pdf` -> confirm valid outputs, formula sanitization, `403` for unauthorized roles (`guru-ustaz`, `wali-santri`), and `students.exported` audit log entries.
