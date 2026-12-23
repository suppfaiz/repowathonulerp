# Feature Specification: Phase 3 — Modul Akademik Pesantren

**Feature Branch**: `003-phase3-academic`

**Created**: 2026-11-15

**Status**: Draft

**Input**: User description: "Phase 3 — Modul Akademik: Pengelolaan Tahun Ajaran dan Semester (hanya 1 aktif), Kurikulum & Mata Pelajaran formal/diniyah, Kelas/Rombel terikat Unit Pendidikan, Penugasan Guru Mengajar & Wali Kelas dari tabel teachers Phase 2, Jadwal Pelajaran dengan deteksi bentrok guru/kelas, Penempatan & Riwayat Kelas Santri (sinkron ke ringkasan kelas santri), serta alur Kenaikan Kelas & Kelulusan massal yang teraudit dan kompatibel shared hosting cPanel."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Pengelolaan Tahun Ajaran, Semester, Kurikulum, & Mata Pelajaran (Priority: P1)

Admin Akademik dan Kepala Sekolah perlu menetapkan siklus akademik pondok pesantren dengan memastikan hanya satu Tahun Ajaran dan satu Semester berstatus aktif pada satu waktu, serta mengelola daftar Kurikulum dan Mata Pelajaran (baik jalur pendidikan formal maupun diniyah/tahfidz) per Unit Pendidikan.

**Why this priority**: Tahun Ajaran, Semester, Kurikulum, dan Mata Pelajaran adalah fondasi kalender dan struktur keilmuan pondok; seluruh pembukaan kelas, penugasan guru, jadwal, hingga penempatan santri bergantung langsung padanya.

**Independent Test**: Dapat diuji secara mandiri dengan membuat dua Tahun Ajaran dan masing-masing dua Semester (`Ganjil` & `Genap`), mengaktifkan satu pasangan, memverifikasi pasangan sebelumnya otomatis menjadi non-aktif, lalu membuat Kurikulum dan Mata Pelajaran untuk unit `MTs` dan `MADIN`.

**Acceptance Scenarios**:

1. **Given** Admin Akademik membuka manajemen kalender akademik ketika Tahun Ajaran `2025/2026` Semester `Genap` sedang aktif, **When** Admin membuat dan mengaktifkan Tahun Ajaran `2026/2027` serta mengaktifkan Semester `Ganjil`, **Then** sistem memvalidasi rentang tanggal, menonaktifkan Tahun Ajaran/Semester aktif sebelumnya secara atomik sehingga tepat satu Tahun Ajaran dan satu Semester berstatus aktif, dan mencatat perubahan tersebut ke riwayat audit.
2. **Given** Tahun Ajaran memiliki data kelas atau penempatan santri historis, **When** pengelola berupaya menghapus Tahun Ajaran atau Semester tersebut, **Then** sistem menolak penghapusan permanen untuk menjaga integritas arsip historis dan hanya mengizinkan status non-aktif/tutup buku.
3. **Given** Unit Pendidikan aktif (`MI`, `MTs`, `MA`, `MADIN`, `TAHFIDZ`) telah tersedia dari Master Data, **When** Admin Akademik atau Kepala Sekolah menambahkan Kurikulum dan Mata Pelajaran (kode unik per kurikulum/unit, nama mapel, kelompok formal/diniyah/tahfidz, KKM default opsional, jam pelajaran per pekan), **Then** data tersimpan rapi terkelompok per Unit Pendidikan dan siap ditautkan ke kelas.
4. **Given** pengguna dengan peran tanpa hak kelola akademik (seperti `Guru / Ustaz`, `Bendahara`, atau `Wali Santri`) mencoba mengakses halaman pembuatan atau perubahan Tahun Ajaran/Kurikulum, **When** permintaan dikirim, **Then** sistem menolak akses secara tegas.

---

### User Story 2 - Pengelolaan Kelas / Rombel, Wali Kelas, & Penugasan Guru Mengajar (Priority: P1)

