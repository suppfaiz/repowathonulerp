# Phase 5 Contracts: Routes & Permissions (`WebsiteCms` & `PpdbOnline`)

**Modules**: `App\Modules\WebsiteCms` & `App\Modules\PpdbOnline`  
**Authenticated Admin Middleware**: `['auth', 'verified.active', 'mfa.verified', 'force.password.change']`

---

## 1. Phase 5 Permissions (12 Slugs)

| Permission Slug | Module | Purpose |
|---|---|---|
| `cms.pages.view` | `website-cms` | View CMS static/structured pondok profile sections |
| `cms.pages.manage` | `website-cms` | Edit and publish pondok profile, history, vision/mission, programs, facilities, and contact pages |
| `cms.posts.view` | `website-cms` | View CMS news articles and announcements |
| `cms.posts.manage` | `website-cms` | Create, edit, publish, and archive news articles and announcements |
| `cms.gallery.view` | `website-cms` | View CMS photo gallery records |
| `cms.gallery.manage` | `website-cms` | Upload, edit, reorder, and publish public gallery photos |
| `ppdb.waves.view` | `ppdb` | View PPDB admission waves, timelines, and quotas |
| `ppdb.waves.manage` | `ppdb` | Create, edit, and activate PPDB admission waves |
| `ppdb.applicants.view` | `ppdb` | View PPDB applicants and access authorized private requirement documents |
| `ppdb.applicants.verify` | `ppdb` | Verify applicant documents, request document revisions, or mark `verified` |
| `ppdb.applicants.decide` | `ppdb` | Set final admission decisions (`accepted`, `waitlisted`, `rejected`) |
| `ppdb.applicants.convert` | `ppdb` | Convert `accepted` applicants into Phase 2 `Student` & `Guardian` master records |

### Role Matrix Across the 11 Institutional Roles

- `super-administrator`, `administrator-pondok`: all 12 permissions
- `admin-akademik`: `cms.pages.view`, `cms.posts.view`, `cms.gallery.view`, `ppdb.waves.view`, `ppdb.waves.manage`, `ppdb.applicants.view`, `ppdb.applicants.verify`, `ppdb.applicants.decide`, `ppdb.applicants.convert`
- `pengasuh`, `kepala-sekolah`: `cms.pages.view`, `cms.posts.view`, `cms.gallery.view`, `ppdb.waves.view`, `ppdb.applicants.view`, `ppdb.applicants.decide`
- `guru-ustaz`, `wali-kelas`, `bendahara`, `pengurus-asrama`, `santri`, `wali-santri`: no CMS/PPDB admin access (`403` on `/admin/cms/*` and `/admin/ppdb/*`)

---

## 2. Public & Admin Route Contracts

### Website CMS Public Routes (`App\Modules\WebsiteCms`)
| Method | URI | Name | Purpose |
|---|---|---|---|
| `GET` | `/` | `home` | Public pondok landing page (published profile/news/announcements/gallery + PPDB CTA) |
| `GET` | `/profil` | `cms.public.profile` | Profile, history, vision/mission, pengasuh welcome, organization chart |
| `GET` | `/program` | `cms.public.programs` | Formal, Diniyah & Tahfidz education programs |
| `GET` | `/fasilitas` | `cms.public.facilities` | Campus & dormitory facilities |
| `GET` | `/berita` | `cms.public.posts.index` | Published news & articles directory (paginated) |
| `GET` | `/berita/{cmsPost:slug}` | `cms.public.posts.show` | Published article detail (`404` for draft/archived) |
| `GET` | `/pengumuman` | `cms.public.announcements` | Published official announcements |
| `GET` | `/galeri` | `cms.public.gallery` | Published photo gallery |
| `GET` | `/kontak` | `cms.public.contact` | Contact & pesantren location details |
| `GET` | `/sitemap.xml` | `cms.public.sitemap` | Lightweight dynamic XML sitemap of published pages/posts |
| `GET` | `/cms-media/{path}` | `cms.public.media` | Streams MIME-verified `cms/media/*` image bytes cleanly without symlinks |

