# Feature Specification: Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai

**Feature Branch**: `002-phase2-master-data`

**Created**: 2026-11-15

**Status**: Draft

**Input**: User description: "Phase 2 — Master Data Santri, Wali Santri, & Guru/Pegawai"

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Pengelolaan Data Induk Santri & Identitas Permanen (Priority: P1)

Sebagai Admin Akademik atau Administrator Pondok, saya ingin mencatat, mencari, memfilter, melihat detail, memperbarui, dan mengarsipkan data induk santri beserta foto dan dokumen administrasinya, sehingga seluruh identitas dan riwayat santri tersimpan terstruktur, aman, dan tetap terhubung meskipun nomor induk santri (NIS), jenjang pendidikan, atau kelas berubah.

**Why this priority**: Data santri adalah entitas pusat seluruh ERP pesantren (akademik, rapor, keuangan, asrama, absensi, tahfidz, dan portal wali). Tanpa identitas internal yang konsisten dan arsip data santri yang akurat, modul operasional lain tidak dapat berdiri.

**Independent Test**: Masuk sebagai Admin Akademik atau Administrator Pondok, buat data santri baru dengan biodata, alamat, riwayat pendidikan asal, unit pendidikan, tahun masuk, dan status aktif; ubah NIS santri dan verifikasi identitas internal permanennya tidak berubah; unggah foto dan dokumen KK/Akta; cari dan filter daftar santri; lalu arsipkan santri uji dan pastikan jejak audit tercatat.

**Acceptance Scenarios**:

1. **Given** pengguna berizin (Administrator Pondok / Admin Akademik / Pengasuh) membuka daftar santri, **When** pengguna menambahkan santri baru dengan data wajib lengkap (nama lengkap, jenis kelamin, tanggal lahir, NIS, tahun masuk, unit pendidikan, dan status santri), **Then** sistem menyimpan profil santri dengan pengenal internal permanen yang tidak pernah berubah walaupun NIS atau jenjang diedit di kemudian hari.
2. **Given** profil santri sudah ada, **When** pengguna mengubah status santri (misalnya `aktif` → `cuti` atau `lulus`), memindahkan unit pendidikan, atau memperbarui biodata, **Then** sistem menyimpan perubahan secara utuh dan merekam nilai sebelum dan sesudah pada riwayat perubahan (audit trail) yang tidak dapat dimodifikasi.
3. **Given** database memuat lebih dari 1.000 data santri, **When** pengguna mencari berdasarkan nama, NIS, NISN, atau memfilter menurut jenis kelamin, unit pendidikan, tahun masuk, dan status santri, **Then** sistem menampilkan hasil terpaginasi secara cepat tanpa memuat seluruh tabel ke layar sekaligus.
4. **Given** seorang santri keluar atau datanya perlu diarsipkan, **When** admin mengarsipkan data santri, **Then** santri tidak lagi muncul pada daftar aktif bawaan namun seluruh data historis dan dokumen tetap tersimpan untuk keperluan audit/referensi, serta dapat dipulihkan oleh admin berizin tinggi.
5. **Given** pengguna peran tidak berizin (misalnya Bendahara untuk operasi edit/arsip, atau Wali Santri untuk data santri lain), **When** mencoba mengakses atau memodifikasi data santri di luar hak aksesnya, **Then** sistem menolak permintaan tersebut.

---

### User Story 2 - Relasi Orang Tua / Wali Santri & Isolasi Akses Multi-Anak (Priority: P1)

Sebagai Administrator Pondok atau Admin Akademik, saya ingin mengelola data orang tua dan wali santri serta menautkan satu akun wali ke satu atau lebih santri (kakak-beradik di pondok), sehingga kontak keluarga akurat dan di portal nanti setiap wali hanya dapat melihat data anak yang tertaut langsung dengan akunnya.

**Why this priority**: Kesalahan penautan wali atau celah akses antar-keluarga berisiko membocorkan data pribadi anak. Dukungan multi-anak dan pemisahan data ayah, ibu, dan wali penerima akses portal harus benar sejak fase Master Data.

