# Implementation Plan: Phase 5 — Website CMS & PPDB Online

**Branch**: `005-phase5-website-ppdb` | **Date**: 2026-11-17 | **Spec**: [spec.md](file:///Users/user/orca/projects/erpwathonul/erpwathonul/specs/005-phase5-website-ppdb/spec.md)  
**Input**: Feature specification from `/specs/005-phase5-website-ppdb/spec.md`

## Summary

Phase 5 delivers **Website CMS (`App\Modules\WebsiteCms`)** and **PPDB Online (`App\Modules\PpdbOnline`)**:
- **Website CMS**: Lightweight, SEO-ready public pondok site (`/`, `/profil`, `/program`, `/fasilitas`, `/berita`, `/pengumuman`, `/galeri`, `/kontak`, `/sitemap.xml`) with clean admin management (`/admin/cms/pages`, `/posts`, `/gallery`), strict `draft`/`published`/`archived` isolation, and `PrivateStorageService` MIME-verified CMS media streaming (`/cms-media/{path}`).
- **PPDB Online**: Active-wave public registration portal (`/ppdb`, `/ppdb/daftar`), private document upload & storage (`storage/app/private/ppdb/documents/`), rate-limited anti-enumeration tracking & document revision (`/ppdb/cek-status`, using hashed tracking PIN), committee review & selection (`/admin/ppdb/waves`, `/applicants`) with optimistic concurrency & audit logging, and atomic deduplicated conversion of `accepted` applicants into Phase 2 `Student`, `Guardian`, and `PersonDocument` records.

## Technical Context

**Language/Version**: PHP 8.2+ (tested on PHP 8.5.2), Laravel 12  
**Primary Dependencies**: Livewire 3.8, Alpine.js, Tailwind CSS, `PrivateStorageService`, `AuditLogService` (zero new Composer or NPM packages)  
**Storage**: MySQL 8+ / MariaDB 10.6+ (production), SQLite (fast local dev/tests); private disk `storage/app/private/cms/media/` (CMS assets served via verified controller) and `storage/app/private/ppdb/documents/` (strictly auth-gated committee & converted student files)  
**Testing**: PHPUnit 11 (`php artisan test`) + Laravel Pint PSR-12 (`./vendor/bin/pint --test`)  
**Target Platform**: Standard shared hosting cPanel (Apache + PHP-FPM/CGI, no Node.js/Redis/Supervisor/symlinks required)  
**Project Type**: Modular Monolith Laravel Web Application  
**Performance Goals**: Public pages `< 2s` with eager-loaded queries, paginated news/gallery/applicant lists, zero external blocking scripts  
**Constraints**: Strict MIME + binary header verification via `finfo`/`getimagesize`/`%PDF-`; zero minor PII or PPDB files in `public/`; rate-limited + honeypot public forms; atomic single/batch PPDB conversion preventing duplicate `Student`/`Guardian` records  
**Scale/Scope**: Multiple education units, seasonal multi-wave PPDB intakes, sibling guardian matching

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

1. **I. Shared-Hosting & cPanel-First Simplicity**: PASS — Pure PHP/Laravel controllers, zero symlinks needed (`CmsMediaController` streams verified CMS assets), zero background daemons or search servers.
2. **II. Modular Monolith Architecture**: PASS — Split cleanly into `App\Modules\WebsiteCms` (Module #2) and `App\Modules\PpdbOnline` (Module #7), each with dedicated Service Providers, Policies, Form Requests, Services, Controllers, Livewire, and Blade views.
3. **III. Security & Child Data Protection**: PASS — PPDB applicant documents stored outside `public/` in `storage/app/private/ppdb/documents/` with sandboxed headers (`Content-Security-Policy`, `nosniff`), strict `finfo`/`getimagesize` spoof blocking, rate-limited + hashed-PIN public status lookup, and strict RBAC on `/admin/cms/*` & `/admin/ppdb/*`.
4. **IV. Data Integrity, Historical Preservation & Backup**: PASS — Normalized 6 tables with FKs, `converted_student_id` unique constraint preventing double conversion, NIK duplicate detection, `DB::transaction()` + `lockForUpdate()`, and immutable `AuditLogService` trails.
5. **V. Performance & Shared-Hosting Resilience**: PASS — Server-side pagination across news, gallery, and applicant directories; lightweight public HTML layout.
6. **VI. Enterprise UI/UX & Design System Consistency**: PASS — Admin CMS & PPDB panels use `<x-layouts.app>` Deep Navy `#142B4B` Enterprise UI tokens; public site shares clean `#142B4B` institutional identity and responsive Tailwind layout.
7. **VII. Coding Standards, Testing & Real Functionality**: PASS — PSR-12 Pint compliance and Unit + Feature tests covering every User Story (`US1`–`US5`).

## Project Structure

### Documentation (this feature)

```text
specs/005-phase5-website-ppdb/
├── spec.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── checklists/
│   └── requirements.md
└── contracts/
    └── routes-and-permissions.md
```

### Source Code (repository root)

```text
app/Modules/WebsiteCms/
├── WebsiteCmsServiceProvider.php
├── routes.php
├── Models/
│   ├── Concerns/HasPublicId.php
│   ├── CmsPage.php
│   ├── CmsPost.php
│   └── CmsGalleryItem.php
├── Policies/
│   ├── CmsPagePolicy.php
│   ├── CmsPostPolicy.php
│   └── CmsGalleryItemPolicy.php
├── Http/
│   ├── Controllers/
│   │   ├── PublicWebsiteController.php
│   │   ├── CmsMediaController.php
│   │   ├── CmsPageAdminController.php
│   │   ├── CmsPostAdminController.php
│   │   └── CmsGalleryAdminController.php
│   └── Requests/
│       ├── UpdateCmsPageRequest.php
│       ├── StoreCmsPostRequest.php
│       └── StoreCmsGalleryItemRequest.php
└── Services/
    ├── PublicWebsiteService.php
    └── CmsContentService.php

app/Modules/PpdbOnline/
├── PpdbOnlineServiceProvider.php
├── routes.php
├── Models/
│   ├── Concerns/HasPublicId.php
│   ├── PpdbWave.php
│   ├── PpdbApplicant.php
│   └── PpdbApplicantDocument.php
├── Policies/
│   ├── PpdbWavePolicy.php
│   └── PpdbApplicantPolicy.php
├── Http/
│   ├── Controllers/
│   │   ├── PublicPpdbController.php
│   │   ├── PpdbWaveAdminController.php
│   │   └── PpdbApplicantAdminController.php
│   └── Requests/
│       ├── SubmitPpdbApplicationRequest.php
│       ├── CheckPpdbStatusRequest.php
│       ├── ReuploadPpdbDocumentsRequest.php
│       ├── StorePpdbWaveRequest.php
│       └── UpdatePpdbStatusRequest.php
├── Livewire/
│   └── PpdbApplicantDirectory.php
└── Services/
    ├── PpdbWaveService.php
    ├── PpdbPublicRegistrationService.php
    ├── PpdbCommitteeService.php
    └── PpdbConversionService.php

database/
├── migrations/
│   ├── 2026_11_18_000001_create_cms_tables.php
│   └── 2026_11_18_000002_create_ppdb_tables.php
└── seeders/
    ├── WebsiteAndPpdbPermissionSeeder.php
    ├── WebsiteCmsBaselineSeeder.php
    └── PpdbBaselineSeeder.php

resources/views/
├── components/layouts/public.blade.php
├── modules/website-cms/
│   ├── public/{home,profile,programs,facilities,posts/index,posts/show,announcements,gallery,contact,sitemap}.blade.php
│   └── admin/{pages/index,posts/index,gallery/index}.blade.php
└── modules/ppdb/
    ├── public/{landing,register,receipt,status}.blade.php
    └── admin/{waves/index,applicants/index,applicants/partials/directory,applicants/show}.blade.php

tests/
├── Unit/
│   └── PpdbConversionDeduplicationTest.php
└── Feature/
    ├── WebsiteCms/
    │   ├── PublicWebsiteAndSeoTest.php
    │   └── CmsAdminManagementAndUploadSecurityTest.php
    └── PpdbOnline/
        ├── PublicPpdbRegistrationAndPrivacyTest.php
        ├── PpdbStatusLookupAndRevisionTest.php
        ├── PpdbCommitteeWorkflowTest.php
        └── PpdbStudentConversionTest.php
```

**Post-Design Constitution Re-Check**: Confirmed zero unjustified deviations and full shared-hosting compatibility. Ready for `/speckit-tasks`.
