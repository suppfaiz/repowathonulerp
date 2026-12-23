# Phase 0 Research: Phase 6 — Operational ERP

**Feature**: `specs/006-phase6-operational-erp/spec.md`  
**Date**: 2026-11-17

## 1. Completing the 14-Module Constitution Architecture

- **Decision**: Organize Phase 6 across dedicated logical modules aligned cleanly with Constitution Principle II:
  - `App\Modules\KeuanganPondok` (#8 Keuangan Pondok)
  - `App\Modules\ManajemenAsrama` (#9 Manajemen Asrama)
  - `App\Modules\AbsensiPerizinan` (#10 Absensi dan Perizinan)
  - `App\Modules\TahfidzKeagamaan` (#11 Tahfidz dan Kegiatan Keagamaan)
  - `App\Modules\PortalSantriWali` (#12 Portal Santri dan Wali Santri — unified operational summary portal)
  - `App\Modules\ReportingAnalytics` (#13 Reporting & Analytics)
- **Rationale**: Completes all 14 modules specified in Constitution Principle II cleanly without cross-domain god-services. Each module keeps its own ServiceProvider, Policies, Form Requests, Services, Controllers, Livewire components, and Blade views.
- **Alternatives considered**: Dumping Finance, Dormitory, Attendance, Tahfidz, and Reports into one monolithic folder — rejected to maintain clear separation of concerns and authorization boundaries.

## 2. Gateway-Ready Manual Finance Architecture

- **Decision**: Implement `PaymentGatewayDriverInterface` with a built-in `ManualCashierGatewayDriver` used by Bendahara in Phase 6, while persisting gateway-extensible fields on `student_invoices` (`external_reference`) and `payment_transactions` (`channel`, `gateway_code`, `gateway_transaction_id`, `gateway_payload`). All balance computations, discount deductions (`net_amount = max(0, gross_amount - discount_amount)`), partial/full status transitions (`unpaid -> partial -> paid`), and transaction voids run strictly server-side inside `DB::transaction()` with `lockForUpdate()`.
- **Rationale**: Complies verbatim with the Constitution's *Payment Extensibility* mandate ("manual payment recording by Bendahara in Phase 6 while structuring invoice and payment models/services so external payment gateways can be integrated in a future release without schema breakage").
- **Alternatives considered**: Omitting gateway channel/reference columns until a future release — rejected because retroactive schema refactors on live financial ledgers violate Constitution Principle IV.

## 3. Dormitory Gender & Capacity Invariants

- **Decision**: Lock the target `DormitoryRoom` row (`lockForUpdate()`) inside `DormitoryPlacementService`, validate room/building active status, validate strict gender match (`putra` -> `L`, `putri` -> `P`), verify current active occupant count `< room.capacity`, close any prior active placement (`ended_at = now()`, `status = moved`), and synchronize `students.current_dormitory_label` cleanly (`"{building->name} / {$room->name}"`).
- **Rationale**: Mirrors the proven `StudentPlacementService` capacity/gender guard pattern from Phase 3 (`ManajemenAkademik`).
- **Alternatives considered**: Relying purely on soft UI room filtering — rejected per Constitution Principle III/IV.

## 4. Attendance Deduplication, Late Return Tracking & Light Shared-Hosting Reports

- **Decision**:
  - **Attendance**: Enforce composite unique key `(student_id, attendance_date, session_type, scope_key)` with idempotent batch upsert in `AttendanceService` and immutable audit log entries on status edits.
  - **Permissions**: Compute `is_late = actual_returned_at->greaterThan(expected_return_at)` on return recording, enforcing status gates (`pending -> approved | rejected`, `approved -> returned`).
  - **Reporting & Analytics**: Query aggregated `SUM`/`COUNT` metrics with indexed date ranges, education unit filters, and building filters; neutralize CSV cells starting with `=`, `+`, `-`, `@`, `\t`, `\r` against spreadsheet formula injection; render lightweight A4 summary PDFs via `barryvdh/laravel-dompdf`.
- **Rationale**: Runs within shared-hosting cPanel memory/time budgets without Elasticsearch, Redis, or external BI engines.
- **Alternatives considered**: Client-side DataTables loading thousands of unpaginated rows — rejected per Constitution Principle V.

## 5. Multi-Child Portal Anti-IDOR Enforcement

- **Decision**: `PortalOperasionalController` scopes queries exclusively to the authenticated student (`student.user_id === $user->id`) or guardian's linked children (`student_guardians.user_id === $user->id`), rejecting tampered child switches (`?student=...`) with `403`. Payment receipt PDF downloads (`GET /portal/operasional/payments/{paymentTransaction:public_id}/receipt`) authorize via `PaymentTransactionPolicy` / `ReportCard`-style ownership check (`403` for unrelated students).
- **Rationale**: Guarantees minor financial, attendance, permission, and tahfidz records remain strictly isolated per family.
- **Alternatives considered**: Using global shared receipt download routes keyed by numeric ID — rejected due to IDOR risk.
