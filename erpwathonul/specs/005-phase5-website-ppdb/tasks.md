---

description: "Executable task list for Phase 5 — Website CMS & PPDB Online"
---

# Tasks: Phase 5 — Website CMS & PPDB Online

**Input**: Design documents from `/specs/005-phase5-website-ppdb/`  
**Prerequisites**: [plan.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/plan.md), [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/spec.md), [research.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/research.md), [data-model.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/data-model.md), [routes-and-permissions.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/contracts/routes-and-permissions.md), [quickstart.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/quickstart.md)

**Tests**: Automated Unit and Feature tests are mandatory per User Story in accordance with Constitution Principle VII.

**Organization**: Tasks are grouped by user story in priority order (`US1`–`US4` `P1` core CMS & PPDB flows first, followed by `US5` `P2` deduplicated conversion to Phase 2 Master Data Santri).

## Format: `[ID] [P?] [Story?] Description`

- **[P]**: Can run in parallel (different files, no dependencies on incomplete tasks)
- **[Story]**: User story from `spec.md` (`[US1]` through `[US5]`) — omitted on Setup, Foundational, and Polish phases

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Create clean `WebsiteCms` and `PpdbOnline` module skeletons, shared public website layout, private storage folders, and register service providers.

- [X] T001 Create module directory skeletons under `app/Modules/WebsiteCms/{Models/Concerns,Policies,Http/Controllers,Http/Requests,Services/Concerns}`, `app/Modules/PpdbOnline/{Models/Concerns,Policies,Http/Controllers,Http/Requests,Livewire,Services/Concerns}`, `resources/views/modules/website-cms/{public/posts,admin/pages,admin/posts,admin/gallery}`, `resources/views/modules/ppdb/{public,admin/waves,admin/applicants/partials}`, `tests/Feature/{WebsiteCms,PpdbOnline}`, plus `storage/app/private/cms/media/.gitkeep` and `storage/app/private/ppdb/documents/.gitkeep`, and ignore patterns in `.gitignore`
- [X] T002 Create `app/Modules/WebsiteCms/WebsiteCmsServiceProvider.php`, `app/Modules/WebsiteCms/routes.php`, `app/Modules/PpdbOnline/PpdbOnlineServiceProvider.php`, and `app/Modules/PpdbOnline/routes.php` skeletons, and register both service providers in `bootstrap/providers.php`
- [X] T003 [P] Create `HasPublicId.php` traits under `app/Modules/WebsiteCms/Models/Concerns/` and `app/Modules/PpdbOnline/Models/Concerns/`, plus `ChecksConcurrency.php` traits under `app/Modules/WebsiteCms/Services/Concerns/` and `app/Modules/PpdbOnline/Services/Concerns/`
- [X] T004 [P] Build lightweight SEO-ready responsive public layout `resources/views/components/layouts/public.blade.php` using `#142B4B` Deep Navy tokens, Pondokan branding via `SettingService` & `/branding/logo`, `<title>`, `<meta name="description">`, Open Graph tags, canonical link, public navigation links (`/`, `/profil`, `/program`, `/fasilitas`, `/berita`, `/pengumuman`, `/galeri`, `/ppdb`, `/kontak`), and `"Portal ERP / Masuk"` header CTA

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Normalized 6-table schema for CMS & PPDB, 12-permission RBAC seeding, baseline website/wave seeders, Eloquent models, Lucide icons, sidebar navigation, and dashboard integration.

**⚠️ CRITICAL**: Complete this phase before starting any User Story (`US1`–`US5`).

