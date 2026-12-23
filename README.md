# ERP Pondok Pesantren

Sistem Informasi & **Enterprise Resource Planning (ERP) Pondok Pesantren** terpadu berbasis **Laravel 12 Modular Monolith** yang dirancang ringan, aman, dan 100% kompatibel dengan **shared hosting cPanel** (tanpa Redis, Docker, VPS, Supervisor, maupun Node.js runtime di produksi).

## Arsitektur 14 Modul (Phase 1–6 Lengkap)

1. **Core System & Authentication (`CoreSystem`)** — Autentikasi, RBAC 11 peran kelembagaan, MFA TOTP + recovery codes, manajemen pengguna, dan dashboard adaptif per peran.
2. **System Settings & Audit Log (`SystemSettingsAudit`)** — Pengaturan identitas/branding pondok, log audit permanen, penyimpanan privat tervalidasi MIME, dan backup terjadwal via cPanel Cron.
3. **Master Data Santri (`MasterDataSantri`)** — Data induk santri dengan ULID permanen, wali santri multi-anak, unit pendidikan, dokumen privat, serta impor/ekspor `.xlsx` & PDF.
4. **Master Data Guru & Pegawai (`MasterDataPegawai`)** — Manajemen asatidz, pegawai, dan pembina asrama.
5. **Manajemen Akademik (`ManajemenAkademik`)** — Kalender tahun ajaran/semester, kurikulum & mapel, kelas/rombel, penugasan guru, jadwal pelajaran PDF, serta kenaikan kelas & kelulusan historis.
6. **Rapor Online (`RaporOnline`)** — Skema komponen bobot 100%, input nilai terisolasi per penugasan guru, alur verifikasi hingga finalisasi/publikasi, revisi pasca-finalisasi teraudit, ekspor massal PDF chunked, serta verifikasi QR publik terbatas.
7. **Website CMS (`WebsiteCms`)** — Website publik pesantren yang SEO-friendly (beranda, profil, sejarah, visi-misi, program, fasilitas, berita, pengumuman, galeri, kontak, dan `/sitemap.xml`).
8. **PPDB Online (`PpdbOnline`)** — Portal pendaftaran santri baru, unggah berkas ke penyimpanan privat, lacak status dengan nomor registrasi & PIN, verifikasi panitia, dan konversi otomatis ke data Santri tanpa duplikasi.
9. **Keuangan Pondok (`KeuanganPondok`)** — Jenis biaya, tagihan satuan/massal dengan potongan beasiswa, kasir manual Bendahara (`lockForUpdate()`), *void* teraudit, kuitansi PDF resmi, dan kontrak `PaymentGatewayDriverInterface` siap integrasi gateway eksternal.
10. **Manajemen Asrama (`ManajemenAsrama`)** — Gedung terpisah Putra/Putri, kamar berkapasitas & musyrif, serta penempatan/perpindahan santri dengan penjagaan gender & kapasitas.
11. **Absensi & Perizinan (`AbsensiPerizinan`)** — Absensi harian/sesi anti-duplikasi serta alur perizinan keluar/pulang dengan deteksi otomatis keterlambatan kembali.
12. **Tahfidz & Kegiatan Keagamaan (`TahfidzKeagamaan`)** — Setoran hafalan *Ziyadah* & *Murojaah* (Juz 1–30, Surah, rentang ayat, mutu tajwid/kelancaran) dan agenda keagamaan pondok.
13. **Reporting & Analytics (`ReportingAnalytics`)** — Ringkasan analitik lintas modul dengan ekspor CSV aman (anti *formula injection*) dan ringkasan PDF.
14. **Portal Santri & Wali Santri (`PortalSantriWali`)** — Portal baca-saja multi-anak (`/portal/operasional`, `/academic/my`, `/report-cards/my`) dengan isolasi anti-IDOR di sisi server.

## Instalasi dan pembaruan langsung dari Git

Di Git Version Control, pilih branch [cpanel](https://github.com/suppfaiz/repowathonulerp/tree/cpanel). Branch ini berisi dependensi produksi dan hasil build. [Panduan cPanel tanpa ZIP](docs/cpanel-git.md) mencakup instalasi baru dan pembaruan melalui Update from Remote.

Untuk menerbitkan pembaruan dari komputer pengembang, sinkronkan origin terlebih dahulu dengan `git fetch origin`, lalu jalankan `bash scripts/build-cpanel.sh --git` dari commit main yang sudah diuji. Periksa rilis dan jalankan `git push origin cpanel`. Jangan mengubah riwayat rilis. Push ke main saja tidak memperbarui branch cpanel.

## Alternatif paket ZIP tanpa Terminal

Ekstrak paket rilis di komputer dan buka `Mulai.html` secara lokal. Unggah hanya `aplikasi.zip` dan konfigurasi ke File Manager, lalu impor database awal di phpMyAdmin. Ikuti [panduan instalasi cPanel](docs/cpanel-deployment.md) untuk urutan lengkap.

Untuk pengembang, jalankan `bash scripts/build-cpanel.sh` dari commit bersih di komputer build dengan PHP 8.4.1+ atau 8.5, Composer 2, Node.js 22.12+ atau 24, npm, Python 3, MySQL 8/9 (termasuk mysqld, mysqldump, mysql dan mysqladmin), Bash, tar, zip dan unzip. Proses ini memakai MySQL sementara melalui socket lokal tanpa jaringan. Hasil ada di `dist/erp-wathonul-cpanel-<commit>.zip`. ZIP sumber GitHub tidak menyertakan dependensi maupun formulir yang sudah dibangun.

## Panduan Cepat

- **Instalasi & Pengujian Lokal**: [docs/local-setup.md](docs/local-setup.md)
- **Deployment Produksi cPanel Shared Hosting**: [docs/cpanel-deployment.md](docs/cpanel-deployment.md)

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# Isi SEED_ADMIN_PASSWORD di .env untuk membuat akun superadmin pertama
php artisan migrate --seed
php artisan test
```
