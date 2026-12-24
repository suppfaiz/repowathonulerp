# ERP Wathonnul Quran di cPanel lewat Git

Gunakan branch **cpanel** untuk instalasi dan pembaruan. Dependensi produksi dan aset sudah dibangun. Fitur Git Version Control di hosting harus mengizinkan pemilihan branch dan Update from Remote. Jika tidak tersedia, minta penyedia hosting mengaktifkannya. Pengelola situs tidak perlu membuka Terminal.

## Jika sudah terpasang melalui Git

1. Buat backup melalui **Sistem → Backup & Pemulihan** dan simpan salinan .env di tempat aman. Gunakan waktu sepi karena situs membaca langsung folder kerja Git.
2. Buka **Git Version Control → Manage** dan pastikan **Checked-Out Branch** adalah **cpanel**. Pilih **Pull or Deploy → Update from Remote**. Cukup sampai di sini jika rilis tidak mengubah database. Situs menggunakan folder public dari repositori sehingga tidak perlu tombol Deploy HEAD Commit.
3. Cek halaman /up, /login dan dashboard. Pertahankan .env, APP_KEY, database dan storage. Jangan mengimpor ulang database-awal.sql. Jika pembaruan membutuhkan perubahan skema, ikuti petunjuk migrasi khusus rilis sebelum membuka situs. Git tidak mengubah isi database.

Jika pembaruan ditolak, periksa apakah file kode pernah diedit langsung di hosting. Simpan salinan sebelum menyelaraskan perubahan. Jangan menghapus folder aktif atau mengganti .env.

## Instalasi pertama

1. Di cPanel pilih PHP 8.4.1+ dalam seri 8.4 atau PHP 8.5. Aktifkan PDO MySQL, mbstring, OpenSSL, tokenizer, ctype, fileinfo, DOM, XML, XMLReader, XMLWriter, ZIP dan GD.
2. Pilih **Git Version Control → Create → Clone a Repository**. Isi Clone URL dengan `https://github.com/suppfaiz/repowathonulerp.git`. Pilih folder kosong di luar public_html, misalnya `/home/USER/pesantren-erp`. Ganti USER dengan nama akun cPanel.
3. Di **Manage → Basic Information → Checked-Out Branch**, pilih **cpanel** dan klik **Update**. Periksa bahwa vendor/autoload.php dan public/build/manifest.json tersedia di File Manager. Bila clone awal menggunakan main, beralih ke cpanel sebelum menyiapkan domain.
4. Di **Database Wizard**, buat database MySQL kosong dengan pengguna khusus dan beri hak akses ke database itu. Catat nama lengkap beserta awalan akun.
5. Lewat **File Manager**, unduh **Mulai.html** dari folder repositori dan buka lokal di komputer. Isi domain, MySQL, sandi awal superadmin dan SMTP. Unduh pasangan database-awal.sql dan konfigurasi.env. Jangan membagikan keduanya.
6. Di **phpMyAdmin**, pilih database kosong dan impor database-awal.sql satu kali. Di **File Manager**, aktifkan Show Hidden Files, unggah konfigurasi.env ke folder yang berisi artisan, lalu ubah namanya menjadi **.env** dan pilih izin 0600. Simpan salinan privat. Pastikan storage dan bootstrap/cache dapat ditulis PHP.
7. Di **Domains**, arahkan Document Root ke `/home/USER/pesantren-erp/public`. Hanya folder public yang boleh disajikan ke web. Hindari membuat salinan public terpisah karena salinan itu tidak ikut diperbarui saat pull. Aktifkan AutoSSL dan Force HTTPS Redirect agar domain sesuai APP_URL.
8. Buka /login, masuk sebagai superadmin, ganti sandi, aktifkan MFA dan uji email. Tinjau data contoh, periode akademik, biaya serta PPDB. Atur rekening resmi melalui **Keuangan → Rekonsiliasi**. Untuk backup otomatis, ikuti petunjuk **Sistem → Backup & Pemulihan** di menu Cron Jobs cPanel.

## Live Chat di beranda

Setelah **Update from Remote**, masuk sebagai Super Administrator atau Administrator Pondok dengan izin mengelola halaman CMS. Buka **Website CMS → Live Chat**. Jika muncul tombol **Aktifkan Live Chat**, klik sekali untuk membuat dua tabel chat. Instalasi baru sudah menyertakan tabel tersebut. Jangan impor ulang database.

Uji lewat beranda di jendela privat. Klik ikon chat, kirim pesan, lalu balas lewat kotak masuk ERP. Percakapan diperbarui tiap beberapa detik saat jendelanya aktif. Pengunjung perlu memakai browser dan sesi yang sama untuk melihat balasan. Admin dapat memfilter pesan yang belum dibalas dan menandai percakapan selesai. Riwayat tetap tersimpan di database.

## Kode email saat masuk

Fitur ini perlu diaktifkan satu kali oleh pengelola pengaturan. Pembaruan Git tidak langsung mengubah cara masuk.

1. Pastikan akun admin dan pengguna aktif memiliki alamat email yang dapat diakses. Lengkapi alamat yang kosong di **Manajemen Pengguna**.
2. Buka **Sistem & Keamanan → OTP Email Global** dan klik **Kirim kode uji**. Jika pengiriman gagal, periksa pengaturan SMTP di `.env` lewat File Manager. Sesuaikan `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD` dan `MAIL_FROM_ADDRESS` dengan akun email pengirim. Gunakan `MAIL_MAILER=smtp` serta pasangan `MAIL_SCHEME=smtp` dan `MAIL_PORT=587` untuk STARTTLS atau `MAIL_SCHEME=smtps` dan `MAIL_PORT=465` untuk TLS langsung sesuai layanan email.
3. Masukkan kode yang diterima di email admin, lalu klik **Aktifkan untuk semua akun**. Pertahankan sesi admin dan coba masuk di jendela privat. Untuk menonaktifkan OTP email, masukkan kata sandi admin di menu yang sama lalu klik **Nonaktifkan OTP untuk semua akun**. Perubahan berlaku saat login berikutnya dan tidak mengubah autentikator pribadi (TOTP).

Kode berlaku 5 menit, sekali pakai. Pengiriman ulang tersedia setelah 60 detik. Gunakan kode terbaru di browser yang meminta kode. Ketika aktif, pilihan **Ingat saya** dinonaktifkan dan akun tanpa email tidak bisa masuk. Akun yang sudah memakai autentikator tetap memerlukan langkah tersebut sebelum verifikasi email.

## Jika sebelumnya memakai ZIP

Clone ke folder baru yang kosong. Sebelum beralih, buat backup, hentikan sementara perubahan data dan salin .env lama serta isi storage/app/private ke lokasi yang sama di folder baru. Pertahankan APP_KEY dan database lama, periksa kompatibilitas skema serta izin file. Jangan jalankan Mulai.html atau impor SQL awal. Pindahkan Document Root dan jalur cron setelah siap. Simpan instalasi lama untuk pemulihan.

Panduan menu tersedia di [dokumentasi Git Version Control cPanel](https://docs.cpanel.net/cpanel/files/git-version-control/).