- [X] T005 [P] Create `cms_pages`, `cms_posts`, and `cms_gallery_items` migration in `database/migrations/2026_11_18_000001_create_cms_tables.php` (`cms_pages`: `public_id` char(26) unique, `section_key` varchar(60) unique, `slug` varchar(120) unique, `title` varchar(180), `subtitle` varchar(220) nullable, `summary` text nullable, `content` longText, `featured_image_path` varchar(255) nullable, `structured_items` json nullable, `meta_title` varchar(160) nullable, `meta_description` varchar(320) nullable, `status` varchar(20) default `'draft'` indexed, `sort_order` smallint unsigned default 10, `published_at` timestamp nullable, `softDeletes`; `cms_posts`: `public_id` char(26) unique, `type` varchar(20) default `'berita'` indexed, `slug` varchar(160) unique, `title` varchar(200), `category` varchar(80) nullable indexed, `summary` text nullable, `content` longText, `cover_image_path` varchar(255) nullable, `meta_title` varchar(160) nullable, `meta_description` varchar(320) nullable, `is_featured` boolean default false indexed, `status` varchar(20) default `'draft'` indexed, `published_at` timestamp nullable indexed, `author_id` nullable FK users, `softDeletes`; `cms_gallery_items`: `public_id` char(26) unique, `title` varchar(160), `category` varchar(80) nullable, `caption` text nullable, `image_path` varchar(255), `sort_order` smallint unsigned default 1, `status` varchar(20) default `'draft'` indexed, `published_at` timestamp nullable, `softDeletes`)
- [X] T006 [P] Create `ppdb_waves`, `ppdb_applicants`, and `ppdb_applicant_documents` migration in `database/migrations/2026_11_18_000002_create_ppdb_tables.php` (`ppdb_waves`: `public_id` char(26) unique, `academic_year_id` FK academic_years restrict, `code` varchar(40) unique, `name` varchar(140), `start_date`/`end_date` date, `quota` int unsigned nullable, `registration_fee` decimal(12,2) nullable, `requirements_summary`/`description` text nullable, `is_active` boolean default false indexed, `softDeletes`; `ppdb_applicants`: `public_id` char(26) unique, `ppdb_wave_id` FK ppdb_waves restrict, `education_unit_id` FK education_units restrict, `registration_number` varchar(40) unique, `tracking_pin_hash` varchar(255), `full_name` varchar(160) indexed, `nik` varchar(32) nullable indexed, `nisn` varchar(32) nullable, `gender` varchar(1), `birth_place` varchar(100), `birth_date` date, `guardian_name` varchar(160), `guardian_relationship` varchar(30) default `'ayah'`, `guardian_nik` varchar(32) nullable indexed, `guardian_phone` varchar(30) indexed, `status` varchar(30) default `'pending'` indexed, `review_notes` text nullable, `reviewed_by` nullable FK users, `reviewed_at` timestamp nullable, `converted_student_id` nullable unique FK students nullOnDelete, `converted_by`/`converted_at`, `submitted_at` timestamp, `softDeletes`; `ppdb_applicant_documents`: `public_id` char(26) unique, `ppdb_applicant_id` FK ppdb_applicants cascade, `category` varchar(40), `title` varchar(140), `file_path` varchar(255), `original_filename` varchar(255), `mime_type` varchar(100), `file_size_bytes` bigint unsigned, `verification_status` varchar(20) default `'pending'`, `verification_notes` text nullable, unique `(ppdb_applicant_id, category)`)
- [X] T007 [P] Create `database/seeders/WebsiteAndPpdbPermissionSeeder.php` (12 permission slugs mapped across the 11 roles per `contracts/routes-and-permissions.md`), `database/seeders/WebsiteCmsBaselineSeeder.php` (published baseline sections `profil`, `sejarah`, `visi-misi`, `sambutan-pengasuh`, `struktur-organisasi`, `program-pendidikan`, `fasilitas`, `kontak-lokasi` + starter post & gallery item), and `database/seeders/PpdbBaselineSeeder.php` (starter active `PpdbWave` for the active `AcademicYear`), and wire all three into `database/seeders/DatabaseSeeder.php`
- [X] T008 [P] Implement `CmsPage`, `CmsPost`, and `CmsGalleryItem` models in `app/Modules/WebsiteCms/Models/` with `HasPublicId`, status/type constants, `scopePublished` (filtering `status = 'published'` and `published_at <= now()`), and typed casts
- [X] T009 [P] Implement `PpdbWave`, `PpdbApplicant`, and `PpdbApplicantDocument` models in `app/Modules/PpdbOnline/Models/` with `HasPublicId`, status/category constants, `scopeCurrentlyOpen`, relationships, and `convertedApplicant()` guarded relation in `app/Modules/MasterDataSantri/Models/Student.php`
- [X] T010 Wire policies (`CmsPagePolicy`, `CmsPostPolicy`, `CmsGalleryItemPolicy`, `PpdbWavePolicy`, `PpdbApplicantPolicy`), routes, and Livewire component `ppdb-online.ppdb-applicant-directory` with `class_exists` guards inside `WebsiteCmsServiceProvider.php` and `PpdbOnlineServiceProvider.php`
- [X] T011 [P] Add Phase 5 `globe`, `newspaper`, `image`, and `user-plus` Lucide icon SVG paths to `resources/views/components/icon.blade.php`
- [X] T012 [P] Update `app/Support/Navigation/SidebarRegistry.php` with permission-filtered `Website CMS` (`Halaman & Profil`, `Berita & Pengumuman`, `Galeri Foto`) and `PPDB Online` (`Gelombang PPDB`, `Data Pendaftar`) groups, and extend `app/Modules/CoreSystem/Services/DashboardService.php` with Phase 5 KPI cards (`class_exists` guarded)

