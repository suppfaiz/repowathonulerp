# Feature Specification: Phase 6 — Operational ERP (Keuangan, Asrama, Absensi & Perizinan, Tahfidz, Reporting & Portal)

**Feature Branch**: `006-phase6-operational-erp`  
**Created**: 2026-11-17  
**Status**: Draft  
**Input**: User description: "Phase 6 — Operational ERP (Constitution Roadmap): Keuangan Pondok (kasir manual oleh Bendahara, potongan/beasiswa, piutang/tunggakan, kuitansi PDF, dan struktur siap integrasi payment gateway di masa depan), Manajemen Asrama (gedung, kamar, kapasitas/gender, musyrif, penempatan santri), Absensi & Perizinan santri (kehadiran dan izin pulang/keluar berpersetujuan), Tahfidz & Kegiatan Keagamaan, serta Reporting & Analytics lintas modul dan ringkasan Portal Santri/Wali Santri multi-anak yang kompatibel shared hosting cPanel."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Keuangan Pondok: Tagihan, Potongan/Beasiswa, Kasir Manual, Tunggakan & Kuitansi PDF (Priority: P1)

Bendahara pondok mengelola pos/komponen biaya pendidikan dan kepesantrenan (seperti syahriah bulanan, asrama, konsumsi, atau daftar ulang), menerbitkan tagihan satuan maupun massal bagi santri aktif beserta potongan keringanan atau beasiswa jika ada, mencatat penerimaan pembayaran tunai atau transfer terverifikasi secara manual di kasir pondok, memantau daftar tunggakan jatuh tempo, serta menerbitkan kuitansi pembayaran PDF resmi dengan nomor bukti unik. Struktur tagihan dan pembayaran juga mencatat referensi metode dan kanal transaksi sehingga integrasi gateway pembayaran eksternal pada rilis mendatang dapat ditambahkan tanpa merusak data historis.

**Why this priority**: Tata kelola keuangan pondok dan penerimaan kasir manual oleh Bendahara yang transparan, anti-manipulasi, dan berjejak audit merupakan kebutuhan operasional harian yang krusial.

**Independent Test**: Login sebagai Bendahara, buat jenis biaya Syahriah Rp500.000, terbitkan tagihan dengan potongan beasiswa Rp100.000 (sisa tagihan Rp400.000), catat pembayaran cicilan pertama Rp250.000 sehingga status tagihan menjadi `Sebagian Terbayar` (sisa tunggakan Rp150.000), lalu lunasi Rp150.000 sehingga status menjadi `Lunas`, unduh PDF Kuitansi resmi, dan pastikan peran non-keuangan (seperti Guru atau Santri) ditolak mencatat pembayaran.

**Acceptance Scenarios**:

1. **Given** Bendahara menerbitkan tagihan Rp500.000 untuk seorang santri dengan potongan beasiswa Rp100.000, **When** tagihan disimpan, **Then** sistem menghitung total bersih wajib bayar sebesar Rp400.000, status tagihan `Belum Lunas`, dan mencatat penerbitan pada log audit.
2. **Given** sebuah tagihan memiliki sisa Rp400.000 dan Bendahara mencatat pembayaran sebesar Rp250.000 secara manual, **When** transaksi diproses, **Then** sisa tagihan otomatis berkurang menjadi Rp150.000 dengan status `Sebagian Terbayar`, menerbitkan nomor bukti pembayaran unik, dan memungkinkan pengunduhan PDF Kuitansi resmi.
3. **Given** pengguna mencoba mencatat nominal pembayaran nol, negatif, atau melebihi sisa tagihan yang sah, **When** mengirim form kasir, **Then** sistem menolak transaksi tanpa mengubah saldo tagihan.
4. **Given** santri memiliki tagihan belum lunas melewati tanggal jatuh tempo, **When** Bendahara membuka laporan tunggakan atau memfilter status jatuh tempo, **Then** sistem menampilkan daftar santri beserta nilai tunggakan secara akurat.

---

### User Story 2 - Manajemen Asrama: Gedung, Kamar, Musyrif & Penempatan Santri (Priority: P1)

Pengurus Asrama atau Administrator Pondok mengelola data gedung/kompleks asrama (terpisah Putra dan Putri), data kamar beserta kapasitas tempat tidur dan musyrif pembina, serta menempatkan atau memindahkan santri ke kamar yang sesuai dengan jenis kelamin dan kapasitas tersisa. Penempatan kamar aktif tersinkron ke ringkasan asrama pada profil santri tanpa menghapus riwayat kamar sebelumnya.

