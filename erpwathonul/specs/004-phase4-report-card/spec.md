# Feature Specification: Phase 4 — Modul Rapor Online & Portal Wali Santri

**Feature Branch**: `004-phase4-report-card`  
**Created**: 2026-11-15  
**Status**: Draft  
**Input**: User description: "Phase 4 — Modul Rapor Online: Konfigurasi komponen dan bobot nilai per unit/kurikulum, input nilai guru hanya untuk kelas & mapel yang diampu, alur verifikasi Wali Kelas, persetujuan Kepala Sekolah/Pengasuh, finalisasi & penguncian rapor, alur revisi pasca-finalisasi teraudit, generate PDF rapor massal secara chunked yang kompatibel shared hosting cPanel dilengkapi verifikasi QR Code publik terbatas, serta Portal Rapor Wali Santri (mendukung multi-anak) dan Santri yang hanya menampilkan rapor terpublikasi."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Konfigurasi Komponen Penilaian, Bobot, & Skala Predikat (Priority: P1)

Admin Akademik mengonfigurasi skema penilaian akademik untuk setiap Unit Pendidikan (dan jalur/kurikulum formal, diniyah, maupun tahfidz) pada semester berjalan atau antar-semester. Setiap skema memuat komponen penilaian beserta persentase bobotnya (misalnya Tugas/Harian, Praktik/Hafalan, Penilaian Tengah Semester, dan Penilaian Akhir Semester) yang jumlah totalnya harus tepat 100%, serta skala predikat/ketuntasan nilai.

**Why this priority**: Seluruh perhitungan nilai rapor guru, peringkat/predikat santri, dan pencetakan rapor bergantung pada definisi komponen serta bobot nilai yang valid (tepat 100%).

**Independent Test**: Admin Akademik membuat skema penilaian untuk unit Madrasah Tsanawiyah dan Madrasah Diniyah, mencoba menyimpan konfigurasi dengan total bobot bukan 100% dan ditolak, lalu melengkapi bobot hingga tepat 100% dan memverifikasi skema siap digunakan untuk input nilai.

**Acceptance Scenarios**:

1. **Given** Admin Akademik berada pada menu konfigurasi penilaian, **When** menambahkan komponen nilai pada suatu skema unit/kurikulum dengan total bobot kurang atau lebih dari 100% lalu mencoba mengaktifkannya, **Then** sistem menolak aktivasi dan menampilkan pesan jelas mengenai selisih persentase bobot.
2. **Given** skema penilaian memiliki beberapa komponen dengan total bobot tepat 100% dan batas skala predikat terdefinisi tanpa celah atau tumpang tindih, **When** Admin Akademik menyimpan dan mengaktifkan skema tersebut, **Then** skema tersedia sebagai acuan perhitungan otomatis saat Guru menginput nilai pada unit terkait.
3. **Given** skema penilaian sudah digunakan oleh nilai rapor santri yang tersimpan, **When** Admin Akademik mengubah bobot atau komponen, **Then** sistem menjaga integritas historis dengan mencegah perubahan destruktif pada rapor yang telah difinalisasi.

---

### User Story 2 - Input Nilai Guru Berbasis Penugasan & Perhitungan Otomatis (Priority: P1)

Guru atau Ustaz membuka lembar input nilai untuk semester tertentu dan hanya melihat daftar kelas serta mata pelajaran yang benar-benar ditugaskan kepadanya. Guru mengisikan nilai untuk setiap komponen penilaian (rentang 0–100) serta deskripsi capaian per santri yang terdaftar pada rombel tersebut. Sistem menghitung nilai akhir tertimbang dan predikat secara otomatis serta mencatat setiap perubahan nilai ke jejak audit.

**Why this priority**: Tanpa pembatasan ketat berbasis penugasan mengajar dan perhitungan nilai yang deterministik, integritas data akademik dan privasi antarkelas tidak dapat dijaga.

**Independent Test**: Login sebagai Guru A yang hanya ditugaskan mengampu mata pelajaran Fikih di Kelas 7A; pastikan Guru A tidak dapat melihat atau mengirim nilai untuk Kelas 7B maupun mata pelajaran Matematika, serta pastikan nilai akhir terhitung sesuai bobot komponen dan tercatat dalam log audit.