**Checkpoint**: Migrations run cleanly, 12 permissions + CMS sections + active PPDB wave seed idempotently, and navigation/dashboard hooks are wired.

---

## Phase 3: User Story 1 — Website Publik Pesantren & Pengelolaan Konten CMS (Priority: P1) 🎯 MVP

**Goal**: Serve a lightweight SEO-friendly public website at `/`, `/profil`, `/program`, `/fasilitas`, `/berita`, `/pengumuman`, `/galeri`, `/kontak`, `/sitemap.xml` displaying exclusively published content, backed by a secure `/admin/cms/*` CMS panel validating image content via `PrivateStorageService`.

**Independent Test**: Publish updates to a CMS section and news article while keeping a second article as `draft`; verify public routes render published content with SEO metadata and return `404` for draft slugs, spoofed `.php`-as-`.jpg` image uploads fail, and non-CMS roles receive `403` on `/admin/cms/*`.

### Tests for User Story 1

- [X] T013 [P] [US1] Write Feature tests verifying public website landing `/`, `/profil`, `/program`, `/fasilitas`, `/berita`, `/berita/{slug}`, `/pengumuman`, `/galeri`, `/kontak`, `/sitemap.xml`, SEO meta tags, and `404` draft/archived post isolation in `tests/Feature/WebsiteCms/PublicWebsiteAndSeoTest.php`
- [X] T014 [P] [US1] Write Feature tests verifying CMS admin CRUD/publish workflows on `/admin/cms/{pages,posts,gallery}`, optimistic concurrency `expected_updated_at`, spoofed image upload rejection, verified `/cms-media/*` streaming, audit logging, and RBAC `403` isolation in `tests/Feature/WebsiteCms/CmsAdminManagementAndUploadSecurityTest.php`

### Implementation for User Story 1

- [X] T015 [P] [US1] Implement `CmsPagePolicy.php`, `CmsPostPolicy.php`, `CmsGalleryItemPolicy.php`, and Form Requests `UpdateCmsPageRequest.php`, `StoreCmsPostRequest.php` (`type` in `berita,pengumuman`, `status` in `draft,published,archived`, `cover_image` image max 3MB), and `StoreCmsGalleryItemRequest.php` (`image` max 3MB, `status` in `draft,published`) in `app/Modules/WebsiteCms/`
- [X] T016 [US1] Implement `PublicWebsiteService.php` (published page/post/gallery/active-wave queries & XML sitemap data) and `CmsContentService.php` (MIME-verified `cms/media` image storage & cleanup via `PrivateStorageService`, slug generation, concurrency checks, `AuditLogService` logging) in `app/Modules/WebsiteCms/Services/`
- [X] T017 [US1] Implement `PublicWebsiteController.php` (`home`, `profile`, `programs`, `facilities`, `postsIndex`, `postShow`, `announcements`, `gallery`, `contact`, `sitemap`) and `CmsMediaController.php` (`show` validating `cms/media/` prefix & preventing traversal) in `app/Modules/WebsiteCms/Http/Controllers/`
- [X] T018 [US1] Implement `CmsPageAdminController.php` (`index`, `update`), `CmsPostAdminController.php` (`index`, `store`, `update`, `destroy`), and `CmsGalleryAdminController.php` (`index`, `store`, `update`, `destroy`) in `app/Modules/WebsiteCms/Http/Controllers/`
- [X] T019 [P] [US1] Build public website Blade views `resources/views/modules/website-cms/public/{home,profile,programs,facilities,posts/index,posts/show,announcements,gallery,contact,sitemap}.blade.php`
- [X] T020 [P] [US1] Build admin CMS Blade views `resources/views/modules/website-cms/admin/{pages/index,posts/index,gallery/index}.blade.php` using `#142B4B` Enterprise UI tokens
- [X] T021 [US1] Register public & `/admin/cms/*` routes in `app/Modules/WebsiteCms/routes.php`, update `routes/web.php` to remove duplicate `/` closure in favor of `PublicWebsiteController@home`, and update `tests/Feature/ExampleTest.php`

