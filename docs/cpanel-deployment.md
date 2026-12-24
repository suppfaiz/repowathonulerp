# Instalasi ERP Wathonnul Quran di cPanel tanpa Terminal

Paket ini untuk instalasi baru dengan database MySQL kosong. Tidak perlu SSH, Terminal, Composer, Node.js, migrasi manual, atau menjalankan perintah instalasi di hosting.

## 1. Ekstrak paket di komputer

Ekstrak ZIP rilis di komputer pribadi. Di dalamnya ada tiga file.

- Mulai.html — formulir offline untuk menyiapkan konfigurasi dan database.
- aplikasi.zip — satu-satunya ZIP yang diunggah ke hosting. Biarkan dalam bentuk ZIP.
- PANDUAN.txt — petunjuk ini.

Jangan unggah Mulai.html atau seluruh ZIP rilis ke website. Jika situs sudah berjalan, baca bagian pembaruan di bawah.

## 2. Siapkan hosting melalui menu cPanel

1. Di MultiPHP Manager, pilih PHP 8.4.1 atau lebih baru dalam seri 8.4, atau PHP 8.5. Aktifkan PDO MySQL, mbstring, OpenSSL, tokenizer, ctype, fileinfo, DOM, XML, XMLReader, XMLWriter, ZIP dan GD.
2. Di Database Wizard atau MySQL Database Wizard, buat database kosong dan pengguna khusus. Tambahkan pengguna ke database tersebut dengan All Privileges. Catat nama lengkap database dan pengguna, termasuk awalan akun cPanel.
3. Tentukan domain ERP. Siapkan sertifikat di SSL/TLS Status dan aktifkan Force HTTPS Redirect di Domains. Gunakan satu domain resmi tanpa subfolder. Pastikan HTTPS diteruskan ke server jika memakai proksi.
4. Siapkan alamat pengirim di Email Accounts jika ingin memakai fitur lupa sandi. Ambil host dan port dari Connect Devices.

## 3. Buat dua file di komputer

Klik dua kali Mulai.html dan buka di Chrome atau Edge. Pastikan alamat dimulai dengan file://. Isi domain, data MySQL, email dan sandi sementara untuk akun superadmin. Isi juga email keluar agar pemulihan sandi berfungsi. Pilih TLS langsung untuk port 465 atau STARTTLS untuk port 587.

Klik “Buat file instalasi”, lalu unduh kedua file. Jika browser menambahkan angka karena nama sama, gunakan pasangan hasil terakhir.

- database-awal.sql berisi tabel, data dasar dan akun superadmin dengan sandi yang sudah di-hash.
- konfigurasi.env berisi APP_KEY unik, pengaturan HTTPS, sesi, zona waktu Jakarta dan kredensial. Simpan salinan terenkripsi di tempat aman. Jangan mengirimkannya melalui chat.

Setiap kali membuat file baru, kunci aplikasi berubah. Setelah instalasi, edit .env yang sudah ada untuk mengoreksi kredensial. Jangan membuat ulang APP_KEY.

## 4. Impor database di phpMyAdmin

Pilih database baru di panel kiri. Pastikan masih kosong. Pilih Import → Choose File → database-awal.sql → Import. Tunggu pemberitahuan berhasil. Paket ini sudah memuat seluruh migrasi dan data awal.

Jika impor terputus, periksa pesan kesalahan. Jangan mengimpor ulang ke database yang sudah terisi. Gunakan database baru yang kosong. Sesuaikan DB_DATABASE dan akses pengguna di .env jika nama database berubah.

## 5. Pasang aplikasi di File Manager