**Why this priority**: Pengelompokan asrama berbasis kebijakan gender dan kapasitas kamar menjaga ketertiban pengasuhan santri dan integritas data hunian pondok.

**Independent Test**: Buat gedung Asrama Putra berkapasitas 1 santri pada Kamar Umar-01, coba tempatkan santri Putri ke asrama Putra (harus ditolak), tempatkan satu santri Putra (berhasil dan ringkasan kamar santri tersinkron), coba tempatkan santri Putra kedua melebihi kapasitas (harus ditolak), lalu pindahkan santri pertama ke kamar lain sambil memverifikasi riwayat hunian lama tercatat rapi dan kapasitas kamar asal kembali kosong.

**Acceptance Scenarios**:

1. **Given** kamar berada di gedung Asrama Putra dan berkapasitas maksimal 1 penghuni, **When** Pengurus Asrama mencoba menempatkan santri Putri atau menempatkan santri melebihi kapasitas terisi, **Then** sistem menolak penempatan dengan pesan validasi yang jelas.
2. **Given** santri ditempatkan secara sah pada Kamar Umar-01, **When** penempatan disimpan atau santri dipindahkan ke kamar baru, **Then** sistem memperbarui label kamar aktif pada ringkasan santri, menutup riwayat kamar lama dengan tanggal keluar, dan menjaga jejak riwayat asrama santri tetap utuh.

---

### User Story 3 - Absensi Santri & Alur Perizinan Pulang/Keluar Pondok (Priority: P1)

Guru/Ustaz, Pengurus Asrama, dan Admin Akademik mencatat absensi harian atau sesi santri (`Hadir`, `Sakit`, `Izin`, `Alpa`) berdasarkan tanggal dan unit/kelas/asrama. Selain itu, Pengurus Asrama dan Pimpinan mengelola pengajuan perizinan santri pulang atau keluar kompleks pondok (`Menunggu Persetujuan -> Disetujui / Ditolak -> Kembali ke Pondok`), lengkap dengan alasan izin, kontak penjemput/wali, jadwal kembali, dan penandaan keterlambatan apabila santri kembali melewati batas waktu izin.

**Why this priority**: Keselamatan anak di bawah umur di pesantren mengharuskan sistem mencatat secara pasti posisi keluar-masuk santri dan absensi harian yang dapat dipertanggungjawabkan.

**Independent Test**: Catat absensi harian kelas berisi beberapa santri dan pastikan rekap hadir/sakit/izin/alpa tersimpan tanpa duplikasi tanggal-santri-sesi; ajukan izin pulang seorang santri, setujui oleh pejabat berwenang, catat kepulangan santri melewati jam rencana kembali, dan pastikan status berubah menjadi `Sudah Kembali (Terlambat)` beserta audit log.

**Acceptance Scenarios**:

1. **Given** Pengurus atau Guru membuka lembar absensi pada tanggal dan kelas/sesi tertentu, **When** mencatat status kehadiran santri (`Hadir`, `Sakit`, `Izin`, `Alpa`) dan menyimpannya, **Then** sistem menyimpan catatan absensi unik per santri, tanggal, dan lingkup sesi serta memperbarui ringkasan kehadiran.
2. **Given** pengajuan izin keluar/pulang santri dibuat dengan tanggal kembali rencana di masa depan, **When** pejabat berwenang menyetujui izin lalu mencatat waktu kepulangan aktual melebihi batas rencana kembali, **Then** sistem menandai izin telah selesai dengan penanda keterlambatan dan mencatat identitas penyetuju pada log audit.
3. **Given** pengguna tanpa wewenang (misalnya Santri atau Bendahara) mencoba menyetujui surat izin pulang atau memalsukan catatan absensi, **When** permintaan dikirim, **Then** sistem menolak akses.

---

### User Story 4 - Tahfidz Al-Qur'an, Evaluasi Hafalan & Kegiatan Keagamaan (Priority: P1)

Pembimbing Tahfidz (`Guru/Ustaz` atau `Pengurus Asrama` berwenang) mencatat setoran hafalan Al-Qur'an santri (`Ziyadah` hafalan baru maupun `Murojaah` pengulangan) mencakup nama surat/juz, rentang ayat, predikat kualitas tajwid dan kelancaran, serta catatan bimbingan. Pengelola kegiatan keagamaan juga dapat mencatat pelaksanaan dan keikutsertaan kegiatan kepesantrenan (seperti shalat berjamaah, kajian kitab, atau muhadhoroh) sehingga progres hafalan santri terakumulasi secara historis.