Admin Akademik dan Kepala Sekolah membuka Kelas/Rombongan Belajar (Rombel) per Unit Pendidikan dan Tahun Ajaran, menetapkan satu Wali Kelas utama, serta menugaskan Guru/Ustaz pengampu mata pelajaran berdasarkan daftar Tenaga Pendidik aktif dari Master Data SDM (Phase 2).

**Why this priority**: Tanpa struktur Rombel dan penugasan pengajar yang jelas, sekolah/pesantren tidak dapat menata penempatan santri maupun menerbitkan jadwal pengajaran resmi.

**Independent Test**: Dapat diuji mandiri dengan membuat kelas `VII-A` pada unit `MTs` untuk Tahun Ajaran aktif, menetapkan satu Guru/Ustaz dari daftar tenaga pendidik aktif sebagai Wali Kelas, menambahkan 3 penugasan mata pelajaran beserta guru pengampunya, dan memastikan guru nonaktif/pegawai non-pendidik tidak bisa ditugaskan mengajar.

**Acceptance Scenarios**:

1. **Given** Tahun Ajaran aktif dan Unit Pendidikan tersedia, **When** Admin Akademik membuat Rombel (`VII-A`, tingkat `7`, daya tampung `32`, kategori gender `putra`/`putri`/`campur`, ruangan utama), **Then** kelas tercatat unik pada kombinasi Unit Pendidikan, Tahun Ajaran, dan nama kelas tersebut.
2. **Given** sebuah Rombel belum atau sudah memiliki Wali Kelas, **When** Admin Akademik menetapkan seorang tenaga pendidik aktif sebagai Wali Kelas, **Then** Rombel menampilkan Wali Kelas aktif tersebut dan perubahan Wali Kelas tercatat dalam riwayat audit.
3. **Given** seorang SDM pada Phase 2 bukan bertipe tenaga pendidik atau berstatus nonaktif/arsip, **When** Admin mencoba memilihnya sebagai Wali Kelas atau guru pengampu mata pelajaran, **Then** sistem menolak penetapan tersebut dengan pesan kesalahan yang jelas.
4. **Given** seorang Guru/Ustaz atau Wali Kelas masuk ke portalnya, **When** ia membuka daftar penugasan mengajar atau perwalian, **Then** ia hanya melihat kelas dan mata pelajaran yang menjadi tanggung jawabnya pada semester aktif (sementara Pengasuh, Kepala Sekolah, dan Admin Akademik dapat melihat seluruh Rombel pondok).

---

### User Story 3 - Jadwal Pelajaran & Deteksi Bentrok Guru maupun Kelas (Priority: P2)

Admin Akademik menyusun Jadwal Pelajaran mingguan per Semester untuk setiap penugasan mengajar, dengan validasi otomatis agar tidak terjadi bentrok jadwal ganda pada guru yang sama maupun kelas/rombel yang sama pada hari dan irisan jam yang sama, serta menyediakan tampilan jadwal per kelas dan per guru.

**Why this priority**: Deteksi bentrok jadwal mencegah kesalahan operasional yang sering terjadi pada penyusunan jadwal pesantren (pagi formal, sore/malam diniyah) sekaligus memberi jadwal siap cetak bagi guru dan santri.

**Independent Test**: Dapat diuji mandiri dengan menjadwalkan Ustadz Ahmad di `VII-A` pada hari `Senin 07:30–09:00` Semester Ganjil, lalu mencoba menjadwalkan Ustadz Ahmad di `VIII-B` pada `Senin 08:30–10:00` atau mata pelajaran lain di `VII-A` pada `Senin 08:00–09:30`, dan memverifikasi sistem menolak kedua percobaan bentrok dengan pesan rinci kelas/guru yang bertabrakan.

**Acceptance Scenarios**:

1. **Given** penugasan guru mengajar sudah dibuat pada Rombel untuk Semester tertentu, **When** Admin Akademik menambahkan slot jadwal (`Senin`, `07:30` s.d. `09:00`, ruang `Gedung A-1`), **Then** sistem memeriksa bahwa jam selesai lebih akhir dari jam mulai dan tidak ada irisan waktu (`start_a < end_b` dan `end_a > start_b`) pada Semester dan hari yang sama untuk Guru pengampu maupun Rombel terkait.
2. **Given** seorang guru sudah dijadwalkan mengajar di kelas lain pada hari dan rentang waktu yang beririsan di Semester yang sama, **When** Admin mencoba menyimpan jadwal baru yang bertabrakan, **Then** sistem membatalkan penyimpanan dan menampilkan detail jadwal pemicu bentrok (nama guru/kelas, mata pelajaran, dan jamnya).
3. **Given** jadwal Semester aktif telah tersusun, **When** pengguna berwenang mencetak atau melihat jadwal berdasarkan Kelas atau berdasarkan Guru, **Then** sistem menyajikan jadwal mingguan yang terurut per hari & jam serta dapat dicetak/diunduh dalam format PDF siap tempel di kelas/kantor tanpa layanan eksternal.

---

### User Story 4 - Penempatan Kelas Santri, Sinkronisasi Ringkasan, & Riwayat Akademik (Priority: P1)

Admin Akademik menempatkan santri aktif ke dalam Rombel sesuai Unit Pendidikan pada Tahun Ajaran/Semester aktif, secara otomatis memperbarui ringkasan penempatan kelas pada biodata induk santri, serta menjaga riwayat kelas lintas tahun agar histori pendidikan santri tidak tertimpa.

**Why this priority**: Penempatan santri adalah penghubung inti antara Master Data Santri (Phase 2) dan seluruh proses belajar mengajar serta penyusunan Rapor Online (Phase 4).

**Independent Test**: Dapat diuji mandiri dengan menempatkan beberapa santri `aktif` ke kelas `VII-A`, memeriksa bahwa biodata induk santri menampilkan ringkasan kelas terbaru (`MTs — VII-A`), mencoba menempatkan santri yang sama ke Rombel kedua pada Unit Pendidikan dan Semester yang sama (harus ditolak), serta memastikan Wali Santri hanya dapat melihat penempatan dan jadwal milik anaknya sendiri.

**Acceptance Scenarios**:

1. **Given** santri berstatus `aktif` dan Rombel pada Tahun Ajaran aktif masih memiliki kuota, **When** Admin Akademik menempatkan santri (satuan atau pilih banyak sekaligus) ke Rombel tersebut, **Then** sistem membuat catatan penempatan aktif, memvalidasi kuota kelas (memberi penolakan jika kapasitas penuh atau gender tidak sesuai aturan kelas), dan otomatis menyinkronkan ringkasan kelas saat ini pada data induk santri.
2. **Given** seorang santri telah memiliki penempatan aktif pada Unit Pendidikan formal `MTs` di Tahun Ajaran `2026/2027`, **When** Admin mencoba menempatkan santri itu lagi ke kelas kedua di Unit Pendidikan yang sama dan periode yang sama tanpa memindahkan/mengakhiri penempatan pertama, **Then** sistem menolak duplikasi penempatan aktif dalam unit & periode yang sama.
3. **Given** pondok menyelenggarakan pendidikan ganda (misalnya santri terdaftar di kelas formal `MTs VII-A` dan juga mengikuti program kepesantrenan `MADIN Ula 1` atau `TAHFIDZ Halaqah 1`), **When** Admin menempatkan santri tersebut pada kedua unit berbeda tersebut di periode yang sama, **Then** sistem mengizinkan satu penempatan aktif per Unit Pendidikan per periode dan tetap menyinkronkan ringkasan kelas utama santri dengan jelas.
4. **Given** Wali Santri atau Santri masuk ke sistem, **When** ia membuka profil anak/dirinya atau jadwal kelas, **Then** sistem hanya menampilkan data penempatan kelas, riwayat kelas, dan jadwal pelajaran milik anak tertaut/dirinya sendiri dan menolak akses daftar rombel atau detail penempatan santri lain.