**Independent Test**: Buat data wali santri dengan satu nomor identitas/kontak, tautkan dua santri sekaligus dengan hubungan berbeda (mis. Ayah Kandung sebagai kontak utama untuk Anak A dan Wali untuk Anak B), aktifkan tautan ke akun pengguna `Wali Santri`, lalu uji bahwa akun wali tersebut hanya dapat melihat kedua anaknya dan ditolak saat mencoba mengakses profil santri ketiga melalui URL atau ID langsung.

**Acceptance Scenarios**:

1. **Given** admin membuka profil santri atau direktori wali santri, **When** admin menambahkan atau memilih wali santri dan menautkannya ke satu atau beberapa santri beserta jenis hubungan (`Ayah`, `Ibu`, `Wali Lainnya`) dan penanda kontak utama/penanggung biaya, **Then** sistem menyimpan hubungan many-to-many tanpa menduplikasi biodata wali.
2. **Given** wali santri memiliki beberapa anak di pondok, **When** akun pengguna wali santri ditautkan dan wali membuka ringkasan data anak yang diizinkan, **Then** wali dapat berpindah melihat biodata dasar masing-masing anaknya saja.
3. **Given** seorang wali santri mencoba mengakses detail atau foto/dokumen santri yang bukan anaknya melalui manipulasi URL atau pengenal dokumen, **When** permintaan diterima sistem, **Then** sistem memblokir akses dan tidak membocorkan keberadaan maupun isi data anak lain.

---

### User Story 3 - Dokumen Administrasi & Foto Santri pada Penyimpanan Privat (Priority: P2)

Sebagai Admin Akademik atau Tata Usaha Pondok, saya ingin mengunggah dan mengunduh foto santri serta dokumen administrasi (Kartu Keluarga, Akta Kelahiran, Ijazah, KTP Orang Tua/Wali, Surat Keterangan Kesehatan) secara aman, sehingga berkas sensitif santri dan keluarga tidak dapat diakses langsung dari alamat web publik.

**Why this priority**: Dokumen kependudukan dan foto anak adalah data pribadi sensitif. Penyimpanan publik tanpa otorisasi melanggar prinsip perlindungan data anak dan keamanan sistem.

**Independent Test**: Unggah dokumen KK berformat PDF dan foto santri berformat JPG pada profil santri; uji berkas tidak dapat dibuka oleh pengunjung anonim maupun pengguna tanpa hak akses; uji berkas berbahaya yang disamarkan berekstensi `.jpg` atau `.pdf` ditolak; dan verifikasi admin berizin dapat melihat pratinjau/mengunduh berkas dengan catatan audit.

**Acceptance Scenarios**:

1. **Given** admin berizin membuka tab dokumen pada profil santri, **When** admin mengunggah foto atau dokumen administrasi dengan jenis berkas dan batas ukuran yang sah (gambar PNG/JPG/WebP atau PDF sesuai kategori), **Then** sistem memvalidasi isi asli berkas (bukan hanya ekstensi nama berkas), menyimpannya di area privat non-publik, dan mencatat metadata dokumen (kategori, nomor dokumen opsional, pengunggah, waktu unggah).
2. **Given** seseorang mencoba mengunggah skrip atau berkas berbahaya yang diganti namanya menjadi `.png` atau `.pdf`, **When** berkas dikirim ke sistem, **Then** sistem menolak unggahan dengan pesan validasi yang jelas dan tidak menyimpannya ke disk.
3. **Given** pengguna berizin (atau Wali Santri untuk dokumen anaknya yang diizinkan) meminta unduhan atau pratinjau foto/dokumen, **When** melewati kontrol otorisasi, **Then** sistem menyalurkan berkas secara aman dan mencatat akses unduh dokumen sensitif pada audit log.

---

### User Story 4 - Master Data Guru / Ustaz, Pegawai, & Unit Pendidikan (Priority: P2)

