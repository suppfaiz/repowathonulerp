# Feature Specification: Phase 5 — Website CMS & PPDB Online

**Feature Branch**: `005-phase5-website-ppdb`  
**Created**: 2026-11-17  
**Status**: Draft  
**Input**: User description: "Phase 5 — Website CMS & PPDB Online: Pengelolaan konten website publik pondok (profil, sejarah, visi-misi, sambutan pengasuh, struktur organisasi, program pendidikan, fasilitas, berita/artikel, galeri foto, pengumuman, dan kontak/lokasi) yang SEO-friendly serta ringan, dilengkapi portal Pendaftaran Santri Baru (PPDB Online) publik untuk pengisian formulir calon santri, unggah dokumen persyaratan ke private storage dengan validasi MIME/konten, pelacakan status pendaftaran via nomor registrasi, seleksi & verifikasi berkas oleh panitia, serta konversi otomatis pendaftar diterima menjadi data Santri Phase 2 tanpa duplikasi yang seluruhnya kompatibel shared hosting cPanel."

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Website Publik Pesantren & Pengelolaan Konten CMS (Priority: P1)

Pengunjung umum, calon wali santri, dan masyarakat dapat mengakses website resmi pondok pesantren yang ringan, responsif, dan ramah mesin pencari (SEO-friendly) untuk membaca profil pondok, sejarah berdiri, visi dan misi, sambutan pengasuh, struktur organisasi kepengurusan, program pendidikan, fasilitas pesantren, berita atau artikel, galeri foto kegiatan, pengumuman resmi, serta informasi kontak dan lokasi. Pengelola konten berwenang dapat menyunting, menerbitkan, atau mengarsipkan seluruh bagian konten website melalui panel admin terpusat tanpa menyentuh kode sumber.

**Why this priority**: Website publik adalah wajah resmi pesantren bagi calon wali santri sekaligus syarat utama sebelum publik menuju portal pendaftaran online (PPDB).

**Independent Test**: Login sebagai pengelola konten CMS, publikasikan pembaruan halaman Profil/Visi-Misi, satu Berita baru, satu Pengumuman, dan satu item Galeri serta simpan satu Artikel berstatus draf; lalu buka halaman publik pesantren tanpa login dan pastikan hanya konten berstatus terbit yang tampil lengkap dengan metadata SEO, sementara konten draf tidak muncul di publik.

**Acceptance Scenarios**:

1. **Given** pengelola konten berada di panel CMS website, **When** memperbarui profil pondok, sejarah, visi-misi, sambutan pengasuh, struktur organisasi, daftar program pendidikan, fasilitas, dan kontak/lokasi lalu menyimpannya sebagai terbit, **Then** halaman publik pesantren menampilkan informasi terbaru secara rapi di perangkat desktop maupun seluler.
2. **Given** pengelola konten membuat berita atau pengumuman dengan judul, ringkasan, isi, kategori, serta judul/deskripsi SEO, **When** satu artikel disimpan sebagai `Draf` dan artikel lainnya berstatus `Terbit`, **Then** pengunjung publik hanya melihat artikel berstatus `Terbit` pada daftar berita/artikel dan pengaksesan langsung slug artikel draf tidak menayangkan konten internal.
3. **Given** pengelola konten mengunggah foto kegiatan ke galeri foto atau gambar sampul berita dengan format dan isi berkas yang valid, **When** gambar dipublikasikan, **Then** foto tampil pada halaman galeri/berita dengan keterangan dan optimasi pemuatan ringan, sedangkan berkas berbahaya yang menyamar sebagai gambar ditolak.

---

### User Story 2 - Pendaftaran Santri Baru Publik (PPDB Online) & Unggah Dokumen Aman (Priority: P1)

Calon santri atau orang tua/wali mengunjungi portal PPDB Online selama gelombang pendaftaran dibuka, memilih unit pendidikan tujuan (misalnya MI, MTs, MA, Madrasah Diniyah, atau Tahfidz), mengisi biodata calon santri, data sekolah asal, dan data orang tua/wali, serta mengunggah berkas persyaratan (seperti Kartu Keluarga, Akta Kelahiran, Ijazah/Surat Keterangan Lulus, dan Pas Foto). Sistem memvalidasi tipe maupun isi asli dokumen, menyimpan berkas ke ruang privat terproteksi agar tidak dapat diakses lewat tautan langsung publik, dan menerbitkan nomor registrasi unik beserta kode pelacakan.