---

### User Story 5 - Kenaikan Kelas, Pindah Kelas, & Kelulusan Massal Teraudit (Priority: P2)

Admin Akademik dan Kepala Sekolah memproses pindah kelas tengah semester, kenaikan kelas di akhir tahun ajaran ke Tahun Ajaran tujuan, serta kelulusan santri tingkat akhir secara terstruktur, atomik, dan teraudit tanpa merusak riwayat kelas tahun sebelumnya.

**Why this priority**: Pergantian tahun ajaran memengaruhi ratusan hingga ribuan santri; alur massal yang atomik dan menjaga histori sangat vital agar data tahun lama tidak rusak dan santri baru siap memulai tahun ajaran berikutnya.

**Independent Test**: Dapat diuji mandiri dengan memproses kenaikan kelas massal dari `VII-A` (`2025/2026`) ke `VIII-A` (`2026/2027`) dengan 1 santri ditandai `tinggal kelas`, serta meluluskan kelas `IX-A`, lalu memverifikasi riwayat lama berstatus `naik_kelas`/`tinggal_kelas`/`lulus`, penempatan baru terbentuk di `2026/2027`, status santri lulus berubah menjadi `lulus` di Master Data Santri, dan perubahan dicatat di Audit Log.

**Acceptance Scenarios**:

1. **Given** Rombel sumber pada Tahun Ajaran sebelumnya memiliki daftar santri berstatus penempatan `aktif`, **When** Admin Akademik menjalankan proses **Kenaikan Kelas Massal** ke Tahun Ajaran tujuan dan menentukan untuk tiap santri apakah `naik_kelas` (ke Rombel tujuan tingkat berikutnya) atau `tinggal_kelas` (ke Rombel pengulangan di tahun baru), **Then** seluruh pembaruan berjalan secara atomik: status penempatan tahun lama berubah sesuai keputusan, penempatan baru berstatus `aktif` dibuat pada Tahun Ajaran baru, dan ringkasan kelas santri ikut diperbarui.
2. **Given** santri tingkat akhir (misalnya kelas `IX` atau `XII`) menyelesaikan masa belajar, **When** Admin Akademik dan/atau Kepala Sekolah menjalankan aksi **Kelulusan Massal** untuk rombel atau kelompok santri terpilih beserta tanggal/nomor SK kelulusan opsional, **Then** status penempatan berubah menjadi `lulus`, status santri pada Master Data Santri ikut berubah menjadi `lulus`, riwayat kelas terdahulu tetap tersimpan utuh, dan peristiwa tercatat di Audit Log.
3. **Given** sebagian Rombel tujuan tidak memiliki kuota yang cukup atau santri sudah memiliki penempatan di tahun ajaran tujuan, **When** Admin mengajukan proses kenaikan kelas massal, **Then** sistem memvalidasi seluruh daftar sebelum menulis perubahan dan membatalkan seluruh batch secara atomik dengan daftar kendala per santri sehingga tidak ada data setengah jadi.
4. **Given** seorang santri perlu dipindahkan dari `VII-A` ke `VII-B` di tengah semester berjalan, **When** Admin melakukan aksi **Pindah Kelas**, **Then** penempatan lama ditutup dengan status `pindah_kelas` dan tanggal keluar, penempatan baru berstatus `aktif` dibuat pada Rombel tujuan, dan ringkasan kelas pada biodata santri langsung terbarui.

---

### Edge Cases