Sebagai Administrator Pondok atau Kepala Madrasah, saya ingin mengelola data induk Unit Pendidikan (formal dan diniyah), Guru / Ustaz, serta Pegawai / Staf pondok termasuk penautan opsional ke akun pengguna sistem, sehingga struktur SDM pendidik dan tenaga kependidikan siap digunakan untuk penugasan mengajar, wali kelas, dan administrasi.

**Why this priority**: Modul Akademik (Phase 3), Tahfidz, dan Asrama membutuhkan daftar Guru/Ustaz, Pegawai, dan Unit Pendidikan yang terstandar serta terhubung dengan akun RBAC pada Phase 1.

**Independent Test**: Buat/kelola daftar Unit Pendidikan (mis. MTs, MA, Madrasah Diniyah), tambah profil Guru/Ustaz dengan NIY, keahlian, status kepegawaian, dan tautan ke akun user role `Guru / Ustaz`, tambah profil Pegawai tata usaha/bendahara, unggah berkas kepegawaian privat, lalu filter dan cari direktori Guru & Pegawai.

**Acceptance Scenarios**:

1. **Given** Administrator Pondok mengelola referensi Unit Pendidikan, **When** menambah atau memperbarui unit pendidikan (kode, nama, jenis `formal`/`diniyah`/`tahfidz`, status aktif), **Then** unit aktif langsung tersedia sebagai pilihan pada formulir santri dan penugasan SDM.
2. **Given** Administrator Pondok membuka manajemen Guru & Pegawai, **When** membuat data guru/ustaz atau pegawai baru (dengan NIY/NIP unik bila diisi, biodata, pendidikan terakhir, jabatan/bidang ajar, status kepegawaian, dan kontak), **Then** sistem menyimpan profil terstruktur lengkap dengan pengenal internal permanen dan riwayat perubahan.
3. **Given** seorang guru atau staf juga memiliki akun login sistem dari Phase 1, **When** admin menautkan profil guru/pegawai ke akun pengguna yang sesuai, **Then** satu akun pengguna terhubung konsisten ke profil kepegawaiannya tanpa boleh ditautkan ganda ke dua profil SDM berbeda secara tidak sah.
4. **Given** pengguna hanya memiliki hak baca direktori pegawai atau bukan admin kepegawaian, **When** mencoba membuat, mengubah, menonaktifkan, atau mengunduh dokumen privat kepegawaian, **Then** sistem membatasi aksi sesuai peran dan izinnya.

---

### User Story 5 - Impor Massal Excel/CSV, Ekspor Terbatas, & Laporan Biodata PDF (Priority: P2)

Sebagai Admin Akademik atau Administrator Pondok, saya ingin mengimpor data santri (dan wali terkait) dari berkas CSV/Excel secara bertahap dengan validasi ketat, serta mengekspor daftar atau biodata resmi santri maupun guru/pegawai ke format Excel/CSV dan PDF sesuai hak akses, sehingga migrasi data awal pondok berjalan cepat tanpa mengorbankan integritas atau kebocoran data.

**Why this priority**: Pondok pesantren umumnya sudah memiliki ratusan hingga ribuan data santri di spreadsheet. Migrasi manual satu per satu tidak realistis, sementara ekspor massal wajib dikontrol karena berisiko membocorkan data pribadi anak.

**Independent Test**: Unduh templat impor CSV/Excel resmi, unggah file berisi campuran baris valid dan baris bermasalah (mis. NIS duplikat atau format tanggal salah), pastikan sistem memberi laporan kesalahan per nomor baris dan hanya mengimpor setelah valid (atau melaporkan baris gagal dengan jelas), lalu uji ekspor Excel dan PDF oleh peran berizin serta penolakan ekspor oleh peran yang dibatasi; verifikasi aktivitas impor/ekspor tercatat di audit log.

**Acceptance Scenarios**:

1. **Given** admin mengunduh templat impor santri resmi, **When** admin mengunggah berkas CSV atau Excel berisi puluhan hingga ratusan baris data santri, **Then** sistem memvalidasi format berkas (MIME/isi dan ukuran), memeriksa duplikasi NIS/NISN serta validitas unit pendidikan dan kolom wajib, lalu menyajikan ringkasan hasil validasi/impor beserta daftar kesalahan spesifik per nomor baris jika ada yang gagal.
2. **Given** admin berizin memfilter daftar santri atau guru/pegawai (mis. hanya santri aktif unit MTs angkatan 2026), **When** admin memilih ekspor Excel/CSV atau ekspor daftar PDF, **Then** sistem menghasilkan berkas sesuai filter aktif dengan pemrosesan yang aman untuk batas memori/waktu shared hosting dan merekam aktivitas ekspor beserta jumlah baris pada audit log.
3. **Given** admin membuka halaman detail seorang santri, **When** admin memilih cetak/unduh **Biodata Santri PDF**, **Then** sistem menghasilkan dokumen PDF rapi berisi kop identitas pondok dari Phase 1, foto santri (jika ada), biodata lengkap, data orang tua/wali, serta tanggal cetak.
4. **Given** pengguna dengan peran tanpa izin ekspor sensitif (mis. Guru / Ustaz biasa atau Wali Santri) mencoba memanggil rute ekspor massal, **When** permintaan diproses, **Then** sistem menolak permintaan tersebut dan mencatat upaya akses tidak sah.

---

### Edge Cases

- **Perubahan NIS atau Pindah Jenjang**: Jika admin mengubah NIS santri karena kesalahan input awal atau pindah unit pendidikan internal, pengenal internal permanen santri tidak boleh berubah dan NIS lama tidak boleh memunculkan duplikat aktif yang menimpa santri lain.
- **NISN Kosong atau Ganda**: Santri yang belum memiliki NISN dapat disimpan dengan NISN kosong (`nullable`); jika NISN diisi, sistem menolak duplikasi NISN antar santri aktif/terarsip kecuali pada santri yang sama saat edit.
- **Penghapusan Wali dengan Anak Tertaut**: Wali santri yang masih tertaut ke satu atau lebih santri aktif tidak boleh dihapus paksa secara permanen sehingga anak menjadi tanpa referensi wali; admin harus melepas/mengalihkan tautan atau menonaktifkan akun terlebih dahulu.
- **Akun Pengguna Tertaut Ganda**: Satu akun pengguna (`user`) tidak boleh ditautkan ke lebih dari satu profil santri atau lebih dari satu profil guru/pegawai secara bersamaan.
- **Konflik Edit Konkuren**: Jika dua admin membuka dan menyimpan profil santri/wali/guru yang sama secara bersamaan, pembaruan dengan stempel waktu versi lama ditolak dengan peringatan agar data admin pertama tidak tertimpa diam-diam.
- **File Impor Besar / Karakter Khusus**: Berkas impor CSV/Excel yang berisi nama berkarakter tanda petik, awalan rumus berbahaya (formula injection seperti `=`, `+`, `-`, `@` pada sel ekspor CSV/Excel), atau jumlah baris melebihi batas sekali proses aman shared hosting harus disanitasi pada ekspor dan dibatasi ukuran/jumlah barisnya dengan pesan yang jelas.
- **Dokumen Korup atau Tidak Tersedia**: Jika berkas fisik di penyimpanan privat hilang/korup saat diminta unduh, sistem menampilkan pesan ramah tanpa membocorkan path internal server.

## Requirements *(mandatory)*

### Functional Requirements

