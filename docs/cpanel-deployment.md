# Deploy ERP Wathonul di cPanel

## 1. Siapkan rilis

Gunakan PHP **8.4.1 atau lebih baru di seri 8.4, atau PHP 8.5** untuk web, Terminal dan cron. Aktifkan PDO MySQL, mbstring, OpenSSL, tokenizer, ctype, fileinfo, DOM, XML, XMLReader, XMLWriter, ZIP dan GD. Gunakan database MySQL khusus aplikasi. Sediakan ruang untuk arsip privat dan salinan sementara SQL.

Dari repositori bersih di komputer pengembang, jalankan perintah berikut memakai Bash, PHP, Composer 2, Node.js 22.12+ atau 24, npm, Python 3, tar, zip dan unzip.

```bash
php artisan test
bash scripts/build-cpanel.sh
```

Skrip membangun `dist/erp-wathonul-<commit>.zip` dari HEAD dan mencetak SHA-256. Paket menyertakan vendor produksi, aset Vite, `.htaccess` dan `.env.production.example`. Database lokal, data privat, konfigurasi rahasia, cache lokal dan node_modules tidak dikemas. Cocokkan checksum sebelum mengekstrak. Server tidak membutuhkan Node.js atau Composer untuk paket ini.

## 2. Siapkan domain dan direktori