- **Aktivasi Kalender Ganda Bersamaan**: Jika dua admin mencoba mengaktifkan dua semester atau dua tahun ajaran secara bersamaan, penguncian transaksi memastikan tepat satu yang berstatus aktif pada akhir operasi.
- **Perubahan Status Santri menjadi Keluar/Cuti/Lulus**: Jika status induk santri berubah di Master Data menjadi `keluar` atau `pindah`, penempatan kelas aktif santri tidak lagi dianggap aktif untuk rombel berjalan atau ditandai selaras agar jumlah penghuni kelas akurat.
- **Guru Mengajar di Dua Semester atau Dua Unit Berbeda**: Deteksi bentrok jadwal hanya berlaku pada Semester yang sama; slot hari dan jam yang sama di `Semester Ganjil` dan `Semester Genap`, atau pada guru berbeda di jam yang sama, tetap diperbolehkan.
- **Edit Jadwal Diri Sendiri**: Saat Admin memperbarui jam sebuah entri jadwal yang sudah ada, pemeriksaan bentrok tidak boleh menganggap slot milik entri yang sedang disunting itu sendiri sebagai bentrok.
- **Kenaikan Kelas Saat Kapasitas Kelas Tujuan Terbatas**: Proses massal memeriksa sisa daya tampung Rombel tujuan sebelum menyimpan sehingga rombel tujuan tidak diam-diam melampaui kapasitas jika melebihi batas.
- **Riwayat Kelas dengan Guru atau Unit yang Dinonaktifkan di Kemudian Hari**: Menetapkan status nonaktif atau arsip pada guru maupun unit pendidikan tidak menghapus catatan penempatan kelas atau jadwal historis dari tahun ajaran lampau.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem MUST menyediakan pengelolaan **Tahun Ajaran** (`nama/kode`, `tanggal mulai`, `tanggal selesai`, `status aktif`) dan **Semester** (`Ganjil`/`Genap`, terikat pada Tahun Ajaran, `tanggal mulai`, `tanggal selesai`, `status aktif`), dengan aturan sistem hanya boleh memiliki maksimal satu Tahun Ajaran aktif dan satu Semester aktif pada satu waktu.
- **FR-002**: Aktivasi Tahun Ajaran atau Semester baru MUST menonaktifkan Tahun Ajaran/Semester aktif sebelumnya secara atomik dan melarang penghapusan permanen apabila sudah memiliki Rombel, Jadwal, atau Penempatan Santri.
- **FR-003**: Sistem MUST menyediakan pengelolaan **Kurikulum** (nama, tahun/kode berlaku, terikat atau berlaku pada Unit Pendidikan, status aktif) dan **Mata Pelajaran** (kode mapel, nama mapel, kategori `formal`/`diniyah`/`tahfidz`/`ekstrakurikuler`, beban jam per pekan opsional, KKM default opsional, terikat pada Kurikulum atau Unit Pendidikan, serta flag aktif).
- **FR-004**: Sistem MUST menyediakan pengelolaan **Kelas / Rombel** yang terikat pada **Unit Pendidikan** (dari Phase 2) dan **Tahun Ajaran**, mencakup nama kelas, tingkat (`level`, mis. `1`–`12` atau tingkat diniyah), kategori gender (`putra`/`putri`/`campur`), kuota maksimal santri, ruang/lokasi ringkas, serta penetapan **Wali Kelas** dari daftar Tenaga Pendidik aktif Phase 2.
- **FR-005**: Sistem MUST memvalidasi bahwa Wali Kelas dan Guru pengampu mata pelajaran hanya dapat dipilih dari data SDM Phase 2 yang berkategori tenaga pendidik aktif (`guru_ustaz` atau `guru_dan_pegawai`) dan belum diarsipkan/dinonaktifkan.
- **FR-006**: Sistem MUST mendukung pengelolaan **Penugasan Guru Mengajar** yang menghubungkan Rombel, Mata Pelajaran, Semester, dan Guru pengampu, mencegah duplikasi penugasan identik pada kelas & semester yang sama.
- **FR-007**: Sistem MUST menyediakan penyusunan **Jadwal Pelajaran** mingguan (hari, jam mulai, jam selesai, ruang belajar opsional) per Penugasan Mengajar pada Semester tertentu, dengan validasi ketat menolak setiap irisan waktu bentrok untuk **Guru** yang sama maupun **Kelas/Rombel** yang sama pada hari dan Semester yang sama (dengan mengecualikan jadwal yang sedang diedit itu sendiri).
- **FR-008**: Sistem MUST menyediakan tampilan Jadwal Pelajaran berdasarkan **Kelas/Rombel** maupun berdasarkan **Guru pengampu**, serta mendukung cetak/unduh Jadwal Pelajaran dalam format PDF (pure-PHP kompatibel shared hosting).
- **FR-009**: Sistem MUST menyediakan **Penempatan Kelas Santri** (mendukung penempatan satuan maupun tambah banyak santri sekaligus ke suatu Rombel) yang memvalidasi status santri aktif, kesesuaian kategori gender kelas, ketersediaan kapasitas kelas, serta mencegah santri memiliki lebih dari satu penempatan berstatus `aktif` pada Unit Pendidikan dan Tahun Ajaran/Semester yang sama (sambil tetap mengizinkan penempatan aktif lintas unit berbeda seperti formal + diniyah/tahfidz).
- **FR-010**: Setiap perubahan penempatan aktif, pindah kelas, kenaikan kelas, atau kelulusan santri MUST otomatis menyinkronkan ringkasan kelas saat ini pada data induk santri serta menyimpan jejak histori pada riwayat penempatan santri tanpa menimpa riwayat periode terdahulu.
- **FR-011**: Sistem MUST menyediakan alur **Pindah Kelas**, **Kenaikan Kelas Massal** (mendukung penetapan `naik_kelas` atau `tinggal_kelas` per santri dalam satu batch atomik dengan validasi awal kuota & keunikan tujuan), dan **Kelulusan Massal** (mengubah status penempatan menjadi `lulus` serta memperbarui status santri induk menjadi `lulus`).
- **FR-012**: Sistem MUST menegakkan otorisasi RBAC granular di sisi server serta pembatasan cakupan data:
  - Peran manajemen akademik (`Super Administrator`, `Administrator Pondok`, `Pengasuh`, `Kepala Sekolah`, `Admin Akademik`) mengakses manajemen penuh sesuai izin peran masing-masing;
  - `Guru / Ustaz` dan `Wali Kelas` hanya dapat melihat kelas perwalian/mengajar, daftar santri di kelas tersebut, dan jadwal mengajar mereka (tanpa bisa mengubah struktur kalender atau penempatan global);
  - `Wali Santri` dan `Santri` hanya dapat melihat penempatan kelas aktif, riwayat kelas, dan jadwal pelajaran milik anak tertaut / dirinya sendiri (`anti-IDOR`);
  - Peran yang tidak terkait akademik (seperti `Bendahara`) tidak memperoleh akses mutasi akademik.
