# Quickstart Validation Guide: Phase 5 — Website CMS & PPDB Online

## Prerequisites

1. Run full migrations and baseline seeders (Phases 1–5):
   ```bash
   php artisan migrate:fresh --seed
   ```
2. Compile static Tailwind/Vite assets:
   ```bash
   npm run build
   ```
3. Verify public/admin routes for Website CMS & PPDB Online:
   ```bash
   php artisan route:list --path=admin/cms
   php artisan route:list --path=admin/ppdb
   php artisan route:list --path=ppdb
   ```

## Smoke Verification Scenarios

1. **Public Website & Draft Isolation (`US1`)**:
   - Visit `/`, `/profil`, `/program`, `/fasilitas`, `/berita`, `/pengumuman`, `/galeri`, `/kontak`, `/sitemap.xml` unauthenticated.
   - Sign in as `administrator-pondok`, publish updates to a CMS section & post a news article, plus create a draft article; confirm public pages show published items + SEO tags while rejecting direct access to draft slugs with `404`.
2. **Public PPDB Registration & Private Storage Security (`US2`)**:
   - Ensure an active PPDB wave exists covering today's date.
   - Open `/ppdb/daftar`, submit valid student/guardian fields + PDF/JPG documents; confirm registration receipt displays unique `registration_number` and `tracking_pin`.
   - Attempt uploading a disguised PHP script with `.jpg` extension -> rejected before storage.
   - Confirm stored PPDB documents under `storage/app/private/ppdb/documents/` cannot be fetched without committee authentication (`401`/`403`).
3. **Public Status Lookup & Revision Re-upload (`US3`)**:
   - Open `/ppdb/cek-status` with invalid PIN -> uniform rejection with zero applicant PII leaked.
   - Enter matching `registration_number` + `tracking_pin` -> verify status and committee review notes render; if status is `needs_revision`, verify document re-upload succeeds.
4. **Committee Verification, Selection & Audit Trail (`US4`)**:
   - Sign in as `admin-akademik`, open `/admin/ppdb/applicants/{id}`, download private document cleanly, update decision to `accepted`, and verify `audit_logs` entry + optimistic concurrency rejection on stale `expected_updated_at`.
5. **Deduplicated Atomic Conversion to Master Data Santri (`US5`)**:
   - Run individual/batch conversion on `accepted` applicant -> verify `Student`, `Guardian`, `student_guardians`, and `PersonDocument` created atomically.
   - Attempt converting the same applicant again or an applicant with duplicate NIK -> rejected cleanly without creating duplicate `Student` rows.

## Automated Verification

```bash
./vendor/bin/pint --test
php artisan test
```