### Website CMS Admin Routes (`/admin/cms`)
| Method | URI | Name | Permission |
|---|---|---|---|
| `GET` | `/admin/cms/pages` | `cms.admin.pages.index` | `cms.pages.view` |
| `PUT` | `/admin/cms/pages/{cmsPage:public_id}` | `cms.admin.pages.update` | `cms.pages.manage` |
| `GET` | `/admin/cms/posts` | `cms.admin.posts.index` | `cms.posts.view` |
| `POST` | `/admin/cms/posts` | `cms.admin.posts.store` | `cms.posts.manage` |
| `PUT` | `/admin/cms/posts/{cmsPost:public_id}` | `cms.admin.posts.update` | `cms.posts.manage` |
| `DELETE` | `/admin/cms/posts/{cmsPost:public_id}` | `cms.admin.posts.destroy` | `cms.posts.manage` |
| `GET` | `/admin/cms/gallery` | `cms.admin.gallery.index` | `cms.gallery.view` |
| `POST` | `/admin/cms/gallery` | `cms.admin.gallery.store` | `cms.gallery.manage` |
| `PUT` | `/admin/cms/gallery/{cmsGalleryItem:public_id}` | `cms.admin.gallery.update` | `cms.gallery.manage` |
| `DELETE` | `/admin/cms/gallery/{cmsGalleryItem:public_id}` | `cms.admin.gallery.destroy` | `cms.gallery.manage` |

### PPDB Online Public Routes (`App\Modules\PpdbOnline`)
| Method | URI | Name | Middleware |
|---|---|---|---|
| `GET` | `/ppdb` | `ppdb.public.landing` | `web` |
| `GET` | `/ppdb/daftar` | `ppdb.public.form` | `web` |
| `POST` | `/ppdb/daftar` | `ppdb.public.submit` | `['web', 'throttle:10,1']` |
| `GET` | `/ppdb/bukti` | `ppdb.public.receipt` | `web` |
| `GET` | `/ppdb/cek-status` | `ppdb.public.status` | `web` |
| `POST` | `/ppdb/cek-status` | `ppdb.public.status.check` | `['web', 'throttle:15,1']` |
| `POST` | `/ppdb/perbaikan-berkas` | `ppdb.public.documents.reupload` | `['web', 'throttle:10,1']` |

### PPDB Online Admin Routes (`/admin/ppdb`)
| Method | URI | Name | Permission |
|---|---|---|---|
| `GET` | `/admin/ppdb/waves` | `ppdb.admin.waves.index` | `ppdb.waves.view` |
| `POST` | `/admin/ppdb/waves` | `ppdb.admin.waves.store` | `ppdb.waves.manage` |
| `PUT` | `/admin/ppdb/waves/{ppdbWave:public_id}` | `ppdb.admin.waves.update` | `ppdb.waves.manage` |
| `POST` | `/admin/ppdb/waves/{ppdbWave:public_id}/activate` | `ppdb.admin.waves.activate` | `ppdb.waves.manage` |
| `GET` | `/admin/ppdb/applicants` | `ppdb.admin.applicants.index` | `ppdb.applicants.view` |
| `POST` | `/admin/ppdb/applicants/convert-batch` | `ppdb.admin.applicants.convert-batch` | `ppdb.applicants.convert` |
| `GET` | `/admin/ppdb/applicants/{ppdbApplicant:public_id}` | `ppdb.admin.applicants.show` | `ppdb.applicants.view` |
| `POST` | `/admin/ppdb/applicants/{ppdbApplicant:public_id}/status` | `ppdb.admin.applicants.status` | `ppdb.applicants.verify` / `ppdb.applicants.decide` |
| `POST` | `/admin/ppdb/applicants/{ppdbApplicant:public_id}/convert` | `ppdb.admin.applicants.convert` | `ppdb.applicants.convert` |
| `GET` | `/admin/ppdb/documents/{ppdbApplicantDocument:public_id}/download` | `ppdb.admin.documents.download` | `ppdb.applicants.view` |