**Why this priority**: Pendaftaran online mandiri disertai penyimpanan dokumen identitas anak di area privat yang terverifikasi keamanannya merupakan fungsi inti penerimaan santri baru dan perlindungan data anak.

**Independent Test**: Buka halaman formulir PPDB publik pada periode gelombang aktif, isi seluruh data wajib calon santri dan wali beserta unggahan dokumen valid, kirim pendaftaran dan pastikan nomor registrasi unik + kode pelacakan tampil; lalu uji penolakan saat mengunggah berkas berbahaya yang diganti ekstensinya dan pastikan dokumen yang lolos tidak dapat diakses secara anonim melalui alamat berkas langsung.

**Acceptance Scenarios**:

1. **Given** gelombang pendaftaran PPDB sedang berstatus aktif dan kuota unit masih tersedia atau menerima pendaftaran, **When** calon wali santri mengisi data lengkap beserta berkas persyaratan sah dan menekan tombol daftar, **Then** sistem menyimpan pendaftaran dengan status `Menunggu Verifikasi`, menghasilkan nomor registrasi unik beserta kode pelacakan, dan menampilkan halaman bukti pendaftaran.
2. **Given** tidak ada gelombang pendaftaran PPDB yang aktif atau masa pendaftaran sudah ditutup, **When** pengunjung membuka portal pendaftaran PPDB, **Then** sistem menampilkan informasi status pendaftaran sedang ditutup beserta jadwal gelombang terdekat dan menolak pengiriman formulir baru.
3. **Given** pengirim formulir mencoba mengunggah berkas naskah/program berbahaya yang diubah ekstensinya menjadi gambar atau PDF, **When** sistem memeriksa berkas sebelum menyimpan, **Then** pengiriman ditolak dengan pesan validasi yang jelas dan tidak ada berkas yang tersimpan di penyimpanan.
4. **Given** berkas dokumen calon santri (KK, Akta, Pas Foto) berhasil diunggah, **When** pihak anonim atau pengguna tanpa izin mencoba mengakses lokasi penyimpanan atau tautan unduh dokumen pendaftar, **Then** akses ditolak sehingga hanya panitia PPDB dan admin berwenang yang dapat memeriksa dokumen tersebut.

---

### User Story 3 - Pelacakan Status Pendaftaran Publik & Perbaikan Dokumen Terbatas (Priority: P1)

Calon santri atau wali dapat memantau perkembangan seleksi pendaftaran kapan saja melalui halaman cek status PPDB dengan memasukkan **nomor registrasi** dan **kode pelacakan (PIN)** (atau kombinasi pengaman tanggal lahir calon santri). Halaman status hanya menampilkan ringkasan status tahapan seleksi, catatan panitia (misalnya permintaan melengkapi berkas), dan jadwal/pengumuman kelulusan bagi pendaftar tersebut tanpa membuka data pribadi pendaftar lain.

**Why this priority**: Mengurangi beban pertanyaan manual ke panitia sekaligus melindungi privasi pendaftar dari upaya tebak nomor pendaftaran (enumerasi data pendaftar).

**Independent Test**: Masukkan kombinasi nomor registrasi yang benar beserta kode pelacakan salah dan pastikan status ditolak secara aman tanpa membocorkan biodata; masukkan kombinasi yang benar dan pastikan status terbaru, catatan panitia, serta ringkasan identitas pendaftar tersebut tampil.

**Acceptance Scenarios**:

1. **Given** pendaftar memiliki nomor registrasi dan kode pelacakan yang sah, **When** memasukkannya pada form cek status PPDB, **Then** sistem menampilkan status pendaftaran terkini (`Menunggu Verifikasi`, `Perlu Perbaikan Berkas`, `Terverifikasi`, `Diterima`, `Cadangan`, atau `Ditolak`), unit pilihan, dan catatan resmi dari panitia.
2. **Given** seseorang mencoba memasukkan nomor registrasi tanpa kode pelacakan yang cocok atau berulang kali menebak nomor registrasi, **When** mengirimkan permintaan cek status, **Then** sistem menampilkan pesan penolakan umum yang seragam dan membatasi frekuensi percobaan untuk mencegah kebocoran data calon santri lain.
3. **Given** panitia menandai pendaftaran berstatus `Perlu Perbaikan Berkas`, **When** pendaftar membuka halaman pelacakan terautentikasi kode pelacakan miliknya, **Then** pendaftar melihat alasan perbaikan dan dapat mengunggah ulang berkas perbaikan sesuai batas yang ditetapkan.

