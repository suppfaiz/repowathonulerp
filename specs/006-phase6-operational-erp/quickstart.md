# Quickstart Validation Guide: Phase 6 — Operational ERP

## Prerequisites

1. Run full migrations and seeders (Phases 1–6):
   ```bash
   php artisan migrate:fresh --seed
   ```
2. Build static frontend assets:
   ```bash
   npm run build
   ```
3. Verify Phase 6 routes:
   ```bash
   php artisan route:list --path=finance
   php artisan route:list --path=dormitories
   php artisan route:list --path=attendance
   php artisan route:list --path=permissions
   php artisan route:list --path=tahfidz
   php artisan route:list --path=reports
   php artisan route:list --path=portal
   ```

## Smoke Verification Scenarios

1. **Finance Cashiering, Discounts & PDF Receipt (`US1`)**:
   - Sign in as `bendahara`, open `/finance`, create a fee type, issue a student invoice with scholarship discount, record partial manual payment, settle remaining balance, verify status `paid`, void/cancel safety check, and stream PDF receipt.
2. **Dormitory Gender & Capacity Enforcement (`US2`)**:
   - Sign in as `pengurus-asrama`, open `/dormitories`, create Putra/Putri buildings and rooms, verify gender mismatch and capacity overflow reject cleanly, and confirm valid placement syncs `students.current_dormitory_label`.
3. **Attendance Deduplication & Permission Late Return (`US3`)**:
   - Record class/dormitory attendance on `/attendance`, verify duplicate `(student, date, session, scope)` updates cleanly instead of inserting duplicate rows; approve a permission on `/permissions` and record return past `expected_return_at` confirming `is_late = true`.
4. **Tahfidz & Religious Activities (`US4`)**:
   - Sign in as `guru-ustaz` / `pengurus-asrama`, record `ziyadah` and `murojaah` hafalan on `/tahfidz` plus a religious activity log, and confirm cumulative progress & audit trail.
5. **Cross-Module Reporting & Anti-IDOR Portal (`US5`)**:
   - Sign in as `pengasuh` / `administrator-pondok`, open `/reports` and download CSV & PDF summaries; sign in as multi-child `wali-santri` on `/portal/operasional` and verify strictly linked children's invoices/receipts/rooms/permissions/tahfidz load while `403` denies unlinked students.

## Automated Verification

```bash
./vendor/bin/pint --test
php artisan test
```