#### Data Induk Santri & Unit Pendidikan
- **FR-001**: Sistem MUST menyediakan pengelolaan referensi **Unit Pendidikan** (kode unit unik, nama unit, kategori `formal`/`diniyah`/`tahfidz`, urutan tampilan, dan status aktif) untuk menstandardisasi jenjang santri dan SDM.
- **FR-002**: Sistem MUST menghasilkan dan menyimpan **pengenal internal permanen (immutable internal identifier)** untuk setiap santri, wali, guru, dan pegawai secara otomatis sejak pembuatan data, yang tidak dapat diubah oleh pengguna.
- **FR-003**: Sistem MUST mendukung tambah, lihat detail, ubah, dan arsip (soft-delete) data santri mencakup NIS unik, NISN opsional unik, biodata lengkap (nama lengkap, nama panggilan opsional, jenis kelamin, tempat lahir, tanggal lahir, NIK opsional, anak ke / jumlah saudara opsional, golongan darah/catatan kesehatan dasar opsional), alamat terstruktur, riwayat pendidikan asal, tahun masuk, unit pendidikan saat ini, ringkasan penempatan kelas/asrama saat ini (untuk kompatibilitas sebelum dan sesudah Phase 3/6), serta status santri (`aktif`, `cuti`, `lulus`, `pindah`, `keluar`).
- **FR-004**: Sistem MUST menjaga agar pengarsipan santri tidak menghapus data historis secara permanen dan mendukung pemulihan arsip oleh peran berizin tinggi, sambil tetap melindungi keunikan NIS aktif.
- **FR-005**: Sistem MUST menyediakan pencarian dan penyaringan daftar santri terpaginasi di server berdasarkan kata kunci (nama, NIS, NISN), jenis kelamin, unit pendidikan, tahun masuk, dan status santri.
- **FR-006**: Sistem MUST merekam setiap pembuatan, perubahan nilai field penting, perubahan status, pengarsipan, dan pemulihan data santri pada audit trail yang tidak dapat diubah beserta nilai sebelum dan sesudahnya.

#### Orang Tua, Wali Santri, & Isolasi Akses
- **FR-007**: Sistem MUST mendukung pengelolaan entitas Wali Santri (nama lengkap, hubungan keluarga, NIK opsional, pekerjaan, pendidikan, nomor telepon/WhatsApp, email opsional, alamat) dan penautan many-to-many ke satu atau beberapa santri sekaligus dengan atribut peran (`ayah`, `ibu`, `wali`), penanda wali utama, dan penanda penerima kontak darurat/tagihan.
- **FR-008**: Sistem MUST mendukung penautan opsional satu akun pengguna berstatus `Wali Santri` (atau `Santri`) ke profil wali (atau santri) terkait, dengan pencegahan tautan ganda satu akun ke profil berbeda.
- **FR-009**: Sistem MUST menegakkan isolasi data berbasis backend (anti-IDOR) pada seluruh halaman/endpoint detail, foto, dan dokumen sehingga akun `Wali Santri` hanya dapat melihat data dan berkas milik anak yang tertaut langsung dengannya, serta akun `Santri` (bila diaktifkan) hanya dapat melihat profil dirinya sendiri.

#### Foto & Dokumen Administrasi Privat
- **FR-010**: Sistem MUST mendukung unggah foto santri, foto guru/pegawai, serta dokumen administrasi berkategori (`kk`, `akta_kelahiran`, `ijazah`, `ktp_wali`, `surat_kesehatan`, `sk_pegawai`, `sertifikat`, `lainnya`) ke direktori penyimpanan privat di luar area publik web.
- **FR-011**: Sistem MUST memvalidasi seluruh berkas unggahan berdasarkan tipe konten/MIME asli dan batas ukuran (maksimal `2 MB` untuk foto JPG/PNG/WebP dan maksimal `5 MB` untuk dokumen PDF/gambar), menolak berkas yang disamarkan, serta menyimpan berkas dengan nama teracak yang aman.
- **FR-012**: Sistem MUST melayani tampilan/unduhan foto dan dokumen hanya melalui rute pengontrol terotorisasi dengan header keamanan yang mencegah eksekusi skrip di browser, serta mencatat akses unduh dokumen sensitif ke audit log.

