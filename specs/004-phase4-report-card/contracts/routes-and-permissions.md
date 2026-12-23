# Phase 4 Contracts: Routes & Permissions (`RaporOnline`)

**Module**: `App\Modules\RaporOnline`  
**Route Middleware (Authenticated)**: `['auth', 'verified.active', 'mfa.verified', 'force.password.change']`  
**Route Middleware (Public QR Verification)**: `['web', 'throttle:30,1']`

---

## 1. Phase 4 Permissions (11 Slugs)

| Permission Slug | Module | Purpose |
|---|---|---|
| `grading-schemes.view` | `report-cards` | View grading schemes, component weights, and predicate scales |
| `grading-schemes.manage` | `report-cards` | Create, update, and activate grading schemes (`sum = 100%`) |
| `scores.view` | `report-cards` | View subject grade sheets (scoped for teachers) |
| `scores.enter` | `report-cards` | Enter/submit component scores for assigned teaching assignments |
| `report-cards.view` | `report-cards` | View report cards (scoped for homeroom teachers; `published` only for students/guardians) |
| `report-cards.verify` | `report-cards` | Fill homeroom notes/attendance and mark report card `verified` |
| `report-cards.approve` | `report-cards` | Approve verified report card (`approved`) or return to draft |
| `report-cards.finalize` | `report-cards` | Lock & finalize report card (`finalized`) and mint QR verification token |
| `report-cards.publish` | `report-cards` | Publish finalized report card (`published`) for portal visibility |
| `report-cards.revise` | `report-cards` | Execute audited post-finalization revisions (`ReportCardRevision`) |
| `report-cards.export` | `report-cards` | Download individual or chunked batch report card PDFs |

### Role Matrix Across the 11 Institutional Roles

- `super-administrator`, `administrator-pondok`: all 11 permissions
- `admin-akademik`: all 11 permissions
- `pengasuh`, `kepala-sekolah`: `grading-schemes.view`, `scores.view`, `report-cards.view`, `report-cards.approve`, `report-cards.finalize`, `report-cards.publish`, `report-cards.revise`, `report-cards.export`
- `guru-ustaz`: `grading-schemes.view`, `scores.view`, `scores.enter` (strictly scoped to own `TeachingAssignment`)
- `wali-kelas`: `grading-schemes.view`, `scores.view`, `scores.enter` (own assignments), `report-cards.view`, `report-cards.verify`, `report-cards.export` (own homeroom classrooms)
- `santri`, `wali-santri`: `report-cards.view`, `report-cards.export` (strictly scoped to own/linked children's `published` report cards)
- `bendahara`, `pengurus-asrama`: no Phase 4 report card access

---

## 2. Route Contracts

> Static prefixes (`/schemes`, `/grading`, `/my`, `/batches`, `/classrooms/...`) MUST be declared BEFORE `{reportCard:public_id}` wildcard routes.

### Public Verification Route
| Method | URI | Name | Controller Action |
|---|---|---|---|
| `GET` | `/verify/report-card/{token}` | `report-cards.verify-qr` | `PublicReportCardVerificationController@show` |

### Grading Schemes (`US1`)
| Method | URI | Name | Permission |
|---|---|---|---|
| `GET` | `/report-cards/schemes` | `report-cards.schemes.index` | `grading-schemes.view` |
| `POST` | `/report-cards/schemes` | `report-cards.schemes.store` | `grading-schemes.manage` |
| `PUT` | `/report-cards/schemes/{gradingScheme:public_id}` | `report-cards.schemes.update` | `grading-schemes.manage` |
| `POST` | `/report-cards/schemes/{gradingScheme:public_id}/activate` | `report-cards.schemes.activate` | `grading-schemes.manage` |

### Teacher Grade Entry (`US2`)
| Method | URI | Name | Permission / Scope |
|---|---|---|---|
| `GET` | `/report-cards/grading` | `report-cards.grading.index` | `scores.view` (teacher scoped) |
| `POST` | `/report-cards/grading/{teachingAssignment:public_id}` | `report-cards.grading.save` | `scores.enter` + assignment owner |
| `POST` | `/report-cards/grading/{teachingAssignment:public_id}/submit` | `report-cards.grading.submit` | `scores.enter` + assignment owner |

### Portal Santri & Wali Santri (`US5`)
| Method | URI | Name | Permission / Scope |
|---|---|---|---|
| `GET` | `/report-cards/my` | `report-cards.my` | `report-cards.view` + child/self + `published` |

### Chunked Batch PDF Export (`US4`)
| Method | URI | Name | Permission |
|---|---|---|---|
| `GET` | `/report-cards/batches` | `report-cards.batches.index` | `report-cards.export` (non-portal roles) |
| `POST` | `/report-cards/batches` | `report-cards.batches.start` | `report-cards.export` (scoped) |
| `POST` | `/report-cards/batches/{pdfBatch:public_id}/chunk` | `report-cards.batches.chunk` | `report-cards.export` (scoped) |
| `GET` | `/report-cards/batches/{pdfBatch:public_id}/download` | `report-cards.batches.download` | `report-cards.export` (scoped) |

### Classroom Bulk Workflow Actions (`US3`)
| Method | URI | Name | Permission |
|---|---|---|---|
| `POST` | `/report-cards/classrooms/{classroom:public_id}/verify-all` | `report-cards.classrooms.verify-all` | `report-cards.verify` |
| `POST` | `/report-cards/classrooms/{classroom:public_id}/approve-all` | `report-cards.classrooms.approve-all` | `report-cards.approve` |
| `POST` | `/report-cards/classrooms/{classroom:public_id}/finalize-all` | `report-cards.classrooms.finalize-all` | `report-cards.finalize` |
| `POST` | `/report-cards/classrooms/{classroom:public_id}/publish-all` | `report-cards.classrooms.publish-all` | `report-cards.publish` |

### Report Card Workflow, Revisions & Single PDF (`US3`, `US4`)
| Method | URI | Name | Permission / Scope |
|---|---|---|---|
| `GET` | `/report-cards` | `report-cards.index` | `report-cards.view` |
| `GET` | `/report-cards/{reportCard:public_id}` | `report-cards.show` | `report-cards.view` + policy |
| `PUT` | `/report-cards/{reportCard:public_id}/homeroom` | `report-cards.homeroom.update` | `report-cards.verify` + homeroom scope |
| `POST` | `/report-cards/{reportCard:public_id}/verify` | `report-cards.verify` | `report-cards.verify` + homeroom scope |
| `POST` | `/report-cards/{reportCard:public_id}/return-draft` | `report-cards.return-draft` | `report-cards.verify` or `report-cards.approve` |
| `POST` | `/report-cards/{reportCard:public_id}/approve` | `report-cards.approve` | `report-cards.approve` |
| `POST` | `/report-cards/{reportCard:public_id}/finalize` | `report-cards.finalize` | `report-cards.finalize` |
| `POST` | `/report-cards/{reportCard:public_id}/publish` | `report-cards.publish` | `report-cards.publish` |
| `POST` | `/report-cards/{reportCard:public_id}/revise` | `report-cards.revise` | `report-cards.revise` |
| `GET` | `/report-cards/{reportCard:public_id}/pdf` | `report-cards.{id}.pdf` (`report-cards.pdf`) | `report-cards.export` + policy (`published` if portal user) |
