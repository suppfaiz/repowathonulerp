# Quickstart Validation Guide: Phase 3 — Modul Akademik Pesantren

**Feature**: `003-phase3-academic`

---

## 1. Setup & Seed Verification

```bash
php artisan migrate:fresh --seed
npm run build
php artisan route:list --path=academic
```

Expected:
- All Phase 1, Phase 2, and Phase 3 migrations succeed on a clean database.
- `AcademicPermissionSeeder` seeds all 14 academic permissions across the 11 institutional roles.
- Static routes (`/academic/classrooms/create`, `/academic/schedules/pdf`) precede parameterized `{classroom}` / `{assignment}` routes.

---

## 2. End-to-End Smoke Scenarios

### Scenario 1: Single-Active Academic Year & Semester + Formal/Diniyah Subjects (US1)
1. Sign in as `superadmin` (or `admin-akademik`) and navigate to `/academic/calendar`.
2. Create Academic Year `2025/2026` with Semesters `Ganjil` & `Genap`, activate `2025/2026` -> `Genap`.
3. Create Academic Year `2026/2027` with `Ganjil`, click Activate on `2026/2027` -> `Ganjil`.
4. Verify `2025/2026` and its `Genap` semester automatically flip to inactive (`is_active = false`), leaving strictly 1 active year and 1 active semester.
5. Navigate to `/academic/curricula`, create Curriculum & Subjects for `MTs` (`formal`) and `MADIN` (`diniyah`).

### Scenario 2: Classrooms & Phase 2 Teacher Assignments (US2)
1. Open `/academic/classrooms/create`, create `VII-A` under `MTs` for `2026/2027` (`capacity = 30`, `gender_policy = putra`), select an active `Guru / Ustaz` as `Wali Kelas`.
2. Assign subjects on the classroom detail page (`/academic/classrooms/{public_id}`), verifying non-teaching `pegawai_tendik` or inactive staff cannot be assigned.

### Scenario 3: Timetable Conflict Detection & PDF Export (US3)
1. On `/academic/schedules`, assign Ustadz A in `VII-A` on `Senin 07:30–09:00` (`Semester Ganjil`).
2. Attempt to assign Ustadz A to `VIII-B` on `Senin 08:30–10:00` -> blocked with explicit teacher overlap message.
3. Attempt to assign Ustadz B to `VII-A` on `Senin 08:00–09:30` -> blocked with explicit classroom overlap message.
4. Click **Unduh Jadwal PDF** (`/academic/schedules/pdf`) and confirm `%PDF-` response downloads cleanly.

### Scenario 4: Dual-Track Student Placement & Anti-IDOR Isolation (US4)
1. Place Student X (`aktif`, Putra) into both `MTs VII-A` and `MADIN Ula 1` in `2026/2027`.
2. Confirm Student X cannot be placed into a second `MTs` class in `2026/2027` (`active_track_key` guard), and confirm `students.current_class_label` syncs from the formal `MTs VII-A` placement.
3. Sign in as Student X's `Wali Santri`, open `/academic/my` and confirm only Student X's placement and schedule appear; attempting `/academic/classrooms` or another family's records returns `403`.

### Scenario 5: Atomic Class Transfer, Promotion & Graduation (US5)
1. Transfer Student Y from `VII-A` to `VII-B` -> previous enrollment closes as `pindah_kelas`, new `aktif` enrollment starts in `VII-B`.
2. Execute **Kenaikan Kelas Massal** (`/academic/progression`) from `2025/2026` to `2026/2027` with mix of `naik_kelas` and `tinggal_kelas`, plus **Kelulusan Massal** for final-year class `IX-A` -> verify atomic history preservation, `students.status = 'lulus'`, and `audit_logs` entries.

---

## 3. Quality Gates Before Next Phase

```bash
./vendor/bin/pint --test
php artisan test
```

All Phase 1, Phase 2, and Phase 3 tests MUST pass (`0` failures, `0` skipped tests).