- **FR-013**: Seluruh mutasi penting (aktivasi Tahun Ajaran/Semester, penetapan Wali Kelas & Penugasan Guru, penempatan/pindah kelas santri, kenaikan kelas & kelulusan massal) MUST dilindungi dari konflik suntingan bersamaan pada formulir utama dan tercatat di Audit Log yang tidak dapat diubah beserta aktor, waktu, dan ringkasan perubahan.
- **FR-014**: Seluruh antarmuka dan pemrosesan Phase 3 MUST berjalan mulus di lingkungan shared hosting cPanel (paginasi bertahap untuk direktori kelas/santri/jadwal, tanpa layanan eksternal atau proses latar permanen).

### Key Entities

- **Tahun Ajaran (Academic Year)**: Periode tahun pendidikan (mis. `2026/2027`) dengan rentang tanggal mulai–selesai dan penanda status aktif tunggal.
- **Semester**: Sub-periode (`Ganjil` / `Genap`) di dalam satu Tahun Ajaran dengan rentang tanggal dan status aktif tunggal.
- **Kurikulum (Curriculum)**: Kerangka kurikulum (mis. `Kurikulum Merdeka MTs 2026`, `Kurikulum Madin Salafiyah`) yang terikat pada atau berlaku untuk Unit Pendidikan tertentu.
- **Mata Pelajaran (Subject)**: Pelajaran formal, diniyah, atau tahfidz yang tergabung dalam Kurikulum/Unit Pendidikan lengkap dengan kode, nama, kelompok, beban jam, dan KKM acuan.
- **Kelas / Rombel (Classroom)**: Rombongan belajar pada kombinasi Unit Pendidikan dan Tahun Ajaran (mis. `VII-A`, tingkat `7`, kapasitas, aturan gender, ruang, dan satu Wali Kelas aktif).
- **Penugasan Mengajar (Teaching Assignment)**: Relasi penugasan seorang Tenaga Pendidik untuk mengampu satu Mata Pelajaran pada satu Rombel di Semester tertentu.
- **Jadwal Pelajaran (Schedule Slot)**: Slot hari dan rentang jam mingguan yang terikat pada satu Penugasan Mengajar beserta ruang belajar.
- **Penempatan & Riwayat Kelas Santri (Student Enrollment)**: Catatan keikutsertaan seorang Santri pada suatu Rombel dan periode akademik dengan status (`aktif`, `pindah_kelas`, `naik_kelas`, `tinggal_kelas`, `lulus`, `keluar`), tanggal efektif, dan catatan keputusan.
- **Batch Proses Akademik (Promotion/Graduation Event)**: Catatan peristiwa kenaikan kelas atau kelulusan massal beserta aktor dan ringkasan jumlah santri yang diproses.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: Admin Akademik dapat mengonfigurasi Tahun Ajaran, mengaktifkan Semester, membuat Kurikulum, Mata Pelajaran, dan membuka Rombel lengkap dengan Wali Kelas dalam satu alur kerja di bawah 5 menit tanpa duplikasi atau dua semester aktif bersamaan.
- **SC-002**: 100% percobaan penyimpanan jadwal yang beririsan waktu pada guru yang sama atau kelas yang sama di semester yang sama terdeteksi dan ditolak sebelum tersimpan dengan pesan bentrok yang informatif.
- **SC-003**: Penempatan 50 santri sekaligus ke dalam satu Rombel maupun pemrosesan kenaikan kelas/kelulusan massal satu kelas selesai secara atomik di bawah 5 detik dan otomatis menyinkronkan ringkasan kelas pada seluruh biodata induk santri terkait.
- **SC-004**: 100% percobaan akses lintas keluarga (`Wali Santri` mengakses jadwal atau daftar santri kelas milik anak lain) dan akses mutasi oleh peran tidak berwenang ditolak pada level otorisasi server.
- **SC-005**: Daftar Rombel, daftar Penempatan Santri, dan Jadwal Mingguan dapat dimuat serta dicetak ke PDF murni tanpa layanan eksternal dan tetap responsif di shared hosting.