---

### User Story 4 - Pengelolaan Gelombang, Verifikasi Berkas & Seleksi oleh Panitia PPDB (Priority: P1)

Panitia PPDB atau Admin Akademik mengelola periode/gelombang pendaftaran (nama gelombang, tahun ajaran target, tanggal buka-tutup, kuota per unit pendidikan, serta informasi biaya/syarat), meninjau daftar pendaftar dengan filter gelombang, unit, dan status, memeriksa serta mengunduh berkas persyaratan privat secara aman, dan menetapkan hasil verifikasi maupun kelulusan (`Terverifikasi`, `Perlu Perbaikan Berkas`, `Diterima`, `Cadangan`, atau `Ditolak`) dengan pencatatan audit dan proteksi pembaruan konkuren.

**Why this priority**: Tanpa meja kerja seleksi panitia dan kontrol gelombang yang teraudit, data pendaftar publik tidak dapat divalidasi maupun ditetapkan kelulusannya.

**Independent Test**: Login sebagai Panitia/Admin Akademik, buat gelombang aktif baru, buka detail pendaftar baru, unduh salah satu berkas persyaratannya melalui rute terproteksi, lalu ubah statusnya menjadi `Terverifikasi` dan `Diterima`; verifikasi bahwa perubahan tercatat pada log audit dan pengguna tanpa hak akses PPDB (seperti Guru/Santri/Wali Santri) ditolak.

**Acceptance Scenarios**:

1. **Given** Panitia PPDB berwenang membuka dasbor PPDB, **When** membuat atau mengaktifkan gelombang pendaftaran dengan rentang tanggal sah, **Then** portal pendaftaran publik langsung membuka pendaftaran sesuai jadwal gelombang tersebut dan menolak pembuatan gelombang dengan tanggal tutup sebelum tanggal buka.
2. **Given** terdapat pendaftar dengan status `Menunggu Verifikasi`, **When** Panitia PPDB meninjau kelengkapan berkas melalui penampil berkas aman lalu mengubah status ke `Perlu Perbaikan Berkas`, `Terverifikasi`, `Diterima`, `Cadangan`, atau `Ditolak` disertai catatan, **Then** status dan catatan tersimpan bersama identitas pemeriksa dan waktu keputusan pada log audit.
3. **Given** dua panitia membuka berkas pendaftar yang sama secara bersamaan dan satu panitia lebih dahulu menyimpan keputusan status, **When** panitia kedua mencoba menyimpan perubahan berdasarkan kondisi lama, **Then** sistem menolak penimpaan diam-diam dan meminta muat ulang data terbaru.

---

### User Story 5 - Konversi Otomatis Pendaftar Diterima ke Data Santri Master Tanpa Duplikasi (Priority: P2)

Setelah calon santri berstatus `Diterima` (dan melengkapi syarat daftar ulang bila diperlukan), Admin Akademik atau Panitia PPDB berwenang menjalankan konversi satuan maupun massal untuk membuat data master **Santri**, data **Wali Santri**, tautan keluarga (`santri <-> wali`), serta menyalin berkas persyaratan yang lolos ke arsip dokumen santri di Modul Master Data Santri (Phase 2). Sistem menjamin setiap pendaftar hanya dapat dikonversi satu kali dan mencegah pembuatan data santri ganda jika identitas (seperti NIK atau tanda konversi sebelumnya) sudah ada.

**Why this priority**: Mengeliminasi entri ulang manual ratusan calon santri baru sekaligus mencegah pencemaran data induk santri oleh catatan duplikat.

**Independent Test**: Siapkan tiga pendaftar (satu berstatus `Diterima` dengan data lengkap, satu berstatus `Diterima` yang sudah pernah dikonversi atau memiliki NIK identik dengan santri aktif, dan satu masih berstatus `Menunggu Verifikasi`); jalankan aksi konversi, pastikan hanya pendaftar pertama yang menghasilkan baris Santri + Wali Santri baru dengan tautan dokumen serta nomor induk otomatis, pendaftar kedua ditolak/dilewati tanpa duplikasi, dan pendaftar belum diterima ditolak.

**Acceptance Scenarios**:

1. **Given** satu atau beberapa pendaftar berstatus `Diterima` dan belum pernah dikonversi, **When** Admin Akademik menjalankan konversi ke Master Data Santri, **Then** sistem secara atomik membentuk profil Santri baru (beserta nomor induk/identitas tetap), profil Wali Santri terkait (atau menautkan ke wali eksisting jika cocok), memindahkan/menautkan dokumen persyaratan PPDB ke dokumen privat Santri, dan menandai pendaftar telah terkonversi beserta referensi ke santri hasil konversi.
2. **Given** pendaftar berstatus `Diterima` sudah pernah dikonversi sebelumnya, **When** pengguna mencoba mengonversi ulang pendaftar yang sama, **Then** sistem menolak pembuatan ulang dan mengarahkan ke profil Santri hasil konversi yang sudah terbentuk.
3. **Given** data pendaftar berstatus `Diterima` memiliki NIK calon santri yang sudah tercatat pada Master Data Santri aktif, **When** konversi dijalankan, **Then** sistem mencegah pembuatan profil Santri duplikat dengan melaporkan konflik identitas agar ditinjau operator.
4. **Given** pendaftar masih berstatus `Menunggu Verifikasi`, `Perlu Perbaikan Berkas`, `Cadangan`, atau `Ditolak`, **When** operator mencoba mengonversinya menjadi Santri, **Then** sistem menolak konversi hingga status resmi ditetapkan menjadi `Diterima`.

---

### Edge Cases