**Why this priority**: Tahfidz Al-Qur'an dan pembinaan ibadah/keagamaan merupakan ruh utama pendidikan pondok pesantren di samping aspek akademik formal.

**Independent Test**: Login sebagai Guru/Pembimbing Tahfidz, catat setoran hafalan baru (`Ziyadah`) Juz 30 Surat An-Naba ayat 1–40 dengan nilai kelancaran `Mumtaz` dan satu catatan `Murojaah` Juz 29, pastikan total capaian hafalan santri bertambah dan tersimpan historis beserta audit pengubah.

**Acceptance Scenarios**:

1. **Given** Pembimbing Tahfidz mencatat setoran hafalan dengan rentang Juz 1–30 dan ayat akhir lebih besar atau sama dengan ayat awal, **When** setoran disimpan, **Then** sistem menyimpan riwayat setoran beserta jenis (`Ziyadah`/`Murojaah`), penilaian tajwid/kelancaran, dan pembimbing pencatat.
2. **Given** terdapat kegiatan keagamaan terjadwal di pesantren, **When** petugas berwenang mencatat pelaksanaan dan rekap partisipasi santri, **Then** catatan kegiatan keagamaan tersimpan rapi untuk pelaporan pembinaan karakter santri.

---

### User Story 5 - Reporting & Analytics Lintas Modul serta Ringkasan Portal Santri & Wali Santri (Priority: P2)

Pimpinan Pesantren (`Pengasuh`, `Kepala Sekolah`, `Administrator Pondok`, `Super Administrator`, serta `Bendahara` sesuai cakupan izin) mengakses pusat Laporan & Analitik terpadu yang menyajikan ringkasan operasional lintas modul (realisasi pemasukan & tunggakan keuangan, okupansi kamar asrama, statistik absensi & keterlambatan izin pulang, serta pencapaian tahfidz santri) lengkap dengan ekspor laporan berkas CSV atau PDF yang aman dan ringan. Sementara itu, `Santri` dan `Wali Santri` (termasuk multi-anak) melihat ringkasan pribadi/anak tertaut pada portal khusus mencakup status tagihan/riwayat kuitansi PDF pembayaran, kamar asrama aktif, status perizinan, serta catatan absensi dan hafalan tahfidz tanpa dapat melihat data santri lain.

**Why this priority**: Menyatukan seluruh data operasional Phase 1–6 menjadi instrumen pengambilan keputusan pimpinan dan transparansi layanan orang tua/wali dengan isolasi privasi penuh.

**Independent Test**: Buka dasbor Reporting & Analytics sebagai Pimpinan untuk memfilter metrik periode dan mengunduh rekap PDF/CSV; lalu login sebagai `Wali Santri` dua anak pada Portal Operasional Saya dan pastikan hanya tagihan, kuitansi pembayaran, penempatan asrama, perizinan, absensi, dan catatan tahfidz milik anak tertaut yang tampil sambil menolak akses lintas santri.

**Acceptance Scenarios**:

1. **Given** Pimpinan membuka halaman Reporting & Analytics dengan filter periode/unit, **When** melihat ringkasan dan mengekspor laporan CSV atau PDF, **Then** metrik pemasukan, tunggakan, okupansi asrama, absensi, izin terlambat, dan progres tahfidz tersaji konsisten dan berkas unduhan hanya berisi data sesuai otorisasi.
2. **Given** `Wali Santri` yang tertaut ke dua anak mengakses ringkasan operasional anak (Keuangan, Asrama, Perizinan, Tahfidz), **When** memilih masing-masing anak dan mengunduh PDF kuitansi pembayaran anaknya, **Then** sistem hanya menampilkan data anak tertaut dan menolak dengan status terlarang apabila mencoba mengakses tagihan, kuitansi, atau catatan tahfidz santri lain.

---

### Edge Cases