1. Aktifkan AutoSSL dan Force HTTPS Redirect. Pilih satu domain resmi, misalnya `erp.pondokanda.sch.id`. Arahkan alias ke domain resmi di server web. Aplikasi menolak HTTP dan host selain yang ditulis di APP_URL. Jika menggunakan proksi, pastikan HTTPS diteruskan sampai origin.
2. Unggah dan ekstrak ZIP di luar public_html, misalnya `/home/USER/pesantren-erp`. Arahkan Document Root ke `/home/USER/pesantren-erp/public`. Aktifkan penampilan berkas tersembunyi di File Manager.
3. Pastikan PHP bisa menulis ke storage dan bootstrap/cache. Batasi akses .env ke pemilik akun (0600). Jangan gunakan izin 0777 atau menjalankan storage:link. Bukti transfer, dokumen santri dan backup dilayani melalui pemeriksaan otorisasi.
4. Jika document root terkunci, gunakan subdomain yang mengizinkan direktori public. Alternatif untuk domain utama adalah menyalin **hanya isi public/** termasuk .htaccess ke public_html, mempertahankan direktori public asli untuk CLI dan menyesuaikan ketiga rujukan `__DIR__.'/../` di public_html/index.php menjadi `__DIR__.'/../pesantren-erp/`. Tambahkan `$app->usePublicPath(__DIR__);` sebelum `$app->handleRequest(...)`. Sinkronkan kedua salinan public setiap kali memperbarui aplikasi.

## 3. Instalasi baru

Buat database kosong dan pengguna yang dibatasi ke database itu melalui MySQL Database Wizard. Dari direktori aplikasi, siapkan konfigurasi satu kali.

```bash
cp -n .env.production.example .env
chmod 600 .env
php artisan key:generate --force
```

Simpan salinan APP_KEY secara aman di luar server untuk pemulihan. Jangan mengganti kunci pada aplikasi yang sudah berisi data.

- Isi APP_URL dengan alamat HTTPS resmi tanpa subfolder. Gunakan APP_ENV=production, APP_DEBUG=false, APP_TIMEZONE=Asia/Jakarta dan DB_TIMEZONE="+07:00".
- Isi DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD sesuai cPanel. Beri tanda kutip pada nilai yang mengandung spasi atau #.
- Isi MAIL_HOST, MAIL_USERNAME, MAIL_PASSWORD dan MAIL_FROM_ADDRESS dari penyedia email. Gunakan MAIL_SCHEME=smtp dan port 587 untuk STARTTLS atau smtps dan port 465 untuk TLS langsung. Pengiriman produksi memerlukan TLS.
- Isi SEED_ADMIN_EMAIL dengan email administrator dan SEED_ADMIN_PASSWORD dengan sandi sementara acak minimal 12 karakter. Jalankan seeder sebelum membuat cache konfigurasi.

```bash
php artisan config:clear
php artisan migrate --force
php artisan db:seed --force
```

Kosongkan kembali SEED_ADMIN_PASSWORD dan SEED_ADMIN_EMAIL di .env. Jika admin belum terbentuk, isi ulang keduanya lalu jalankan `php artisan config:clear` dan `php artisan db:seed --class=InitialAdminSeeder --force`. Seeder mempertahankan akun administrator yang sudah ada.

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Jika Terminal/SSH tidak tersedia, gunakan fitur Cron Jobs cPanel untuk menjalankan perintah inisialisasi satu kali, lalu hapus tugas tersebut. Jangan memasukkan sandi ke baris perintah atau membuat skrip instalasi yang dapat dibuka publik. Kunci baru juga bisa dibuat di komputer tepercaya dengan `php artisan key:generate --show` lalu disalin ke .env melalui File Manager. Hindari impor database pengembangan yang berisi data pengguna.

## 4. Verifikasi sebelum menerima pembayaran

1. Login di /login sebagai superadmin. Ganti sandi awal dan aktifkan MFA TOTP di profil. Uji email pemulihan kata sandi dengan akun sendiri.
2. Buka **Keuangan → Rekonsiliasi** (`/finance/reconciliation`). Masukkan bank, nomor rekening dan nama pemilik sesuai dokumen resmi bendahara. Periksa ulang dari portal wali. Sistem menolak unggahan jika rekening belum diisi atau berubah.
3. Di staging, uji tagihan anak tertaut, unggah bukti, tolak bukti dan uji persetujuan. Bendahara mencocokkan nominal, tanggal dan referensi dengan mutasi bank sebelum menyetujui. Pastikan wali lain tidak bisa melihat tagihan atau bukti tersebut.
4. Periksa /up, beranda dan login melalui HTTPS. Pastikan .env tidak tersedia melalui web dan /dashboard mengarahkan pengunjung ke login. Uji unggah dokumen, impor/ekspor XLSX serta cetak PDF.
5. Di **Cron Jobs**, pilih setiap menit dan sesuaikan jalur PHP CLI dengan versi yang sama seperti web.

```text
* * * * * /usr/local/bin/php /home/USER/pesantren-erp/artisan schedule:run >> /home/USER/pesantren-erp/storage/logs/cron.log 2>&1
```

Masukkan hanya bagian perintah jika kolom jadwal disediakan terpisah. Atur jadwal dan retensi di Pengaturan Pondok. Default backup harian pukul 02.00 WIB dengan retensi 14 hari. Jalankan pengujian awal dari direktori aplikasi.

```bash
php artisan schedule:list
php artisan erp:backup-run --trigger=manual
php artisan erp:check-production
```

Perintah pemeriksaan keluar dengan kode 1 jika ada yang perlu diperbaiki. Pemeriksaan ini tidak mengirim email atau dana. Pastikan email benar-benar diterima, mutasi bank sesuai, sertifikat valid dan log menunjukkan backup terjadwal berhasil pada jadwal berikutnya. Setiap kali .env berubah, perbarui config:cache.

## 5. Backup, pemulihan dan pembaruan

- Unduh backup dari **Sistem → Backup & Pemulihan**. ZIP berisi data sensitif tanpa enkripsi tambahan. Simpan dalam penyimpanan terenkripsi terpisah dari server. Simpan APP_KEY terpisah dari ZIP.
- Uji di database pemulihan kosong. Impor database.sql lewat phpMyAdmin dan salin isi private-files/ ke storage/app/private/. Gunakan APP_KEY asal, perbarui cache konfigurasi dan uji login, MFA, data santri, tagihan serta dokumen. SQL memuat perintah DROP TABLE. Jangan mengujinya pada database aktif.
- Sebelum memperbarui instalasi aktif, buat backup dan simpan paket sebelumnya. Jalankan `php artisan down`, pertahankan .env, APP_KEY serta seluruh storage, lalu pasang kode dan vendor baru. Jalankan config:clear, migrate --force, config:cache, route:cache, view:cache, lalu `php artisan up`. Hindari migrate:fresh dan seeding ulang data awal. Jika pembaruan gagal, pulihkan paket sebelumnya bersama data dan berkas yang cocok.
