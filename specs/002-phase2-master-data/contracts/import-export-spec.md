# Contracts: Import Template, Export Safety & PDF Biodata Spec

**Feature**: `002-phase2-master-data`

---

## 1. Student Bulk Import Format (`.xlsx` / `.csv`)

- **Accepted File Types**: Verified MIME for `.xlsx` (`application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`, zip signature) or `.csv` / `text/plain` (`<= 5 MB`, max `1,000` data rows per upload to keep shared-hosting execution safe).
- **Columns (Header Row 1)**:
  1. `nis` *(wajib, unik, maks 40 karakter)*
  2. `nisn` *(opsional, unik bila diisi, maks 20 karakter)*
  3. `nama_lengkap` *(wajib, maks 150 karakter)*
  4. `jenis_kelamin` *(wajib: `L` atau `P`)*
  5. `tempat_lahir` *(opsional)*
  6. `tanggal_lahir` *(wajib: format `YYYY-MM-DD`)*
  7. `nik` *(opsional, 16 digit bila diisi)*
  8. `kode_unit_pendidikan` *(wajib: harus cocok dengan `education_units.code` aktif, mis. `MTs`, `MA`, `MADIN`)*
  9. `tahun_masuk` *(wajib: 4 digit tahun, mis. `2026`)*
  10. `status_santri` *(opsional, default `aktif`: `aktif|cuti|lulus|pindah|keluar`)*
  11. `kelas_ringkas` *(opsional, maks 80 karakter)*
  12. `asrama_ringkas` *(opsional, maks 80 karakter)*
  13. `alamat` *(opsional)*
  14. `kota_kabupaten` *(opsional)*
  15. `asal_sekolah` *(opsional)*
  16. `nama_wali` *(opsional; jika diisi bersama `telepon_wali`, sistem membuat/menemukan wali & menautkannya)*
  17. `hubungan_wali` *(opsional: `ayah|ibu|wali`, default `wali`)*
  18. `telepon_wali` *(opsional, wajib jika `nama_wali` diisi)*

- **Validation & Transaction Behavior**:
  - Phase A (Parse & Validate): Read all rows sequentially via OpenSpout; collect every error with 1-based Excel row index (`Baris 5: NIS '2026001' sudah digunakan.`, `Baris 9: Kode unit 'XYZ' tidak ditemukan.`). Also check in-file duplicate `nis` / `nisn`.
  - Phase B (Atomic Persist): If validation errors exist, **do not insert partial dirty records** — return the row-by-row error summary to the user so they fix the spreadsheet and re-upload cleanly. If valid, persist inside a database transaction (`DB::transaction`) and record an `audit_logs` entry (`students.imported`, count of created records + guardians linked).

---

## 2. Export Formats & Formula Injection Protection

- **Formats**: `xlsx` (OpenSpout streaming), `csv` (UTF-8 with BOM for Indonesian Excel compatibility), `pdf` (DomPDF, max `500` rows per filtered list export).
- **Spreadsheet Cell Sanitization**: Any string cell starting with `=`, `+`, `-`, `@`, `\t`, or `\r` is prefixed with a single quote (`'`) before serialization.
- **Audit Trail**: Every export logs `students.exported` or `staff.exported` with actor, format (`xlsx|csv|pdf`), applied filter summary, and exported row count.

---

## 3. Student Biodata PDF Content Contract

Generated on-demand from `GET /master-data/students/{student:public_id}/biodata-pdf`:
- Header: Pondok name, address, phone, email, and logo (embedded directly from `PrivateStorageService` + `SettingService`, no external HTTP fetch).
- Identity block: Immutable `public_id` reference, NIS, NISN, status badge, entry year, education unit, current class/dormitory summary, and student private photo (if uploaded).
- Structured sections: Biodata Pribadi, Alamat Domisili, Riwayat Pendidikan Asal, Data Orang Tua / Wali Tertaut (hubungan, nama, kontak, status kontak utama/penanggung biaya).
- Footer: Printed timestamp (`Asia/Jakarta`) and authenticated requester name.