- Bagaimana jika calon wali santri mendaftarkan dua anak (kakak-beradik) pada periode PPDB yang sama? Masing-masing pendaftaran menghasilkan nomor registrasi dan berkas calon santri sendiri, dan saat konversi kedua anak dapat ditautkan ke akun/profil Wali Santri yang sama tanpa membuat entri wali ganda bila nomor HP/NIK wali sama.
- Bagaimana jika pengunggah PPDB mengunggah berkas melebihi batas ukuran atau jaringan terputus di tengah pengiriman? Sistem menolak berkas di atas batas ukuran yang diizinkan (misalnya maksimal 2 MB untuk foto dan 5 MB untuk PDF/scan dokumen) dengan pesan ramah pengguna tanpa meninggalkan berkas yatim di penyimpanan privat.
- Bagaimana jika penutupan gelombang PPDB terjadi sementara pengunjung sudah terlanjur membuka formulir sebelum batas waktu? Validasi server tetap memeriksa keaktifan gelombang pada saat pengiriman formulir dikirim sehingga pendaftaran di luar masa gelombang tertolak dengan sopan.
- Bagaimana jika pengelola konten CMS menghapus atau mengubah slug berita/halaman yang sudah terindeks mesin pencari? Sistem memastikan slug unik pada konten terbit, menyediakan pengaturan redirect/penanganan 404 yang rapi, serta menyertakan meta tag SEO standar (title, description, Open Graph dasar).
- Bagaimana jika proses konversi massal pendaftar diterima gagal di tengah jalan karena satu baris pendaftar memiliki data bermasalah (misalnya NIK bentrok)? Setiap unit konversi santri diproses secara transaksional sehingga tidak ada setengah data (Santri terbuat tanpa Wali/tautan konversi) dan kegagalan per pendaftar dilaporkan jelas tanpa merusak pendaftar lain yang valid.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Sistem HARUS menyediakan pengelolaan konten Website CMS untuk bagian statis/terstruktur pesantren (`Profil`, `Sejarah`, `Visi & Misi`, `Sambutan Pengasuh`, `Struktur Organisasi`, `Program Pendidikan`, `Fasilitas`, serta `Kontak & Lokasi`) lengkap dengan dukungan gambar terverifikasi, metadata SEO (judul SEO & deskripsi ringkas mesin pencari), dan status publikasi (`Draf`/`Terbit`).
- **FR-002**: Sistem HARUS menyediakan pengelolaan `Berita/Artikel`, `Pengumuman`, dan `Galeri Foto` pesantren dengan kategori, tautan ramah URL (slug) unik otomatis, ringkasan, tanggal terbit, penanda konten unggulan (*featured*), dan filter status `Draf`/`Terbit`/`Arsip`, di mana halaman publik hanya menayangkan item berstatus `Terbit` pada jadwal terbit aktif.
- **FR-003**: Sistem HARUS memastikan halaman website publik ringan, responsif di desktop maupun ponsel, menggunakan struktur semantik serta metadata SEO standar (judul halaman, deskripsi halaman, pratinjau tautan sosial media, dan tautan kanonik/peta situs ringan), tanpa memuat skrip eksternal berat.
- **FR-004**: Sistem HARUS memungkinkan pengguna berwenang mengelola `Gelombang / Periode PPDB` (nama, kode, tahun ajaran target, unit pendidikan yang dibuka, tanggal buka & tutup, kuota target, catatan persyaratan/biaya, dan status aktif).
- **FR-005**: Sistem HARUS menyediakan portal PPDB Online publik bagi calon santri/wali yang aktif hanya ketika terdapat gelombang PPDB aktif dalam rentang tanggal pendaftaran, lengkap dengan validasi biodata calon santri, data wali, pilihan unit pendidikan, perlindungan anti-spam formulir publik (misalnya pembatasan frekuensi permintaan dan verifikasi formulir tersembunyi), serta penerbitan nomor registrasi unik + kode pelacakan acak.
- **FR-006**: Sistem HARUS memvalidasi seluruh unggahan media CMS maupun berkas persyaratan PPDB berdasarkan **tipe dan isi berkas asli**, menolak berkas eksekusi/skrip berbahaya yang disamarkan ekstensinya, serta menyimpan dokumen persyaratan calon santri di penyimpanan privat terproteksi yang tidak dapat diakses langsung via tautan publik.
- **FR-007**: Sistem HARUS menyediakan halaman pelacakan status pendaftaran PPDB publik yang mewajibkan kecocokan **nomor registrasi** beserta **kode pelacakan** (atau pengaman verifikasi sekunder), dilindungi pembatasan frekuensi permintaan (*rate limiting*), serta mengizinkan unggah ulang perbaikan berkas khusus saat status pendaftaran adalah `Perlu Perbaikan Berkas`.
- **FR-008**: Sistem HARUS menyediakan dasbor panitia PPDB terotorisasi untuk memfilter pendaftar (gelombang, unit, status, pencarian nama/nomor registrasi), meninjau biodata, mengunduh berkas persyaratan privat melalui akses berizin, memperbarui status seleksi (`Menunggu Verifikasi`, `Perlu Perbaikan Berkas`, `Terverifikasi`, `Diterima`, `Cadangan`, `Ditolak`), dan mencatat seluruh aksi seleksi serta perubahan konten kritis ke log audit permanen.
- **FR-009**: Sistem HARUS menerapkan kontrol pembaruan konkuren pada pengeditan konten CMS utama maupun keputusan status seleksi pendaftar PPDB oleh panitia agar dua operator tidak saling menimpa perubahan secara diam-diam.
- **FR-010**: Sistem HARUS menyediakan fitur **Konversi Otomatis Pendaftar Diterima ke Master Data Santri (Phase 2)** (satuan maupun massal) secara atomik yang hanya memproses pendaftar berstatus `Diterima` dan belum terkonversi, membentuk atau menautkan data `Santri`, `Wali Santri`, relasi keluarga, serta salinan/tautan dokumen persyaratan ke arsip dokumen privat Santri.
- **FR-011**: Sistem HARUS mencegah duplikasi data saat konversi PPDB dengan memverifikasi penanda bahwa pendaftar belum pernah dikonversi serta memeriksa keunikan identitas (seperti NIK calon santri terhadap data Santri aktif dan kecocokan Wali Santri eksisting) sebelum membuat entri induk baru.
- **FR-012**: Sistem HARUS kompatibel penuh dengan lingkungan *shared hosting* cPanel standar tanpa ketergantungan layanan antrean latar belakang persisten, mesin pencari terpisah, maupun layanan runtime tambahan.

### Key Entities *(include if feature involves data)*