**Acceptance Scenarios**:

1. **Given** Guru A ditugaskan mengajar mata pelajaran X di Kelas 7A tetapi tidak di Kelas 7B, **When** Guru A membuka lembar input nilai, **Then** sistem hanya menampilkan penugasan Kelas 7A dan menolak akses atau pengiriman nilai ke Kelas 7B atau mata pelajaran lain.
2. **Given** Guru A memasukkan skor komponen di luar rentang 0–100 (misalnya -5 atau 105), **When** menyimpan nilai, **Then** sistem menolak input dan menampilkan pesan validasi pada komponen yang keliru.
3. **Given** skema memiliki bobot Tugas 30%, PTS 30%, dan PAS 40%, **When** Guru A menyimpan nilai masing-masing 80, 90, dan 85 untuk seorang santri, **Then** sistem menghitung nilai akhir tertimbang sebesar 85,00 beserta predikat yang sesuai secara otomatis dan merekam perubahan nilai pada jejak audit.
4. **Given** Guru A selesai menginput nilai satu mata pelajaran di suatu kelas, **When** Guru A mengajukan status nilai mata pelajaran tersebut ke tahap siap tinjau, **Then** Wali Kelas dapat melihat bahwa nilai mata pelajaran tersebut telah lengkap untuk diverifikasi.

---

### User Story 3 - Alur Verifikasi Wali Kelas, Persetujuan Pimpinan, Finalisasi, & Revisi Teraudit (Priority: P1)

Wali Kelas memeriksa rekap seluruh mata pelajaran santri di kelas perwaliannya, melengkapi rekap ketidakhadiran (sakit, izin, tanpa keterangan), catatan sikap/adab pesantren, dan catatan wali kelas, lalu memverifikasi draf rapor (`Draft Nilai -> Verifikasi Wali Kelas`). Selanjutnya Kepala Sekolah atau Pengasuh memberikan persetujuan dan melakukan finalisasi (`Persetujuan Kepala Sekolah/Pengasuh -> Finalisasi`), yang mengunci seluruh nilai rapor dari pengubahan biasa. Sebelum diterbitkan ke wali santri, rapor berstatus final dapat dipublikasikan (`Publikasi`). Jika di kemudian hari ditemukan kesalahan nilai pada rapor yang telah difinalisasi, perbaikan hanya dapat dilakukan melalui alur revisi resmi yang mencatat alasan revisi, pelaksana yang berwenang, serta nilai sebelum dan sesudah revisi.

**Why this priority**: Alur berjenjang dan penguncian rapor pasca-finalisasi dengan revisi teraudit merupakan aturan tata kelola inti yang mencegah manipulasi nilai diam-diam.

**Independent Test**: Jalankan satu kelas melalui seluruh siklus status dari `Draft Nilai` hingga `Publikasi`, pastikan Guru tidak dapat lagi mengubah nilai setelah status `Finalisasi`, lalu ajukan dan setujui revisi resmi terhadap satu komponen nilai dan pastikan nomor revisi rapor bertambah serta nilai sebelum/sesudah tersimpan di log audit.

**Acceptance Scenarios**:

1. **Given** nilai seluruh mata pelajaran wajib kelas 7A berada pada status draf dan Wali Kelas bertugas hanya pada kelas 7A, **When** Wali Kelas melengkapi catatan wali kelas serta data kehadiran lalu menandai kelas 7A terverifikasi, **Then** status rapor berpindah ke `Verifikasi Wali Kelas`, sedangkan Wali Kelas dilarang memverifikasi kelas lain yang bukan perwaliannya.
2. **Given** rapor kelas masih berstatus `Draft Nilai` (belum diverifikasi Wali Kelas), **When** Kepala Sekolah mencoba langsung memfinalisasi rapor tersebut, **Then** sistem menolak transisi lompat tahap dan mewajibkan verifikasi Wali Kelas terlebih dahulu.
3. **Given** rapor telah disetujui dan difinalisasi (`Finalisasi`), **When** Guru mencoba mengedit nilai melalui form input nilai reguler, **Then** sistem memblokir pengubahan dan mengarahkan agar koreksi diajukan melalui mekanisme revisi resmi.
4. **Given** pengguna berwenang memproses revisi rapor teraudit pada rapor yang sudah difinalisasi, **When** memasukkan alasan revisi wajib dan nilai koreksi, **Then** sistem memperbarui nilai akhir terhitung, menaikkan penanda revisi rapor, dan menulis catatan audit berisi nilai lama, nilai baru, alasan, waktu, dan identitas pelaksana.

