# Quickstart Validation Guide: Phase 4 — Modul Rapor Online

## Prerequisites

1. Phase 1–3 migrations and baseline seeders executed:
   ```bash
   php artisan migrate:fresh --seed
   ```
2. Vite assets built locally:
   ```bash
   npm run build
   ```
3. Verify Phase 4 routes registered cleanly:
   ```bash
   php artisan route:list --path=report-cards
   php artisan route:list --path=verify
   ```

## Smoke Verification Scenarios

1. **Grading Scheme Weight Sum (`US1`)**:
   - Sign in as `admin-akademik`, open `/report-cards/schemes`.
   - Verify attempting to activate a scheme with component weights summing to 90% fails validation cleanly.
   - Configure components totaling 100% and non-overlapping predicates (`A/B/C/D`), then activate.
2. **Teacher Assignment-Scoped Grade Entry (`US2`)**:
   - Sign in as `guru-ustaz`, open `/report-cards/grading`.
   - Confirm only assigned `(classroom, subject)` pairs appear.
   - Enter scores `0–100` for active students, verify automatic weighted `final_score` & predicate calculation, submit scores, and confirm `audit_logs` records created.
3. **Strict Workflow & Audited Post-Finalization Revision (`US3`)**:
   - Attempt skipping directly from `draft` to `finalize` and confirm rejection.
   - As `wali-kelas`, enter homeroom attendance/notes and mark `verified`.
   - As `kepala-sekolah`, `approve` -> `finalize` (mints QR token & locks scores) -> `publish`.
   - Confirm regular teacher grade entry now rejects modifications, then execute an audited revision (`report-cards.revise`) with mandatory reason and confirm `revision_number` increments and `report_card_revisions` + `audit_logs` store old/new values.
4. **Chunked PDF Batch & Public QR Verification (`US4`)**:
   - Start a batch PDF export on `/report-cards/batches`, process chunks until `completed`, and download the resulting `.zip` archive containing individual student PDFs.
   - Visit `/verify/report-card/{token}` unauthenticated and confirm it shows validity metadata only (no subject scores or guardian contacts).
5. **Multi-Child Student & Guardian Portal (`US5`)**:
   - Sign in as `wali-santri` with two linked children (one `published`, one `finalized` unpublished) and confirm `/report-cards/my` renders and downloads PDFs ONLY for the `published` child while returning `403` on direct access to unpublished or unlinked students.

## Automated Verification

```bash
./vendor/bin/pint --test
php artisan test
```