---

## Phase 4: User Story 2 — Pendaftaran Santri Baru Publik (PPDB Online) & Unggah Dokumen Aman (Priority: P1)

**Goal**: Provide a public PPDB portal active strictly during open waves, validating bio & requirements files by MIME/signature, storing all uploaded files strictly in private storage, and generating a unique registration number + hashed tracking PIN receipt.

**Independent Test**: Submit a valid PPDB application on `/ppdb/daftar` during an active wave and verify `registration_number` + `tracking_pin` receipt and private disk storage; verify closed waves reject submissions, spoofed script uploads fail before write, and private document paths cannot be fetched publicly.

### Tests for User Story 2

- [X] T022 [P] [US2] Write Feature tests covering `/ppdb`, `/ppdb/daftar` open/closed wave handling, honeypot rejection, valid multi-document upload into `storage/app/private/ppdb/documents/`, spoofed PHP-as-JPG/PDF upload rejection, unique `registration_number` + hashed `tracking_pin_hash`, and unauthenticated access denial on stored documents in `tests/Feature/PpdbOnline/PublicPpdbRegistrationAndPrivacyTest.php`

### Implementation for User Story 2

- [X] T023 [P] [US2] Implement `SubmitPpdbApplicationRequest.php` (student bio `full_name`/`nik`/`nisn`/`gender`/`birth_place`/`birth_date`/`address_line`/`city`/`province`, `education_unit_id`, `guardian_name`/`guardian_phone`/`guardian_relationship`, `documents` `kk`/`akta_kelahiran`/`ijazah`/`pas_foto`, honeypot `website_hp` empty rule) in `app/Modules/PpdbOnline/Http/Requests/`
- [X] T024 [US2] Implement `PpdbPublicRegistrationService.php` (active open-wave & quota verification, atomic unique `PPDB-YYYY-NNNNN` + 6-character tracking PIN generation with `Hash::make`, MIME-verified private file storage via `PrivateStorageService` with rollback cleanup on error, `AuditLogService` record) in `app/Modules/PpdbOnline/Services/`
- [X] T025 [US2] Implement `PublicPpdbController.php` (`landing`, `form`, `submit`, `receipt`) in `app/Modules/PpdbOnline/Http/Controllers/`
- [X] T026 [P] [US2] Build public PPDB views `resources/views/modules/ppdb/public/{landing,register,receipt}.blade.php`
- [X] T027 [US2] Register `/ppdb`, `/ppdb/daftar` (`throttle:10,1`), and `/ppdb/bukti` routes in `app/Modules/PpdbOnline/routes.php`

---

## Phase 5: User Story 3 — Pelacakan Status Pendaftaran Publik & Perbaikan Dokumen Terbatas (Priority: P1)

**Goal**: Provide a rate-limited, PIN-authenticated public application status lookup preventing enumeration/PII leaks and allowing replacement file uploads exclusively when status is `needs_revision`.

**Independent Test**: Query `/ppdb/cek-status` with invalid PIN and confirm uniform error with zero applicant data leaked; query with valid `registration_number + tracking_pin` and confirm current status, review notes, and revision document re-upload when `needs_revision`.

### Tests for User Story 3

- [X] T028 [P] [US3] Write Feature tests verifying invalid PIN mismatch leakage prevention, valid `registration_number + tracking_pin` lookup output, conditional document re-upload strictly when `status === 'needs_revision'` resetting status to `pending`, and rate-limit middleware presence in `tests/Feature/PpdbOnline/PpdbStatusLookupAndRevisionTest.php`

### Implementation for User Story 3

- [X] T029 [P] [US3] Implement `CheckPpdbStatusRequest.php` (`registration_number`, `tracking_pin`) and `ReuploadPpdbDocumentsRequest.php` (`documents` validated images/PDFs) in `app/Modules/PpdbOnline/Http/Requests/`
- [X] T030 [US3] Add `verifyTrackingCredentials` and `reuploadRevisionDocuments` methods in `app/Modules/PpdbOnline/Services/PpdbPublicRegistrationService.php` and `statusForm`, `checkStatus`, and `reuploadDocuments` actions in `app/Modules/PpdbOnline/Http/Controllers/PublicPpdbController.php`
- [X] T031 [P] [US3] Build public tracking & revision view `resources/views/modules/ppdb/public/status.blade.php`
- [X] T032 [US3] Register `/ppdb/cek-status` (`POST throttle:15,1`) and `/ppdb/perbaikan-berkas` (`POST throttle:10,1`) routes in `app/Modules/PpdbOnline/routes.php`