## Assumptions

- Data induk **Unit Pendidikan**, **Santri**, **Wali Santri**, dan **Tenaga Pendidik (Guru/Ustaz)** sudah tersedia dari implementasi Phase 2.
- Pesantren dapat menempatkan seorang santri pada lebih dari satu Rombel aktif di Semester yang sama selama berada di **Unit Pendidikan yang berbeda** (mis. `MTs` untuk sekolah pagi dan `MADIN` atau `TAHFIDZ` untuk sore/malam). Untuk mencerminkan hal itu di biodata santri, ringkasan `current_class_label` pada data santri memprioritaskan Rombel pada unit kategori `formal` (atau unit utama santri tersebut jika hanya terdaftar di non-formal).
- Penilaian angka/huruf, bobot nilai, verifikasi rapor, dan pencetakan Rapor Online berada di ruang lingkup **Phase 4**; Phase 3 berhenti pada penyediaan Kurikulum, Mata Pelajaran (termasuk KKM acuan default), Penugasan Mengajar, Jadwal, dan Penempatan/Kenaikan Kelas yang siap menjadi referensi Phase 4.
- Manajemen kamar/asrama terstruktur (`dormitories`) berada pada **Phase 6** dan tidak digabungkan ke dalam modul kelas/rombel akademik ini.
