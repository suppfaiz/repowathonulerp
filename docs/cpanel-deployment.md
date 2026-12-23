# Panduan Deployment cPanel Shared Hosting — ERP Pondok Pesantren (Phase 1–6)

Aplikasi ini dirancang secara khusus untuk **shared hosting cPanel** tanpa membutuhkan akses root, VPS, Node.js runtime di server produksi, Redis, Docker, WebSocket server, maupun worker antrean permanen.

---

## 1. Persiapan Paket Aplikasi pada Komputer Development

Shared hosting umumnya tidak memiliki Node.js atau membatasi RAM Composer. Bangun seluruh dependensi produksi dan asset statis di komputer development terlebih dahulu:

```bash
# 1. Kompilasi asset produksi (menghasilkan public/build/*)
npm ci
npm run build

# 2. Pasang hanya dependensi PHP produksi & optimalkan autoloader
composer install --no-dev --optimize-autoloader

# 3. Bersihkan cache lokal yang memuat path mesin development
php artisan optimize:clear
```

Buat arsip `.zip` proyek untuk diunggah, **pastikan berkas berikut TIDAK ikut dikemas**:
- `.env` (buat baru langsung di server produksi)
- `.git/`
- `node_modules/`
- `tests/`
- `database/database.sqlite` serta arsip uji coba pada `storage/app/private/backups/*.zip`

---

## 2. Struktur Direktori di cPanel File Manager

> **Prinsip Keamanan Wajib**: Kode inti Laravel (`app/`, `bootstrap/`, `config/`, `database/`, `resources/`, `routes/`, `storage/`, `vendor/`, dan `.env`) **HARUS** berada di luar folder publik web (`public_html` atau document root).

### Opsi A (Direkomendasikan): Addon Domain / Subdomain / Document Root Mengarah ke `public/`

1. Melalui **cPanel File Manager**, buat direktori `/home/<cpaneluser>/pesantren-erp/`.
2. Unggah dan ekstrak arsip `.zip` ke `/home/<cpaneluser>/pesantren-erp/`.
3. Buka **Domains** di cPanel dan arahkan **Document Root** domain/subdomain (mis. `erp.pondokanda.sch.id`) ke:
   ```text
   /home/<cpaneluser>/pesantren-erp/public
   ```

### Opsi B (Fallback jika Host Mengunci `public_html` untuk Domain Utama)

1. Ekstrak seluruh kode inti Laravel ke `/home/<cpaneluser>/pesantren-erp/`.
2. Pindahkan isi folder `/home/<cpaneluser>/pesantren-erp/public/` ke `/home/<cpaneluser>/public_html/`.
3. Edit `/home/<cpaneluser>/public_html/index.php` dan sesuaikan path relatif agar mengarah ke `/home/<cpaneluser>/pesantren-erp/`:
   ```php
   if (file_exists($maintenance = __DIR__.'/../pesantren-erp/storage/framework/maintenance.php')) {
       require $maintenance;
   }
   require __DIR__.'/../pesantren-erp/vendor/autoload.php';
   $app = require_once __DIR__.'/../pesantren-erp/bootstrap/app.php';
   ```
4. Pastikan file `.htaccess` di `public_html/` tetap berasal dari `public/.htaccess` bawaan aplikasi ini.

**Catatan Izin Direktori & Storage**:
- Gunakan izin standar cPanel (`0755` untuk folder, `0644` untuk berkas; **jangan pernah** mengatur `chmod 777`).
- Pastikan direktori `storage/` dan `bootstrap/cache/` dapat ditulis oleh proses PHP akun cPanel Anda.
- Subdirektori privat (`storage/app/private/branding/`, `students/photos/`, `staff/photos/`, `documents/`, `report-cards/batches/`, `cms/media/`, `ppdb/documents/`, `backups/`) serta `storage/framework/cache/` (cache font & berkas sementara DomPDF) harus dapat ditulis oleh PHP.
- **Jangan menjalankan `php artisan storage:link`**. Seluruh file privat (logo/favicon branding, foto santri/SDM, berkas pendaftar PPDB, dokumen administrasi privat, dan arsip backup) disimpan pada `storage/app/private/` dan dilayani melalui controller otorisasi Laravel.

---

## 3. Pengaturan PHP & HTTPS di cPanel

1. **MultiPHP Manager**: Pilih PHP **8.2** atau **8.3** untuk domain aplikasi.
2. **Select PHP Version / Extensions**: Pastikan ekstensi berikut aktif:
   - `pdo_mysql`, `mysqli`
   - `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`
   - `zip` dan `xml` (diperlukan oleh `BackupService` dan `OpenSpout` baca/tulis `.xlsx`)
   - `gd` atau `imagick` serta `fileinfo` (pemrosesan gambar, DomPDF logo/foto/kuitansi/rapor, dan pemeriksaan magic-byte unggahan privat)
3. **SSL/TLS Status (AutoSSL)**: Pastikan sertifikat SSL aktif dan aktifkan *Force HTTPS Redirect* di cPanel Domains agar `SESSION_SECURE_COOKIE=true` bekerja sempurna.

---

## 4. Konfigurasi Database MySQL & `.env`

1. Buka **MySQL Database Wizard** di cPanel:
   - Buat database baru (mis. `cpuser_erp`).
   - Buat user MySQL baru dengan sandi kuat, lalu beri **ALL PRIVILEGES** ke database tersebut.
2. Buat file `.env` di `/home/<cpaneluser>/pesantren-erp/.env`:

```dotenv
APP_NAME="ERP Pondok Pesantren"
APP_ENV=production
APP_KEY=base64:ISI_DENGAN_HASIL_KEY_GENERATE_LOKAL
APP_DEBUG=false
APP_URL=https://erp.pondokanda.sch.id

APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_FAKER_LOCALE=id_ID

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cpuser_erp
DB_USERNAME=cpuser_erpadm
DB_PASSWORD=SANDI_DATABASE_KUAT

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local

SEED_ADMIN_EMAIL=admin@pondokanda.sch.id
SEED_ADMIN_PASSWORD=GANTI_SANDI_AWAL_KUAT
```

3. **Inisialisasi Tabel & Seeder** (`DatabaseSeeder` sudah mencakup seluruh seeder Phase 1–6 termasuk `OperationalErpPermissionSeeder` dan `OperationalErpBaselineSeeder`):
   - **Jika cPanel menyediakan Terminal/SSH**:
     ```bash
     cd /home/<cpaneluser>/pesantren-erp
     php artisan migrate --force
     php artisan db:seed --force
     php artisan config:cache
     php artisan route:cache
     php artisan view:cache
     ```
   - **Jika Terminal/SSH dinonaktifkan**:
     1. Ekspor database ter-migrasi & ter-seed dari lingkungan staging/lokal MySQL (`mysqldump` -> `erp_init.sql`).
     2. Buka **phpMyAdmin** di cPanel, pilih database `cpuser_erp`, lalu **Import** `erp_init.sql`.
     3. Setelah login pertama, segera ganti kata sandi `superadmin` dan aktifkan MFA TOTP pada menu **Profil & Keamanan**.

---

## 5. Menjadwalkan Backup Otomatis via cPanel Cron Jobs

Buka menu **Cron Jobs** di cPanel, pilih **Once Per Minute (`* * * * *`)**, dan masukkan perintah berikut (sesuaikan path PHP server bila perlu):

```text
/usr/local/bin/php /home/<cpaneluser>/pesantren-erp/artisan schedule:run >> /dev/null 2>&1
```

Jadwal waktu eksekusi (`backup.schedule_time`, default `02:00` WIB) dan retensi (`backup.retention_days`, default `14` hari) diatur melalui menu **Sistem → Pengaturan Pondok** tanpa perlu mengubah cron di cPanel.

---

## 6. Verifikasi Pasca-Deploy & Prosedur Restore Backup

### Checklist Smoke Test Produksi (Phase 1–6)
1. Buka `https://erp.pondokanda.sch.id/.env` → harus mengembalikan `403 Forbidden` atau `404` (tidak pernah menampilkan isi file).
2. Buka `/login`, masuk sebagai `superadmin`, verifikasi pemaksaan ganti kata sandi awal dan pengaturan MFA TOTP.
3. Buka **Sistem → Pengaturan Pondok**, ubah identitas/unggah logo pondok, verifikasi logo tampil via `/branding/logo`.
4. Buka **Sistem → Backup & Pemulihan**, klik **Jalankan Backup Sekarang**, unduh arsip `.zip` untuk memverifikasi proses streaming privat.
5. Buka **Akademik → Kalender Akademik**, verifikasi tahun ajaran & semester aktif; uji **Akademik → Jadwal Pelajaran → Unduh PDF Jadwal**.
6. Buka **Rapor Online → Cetak Massal PDF** untuk memverifikasi pembuatan arsip ZIP chunked pada `storage/app/private/report-cards/batches/`, lalu uji tautan verifikasi QR publik di `/verify/report-card/{token}` tanpa login.
7. Buka beranda website publik (`/`), `/profil`, `/berita`, `/galeri`, `/sitemap.xml`, dan `/ppdb` tanpa login untuk memastikan media CMS tampil via `/cms-media/*` dan berkas PPDB tetap privat di `/admin/ppdb/*`.
8. Uji operasional Phase 6:
   - **Keuangan (`/finance`)**: terbitkan tagihan dengan potongan beasiswa, catat pembayaran manual sebagai Bendahara, dan unduh kuitansi PDF resmi.
   - **Asrama (`/dormitories`)**: pastikan penempatan kamar menolak ketidaksesuaian gender/kapasitas penuh serta menyinkronkan profil santri.
   - **Absensi & Perizinan (`/attendance`, `/permissions`)**: simpan absensi tanpa duplikasi dan uji alur izin pulang hingga kepulangan.
   - **Tahfidz & Laporan (`/tahfidz`, `/reports`)**: catat setoran hafalan serta unduh laporan CSV/PDF lintas modul.
   - **Portal Operasional (`/portal/operasional`)**: masuk sebagai akun `Wali Santri` multi-anak dan pastikan isolasi data hanya menampilkan anak tertaut.

### Prosedur Pengujian & Pemulihan (Restore)
1. Unduh arsip `.zip` terbaru dari **Sistem → Backup & Pemulihan** ke penyimpanan eksternal (off-host) secara berkala.
2. Ekstrak `.zip` pada komputer lokal; periksa keberadaan `database.sql` dan folder `private-files/`.
3. Untuk memulihkan pada database cadangan atau produksi:
   - Buka **phpMyAdmin** → pilih database tujuan → tab **Import** → unggah `database.sql`.
   - Salin isi folder `private-files/` kembali ke `/home/<cpaneluser>/pesantren-erp/storage/app/private/`.
4. Uji login aplikasi untuk memastikan seluruh pengguna, peran, pengaturan, dan audit log kembali utuh.