---

### User Story 4 - Cetak PDF Rapor Massal Chunked & Verifikasi QR Code Publik Terbatas (Priority: P2)

Admin Akademik dan Wali Kelas dapat mengunduh rapor PDF satuan per santri maupun memproses cetak massal satu rombel secara bertahap per potongan kecil santri (*chunked batch generation*) agar tidak menyebabkan batas waktu eksekusi server habis pada lingkungan *shared hosting*. Setiap rapor yang telah difinalisasi memiliki nomor dokumen unik dan QR Code yang mengarah ke halaman verifikasi publik terbatas.

**Why this priority**: Cetak rapor massal satu kelas atau satu angkatan sering menjadi titik gagal di *shared hosting* bila diproses sekaligus, sementara QR Code mencegah pemalsuan dokumen tanpa mengorbankan privasi data santri.

**Independent Test**: Jalankan proses cetak PDF massal secara bertahap untuk satu kelas berisi beberapa santri hingga seluruh potongan selesai dan berkas paket rapor dapat diunduh; lalu pindai tautan verifikasi QR Code rapor final tanpa login dan pastikan halaman hanya menampilkan metadata keaslian dokumen (bukan rincian nilai lengkap atau kontak keluarga).

**Acceptance Scenarios**:

1. **Given** satu rombel memiliki beberapa santri dengan rapor berstatus `Finalisasi` atau `Publikasi`, **When** Admin Akademik atau Wali Kelas memulai pembuatan PDF massal bertahap, **Then** sistem memproses kelompok kecil santri langkah demi langkah dengan indikator progres hingga menghasilkan berkas arsip PDF rapor seluruh kelas yang siap diunduh.
2. **Given** suatu rapor belum mencapai tahap `Finalisasi`, **When** pengguna mencoba mencetak PDF resmi berkode verifikasi atau membuka tautan QR Code miliknya, **Then** sistem menolak pencetakan resmi ber-QR final atau menampilkan status belum tervalidasi/tidak ditemukan.
3. **Given** pihak eksternal memindai QR Code pada rapor yang telah difinalisasi/dipublikasikan tanpa masuk ke sistem, **When** membuka halaman verifikasi publik, **Then** halaman hanya menampilkan status keabsahan dokumen, nomor verifikasi dokumen, nama santri dan nomor induk tersamar sebagian atau identitas akademik dasar, unit pendidikan, kelas, tahun ajaran/semester, tanggal finalisasi/revisi, dan nama pimpinan pengesah, tanpa menampilkan daftar nilai mata pelajaran, alamat rumah, NIK, atau kontak wali.

---

### User Story 5 - Portal Rapor Santri & Wali Santri Multi-Anak (Priority: P2)

Wali Santri yang memiliki satu atau beberapa anak tertaut (baik di unit formal, diniyah, maupun tahfidz) serta Santri dapat mengakses portal rapor pribadi untuk melihat ringkasan nilai dan mengunduh PDF rapor. Sistem secara ketat hanya menampilkan rapor milik anak tertaut atau dirinya sendiri yang sudah berstatus `Publikasi`.

**Why this priority**: Melindungi privasi anak di bawah umur agar orang tua tidak dapat melihat draf rapor yang belum sah maupun mengintip rapor santri lain.