#### Master Data Guru / Ustaz & Pegawai
- **FR-013**: Sistem MUST menyediakan manajemen terstruktur untuk **Guru / Ustaz** dan **Pegawai / Staf** mencakup NIY/NIP (unik opsional bila diisi), NUPTK/NIG opsional, kategori personel (`guru`, `pegawai`, atau `guru_dan_pegawai`), biodata, pendidikan terakhir, bidang keahlian / jabatan / unit tugas, status kepegawaian (`tetap`, `kontrak`, `honorer`, `mengabdi`, `nonaktif`), tanggal mulai bertugas, kontak, alamat, foto, dokumen kepegawaian privat, dan penautan opsional ke akun pengguna Phase 1.
- **FR-014**: Sistem MUST menyediakan pencarian, filter (kategori personel, unit pendidikan, status kepegawaian), paginasi server-side, dan audit trail perubahan data Guru & Pegawai.

#### Impor, Ekspor, & Cetak PDF
- **FR-015**: Sistem MUST menyediakan unduhan templat dan fitur **Impor Massal CSV/Excel** untuk data santri (beserta informasi dasar orang tua/wali) dengan validasi MIME/isi berkas, pemeriksaan aturan per baris dalam transaksi yang aman, batas baris per unggahan agar aman dari timeout shared hosting (mis. maksimal `1.000` baris per berkas), serta umpan balik terperinci per nomor baris untuk baris yang gagal.
- **FR-016**: Sistem MUST menyediakan fitur **Ekspor Excel/CSV** dan **Ekspor PDF** untuk daftar data (mengikuti filter aktif) serta **Cetak Biodata Santri PDF** per individu yang memformat ulang sel ekspor teks agar aman dari CSV/Excel formula injection.
- **FR-017**: Sistem MUST membatasi fitur impor, ekspor massal, dan akses dokumen sensitif hanya kepada peran berizin di tingkat server serta merekam setiap kejadian impor dan ekspor (aktor, jenis berkas, cakupan filter, jumlah baris) ke audit log.

#### Keamanan Konkurensi & Integrasi Shell Phase 1
- **FR-018**: Sistem MUST menerapkan deteksi edit konkuren (optimistic concurrency) pada pembaruan profil santri, wali, dan guru/pegawai agar edit bersamaan tidak menimpa data secara diam-diam.
- **FR-019**: Seluruh halaman Master Data MUST terintegrasi ke dalam enterprise shell Phase 1 (`#142B4B` design tokens, sidebar dinamis berbasis permission, breadcrumb, modal/konfirmasi dialog, toast notification, empty state, dan loading state).

### Key Entities *(include if feature involves data)*