- **Halaman & Blok Profil Website**: Data halaman informasi pondok (profil, sejarah, visi-misi, sambutan pengasuh, struktur organisasi, program pendidikan, fasilitas, kontak/lokasi) berisi judul, slug URL, ringkasan, isi konten, gambar terkait, metadata SEO, status publikasi, dan urutan tampil.
- **Berita, Artikel & Pengumuman**: Publikasi berita, artikel kegiatan, dan pengumuman resmi dengan jenis (`Berita` | `Pengumuman`), kategori, gambar sampul, slug unik, tanggal terbit, penanda unggulan, metadata SEO, dan status terbit.
- **Galeri Foto Pondok**: Dokumentasi foto kegiatan & fasilitas pesantren berisi judul kegiatan, kategori, keterangan foto, berkas gambar terverifikasi, urutan tampil, dan status publikasi.
- **Gelombang Penerimaan PPDB**: Periode pendaftaran santri baru per tahun ajaran target berisi kode, nama gelombang, tanggal buka-tutup, kuota target, ketentuan syarat/biaya, dan status aktif.
- **Data Pendaftar PPDB**: Data lengkap calon santri pendaftar online berisi nomor registrasi unik, kode pelacakan privat, gelombang, pilihan unit pendidikan, biodata calon santri, sekolah asal, data orang tua/wali, status seleksi, catatan panitia, waktu peninjauan, serta referensi ke profil Santri hasil konversi dan waktu konversinya.
- **Berkas Persyaratan PPDB**: Daftar dokumen unggahan calon santri (Kartu Keluarga, Akta Kelahiran, Ijazah/SKL, Pas Foto) berisi jenis dokumen, nama berkas asli, tipe berkas terverifikasi, ukuran berkas, lokasi penyimpanan privat, status verifikasi per berkas, dan catatan revisi panitia.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% konten website publik hanya menampilkan item berstatus `Terbit`, dengan waktu muat halaman publik ringan di bawah 2 detik pada lingkungan standar dan cakupan metadata SEO lengkap pada seluruh halaman utama maupun artikel berita.
- **SC-002**: 100% percobaan unggah berkas dengan konten palsu/eksekusi (misalnya skrip server yang diganti ekstensi gambar atau PDF) ditolak sebelum tersimpan, dan 100% berkas persyaratan calon santri tersimpan di penyimpanan privat sehingga 0 berkas dapat diakses secara langsung lewat jalur publik.
- **SC-003**: Calon wali santri dapat menyelesaikan pengisian formulir PPDB online dan memperoleh nomor registrasi beserta kode pelacakan unik dalam alur satu sesi kurang dari 5 menit saat gelombang aktif, serta 100% percobaan pengecekan status tanpa kode pelacakan yang cocok tertolak tanpa membocorkan data pendaftar lain.
- **SC-004**: 100% konversi pendaftar berstatus `Diterima` menghasilkan tepat satu entri Santri di Master Data Santri beserta relasi Wali Santri dan dokumen terkait tanpa duplikasi, dan 100% percobaan konversi ulang atau konversi pendaftar non-`Diterima` ditolak dengan pesan jelas serta jejak audit lengkap.
- **SC-005**: Seluruh peran staf non-PPDB/CMS maupun akun `Santri`/`Wali Santri` memperoleh penolakan akses pada panel admin CMS, meja kerja verifikasi PPDB, dan unduhan dokumen pendaftar.

## Assumptions

- Data induk `Unit Pendidikan`, `Tahun Ajaran`, `Santri`, `Wali Santri`, dan `Dokumen Orang/Santri` tersedia dari modul Phase 1–3 untuk integrasi konversi PPDB.
- Gambar publik Website CMS (logo/banner berita, galeri foto, foto fasilitas/pengasuh) disajikan secara terkendali melalui jalur/pengendali media tervalidasi yang terpisah dari penyimpanan dokumen sensitif Santri & pendaftar PPDB.
- Pelacakan status pendaftaran PPDB publik menggunakan kombinasi `Nomor Registrasi` + `Kode Pelacakan (PIN)` (yang diberikan saat pendaftaran selesai dan juga dapat dicetak pada bukti pendaftaran) disertai pembatasan frekuensi permintaan guna mencegah penebakan nomor urut tanpa mewajibkan calon pendaftar membuat akun login sistem pondok sebelum diterima.
- Apabila dua bersaudara didaftarkan oleh orang tua yang sama menggunakan nomor HP atau NIK wali yang sama saat konversi PPDB ke Master Data Santri, sistem dapat menautkan ke entri `Wali Santri` eksisting alih-alih membuat dua entri Wali Santri yang identik.
- Pembuatan nomor induk santri (`NIS`) saat konversi otomatis mengikuti konvensi penomoran otomatis pondok (tahun masuk + urutan unit/registrasi) yang masih dapat disesuaikan kemudian oleh Admin Akademik di modul Master Data Santri bila diperlukan.