**Independent Test**: Login sebagai Wali Santri yang terhubung ke dua anak (satu memiliki rapor `Publikasi`, anak kedua masih `Draft Nilai`/`Finalisasi` belum publikasi) sementara terdapat anak ketiga milik wali lain dengan rapor `Publikasi`; pastikan Wali Santri hanya melihat dan mengunduh rapor anak pertama dan memperoleh penolakan akses saat mencoba mengakses rapor anak kedua maupun anak ketiga.

**Acceptance Scenarios**:

1. **Given** Wali Santri terhubung dengan dua anak pada unit atau kelas berbeda dan keduanya memiliki rapor berstatus `Publikasi`, **When** Wali Santri membuka Portal Rapor, **Then** Wali Santri dapat berpindah memilih setiap anak tertaut beserta riwayat semester yang tersedia dan mengunduh PDF masing-masing rapor.
2. **Given** sebuah rapor anak masih berstatus `Draft Nilai`, `Verifikasi Wali Kelas`, `Persetujuan Kepala Sekolah/Pengasuh`, atau `Finalisasi` (belum `Publikasi`), **When** Wali Santri atau Santri membuka portal maupun menebak tautan langsungnya, **Then** rapor tersebut tidak tampil pada daftar dan permintaan langsung ke tautan atau unduhan PDF-nya ditolak.
3. **Given** Wali Santri atau Santri mencoba mengakses identitas rapor milik santri lain yang tidak tertaut ke akunnya, **When** mengakses rute detail atau unduhan PDF, **Then** sistem menolak akses dengan status terlarang dan mencatat percobaan pelanggaran otorisasi bila relevan.

---

### Edge Cases