---

## Phase 6: User Story 4 — Pengelolaan Gelombang, Verifikasi Berkas & Seleksi Panitia PPDB (Priority: P1)

**Goal**: Empower PPDB Committee & Academic Admin to manage admission waves, inspect private uploaded documents securely, decide verification/admission outcomes with concurrency & audit trails, and block unauthorized roles.

**Independent Test**: Manage PPDB waves on `/admin/ppdb/waves`, inspect an applicant & download a private document on `/admin/ppdb/applicants/{id}`, transition status from `pending` to `verified` -> `accepted`, verify optimistic concurrency conflict on stale `expected_updated_at`, verify audit logs, and confirm `guru-ustaz`/`santri`/`wali-santri` receive `403`.

### Tests for User Story 4

- [X] T033 [P] [US4] Write Feature tests covering `/admin/ppdb/waves` CRUD/activation & invalid date range rejection, applicant filtering, authorized private document download with sandbox headers, decision transitions + stale `expected_updated_at` rejection + audit logs, and `403` isolation for non-PPDB roles in `tests/Feature/PpdbOnline/PpdbCommitteeWorkflowTest.php`

### Implementation for User Story 4

- [X] T034 [P] [US4] Implement `PpdbWavePolicy.php`, `PpdbApplicantPolicy.php`, `StorePpdbWaveRequest.php` (`end_date >= start_date`, `academic_year_id`, `quota`), and `UpdatePpdbStatusRequest.php` (`status` in `pending,needs_revision,verified,accepted,waitlisted,rejected`, `review_notes`, `document_decisions`, `expected_updated_at`) in `app/Modules/PpdbOnline/`
- [X] T035 [US4] Implement `PpdbWaveService.php` (wave CRUD & single/date-valid activation) and `PpdbCommitteeService.php` (applicant status/document verification updates, post-conversion lock guard, optimistic concurrency, `AuditLogService` logging) in `app/Modules/PpdbOnline/Services/`
- [X] T036 [US4] Implement `PpdbWaveAdminController.php`, `PpdbApplicantAdminController.php` (`index`, `show`, `updateStatus`, `downloadDocument` streaming via `PrivateStorageService::streamPrivateFile`), and `PpdbApplicantDirectory.php` Livewire component in `app/Modules/PpdbOnline/`
- [X] T037 [P] [US4] Build admin PPDB Blade views `resources/views/modules/ppdb/admin/{waves/index,applicants/index,applicants/partials/directory,applicants/show}.blade.php`
- [X] T038 [US4] Register `/admin/ppdb/waves*`, `/admin/ppdb/applicants*`, and `/admin/ppdb/documents/{ppdbApplicantDocument:public_id}/download` routes in `app/Modules/PpdbOnline/routes.php`
- [X] T039 [P] [US4] Add status badges & `ppdb.applicants.convert` action controls in `resources/views/modules/ppdb/admin/applicants/{partials/directory,show}.blade.php`

---

## Phase 7: User Story 5 — Konversi Otomatis Pendaftar Diterima ke Data Santri Phase 2 Tanpa Duplikasi (Priority: P2)

**Goal**: Atomically convert `accepted` PPDB applicants (single or batch) into Phase 2 `Student`, `Guardian`, `student_guardians`, and `PersonDocument` records while strictly preventing re-conversion and NIK duplicate students, and reusing matching `Guardian` profiles for siblings.

**Independent Test**: Run conversion across an `accepted` applicant, a previously converted applicant, an applicant colliding on NIK with an existing student, and a `pending` applicant; confirm only valid unconverted `accepted` applicants create `Student` + `Guardian` + `PersonDocument` rows with unique NIS and `audit_logs` records, while others reject without duplicate creation.

### Tests for User Story 5

