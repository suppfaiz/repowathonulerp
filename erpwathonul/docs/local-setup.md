# Panduan Instalasi Lokal — ERP Pondok Pesantren (Phase 1–6 Lengkap)

Dokumen ini menjelaskan cara menjalankan proyek **ERP Pondok Pesantren** secara lokal (seluruh 14 modul pada Phase 1–6) untuk pengembangan, pengujian, dan UAT.

## 1. Prasyarat Sistem

- **PHP**: `8.2` atau lebih baru (`8.3+` direkomendasikan) dengan ekstensi `pdo_mysql` / `pdo_sqlite`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `zip`, `gd` (atau `imagick`), `fileinfo` (wajib untuk OpenSpout `.xlsx`, DomPDF gambar/PDF, dan validasi MIME berkas privat)
- **Composer**: `2.x`
- **Node.js & NPM**: Node `20+` (hanya dipakai saat *development* untuk kompilasi asset Tailwind CSS & Vite — **tidak** dibutuhkan di server produksi cPanel)
- **Database**: MySQL `8.0+` / MariaDB `10.6+`, atau SQLite `3.x` untuk pengembangan cepat

## 2. Langkah Instalasi Awal

```bash
# 1. Pasang dependensi PHP & frontend dev
composer install
npm install

# 2. Salin konfigurasi lingkungan
cp .env.example .env
php artisan key:generate
```

### Konfigurasi `.env` Lokal

Untuk database SQLite cepat, biarkan default `DB_CONNECTION=sqlite` (pastikan file `database/database.sqlite` ada).  
Untuk MySQL/MariaDB lokal, ubah bagian berikut pada `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=erp_pesantren
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
```

Untuk membuat Super Administrator pertama, isi `SEED_ADMIN_PASSWORD` dengan sandi unik di `.env` sebelum menjalankan seeder. Email bersifat opsional.

```dotenv
SEED_ADMIN_EMAIL=admin@pondok.test
SEED_ADMIN_PASSWORD=
```

## 3. Migrasi, Seeding, dan Build Asset

```bash
# Jalankan migrasi & seeder lengkap (11 role, izin & data awal Phase 1–6)
php artisan migrate:fresh --seed

# Atau jalankan seeder Phase 6 secara terpisah pada database yang sudah ada:
php artisan db:seed --class=OperationalErpPermissionSeeder
php artisan db:seed --class=OperationalErpBaselineSeeder

# Pastikan seluruh subdirektori penyimpanan privat dapat ditulisi (tanpa public storage symlink)
# - storage/app/private/branding
# - storage/app/private/students/photos
# - storage/app/private/staff/photos
# - storage/app/private/documents
# - storage/app/private/report-cards/batches
# - storage/app/private/cms/media
# - storage/app/private/ppdb/documents
# - storage/app/private/backups

# Kompilasi asset Tailwind CSS & JS melalui Vite
npm run build
```

> **Catatan Akun Awal**: `InitialAdminSeeder` membuat akun `superadmin` (`superadmin@pesantren.test` jika `SEED_ADMIN_EMAIL` tidak diatur) dengan sandi dari `SEED_ADMIN_PASSWORD`. Jika sandi kosong, pembuatan akun dilewati. Setelah mengisinya, jalankan `php artisan db:seed --class=InitialAdminSeeder`. Segera ganti kata sandi dan aktifkan MFA TOTP setelah login pertama.

## 4. Menjalankan Aplikasi Lokal

```bash
php artisan serve
```

Untuk pengembangan CSS secara *hot-reload*:

```bash
npm run dev
```

Akses website publik pesantren pada browser di `http://127.0.0.1:8000` (beranda CMS, `/ppdb` untuk PPDB Online, serta tombol **Portal ERP / Masuk** ke `/login`).

### Dashboard di HP

Setelah masuk, buka `/dashboard`. Pada lebar layar di bawah 1.024 piksel, navigasi bawah mengikuti hak akses akun. Ketuk **Menu** untuk mencari modul, atau **Akun** untuk mengelola profil, keamanan, dan keluar. Panel bisa ditutup dengan mengusap judul ke bawah, mengetuk area luar, atau menekan Escape.

Ketuk **Atur** pada bagian **Akses cepat**. Pilih maksimal delapan menu sesuai urutan yang diinginkan, lalu ketuk **Simpan**. Untuk mengganti salah satu dari delapan menu, ketuk pilihan lama terlebih dahulu. Urutan disimpan untuk akun tersebut di browser yang digunakan. **Kembali ke awal** lalu **Simpan** mengembalikan susunan bawaan.

Dashboard HP memakai font Inter yang disertakan saat build. Perpindahan antarmenu memakai animasi geser dan pudar selama 190 milidetik pada browser yang mendukung transisi antarhalaman. Animasi dinonaktifkan jika pengguna memilih pengurangan gerakan di perangkat.

Lihat [rekaman navigasi HP](screenshots/navigasi-mobile.mp4). Contoh dengan data uji tersedia untuk [administrator](screenshots/dashboard-admin-mobile.png) dan [wali santri](screenshots/dashboard-wali-mobile.png).

### Website publik dan PPDB

- Beranda, halaman PPDB, dan formulir memakai gelombang aktif yang sama. Jika beberapa gelombang aktif pada tanggal yang sama, sistem memilih gelombang yang terakhir dibuat. Formulir tersedia selama kuota belum penuh dan ada unit pendidikan aktif. Cek status tetap tersedia selama pendaftaran ditutup.
- Logo dari pengaturan pondok menggantikan lambang bawaan di `public/images/pesantren/emblem.svg`. Foto beranda dan galeri bawaan memakai berkas WebP di direktori yang sama.
- Font Lora dan Plus Jakarta Sans disimpan bersama lisensinya di `resources/fonts`. Vite menyertakan font pada hasil build sehingga browser tidak perlu menghubungi layanan font eksternal.
- Setelah mengubah aset, jalankan `npm run build`. Sertakan `public/build` dan `public/images/pesantren` saat deploy.

## 5. Verifikasi, Kualitas Kode, & Pengujian

```bash
# Jalankan seluruh test suite Phase 1–6 (Unit & Feature)
php artisan test

# Periksa standar gaya kode PSR-12 dengan Laravel Pint
./vendor/bin/pint --test

# Cek jadwal tugas otomatis & jalankan backup manual uji coba
php artisan schedule:list
php artisan erp:backup-run --trigger=manual

# Cek daftar rute modul Phase 3–6
php artisan route:list --path=academic
php artisan route:list --path=report-cards
php artisan route:list --path=verify
php artisan route:list --path=admin/cms
php artisan route:list --path=admin/ppdb
php artisan route:list --path=ppdb
php artisan route:list --path=finance
php artisan route:list --path=dormitories
php artisan route:list --path=attendance
php artisan route:list --path=permissions
php artisan route:list --path=tahfidz
php artisan route:list --path=reports
php artisan route:list --path=portal
```