- Bagaimana jika santri pindah kelas di tengah semester setelah sebagian nilai diinput pada kelas lama? Nilai mata pelajaran yang sudah terekam tetap terkait pada penempatan kelas/semester santri saat itu atau dapat ditinjau oleh Admin Akademik dan Wali Kelas aktif agar tidak hilang maupun terhitung ganda.
- Bagaimana jika seorang guru berhenti mengajar atau digantikan guru baru sebelum masa input nilai selesai? Nilai draf yang sudah tersimpan oleh guru sebelumnya tetap utuh untuk mata pelajaran dan kelas tersebut, sedangkan guru pengganti yang ditugaskan resmi di modul Akademik melanjutkan pengisian tanpa kehilangan riwayat audit penulis sebelumnya.
- Bagaimana jika total bobot komponen nilai pada skema unit berubah sementara sudah ada nilai draf? Pengubahan bobot memicu penandaan perhitungan ulang pada draf yang belum final saja, sementara rapor yang sudah `Finalisasi` atau `Publikasi` tetap terkunci menggunakan nilai yang disahkan kecuali direvisi melalui alur revisi resmi.
- Bagaimana jika proses cetak PDF massal chunked terputus di tengah jalan (misalnya koneksi browser terputus)? Status progres batch tetap tersimpan sehingga operator dapat melanjutkan pemrosesan potongan yang tersisa tanpa mengulang dari awal atau meninggalkan berkas rusak.
- Bagaimana jika rapor yang sudah `Publikasi` harus direvisi? Setelah revisi resmi disetujui dan disimpan oleh pihak berwenang, versi/nomor revisi rapor diperbarui, QR Code verifikasi tetap valid menampilkan tanggal/status revisi terbaru, dan PDF terbaru langsung mencerminkan nilai revisi.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem HARUS memungkinkan pengguna berwenang mengelola skema konfigurasi komponen penilaian dan bobot persentase per Unit Pendidikan, kurikulum/jalur, dan semester, serta menolak aktivasi atau penggunaan skema apabila total bobot tidak sama dengan 100%.
- **FR-002**: Sistem HARUS memungkinkan konfigurasi skala predikat/rentang nilai ketuntasan (KKM/predikat huruf dan deskripsi singkat) per Unit Pendidikan atau skema penilaian tanpa celah maupun rentang tumpang tindih.
- **FR-003**: Sistem HARUS membatasi akses input nilai Guru/Ustaz secara ketat di sisi server agar Guru hanya dapat melihat daftar kelas/mata pelajaran dan mengisikan nilai untuk penugasan mengajar aktif yang ditugaskan kepadanya pada semester terkait.
- **FR-004**: Sistem HARUS memvalidasi skor komponen berada pada rentang 0 sampai 100, menghitung nilai akhir tertimbang dan predikat secara otomatis sesuai bobot aktif, serta mencatat identitas pengubah dan nilai sebelum-sesudah ke jejak audit untuk setiap perubahan nilai.
- **FR-005**: Sistem HARUS mengizinkan Wali Kelas (khusus untuk kelas perwaliannya sendiri) melengkapi data ketidakhadiran semester (sakit, izin, tanpa keterangan), nilai/catatan sikap & adab, catatan wali kelas, serta meninjau kelengkapan nilai seluruh mata pelajaran kelas sebelum menandai kelas terverifikasi.
- **FR-006**: Sistem HARUS menegakkan mesin status rapor berjenjang `Draft Nilai -> Verifikasi Wali Kelas -> Persetujuan Kepala Sekolah/Pengasuh -> Finalisasi -> Publikasi`, dengan penguncian tahap sehingga tidak dapat melompati langkah verifikasi atau persetujuan tanpa otoritas yang tepat.
- **FR-007**: Sistem HARUS mengunci seluruh komponen nilai, rekap kehadiran, dan catatan pada rapor berstatus `Finalisasi` maupun `Publikasi` dari pengubahan melalui alur input nilai biasa oleh Guru maupun Wali Kelas.
- **FR-008**: Sistem HARUS menyediakan alur **Revisi Pasca-Finalisasi** terpisah yang hanya dapat dijalankan oleh pihak berwenang dengan alasan revisi wajib, memperbarui nomor revisi dokumen rapor, menghitung ulang nilai akhir & predikat terkait, serta menulis log audit perubahan sebelum-sesudah yang tidak dapat dihapus.
- **FR-009**: Sistem HARUS memungkinkan pembuatan dan pengunduhan PDF rapor satuan untuk rapor yang sudah mencapai tahap verifikasi/finalisasi (dengan penanda draf apabila belum final, dan kode QR verifikasi resmi hanya setelah tahap `Finalisasi`).
- **FR-010**: Sistem HARUS mendukung pembuatan PDF rapor massal per rombel secara **bertahap/chunked** dengan penyimpanan status progres per potongan agar stabil terhadap batasan waktu eksekusi *shared hosting* cPanel, menghasilkan satu berkas arsip unduhan privat saat selesai, dan melindungi unduhan hanya untuk pengguna berwenang.
- **FR-011**: Sistem HARUS menyematkan token verifikasi unik dan QR Code pada rapor yang telah difinalisasi yang mengarah ke halaman verifikasi publik terbatas; halaman tersebut hanya menampilkan status validitas dokumen, nomor/token dokumen, identitas akademik dasar santri (tanpa data pribadi sensitif maupun daftar nilai rinci), semester, status final/revisi, dan pejabat pengesah.
- **FR-012**: Sistem HARUS menyediakan Portal Rapor khusus untuk peran `Santri` dan `Wali Santri` yang menegakkan isolasi kepemilikan data (anti-IDOR) di sisi server, mendukung pemilihan beberapa anak tertaut untuk `Wali Santri`, dan secara ketat hanya menampilkan serta mengizinkan unduh PDF untuk rapor berstatus `Publikasi`.
- **FR-013**: Sistem HARUS menerapkan proteksi pembaruan konkuren pada pengeditan nilai maupun transisi status rapor serta menyimpan jejak audit untuk seluruh aksi kritis (verifikasi, persetujuan, finalisasi, publikasi, pembatalan/revisi, dan ekspor massal).

### Key Entities *(include if feature involves data)*