- Bagaimana jika Bendahara mencatat pembayaran bertepatan dengan operator lain yang baru saja membatalkan atau memperbarui tagihan yang sama? Sistem menerapkan proteksi pembaruan konkuren dan penguncian transaksi sehingga total terbayar tidak pernah menjadi korup atau melebihi nilai tagihan bersih.
- Bagaimana jika kuitansi pembayaran perlu dibatalkan karena kesalahan input kasir? Pembayaran tidak dihapus secara diam-diam; operator berwenang hanya dapat menandai pembatalan (*void*) dengan alasan wajib yang otomatis menghitung ulang sisa tunggakan tagihan dan menulis jejak audit permanen.
- Bagaimana jika santri dinyatakan `Lulus` atau `Keluar` saat masih menempati kamar asrama aktif? Penutupan hunian asrama melepaskan kapasitas kamar dengan aman dan menandai riwayat hunian berakhir tanpa menghapus jejak historis.
- Bagaimana jika dua petugas mencatat absensi pada tanggal dan sesi yang sama untuk satu santri? Sistem menjaga keunikan per `(santri, tanggal, jenis sesi)` sehingga tidak terjadi entri absensi ganda melainkan pembaruan terkontrol yang tercatat di log audit.
- Bagaimana jika jumlah catatan transaksi keuangan atau absensi mencapai ribuan baris di server *shared hosting*? Seluruh daftar dan laporan menggunakan paginasi sisi server dan filter periode terindeks agar beban memori dan waktu eksekusi tetap ringan.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem HARUS memungkinkan Bendahara/admin keuangan mengelola master `Jenis Biaya` pesantren serta menerbitkan `Tagihan Santri` (satuan maupun massal per unit/kelas/asrama) dengan dukungan `Potongan / Beasiswa`, tanggal jatuh tempo, dan status tagihan (`Belum Lunas`, `Sebagian Terbayar`, `Lunas`, `Dibatalkan`).
- **FR-002**: Sistem HARUS menyediakan layanan kasir pencatatan `Pembayaran Manual` oleh Bendahara yang memvalidasi nominal pembayaran (`> 0` dan `<= sisa tagihan`), memperbarui total terbayar dan status tagihan secara transaksional atomik, menyediakan mekanisme pembatalan (*void*) beralasan teraudit, menerbitkan nomor kuitansi unik beserta unduhan `Kuitansi PDF`, serta menyertakan struktur referensi kanal/pembayaran eksternal agar siap diintegrasikan dengan payment gateway pada rilis mendatang tanpa perubahan skema destruktif.
- **FR-003**: Sistem HARUS memungkinkan Pengurus Asrama mengelola `Gedung Asrama` (dengan kebijakan gender Putra/Putri) dan `Kamar Asrama` (kapasitas tempat tidur dan musyrif pembina), serta mengelola penempatan dan pemindahan kamar santri dengan validasi ketat kapasitas dan kesesuaian gender, sambil menjaga riwayat hunian historis dan menyinkronkan ringkasan kamar aktif pada profil santri.
- **FR-004**: Sistem HARUS menyediakan pencatatan `Absensi Santri` (`Hadir`, `Sakit`, `Izin`, `Alpa`) per tanggal dan lingkup sesi/kelas tanpa duplikasi baris ganda untuk kombinasi santri-tanggal-sesi yang sama.
- **FR-005**: Sistem HARUS menyediakan manajemen `Perizinan Santri` (izin pulang/keluar pondok) dengan alur status berjenjang (`Menunggu -> Disetujui / Ditolak -> Kembali`), pencatatan waktu keluar dan rencana kembali, pencatatan waktu kembali aktual, serta deteksi otomatis status terlambat kembali.
- **FR-006**: Sistem HARUS memungkinkan pembimbing berwenang mencatat setoran `Tahfidz Al-Qur'an` (`Ziyadah` & `Murojaah` mencakup Juz 1–30, nama surah, ayat awal–akhir, kualitas hafalan/tajwid, catatan pembimbing) serta mencatat `Kegiatan Keagamaan` dan tingkat partisipasi santri.
- **FR-007**: Sistem HARUS menyediakan modul `Reporting & Analytics` lintas domain (Keuangan, Asrama, Absensi & Perizinan, Tahfidz) berbasis agregasi efisien berfilter periode/unit serta mendukung ekspor laporan tabel dan PDF resmi yang aman dari injeksi rumus lembar sebar.
- **FR-008**: Sistem HARUS memperluas pengalaman `Portal Santri & Wali Santri` (mendukung multi-anak tertaut bagi Wali Santri) untuk melihat tagihan, riwayat pembayaran & mengunduh PDF kuitansi pembayaran, info kamar asrama, status perizinan, serta ringkasan absensi dan progres tahfidz secara baca-saja (*read-only*) dengan proteksi kepemilikan data yang ketat di sisi server.
- **FR-009**: Sistem HARUS menegakkan pembatasan hak akses peran sisi server untuk seluruh alur modul Phase 6, menjaga integritas kontrol pembaruan konkuren pada transaksi keuangan/penempatan kamar, mencatat log audit permanen pada mutasi sensitif (tagihan, pembayaran/pembatalan, perubahan kamar, persetujuan izin, catatan hafalan), serta berjalan kompatibel penuh pada lingkungan *shared hosting* standar.