- [X] T040 [P] [US5] Write Unit tests verifying transactional `Student` + `Guardian` + `student_guardians` + `PersonDocument` creation, unique NIS generation, sibling `Guardian` reuse matching phone/NIK, and duplicate-conversion rollback guard in `tests/Unit/PpdbConversionDeduplicationTest.php`
- [X] T041 [P] [US5] Write Feature tests verifying single and batch `/admin/ppdb/applicants/{convert,convert-batch}` routes, `converted_student_id` idempotency guard, NIK collision rejection, non-`accepted` rejection, audit logs, and `403` permission isolation in `tests/Feature/PpdbOnline/PpdbStudentConversionTest.php`

### Implementation for User Story 5

- [X] T042 [US5] Implement `PpdbConversionService.php` (`convertSingle`, `convertBatch` inside `DB::transaction()` with `lockForUpdate()`, `converted_student_id === null` & NIK deduplication check, `Student` & matching `Guardian` creation/linking, private copy of `pas_foto` & PPDB documents into Phase 2 `students/` storage & `PersonDocument` records, `AuditLogService` logging) in `app/Modules/PpdbOnline/Services/`
- [X] T043 [US5] Add `convert` & `convertBatch` actions to `PpdbApplicantAdminController.php` and register `POST /admin/ppdb/applicants/convert-batch` (before `{ppdbApplicant:public_id}`) & `POST /admin/ppdb/applicants/{ppdbApplicant:public_id}/convert` in `app/Modules/PpdbOnline/routes.php`
- [X] T044 [US5] Wire batch conversion selection & converted `Student` profile links in `resources/views/modules/ppdb/admin/applicants/{partials/directory,show}.blade.php`

---

## Phase 8: Polish, Documentation & Full Verification

**Purpose**: Update local/cPanel operational docs, verify 11-role sidebar & dashboard integration, run Pint PSR-12 + Vite asset build + complete Phase 1–5 automated test suite.

- [X] T045 [P] Update `docs/local-setup.md` and `docs/cpanel-deployment.md` with Phase 5 seeders (`WebsiteAndPpdbPermissionSeeder`, `WebsiteCmsBaselineSeeder`, `PpdbBaselineSeeder`), private directories (`storage/app/private/cms/media`, `storage/app/private/ppdb/documents`), public root `/` + `/ppdb` routes, and non-symlink media delivery notes
- [X] T046 [P] Verify `DashboardService` KPI cards and `SidebarRegistry` visibility across all 11 institutional roles
- [X] T047 Run `npm run build`, `./vendor/bin/pint --test`, and full `php artisan test` covering Phase 1 through Phase 5 with zero failures or skipped assertions
- [X] T048 Execute `php artisan migrate:fresh --seed`, verify `php artisan route:list` for CMS & PPDB routes, and validate `specs/005-phase5-website-ppdb/quickstart.md` scenarios

---

## Dependencies & Execution Order

- **Phase 1 & Phase 2 (`T001`–`T012`)**: Complete first — blocks all user stories.
- **US1 (`T013`–`T021`)**: Independent of PPDB after Phase 2; delivers the public pondok website & CMS admin.
- **US2 (`T022`–`T027`)**: Independent after Phase 2; delivers active-wave public PPDB registration & private document uploads.
- **US3 (`T028`–`T032`)**: Depends on US2 (`PpdbApplicant` registration_number + hashed tracking PIN).
- **US4 (`T033`–`T039`)**: Depends on US2 (`PpdbApplicant` & `PpdbApplicantDocument` records).
- **US5 (`T040`–`T044`)**: Depends on US4 (`accepted` decision workflow) and Phase 2 `Student`/`Guardian`/`PersonDocument`.
- **Polish (`T045`–`T048`)**: Depends on Phases 3–7 completion.

---

## Parallel Example: Foundational & US1

```bash
# Run Phase 2 schema migrations and baseline seeders in parallel:
Task: "Create cms_pages, cms_posts, and cms_gallery_items migration in database/migrations/2026_11_18_000001_create_cms_tables.php"
Task: "Create ppdb_waves, ppdb_applicants, and ppdb_applicant_documents migration in database/migrations/2026_11_18_000002_create_ppdb_tables.php"
```

---

## Implementation Strategy

1. **MVP Core (`US1` + `US2` + `US3` + `US4`)**: Deliver the SEO-friendly public pondok website + CMS admin (`US1`), secure public PPDB registration (`US2`), private PIN status lookup (`US3`), and committee verification/selection (`US4`).
2. **Incremental P2 Delivery (`US5` + Polish)**: Deliver atomic deduplicated conversion of accepted applicants into Phase 2 Master Data Santri (`US5`) and complete full Phase 1–5 documentation & test verification.
