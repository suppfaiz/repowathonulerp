# Phase 0 Research: Phase 5 — Website CMS & PPDB Online

**Feature**: `specs/005-phase5-website-ppdb/spec.md`  
**Date**: 2026-11-17

## 1. Dual-Module Separation Within the Modular Monolith

- **Decision**: Implement Phase 5 across two clean modules matching Constitution Principle II's 14-module map: `App\Modules\WebsiteCms` (`WebsiteCmsServiceProvider`, module #2 Website CMS) and `App\Modules\PpdbOnline` (`PpdbOnlineServiceProvider`, module #7 PPDB Online), sharing a lightweight responsive public web layout (`resources/views/components/layouts/public.blade.php`) aligned with Deep Navy `#142B4B` branding.
- **Rationale**: Keeps public editorial CMS publishing completely decoupled from sensitive minor admissions workflows and Phase 2 student/guardian creation boundaries.
- **Alternatives considered**: Combining CMS and PPDB into one monolith module — rejected because Constitution Principle II designates Website CMS (#2) and PPDB Online (#7) as separate modules.

## 2. Public Website Entry & Existing Root Redirect Handling

- **Decision**: Serve the Pondokan public landing page on `GET /` (`cms.public.home`) so visitors land directly on the pesantren homepage with SEO metadata, featured articles, announcements, gallery preview, active PPDB callout, and an explicit `"Portal ERP / Masuk"` header CTA linking to `/login` (or `/dashboard` when authenticated). Update `tests/Feature/ExampleTest.php` to verify `/` renders the public website cleanly while authenticated admin/portal routes remain protected behind `auth` + `verified.active`.
- **Rationale**: A real pesantren Website CMS must live at the domain root (`/`) for SEO indexing and guardian accessibility.
- **Alternatives considered**: Hosting the public website under `/site` while keeping `/` as a `/login` redirect — rejected as unnatural and poor for public SEO.

## 3. Public CMS Media vs Private PPDB Document Isolation

- **Decision**: Reuse `App\Modules\SystemSettingsAudit\Services\PrivateStorageService` (strict `finfo(FILEINFO_MIME_TYPE)` content sniffing, `@getimagesize()` image verification, `%PDF-` header check) for all uploads across both modules:
  - **Public CMS Media**: Stored under `storage/app/private/cms/media/` and streamed cleanly via `CmsMediaController` (`/cms-media/{path}` validating safe prefix + no path traversal) so public images load reliably on shared hosting cPanel without requiring `php artisan storage:link` symlinks or allowing unvalidated arbitrary `public/` uploads.
  - **Private PPDB Applicant Documents**: Stored under `storage/app/private/ppdb/documents/` (NEVER reachable via any unauthenticated route) and served exclusively via authorized `PpdbCommitteeController@downloadDocument` with `Content-Security-Policy: default-src 'none'; sandbox` and `X-Content-Type-Options: nosniff`.
- **Rationale**: Eliminates cPanel symlink issues for CMS images while honoring Constitution Principle III's strict prohibition against storing minor/family documents in `public/`.
- **Alternatives considered**: Putting CMS images directly in `public/uploads/` — rejected to guarantee every upload passes `PrivateStorageService` validation and uniform cPanel deployment permissions.

## 4. Public PPDB Anti-Spam, Anti-Enumeration & Private Document Revisions

- **Decision**:
  - Protect public registration submission (`POST /ppdb/daftar`) and tracking checks (`POST /ppdb/cek-status`) with route `throttle` middleware plus a hidden form honeypot field (`website_hp`) and per-request active-wave server verification.
  - Generate an uppercase sequential registration number (`PPDB-YYYY-NNNNN`) and a 6-character tracking PIN shown once upon submission and stored hashed (`Hash::make($pin)`) in `ppdb_applicants.tracking_pin_hash` (with an optional verification fallback on exact `registration_number + tracking_pin`).
  - On successful tracking verification, store only the tracked `applicant.public_id` in session so applicants with `needs_revision` status can upload replacement documents securely without exposing open file-upload endpoints keyed solely by guessable IDs.
- **Rationale**: Prevents brute-force applicant enumeration and unauthorized PII leakage while keeping public registration frictionless without requiring pre-admission user accounts.
- **Alternatives considered**: Public lookup using registration number alone — rejected due to sequential enumeration risk exposing minor applicants' status/notes.

## 5. Idempotent Atomic Conversion to Phase 2 Master Data Santri

- **Decision**: Execute `PpdbConversionService::convertApplicant(PpdbApplicant $applicant, User $actor)` inside `DB::transaction()` with `lockForUpdate()`:
  1. Require `$applicant->status === 'accepted'` AND `$applicant->converted_student_id === null` (rejecting already-converted or non-accepted applicants cleanly).
  2. Check NIK uniqueness (`Student::withTrashed()->where('nik', $applicant->nik)->exists()` when NIK is present) to prevent duplicate student profiles.
  3. Generate sequential unique NIS (`{$entryYear}{$unitPad}{$seq}`), create the `Student` record (`status = 'aktif'`, copying `pas_foto` safely to `students/photos` if present).
  4. Resolve existing `Guardian` by matching `nik` or normalized `phone`, or create a new `Guardian` record (`is_active = true`) so siblings sharing the same guardian link cleanly to the same `Guardian` record without duplication, then attach `student_guardians` pivot.
  5. Copy verified `PpdbApplicantDocument` files cleanly into `students/documents` and create corresponding `PersonDocument` rows owned by `Student` (`documentable_type = Student::class`).
  6. Update `ppdb_applicants.converted_student_id`, `converted_by`, `converted_at`, and write immutable `AuditLogService` logs.
- **Rationale**: Guarantees transactional consistency (zero orphan students or half-converted siblings) and clean reuse of Phase 2 schemas without modifying Phase 2 core tables destructively.
- **Alternatives considered**: Creating `Student` manually via Phase 2 UI redirect prefill — rejected because the specification requires automated single and batch atomic conversion with duplicate prevention.
