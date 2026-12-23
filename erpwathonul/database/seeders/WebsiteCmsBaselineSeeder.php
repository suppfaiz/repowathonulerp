<?php

namespace Database\Seeders;

use App\Modules\WebsiteCms\Models\CmsPage;
use App\Modules\WebsiteCms\Models\CmsPost;
use Illuminate\Database\Seeder;

/**
 * Seeds idempotent baseline published CMS pages and starter news/announcements for the pondok website.
 */
class WebsiteCmsBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $pages = [
            [
                'section_key' => 'profil',
                'slug' => 'profil-pondok',
                'title' => 'Profil Pondok Pesantren',
                'subtitle' => 'Membina Generasi Berilmu, Berakhlak Karimah, dan Mandiri',
                'summary' => 'Lembaga pendidikan Islam terpadu yang memadukan kurikulum formal, diniyah salafiyah, dan program tahfidz Al-Qur\'an.',
                'content' => '<p>Pondok Pesantren Wathonul berdiri sebagai pusat tafaqquh fid-din dan pembinaan karakter santri yang mengintegrasikan penguasaan kitab kuning, sains modern, bahasa Arab/Inggris, serta kemandirian hidup.</p>',
                'meta_title' => 'Profil Pondok Pesantren',
                'meta_description' => 'Mengenal profil lengkap Pondok Pesantren, sistem pendidikan terpadu, dan pembinaan karakter santri.',
                'sort_order' => 10,
            ],
            [
                'section_key' => 'sejarah',
                'slug' => 'sejarah-berdiri',
                'title' => 'Sejarah Berdiri Pesantren',
                'subtitle' => 'Jejak Dakwah dan Khidmat Ilmu Sejak Awal Pendirian',
                'summary' => 'Berawal dari majelis taklim sederhana, berkembang menjadi pesantren pendidikan formal, diniyah, dan tahfidz.',
                'content' => '<p>Berangkat dari semangat para masyayikh untuk menyediakan pendidikan Islam yang terjangkau dan bermutu, pesantren terus bertumbuh membina santri dari berbagai daerah di Indonesia.</p>',
                'meta_title' => 'Sejarah Pondok Pesantren',
                'meta_description' => 'Sejarah perjalanan dan perkembangan lembaga pendidikan Pondok Pesantren.',
                'sort_order' => 20,
            ],
            [
                'section_key' => 'visi-misi',
                'slug' => 'visi-dan-misi',
                'title' => 'Visi & Misi Pesantren',
                'subtitle' => 'Arah Tujuan Pendidikan dan Pengasuhan Santri',
                'summary' => 'Mewujudkan insan bertaqwa, berakhlak mulia, berwawasan keilmuan luas, serta bermanfaat bagi umat.',
                'content' => '<h3>Visi</h3><p>Menjadi lembaga pendidikan pesantren unggul yang melahirkan generasi Qur\'ani, faqih fid-din, berakhlakul karimah, dan berdaya saing global.</p><h3>Misi</h3><ul><li>Menyelenggarakan pendidikan formal, diniyah, dan tahfidz secara terintegrasi.</li><li>Membiasakan adab kepesantrenan dalam kehidupan asrama 24 jam.</li><li>Mengembangkan literasi digital, bahasa asing, dan kecakapan hidup santri.</li></ul>',
                'meta_title' => 'Visi dan Misi Pondok Pesantren',
                'meta_description' => 'Visi, misi, dan nilai-nilai dasar pembinaan santri Pondok Pesantren.',
                'sort_order' => 30,
            ],
            [
                'section_key' => 'sambutan-pengasuh',
                'slug' => 'sambutan-pengasuh',
                'title' => 'Sambutan Pengasuh Pondok',
                'subtitle' => 'Pesan Hikmah dan Harapan untuk Wali Santri & Masyarakat',
                'summary' => 'Selamat datang di portal resmi pesantren sebagai sarana silaturahmi dan keterbukaan informasi pendidikan.',
                'content' => '<p>Assalamu\'alaikum warahmatullahi wabarakatuh. Kami menyambut hangat para wali santri, alumni, dan masyarakat. Semoga kehadiran website dan sistem layanan digital pesantren ini memudahkan komunikasi pengasuhan serta penerimaan santri baru yang amanah.</p>',
                'meta_title' => 'Sambutan Pengasuh Pondok Pesantren',
                'meta_description' => 'Sambutan resmi Pengasuh Pondok Pesantren kepada calon santri dan wali santri.',
                'sort_order' => 40,
            ],
            [
                'section_key' => 'struktur-organisasi',
                'slug' => 'struktur-organisasi',
                'title' => 'Struktur Organisasi Pesantren',
                'subtitle' => 'Kepengurusan, Pimpinan Unit Pendidikan, dan Pembina Asrama',
                'summary' => 'Tata kelola kelembagaan yang amanah dari Dewan Pengasuh hingga jajaran pimpinan madrasah dan kepengasuhan.',
                'content' => '<p>Pengelolaan pesantren dilaksanakan secara kolektif oleh Dewan Pengasuh, Administrator Pondok, Kepala Sekolah/Madrasah, Bidang Akademik, Bendahara, serta Pengurus Asrama.</p>',
                'structured_items' => [
                    ['role' => 'Pengasuh Pondok', 'name' => 'KH. Pimpinan Pondok'],
                    ['role' => 'Kepala Madrasah Tsanawiyah', 'name' => 'Ustaz Ahmad Fauzi, S.Pd.I'],
                    ['role' => 'Kepala Madrasah Aliyah', 'name' => 'Ustaz Muhammad Ridwan, M.Pd'],
                    ['role' => 'Kepala Madrasah Diniyah & Tahfidz', 'name' => 'Ustaz H. Abdul Karim, Lc'],
                ],
                'meta_title' => 'Struktur Organisasi Pesantren',
                'meta_description' => 'Susunan Dewan Pengasuh dan pimpinan unit pendidikan Pondok Pesantren.',
                'sort_order' => 50,
            ],
            [
                'section_key' => 'program-pendidikan',
                'slug' => 'program-pendidikan',
                'title' => 'Program Pendidikan',
                'subtitle' => 'Jenjang Formal, Madrasah Diniyah Takmiliyah, dan Tahfidz Al-Qur\'an',
                'summary' => 'Pilihan jenjang pendidikan berkesinambungan mulai dari MI, MTs, MA, Diniyah Kitab Kuning, hingga Tahfidz bersanad.',
                'content' => '<p>Pesantren menyelenggarakan layanan pendidikan terpadu agar setiap santri memiliki ijazah formal yang diakui negara sekaligus penguasaan keilmuan Islam klasik dan hafalan Al-Qur\'an.</p>',
                'structured_items' => [
                    ['title' => 'Madrasah Ibtidaiyah (MI)', 'badge' => 'Formal', 'description' => 'Fondasi akhlak, calistung, tahfidz juz \'amma, dan kurikulum dasar.'],
                    ['title' => 'Madrasah Tsanawiyah (MTs)', 'badge' => 'Formal', 'description' => 'Penguatan akademik menengah, bahasa Arab/Inggris, dan pembiasaan ibadah.'],
                    ['title' => 'Madrasah Aliyah (MA)', 'badge' => 'Formal', 'description' => 'Persiapan studi lanjut perguruan tinggi dalam & luar negeri serta kepemimpinan.'],
                    ['title' => 'Madrasah Diniyah & Tahfidz', 'badge' => 'Kepesantrenan', 'description' => 'Kajian kitab kuning berjenjang (nahwu, shorof, fiqih, akhlak) dan halaqah tahfidz Al-Qur\'an.'],
                ],
                'meta_title' => 'Program Pendidikan Pondok Pesantren',
                'meta_description' => 'Daftar program pendidikan formal MI, MTs, MA, Madrasah Diniyah, dan Tahfidz Al-Qur\'an.',
                'sort_order' => 60,
            ],
            [
                'section_key' => 'fasilitas',
                'slug' => 'fasilitas-pesantren',
                'title' => 'Fasilitas Pesantren',
                'subtitle' => 'Lingkungan Belajar, Ibadah, dan Asrama yang Kondusif',
                'summary' => 'Sarana prasarana menunjang kenyamanan belajar mengajar dan kehidupan santri sehari-hari.',
                'content' => '<p>Lingkungan pondok dilengkapi masjid jami\', ruang kelas representatif, asrama terpisah putra/putri, perpustakaan kitab, laboratorium komputer & sains, serta unit kesehatan pesantren.</p>',
                'structured_items' => [
                    ['title' => 'Masjid Jami\' Pesantren', 'description' => 'Pusat shalat berjamaah, kajian kitab ba\'da Maghrib, dan halaqah tahfidz.'],
                    ['title' => 'Asrama Putra & Putri Terpisah', 'description' => 'Didampingi musyrif/musyrifah asrama dengan tata tertib kebersihan dan keamanan.'],
                    ['title' => 'Perpustakaan & Lab Komputer', 'description' => 'Koleksi kitab turats, buku umum, serta perangkat praktik literasi digital.'],
                ],
                'meta_title' => 'Fasilitas Pondok Pesantren',
                'meta_description' => 'Informasi fasilitas masjid, asrama santri, ruang belajar, dan sarana penunjang pesantren.',
                'sort_order' => 70,
            ],
            [
                'section_key' => 'kontak-lokasi',
                'slug' => 'kontak-dan-lokasi',
                'title' => 'Kontak & Lokasi Pesantren',
                'subtitle' => 'Sekretariat Pendaftaran, Layanan Informasi, dan Alamat Kampus',
                'summary' => 'Hubungi sekretariat resmi pondok pesantren atau kunjungi lokasi pada jam layanan administrasi.',
                'content' => '<p>Sekretariat Pondok Pesantren melayani kunjungan wali santri dan informasi pendaftaran santri baru setiap hari kerja pukul 08.00–16.00 WIB.</p>',
                'structured_items' => [
                    ['label' => 'Jam Layanan Sekretariat', 'value' => 'Senin – Sabtu, 08.00 – 16.00 WIB'],
                    ['label' => 'Panitia PPDB Online', 'value' => 'Layanan konsultasi berkas via halaman Cek Status PPDB'],
                ],
                'meta_title' => 'Kontak & Lokasi Pondok Pesantren',
                'meta_description' => 'Alamat lengkap, jam layanan sekretariat, dan kontak resmi Pondok Pesantren.',
                'sort_order' => 80,
            ],
        ];

        foreach ($pages as $page) {
            CmsPage::query()->updateOrCreate(
                ['section_key' => $page['section_key']],
                [
                    ...$page,
                    'status' => CmsPage::STATUS_PUBLISHED,
                    'published_at' => $now,
                ]
            );
        }

        CmsPost::query()->updateOrCreate(
            ['slug' => 'pembukaan-penerimaan-santri-baru-tahun-ajaran-baru'],
            [
                'type' => CmsPost::TYPE_ANNOUNCEMENT,
                'title' => 'Pembukaan Penerimaan Santri Baru (PPDB Online) Tahun Ajaran Berjalan',
                'category' => 'PPDB',
                'summary' => 'Pendaftaran calon santri baru jenjang MI, MTs, MA, Madrasah Diniyah, dan Tahfidz kini dapat dilakukan secara daring melalui portal PPDB Online.',
                'content' => '<p>Bismillahirrahmanirrahim. Panitia Penerimaan Santri Baru (PPDB) resmi membuka pendaftaran gelombang pertama secara online. Calon wali santri dapat menyiapkan Kartu Keluarga, Akta Kelahiran, Ijazah/SKL (bila ada), serta pas foto santri lalu mengisi formulir pada menu PPDB Online.</p>',
                'meta_title' => 'Pembukaan PPDB Online Pondok Pesantren',
                'meta_description' => 'Informasi resmi pembukaan pendaftaran santri baru PPDB Online Pondok Pesantren.',
                'is_featured' => true,
                'status' => CmsPost::STATUS_PUBLISHED,
                'published_at' => $now->copy()->subDay(),
            ]
        );

        CmsPost::query()->updateOrCreate(
            ['slug' => 'semarak-kajian-kitab-dan-wisuda-tahfidz-pondok'],
            [
                'type' => CmsPost::TYPE_NEWS,
                'title' => 'Semarak Kajian Kitab Kuning dan Pembinaan Akhlak Santri',
                'category' => 'Kegiatan',
                'summary' => 'Santri mengikuti rangkaian kajian keilmuan Islam klasik dan halaqah Al-Qur\'an secara intensif bersama jajaran asatidz pondok.',
                'content' => '<p>Kegiatan belajar mengajar pada semester berjalan berlangsung khidmat. Para santri mengikuti pembelajaran formal di pagi hari serta pendalaman kitab kuning dan setoran hafalan Al-Qur\'an di sore dan malam hari.</p>',
                'meta_title' => 'Kajian Kitab dan Pembinaan Santri',
                'meta_description' => 'Berita kegiatan pembelajaran kitab kuning dan pembinaan santri di Pondok Pesantren.',
                'is_featured' => true,
                'status' => CmsPost::STATUS_PUBLISHED,
                'published_at' => $now->copy()->subHours(6),
            ]
        );
    }
}