1. Buka Settings dan centang Show Hidden Files (dotfiles). Di direktori utama akun, buat folder pesantren-erp sejajar dengan public_html.
2. Unggah aplikasi.zip ke pesantren-erp dan pilih Extract. Di dalamnya harus terlihat artisan, vendor, storage dan public. Hapus aplikasi.zip dari hosting sesudah ekstraksi berhasil.
3. Unggah konfigurasi.env ke pesantren-erp, sejajar dengan artisan. Pilih Rename dan ubah nama tepat menjadi .env, tanpa akhiran lain. Atur Permissions ke 0600 (baca dan tulis hanya untuk pemilik).
4. Pastikan storage dan bootstrap/cache dapat ditulis oleh PHP. Gunakan izin standar hosting, hindari 0777. Simpan bukti transfer, data privat, .env dan kode aplikasi di luar folder publik.
5. Di Domains → Manage, arahkan Document Root ke pesantren-erp/public. Jangan arahkan ke folder pesantren-erp.

Jika Document Root domain utama terkunci, pilihan termudah adalah memakai subdomain yang mengizinkan folder public di atas. Alternatif untuk public_html kosong di direktori utama akun adalah menyalin hanya ISI pesantren-erp/public, termasuk .htaccess, ke public_html. Lewat Edit di File Manager, buka public_html/index.php. Ganti tiga awalan __DIR__.'/../ menjadi __DIR__.'/../pesantren-erp/ lalu tambahkan baris $app->usePublicPath(__DIR__); sebelum baris $app->handleRequest(...). Pertahankan folder public asli dan sinkronkan kedua salinan saat melakukan pembaruan.

## 6. Cek melalui browser

- Buka alamat HTTPS resmi diikuti /up, kemudian /login. Masuk dengan username superadmin dan sandi sementara yang dipilih. Ganti sandi, aktifkan MFA, dan uji penerimaan email lupa sandi.
- Tinjau data contoh, artikel, kalender akademik, biaya, jadwal dan gelombang PPDB sebelum situs dibuka untuk umum. Konfirmasikan semua nominal kepada bendahara.
- Buka Keuangan → Rekonsiliasi, isi bank, nomor rekening dan nama pemilik resmi. Periksa tampilan di akun wali yang terhubung. Uji dengan data simulasi sebelum menerima pembayaran. Cocokkan mutasi bank sebelum menyetujui bukti.
- Buka Sistem → Backup & Pemulihan → Jalankan Backup Sekarang. Periksa riwayat dan unduh arsip. Simpan di penyimpanan terenkripsi terpisah dari hosting. Salinan APP_KEY juga diperlukan saat pemulihan.
- Untuk backup otomatis, buka Cron Jobs di cPanel, pilih Once Per Minute dan salin teks dari kartu Backup otomatis di cPanel ke kolom Command. Sesuaikan lokasi PHP dengan penyedia hosting. Klik Add New Cron Job. Jadwal bawaan pukul 02.00 WIB dengan retensi 14 hari. Periksa riwayat setelah waktu tersebut. Backup manual tetap bisa dijalankan tanpa Cron Jobs.

## 7. Perbaikan dan pembaruan

- Jika muncul 403, cocokkan APP_URL di .env dengan alamat HTTPS resmi. Jika muncul 500, cek versi PHP, akses database, nama .env serta izin folder. Lihat log privat di storage/logs dan jangan aktifkan debug publik.
- Untuk menambahkan email setelah instalasi, edit MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD dan MAIL_FROM_ADDRESS di .env. Gunakan smtp untuk 587 atau smtps untuk 465. Pakai tanda kutip ganda untuk nilai yang memuat spasi atau #. Paket ini tidak menyertakan cache konfigurasi.
- Untuk pemulihan, gunakan database kosong terpisah. Impor database.sql dari arsip backup melalui phpMyAdmin dan salin isi private-files ke storage/app/private. SQL pemulihan dapat menghapus tabel lama. Pakai APP_KEY asli dan uji hasil pemulihan terlebih dahulu.
- Untuk situs yang sudah terpasang, pertahankan database, .env, APP_KEY dan storage. Jangan impor database-awal.sql. Jika rilis berikutnya mengubah struktur database, gunakan paket pembaruan khusus versi tersebut. Paket instalasi baru ini bukan paket migrasi data lama.
