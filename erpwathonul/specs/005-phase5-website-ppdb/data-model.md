# Phase 1 Data Model: Phase 5 — Website CMS & PPDB Online

**Feature**: `specs/005-phase5-website-ppdb/spec.md`  
**Date**: 2026-11-17

## Entity Overview & Relationships

```text
WebsiteCms:
  CmsPage (static/structured pages: profil, sejarah, visi-misi, sambutan-pengasuh, struktur-organisasi, program-pendidikan, fasilitas, kontak-lokasi)
  CmsPost (berita | pengumuman, slug, seo meta, featured, status)
  CmsGalleryItem (gallery photos, category, sort_order, status)

PpdbOnline:
  AcademicYear (Phase 3) ──< PpdbWave ──< PpdbApplicant ──< PpdbApplicantDocument
  EducationUnit (Phase 2) ────────────────^       │
                                                  └─(conversion)─> Student + Guardian + PersonDocument (Phase 2)
```

---

## Tables & Columns

### 1. `cms_pages`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`) — immutable ULID route key
- `section_key` (`varchar(60) unique`) — canonical section key (`profil`, `sejarah`, `visi-misi`, `sambutan-pengasuh`, `struktur-organisasi`, `program-pendidikan`, `fasilitas`, `kontak-lokasi`)
- `slug` (`varchar(120) unique`)
- `title` (`varchar(180)`)
- `subtitle` (`varchar(220) nullable`)
- `summary` (`text nullable`)
- `content` (`longText`)
- `featured_image_path` (`varchar(255) nullable`) — stored in `cms/media/`
- `structured_items` (`json nullable`) — optional repeatable items (e.g., org chart members, program cards, facility highlights, contact coordinates/map URL, phone/email/hours)
- `meta_title` (`varchar(160) nullable`)
- `meta_description` (`varchar(320) nullable`)
- `status` (`varchar(20) default 'draft' index`) — `draft | published`
- `sort_order` (`unsignedSmallInteger default 10`)
- `published_at` (`timestamp nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`, `softDeletes`

### 2. `cms_posts`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `type` (`varchar(20) default 'berita' index`) — `berita | pengumuman`
- `slug` (`varchar(160) unique`)
- `title` (`varchar(200)`)
- `category` (`varchar(80) nullable index`)
- `summary` (`text nullable`)
- `content` (`longText`)
- `cover_image_path` (`varchar(255) nullable`)
- `meta_title` (`varchar(160) nullable`)
- `meta_description` (`varchar(320) nullable`)
- `is_featured` (`boolean default false index`)
- `status` (`varchar(20) default 'draft' index`) — `draft | published | archived`
- `published_at` (`timestamp nullable index`)
- `author_id` (`nullable FK -> users.id nullOnDelete`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`, `softDeletes`
- **Index**: `['type', 'status', 'published_at']`

### 3. `cms_gallery_items`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `title` (`varchar(160)`)
- `category` (`varchar(80) nullable`)
- `caption` (`text nullable`)
- `image_path` (`varchar(255)`) — MIME/image verified via `PrivateStorageService` under `cms/media/`
- `sort_order` (`unsignedSmallInteger default 1`)
- `status` (`varchar(20) default 'draft' index`) — `draft | published`
- `published_at` (`timestamp nullable`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`, `softDeletes`

### 4. `ppdb_waves`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `academic_year_id` (`FK -> academic_years.id restrictOnDelete`)
- `code` (`varchar(40) unique`)
- `name` (`varchar(140)`)
- `start_date` (`date`)
- `end_date` (`date`)
- `quota` (`unsignedInteger nullable`) — optional admission capacity ceiling
- `registration_fee` (`decimal(12,2) nullable`) — informational display only in Phase 5
- `requirements_summary` (`text nullable`)
- `description` (`text nullable`)
- `is_active` (`boolean default false index`)
- `created_by`, `updated_by` (`nullable FK -> users.id nullOnDelete`)
- `timestamps`, `softDeletes`

**Invariants**:
- `end_date >= start_date`.
- Public PPDB registration accepts submissions only when a wave has `is_active = true` and `today` falls within `[start_date, end_date]` (and quota, when set, is not yet exceeded).

### 5. `ppdb_applicants`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `ppdb_wave_id` (`FK -> ppdb_waves.id restrictOnDelete`)
- `education_unit_id` (`FK -> education_units.id restrictOnDelete`)
- `registration_number` (`varchar(40) unique`) — e.g. `PPDB-2026-00001`
- `tracking_pin_hash` (`varchar(255)`) — hashed 6-character public lookup PIN
- `full_name` (`varchar(160) index`)
- `nickname` (`varchar(80) nullable`)
- `nik` (`varchar(32) nullable index`)
- `nisn` (`varchar(32) nullable`)
- `gender` (`varchar(1)`) — `L | P`
- `birth_place` (`varchar(100)`)
- `birth_date` (`date`)
- `child_order` (`unsignedTinyInteger nullable`)
- `siblings_count` (`unsignedTinyInteger nullable`)
- `phone` (`varchar(30) nullable`)
- `email` (`varchar(160) nullable`)
- `address_line` (`text`)
- `rt_rw` (`varchar(20) nullable`)
- `village` (`varchar(100) nullable`)
- `district` (`varchar(100) nullable`)
- `city` (`varchar(100)`)
- `province` (`varchar(100)`)
- `postal_code` (`varchar(15) nullable`)
- `previous_school_name` (`varchar(160) nullable`)
- `previous_school_year` (`unsignedSmallInteger nullable`)
- `guardian_name` (`varchar(160)`)
- `guardian_relationship` (`varchar(30) default 'ayah'`) — `ayah | ibu | wali | saudara`
- `guardian_nik` (`varchar(32) nullable index`)
- `guardian_phone` (`varchar(30) index`)
- `guardian_email` (`varchar(160) nullable`)
- `guardian_occupation` (`varchar(100) nullable`)
- `guardian_address_line` (`text nullable`)
- `status` (`varchar(30) default 'pending' index`) — `pending | needs_revision | verified | accepted | waitlisted | rejected`
- `review_notes` (`text nullable`)
- `reviewed_by` (`nullable FK -> users.id nullOnDelete`)
- `reviewed_at` (`timestamp nullable`)
- `converted_student_id` (`nullable unique FK -> students.id nullOnDelete`)
- `converted_by` (`nullable FK -> users.id nullOnDelete`)
- `converted_at` (`timestamp nullable`)
- `submitted_at` (`timestamp`)
- `timestamps`, `softDeletes`
- **Index**: `['ppdb_wave_id', 'education_unit_id', 'status']`

**Status Transitions**:
- Initial on submission: `pending` (`Menunggu Verifikasi`)
- Panitia verification/selection decisions:
  - `pending` -> `verified | needs_revision | accepted | waitlisted | rejected`
  - `needs_revision` -> `pending` (automatic on applicant document reupload) or `verified | rejected`
  - `verified` -> `accepted | waitlisted | rejected | needs_revision`
  - `waitlisted` -> `accepted | rejected`
- Post-conversion lock: once `converted_student_id !== null`, status cannot change away from `accepted` and re-conversion is blocked.

### 6. `ppdb_applicant_documents`
- `id` (`bigint PK`)
- `public_id` (`char(26) unique`)
- `ppdb_applicant_id` (`FK -> ppdb_applicants.id cascadeOnDelete`)
- `category` (`varchar(40)`) — `kk | akta_kelahiran | ijazah | ktp_wali | pas_foto | lainnya`
- `title` (`varchar(140)`)
- `file_path` (`varchar(255)`) — private relative path `ppdb/documents/...`
- `original_filename` (`varchar(255)`)
- `mime_type` (`varchar(100)`)
- `file_size_bytes` (`unsignedBigInteger`)
- `verification_status` (`varchar(20) default 'pending'`) — `pending | approved | rejected`
- `verification_notes` (`text nullable`)
- `verified_by` (`nullable FK -> users.id nullOnDelete`)
- `verified_at` (`timestamp nullable`)
- `timestamps`
- **Unique**: `['ppdb_applicant_id', 'category']`