- **Skema Penilaian**: Definisi aturan penilaian untuk satu Unit Pendidikan (dan jalur/kurikulum), mencakup predikat rentang nilai, ketuntasan minimal default, status aktif, serta daftar komponen penilaian.
- **Komponen Penilaian**: Butir komponen dalam suatu skema penilaian (misalnya Tugas, Praktik/Hafalan, Penilaian Tengah Semester, Penilaian Akhir Semester) beserta bobot persentase dan urutan tampil.
- **Nilai Mata Pelajaran**: Nilai per komponen (0–100), nilai akhir tertimbang terhitung, predikat, deskripsi capaian, serta status pengajuan per santri, mata pelajaran, kelas, dan semester.
- **Rapor Santri**: Ringkasan rapor resmi per penempatan santri pada suatu kelas dan semester; menyimpan alur status (draf, terverifikasi wali kelas, disetujui pimpinan, final/terkunci, terpublikasi), token verifikasi QR unik, nomor versi revisi, ringkasan absensi (sakit/izin/tanpa keterangan), catatan sikap/adab, catatan wali kelas, dan cap waktu serta pejabat penyetuju/pemfinalisasi.
- **Revisi Rapor**: Catatan historis resmi atas setiap koreksi nilai/atribut pada rapor yang telah difinalisasi, menyimpan pelaksana, alasan wajib, nilai sebelum dan sesudah revisi, serta waktu pengesahan revisi.
- **Batch Cetak PDF Rapor**: Pekerjaan pembuatan PDF rapor massal bertahap per kelas dan semester yang menyimpan total target santri, jumlah santri selesai diproses per potongan, status pekerjaan, dan lokasi berkas arsip hasil di penyimpanan privat.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% skema penilaian aktif terjamin memiliki total bobot komponen tepat 100%, dan setiap percobaan pengaktifan skema dengan total bobot tidak valid ditolak dengan umpan balik langsung di bawah 2 detik.
- **SC-002**: 100% percobaan input atau perubahan nilai oleh Guru terhadap kelas atau mata pelajaran di luar penugasan resminya, maupun terhadap rapor yang telah berstatus `Finalisasi`/`Publikasi`, ditolak di sisi server dengan nol mutasi data.
- **SC-003**: Seluruh rangkaian alur `Draft Nilai -> Verifikasi Wali Kelas -> Persetujuan Kepala Sekolah/Pengasuh -> Finalisasi -> Publikasi -> Revisi Teraudit` menjaga integritas urutan tahapan dan mencatat 100% jejak audit perubahan nilai sebelum-sesudah.
- **SC-004**: Proses pembuatan PDF rapor massal satu rombel berisi 35–40 santri dapat diselesaikan secara bertahap (chunked) hingga menghasilkan berkas unduhan lengkap tanpa kegagalan batas waktu eksekusi di lingkungan *shared hosting*.
- **SC-005**: Pemindaian QR Code pada rapor terpublikasi memvalidasi keaslian dokumen dalam waktu kurang dari 2 detik dengan hanya menampilkan metadata terbatas (0 kebocoran alamat rumah, kontak wali, maupun rincian nilai mata pelajaran), dan 100% percobaan akses lintas anak atau akses rapor non-`Publikasi` pada Portal Wali Santri/Santri tertolak.

## Assumptions

- Data induk Unit Pendidikan, Kurikulum, Mata Pelajaran, Tahun Ajaran, Semester, Penugasan Guru Mengajar, Penugasan Wali Kelas, dan Penempatan Santri Aktif tersedia dari modul Phase 2 dan Phase 3 sebagai prasyarat langsung pembuatan rapor.
- Untuk skema penilaian yang belum memiliki rentang predikat khusus per mata pelajaran, digunakan skala predikat standar tingkat Unit Pendidikan (misalnya A: 90–100, B: 80–89, C: 70–79, D: <70) yang dapat disesuaikan oleh Admin Akademik.
- Pembuatan PDF rapor satuan dan chunked massal maupun pembuatan gambar QR Code dilakukan sepenuhnya dengan pustaka PHP murni yang berjalan tanpa layanan latar belakang Node.js/Puppeteer/Redis di server cPanel, dan berkas arsip hasil batch disimpan di area privat dengan pembersihan berkala agar tidak memenuhi kuota disk.
- Otoritas finalisasi dan publikasi diberikan kepada peran Kepala Sekolah/Madrasah, Pengasuh, Administrator Pondok, dan Super Administrator (atau Admin Akademik sesuai matriks izin yang dapat diatur oleh Super Administrator).
