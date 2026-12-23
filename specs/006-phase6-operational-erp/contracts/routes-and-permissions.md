# Phase 6 Contracts: Routes & Permissions

**Modules**: `KeuanganPondok`, `ManajemenAsrama`, `AbsensiPerizinan`, `TahfidzKeagamaan`, `PortalSantriWali`, `ReportingAnalytics`  
**Authenticated Route Middleware**: `['auth', 'verified.active', 'mfa.verified', 'force.password.change']`

---

## 1. Phase 6 Permissions (17 Slugs)

| Permission Slug | Module | Purpose |
|---|---|---|
| `finance.view` | `finance` | View fee types, invoices, payments, and arrears |
| `finance.manage_fees` | `finance` | Manage fee types and generate student invoices with discounts/scholarships |
| `finance.collect_payment` | `finance` | Record manual cashier payments and print PDF receipts |
| `finance.void` | `finance` | Void erroneous invoices or payments with mandatory reason & audit |
| `dormitories.view` | `dormitory` | View dormitory buildings, rooms, and student occupancy |
| `dormitories.manage` | `dormitory` | Manage buildings, rooms, and student room placements/transfers |
| `attendance.view` | `attendance` | View daily/session student attendance records |
| `attendance.manage` | `attendance` | Record and update daily/session attendance |
| `permissions.view` | `permissions` | View student leave/exit requests and late return statuses |
| `permissions.request` | `permissions` | Submit student leave/exit permission requests |
| `permissions.approve` | `permissions` | Approve/reject student leave permissions and record returns |
| `tahfidz.view` | `tahfidz` | View tahfidz memorization records and religious activities |
| `tahfidz.manage` | `tahfidz` | Record ziyadah/murojaah hafalan and evaluations |
| `religious-activities.manage` | `tahfidz` | Record pondok religious activity sessions and participation |
| `reports.view` | `reporting` | View cross-module Reporting & Analytics dashboard |
| `reports.export` | `reporting` | Export safe CSV and PDF operational summary reports |
| `portal.operational.view` | `portal` | Read-only own/linked-children Finance, Dormitory, Attendance, Permission & Tahfidz view (`santri`, `wali-santri`) |

### Role Matrix Across the 11 Institutional Roles

- `super-administrator`, `administrator-pondok`: all 16 staff permissions (`finance.*`, `dormitories.*`, `attendance.*`, `permissions.*`, `tahfidz.*`, `religious-activities.manage`, `reports.*`)
- `bendahara`: `finance.view`, `finance.manage_fees`, `finance.collect_payment`, `finance.void`, `reports.view`, `reports.export`
- `pengurus-asrama`: `dormitories.view`, `dormitories.manage`, `attendance.view`, `attendance.manage`, `permissions.view`, `permissions.request`, `permissions.approve`, `tahfidz.view`, `tahfidz.manage`, `religious-activities.manage`
- `pengasuh`, `kepala-sekolah`: `finance.view`, `dormitories.view`, `attendance.view`, `permissions.view`, `permissions.approve`, `tahfidz.view`, `reports.view`, `reports.export`
- `admin-akademik`: `attendance.view`, `attendance.manage`, `permissions.view`, `permissions.request`, `tahfidz.view`, `reports.view`, `reports.export`
- `guru-ustaz`, `wali-kelas`: `attendance.view`, `attendance.manage`, `permissions.view`, `permissions.request`, `tahfidz.view`, `tahfidz.manage`, `religious-activities.manage`
- `santri`, `wali-santri`: `portal.operational.view` only (strictly scoped to self or linked children; `403` on all operational admin routes!)

---

## 2. Route Contracts

### Finance (`KeuanganPondok` — `/finance`)
- `GET /finance` -> `finance.index` (`finance.view`)
- `POST /finance/fee-types` -> `finance.fee-types.store` (`finance.manage_fees`)
- `PUT /finance/fee-types/{feeType:public_id}` -> `finance.fee-types.update` (`finance.manage_fees`)
- `POST /finance/invoices` -> `finance.invoices.store` (`finance.manage_fees`)
- `POST /finance/invoices/generate-batch` -> `finance.invoices.generate-batch` (`finance.manage_fees`)
- `GET /finance/invoices/{studentInvoice:public_id}` -> `finance.invoices.show` (`finance.view`)
- `POST /finance/invoices/{studentInvoice:public_id}/payments` -> `finance.payments.store` (`finance.collect_payment`)
- `POST /finance/invoices/{studentInvoice:public_id}/void` -> `finance.invoices.void` (`finance.void`)
- `POST /finance/payments/{paymentTransaction:public_id}/void` -> `finance.payments.void` (`finance.void`)
- `GET /finance/payments/{paymentTransaction:public_id}/receipt` -> `finance.payments.receipt` (`finance.view`)

### Dormitory (`ManajemenAsrama` — `/dormitories`)
- `GET /dormitories` -> `dormitories.index` (`dormitories.view`)
- `POST /dormitories/buildings` -> `dormitories.buildings.store` (`dormitories.manage`)
- `PUT /dormitories/buildings/{dormitoryBuilding:public_id}` -> `dormitories.buildings.update` (`dormitories.manage`)
- `POST /dormitories/rooms` -> `dormitories.rooms.store` (`dormitories.manage`)
- `PUT /dormitories/rooms/{dormitoryRoom:public_id}` -> `dormitories.rooms.update` (`dormitories.manage`)
- `POST /dormitories/placements` -> `dormitories.placements.store` (`dormitories.manage`)

### Attendance & Permissions (`AbsensiPerizinan` — `/attendance` & `/permissions`)
- `GET /attendance` -> `attendance.index` (`attendance.view`)
- `POST /attendance` -> `attendance.store` (`attendance.manage`)
- `GET /permissions` -> `permissions.index` (`permissions.view`)
- `POST /permissions` -> `permissions.store` (`permissions.request`)
- `POST /permissions/{studentPermission:public_id}/approve` -> `permissions.approve` (`permissions.approve`)
- `POST /permissions/{studentPermission:public_id}/reject` -> `permissions.reject` (`permissions.approve`)
- `POST /permissions/{studentPermission:public_id}/return` -> `permissions.return` (`permissions.approve`)

### Tahfidz & Religious Activities (`TahfidzKeagamaan` — `/tahfidz`)
- `GET /tahfidz` -> `tahfidz.index` (`tahfidz.view`)
- `POST /tahfidz/records` -> `tahfidz.records.store` (`tahfidz.manage`)
- `POST /tahfidz/activities` -> `tahfidz.activities.store` (`religious-activities.manage`)

### Reporting & Analytics (`ReportingAnalytics` — `/reports`)
- `GET /reports` -> `reports.index` (`reports.view`)
- `GET /reports/export-csv` -> `reports.export-csv` (`reports.export`)
- `GET /reports/export-pdf` -> `reports.export-pdf` (`reports.export`)

### Operational Student & Multi-Child Guardian Portal (`PortalSantriWali` — `/portal/operasional`)
- `GET /portal/operasional` -> `portal.operational.index` (`portal.operational.view`)
- `GET /portal/operasional/payments/{paymentTransaction:public_id}/receipt` -> `portal.operational.receipt` (`portal.operational.view` + child/self ownership check)