### Key Entities *(include if feature involves data)*

- **Jenis Biaya & Tagihan Santri**: Definisi jenis iuran pondok serta tagihan finansial per santri, periode, nilai tagihan bruto, nilai potongan/beasiswa, total neto, jumlah terbayar, tanggal jatuh tempo, status tagihan, serta penanda referensi kanal pembayaran eksternal.
- **Pembayaran Santri**: Bukti penerimaan pembayaran (tunai/transfer manual pada fase ini, maupun kanal pembayaran eksternal di rilis mendatang) berisi nomor kuitansi unik, nominal bayar, metode/referensi kanal, identitas kasir/Bendahara penerima, status transaksi (`Sah` / `Dibatalkan`), alasan pembatalan, dan cap waktu bayar.
- **Gedung, Kamar & Penempatan Asrama**: Hierarki bangunan asrama beraturan gender, kamar dengan kuota kapasitas dan musyrif pembina, serta riwayat penempatan santri lengkap dengan tanggal masuk, tanggal keluar, dan status hunian aktif/selesai.
- **Catatan Absensi**: Rekam kehadiran harian/sesi per santri, tanggal, jenis sesi, status (`Hadir`, `Sakit`, `Izin`, `Alpa`), keterangan, dan pencatat.
- **Pengajuan Perizinan**: Permohonan izin keluar/pulang santri berisi kategori izin, alasan, tujuan/kontak penjemput, jadwal keluar & kembali rencana, pejabat penyetuju, status alur, waktu kembali aktual, dan penanda keterlambatan.
- **Setoran Tahfidz & Kegiatan Keagamaan**: Catatan kemajuan hafalan Al-Qur'an per santri (`Ziyadah`/`Murojaah`, juz, surah, ayat awal–akhir, predikat mutu, pembimbing) serta log agenda kegiatan keagamaan pesantren dan ringkasan kehadirannya.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% perhitungan sisa tagihan, potongan beasiswa, pelunasan parsial/penuh, dan validasi batas nominal pembayaran (`> 0` dan `<= sisa tagihan`) akurat tanpa penyimpangan saldo serta tercatat lengkap dengan nomor kuitansi unik dan jejak audit kasir.
- **SC-002**: 100% percobaan penempatan santri pada kamar asrama dengan gender yang tidak sesuai atau melebihi kapasitas kamar tertolak di sisi server, sementara perpindahan kamar yang sah selalu menjaga kesesuaian kapasitas dan riwayat hunian historis.
- **SC-003**: 100% mutasi sensitif Phase 6 (penerbitan tagihan, pembayaran/pembatalan kasir, persetujuan izin pulang, absensi, dan setoran tahfidz) menolak akses dari peran tanpa hak dan menulis catatan jejak audit yang tidak dapat dihapus.
- **SC-004**: Pimpinan pondok dapat memuat halaman Reporting & Analytics serta menghasilkan ekspor CSV atau PDF ringkasan operasional lintas modul dalam waktu di bawah 3 detik untuk ratusan hingga ribuan catatan tanpa melebihi batas eksekusi *shared hosting*.
- **SC-005**: 100% percobaan `Santri` atau `Wali Santri` mengakses tagihan, PDF kuitansi pembayaran, catatan izin, atau progres tahfidz milik santri lain di luar dirinya/anak tertaut ditolak di sisi server dengan nol kebocoran data.

## Assumptions

- Data induk `Santri`, `Wali Santri`, `Guru/Pegawai`, `Unit Pendidikan`, `Tahun Ajaran`, `Semester`, dan `Kelas/Rombel` tersedia dari modul Phase 1–5 sebagai fondasi integrasi Phase 6.
- Pada Phase 6 ini, pencatatan pembayaran dilakukan secara manual oleh `Bendahara` (tunai atau verifikasi bukti transfer), sedangkan gerbang pembayaran eksternal (*payment gateway*) belum diaktifkan secara langsung namun struktur data & layanan disiapkan agar integrasi gateway mendatang tidak memecahkan skema historis.
- Pembimbing Tahfidz dapat berasal dari guru maupun pembina asrama yang memiliki otoritas pengisian tahfidz sesuai konfigurasi hak akses pondok.
- Ekspor laporan pada Reporting & Analytics diproses secara ringan pada server PHP tanpa memerlukan worker latar belakang terpisah agar siap diunggah ke cPanel standar.