- **Unit Pendidikan (`EducationUnit`)**: Representasi jenjang/satuan pendidikan di pondok (mis. MI/SD, MTs/SMP, MA/SMA, Madrasah Diniyah, Tahfidz) dengan kode, nama, jenis, urutan, dan status aktif.
- **Santri (`Student`)**: Entitas peserta didik pondok dengan pengenal internal permanen, NIS, NISN, biodata, alamat, pendidikan sebelumnya, tahun masuk, referensi unit pendidikan, ringkasan penempatan saat ini, status santri, path foto privat, dan penautan opsional ke akun pengguna santri.
- **Wali Santri (`Guardian`)**: Entitas orang tua/wali dengan pengenal internal permanen, identitas, kontak, pekerjaan, alamat, dan penautan opsional ke akun pengguna `Wali Santri`.
- **Relasi Santri–Wali (`StudentGuardian`)**: Penghubung many-to-many antara Santri dan Wali Santri yang menyimpan jenis hubungan (`ayah`, `ibu`, `wali`), status kontak utama, dan penanggung administrasi.
- **Guru / Ustaz & Pegawai (`StaffProfile` / `Teacher` & `Employee`)**: Profil SDM pengajar dan tenaga kependidikan dengan pengenal internal permanen, kategori personel (`guru`, `pegawai`, `keduanya`), NIP/NIY, NUPTK, kualifikasi, jabatan/bidang ajar, status kepegawaian, kontak, foto privat, dan penautan opsional ke akun pengguna sistem.
- **Dokumen Administrasi (`PersonDocument`)**: Metadata berkas privat yang tertaut secara aman ke Santri atau Guru/Pegawai (kategori dokumen, nomor/judul dokumen, lokasi penyimpanan privat, MIME asli, ukuran berkas, tanggal kedaluwarsa opsional, dan pencatat unggahan).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Admin Akademik dapat mendaftarkan santri baru lengkap beserta data wali dan minimal 1 dokumen unggahan dalam waktu di bawah **3 menit** melalui antarmuka yang jelas dan responsif.
- **SC-002**: Pencarian dan penyaringan direktori pada dataset **2.000+ data santri** dan **300+ data guru/pegawai** mengembalikan halaman hasil dalam waktu di bawah **2 detik** pada lingkungan shared hosting standar tanpa kehabisan memori.
- **SC-003**: **100%** upaya akses lintas-anak oleh akun `Wali Santri`, akses dokumen privat langsung tanpa login, unggahan berkas berbahaya berkedok gambar/PDF, maupun ekspor massal oleh peran tanpa izin ditolak oleh kontrol backend.
- **SC-004**: Impor berkas templat berisi **500 baris data santri** selesai tervalidasi dan tersimpan (atau melaporkan daftar baris bermasalah secara akurat) dalam **1 kali proses** di bawah batas waktu permintaan standar shared hosting (`< 30 detik`).
- **SC-005**: Pembuatan dokumen **Biodata Santri PDF** individu dan ekspor daftar terfilter menghasilkan berkas valid yang sesuai isi database dan tercatat otomatis 100% di `audit_logs`.
- **SC-006**: Seluruh data historis, pengenal internal permanen, dan dokumen santri tetap utuh 100% setelah perubahan NIS, perubahan unit pendidikan, maupun proses arsip-pulihkan santri.

## Assumptions

- **Kompatibilitas Modul Phase 1**: Sistem menggunakan tabel `users`, sistem RBAC (`Role`, `Permission`, `AccessControlService`), `AuditLogService`, dan `PrivateStorageService` yang sudah dibangun di Phase 1 (`specs/001-phase1-foundation`).
- **Batas Ruang Lingkup dengan Phase 3 (Akademik) & Phase 6 (Asrama)**: Modul Kelas/Rombel terstruktur (`classes`, `student_enrollments`) dan Asrama (`dormitories`, `dormitory_assignments`) dibangun utuh di Phase 3 dan Phase 6. Pada Phase 2 ini, Santri menyimpan referensi `unit_pendidikan` yang sesungguhnya ditambah bidang teks/opsional ringkasan kelas & kamar saat ini agar informasi penempatan tetap bisa dicatat sejak awal dan siap dimigrasikan/dihubungkan saat Phase 3 & 6 diimplementasikan.
- **Akses Publik Terisolasi**: Halaman publik Website CMS & formulir pendaftaran PPDB Online belum termasuk dalam Phase 2 ini (dijadwalkan di fase berikutnya), namun struktur data Santri dan Wali pada Phase 2 dirancang agar kelak pendaftar PPDB yang diterima dapat dikonversi langsung menjadi `Santri` dan `Wali Santri` tanpa duplikasi skema.
- **Pendekatan Shared-Hosting untuk Spreadsheet & PDF**: Pembuatan dan pembacaan berkas spreadsheet/CSV maupun dokumen PDF berjalan penuh di dalam aplikasi web tanpa memerlukan layanan browser eksternal atau proses terpisah, sehingga aman dijalankan pada shared hosting cPanel standar.
- **Izin Baru RBAC**: Daftar izin Phase 2 menambahkan kontrol akses granular (`students.*`, `guardians.*`, `staff.*`, `education-units.*`, `documents.*`) yang dipetakan ke 11 peran pondok tanpa mengubah izin Phase 1.
