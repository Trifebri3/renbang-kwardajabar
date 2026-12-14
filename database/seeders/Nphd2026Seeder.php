<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\Periode;
use App\Models\RencanaProgram;
use Illuminate\Database\Seeder;

class Nphd2026Seeder extends Seeder
{
    public function run(): void
    {
        $periode = Periode::query()->where('nama', 'Masa Bakti 2025–2030')->first()
            ?? Periode::query()->where('is_active', true)->first()
            ?? Periode::query()->latest('id')->first();

        if (! $periode) {
            return;
        }

        $bidangs = Bidang::query()
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy('kode');

        RencanaProgram::query()
            ->where('periode_id', $periode->id)
            ->where('tahun', 2026)
            ->delete();

        $sumberDana = 'NPHD / Hibah Pemerintah (Final Review 2026 - SK 222/2025)';

        $reviewOrg = 'Program kegiatan terdiri dari Peringatan Hari Pramuka di Bandung Raya, Rakerda (21 Mei 2026), dan Pemberian Tanda Penghargaan. Fokus mencapai target Pramuka Tergiat se-Indonesia melalui kolaborasi lintas bidang.';
        $reviewPuslitbangda = 'Perlu atensi terhadap penilaian akreditasi Gugusdepan, terutama penguatan Bimtek Asesor, serta pengembangan lembaga penelitian kwartir dan sinergi dengan legislator di Jawa Barat.';
        $reviewBinamuda = 'Fokus sosialisasi & internalisasi Pancawaluya (before-after). DKD menguatkan soft/hard skill di gudep, ranting, dan cabang. Kolaborasi dengan Pusdik, Binawasa, dan Komdigi. Program Siaga perlu dipertimbangkan.';
        $reviewBinawasa = 'Perhatikan jadwal Kwarcab lintas bidang; Pedoman Pancawaluya libatkan bidang lain & sinkronkan dengan Wasbang; pendataan BNBA via Pusdatin; tindak lanjut pelatih melalui KMD/KML.';
        $reviewKerma = 'Perjelas target mitra & before-after kerja sama; perjelas pengelolaan buper & aset Kantor Kwarda; tingkatkan kerja sama perguruan tinggi dan mitra swasta.';
        $reviewKomdigi = 'Sajikan before-after aktivitas kehumasan & AI; data BNBA by medsos bersama Pusdatin; penguatan website, YouTube, dan akun medsos resmi Kwarda Jabar; kejelasan penanggung jawab aset humas.';
        $reviewSaka = 'Gugus Darma di Lapas (Ticket to Life) menjadi perhatian; perlu pendataan BNBA & by medsos pengurus/anggota Saka, Sako, dan Gugus Darma bersama Pusdatin.';
        $reviewMensbud = 'Rincian qurban Rp103.500.000 (2 sapi Rp50jt, 10 domba Rp40jt, operasional sapi Rp7,5jt, domba Rp6jt). Sinkronkan PHBI Maulid di Soreang & Kemah Moderasi Beragama dengan Pedoman Pancawaluya.';
        $reviewWasbang = 'Revisi TOR terkait jumlah target peserta tanpa biaya kontribusi peserta. RTL alumni berupa hidroponik/ternak dikonsolidasikan dengan Bidang Abdimas. Sinergikan nilai Pancawaluya lintas bidang.';
        $reviewSarpras = 'Prioritaskan progres before-after aset Kantor Kwarda & Buper Kiarapayung; susun SOP kendaraan & Hotel Bumi Kitri bersama Sekretariat dan BUK; atur SPTJM pemanfaatan barang bidang.';
        $reviewEkokraf = 'Matangkan bisnis proses e-commerce Kwarda Jabar & pendataan anggota wirausaha; pengadaan alat Pramuka terstandar; pilot project koperasi Kwarcab; kolaborasi Badan Ekraf & Disparbud untuk 17 subsektor ekraf.';
        $reviewSekretariat = 'Perjelas SOP aset bergerak & Hotel Bumi Kitri bersama Bidang Aset & BUK; usulkan personel administratif 2027; sosialisasi juknis keuangan; mitigasi risiko terpusat & pendampingan LPK sejak awal.';
        $reviewAbdimas = 'Susun Jukrak/Juknis kegiatan; libatkan DKD & bidang lain melalui SK Ka Kwarda; mekanisme pengadaan barang/jasa sederhana & akuntabel; sinergikan nilai Pancawaluya dengan Binawasa, Binamuda, Wasbang, dan Mensbud.';

        $programs = [
            [
                'kode' => 'NPHD-I-ORG',
                'bidang_kode' => 'ORG',
                'nama_program' => 'I. Organisasi Kelembagaan',
                'latar_belakang' => $reviewOrg,
                'penanggung_jawab' => 'Baim Setiawan / Tatan Munandar, S.Pd., M.M. / Nanang Permana, M.H.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Peringatan Hari Pramuka',
                        'waktu' => 'September 2026',
                        'lokasi' => 'Gedung Pakuan, Rumah Dinas Gubernur',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Peserta didik, anggota dewasa, dan masyarakat (3.000 orang)',
                        'nominal' => 180_000_000,
                        'catatan_belanja' => "PJ: Baim Setiawan | {$reviewOrg}",
                    ],
                    [
                        'nama_kegiatan' => 'B. Rapat Kerja Daerah',
                        'waktu' => '21 Mei 2026',
                        'lokasi' => 'Sekretariat Kwartir Daerah Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan, unsur pimpinan, dan DKC (399 orang)',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => "PJ: Tatan Munandar, S.Pd., M.M. | {$reviewOrg}",
                    ],
                    [
                        'nama_kegiatan' => 'C. Tanda Penghargaan Gerakan Pramuka',
                        'waktu' => 'Januari s.d. Agustus 2026',
                        'lokasi' => 'Kwartir Daerah dan Kwartir Nasional',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Anggota muda dan anggota dewasa (1.000 orang)',
                        'nominal' => 150_000_000,
                        'catatan_belanja' => "PJ: Nanang Permana, M.H. | {$reviewOrg}",
                    ],
                    [
                        'nama_kegiatan' => 'D. Kegiatan Pembekalan Pengurus Kwarda Masa Bakti 2025-2030',
                        'waktu' => 'Juni / Juli 2026 (1 Hari)',
                        'lokasi' => 'Wilayah Bandung Raya (Outbond)',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Pengurus Kwarda Masa Bakti 2025–2030',
                        'nominal' => 49_997_500,
                        'catatan_belanja' => 'Review: Pembekalan Pengurus Kwarda baru (Outbond) selama 1 hari antara bulan Juni/Juli.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-II-PUSLITBANGDA',
                'bidang_kode' => 'ORG',
                'nama_program' => 'II. Pusat Penelitian dan Pengembangan Daerah (Puslitbangda)',
                'latar_belakang' => $reviewPuslitbangda,
                'penanggung_jawab' => 'Kak Yomanius Untung (Kapuslitbangda)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Kelembagaan Kwartir dan Gugus Depan melalui Akreditasi Gugusdepan',
                        'waktu' => 'Juni–Agustus 2026',
                        'lokasi' => 'Persiapan: Bandung; pelaksanaan Bimtek: TBA',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Persiapan: 40 orang; Bimtek: 165 orang',
                        'nominal' => 200_000_000,
                        'catatan_belanja' => '1. Persiapan Tim Penguji Asesor; 2. Penyusunan Instrumen Seleksi; 3. Seleksi Calon Asesor; 4. Bimtek Asesor Akreditasi Gudep.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pengembangan Penelitian Kwartir (Akselerasi & Monev Akreditasi Gudep)',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Jakarta dan Kwarcab di Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '20 orang (Puslitbangda/staf); 85 orang Monev (Puslitbangcab se-Jabar)',
                        'nominal' => 75_000_000,
                        'catatan_belanja' => '1. Akselerasi Program Puslitbangda dengan Puslitbangnas; 2. Monitoring dan Evaluasi Akreditasi Gugusdepan.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Program C (Pengembangan Lembaga Penelitian Kwartir — konfirmasi nama)',
                        'waktu' => 'September 2026',
                        'lokasi' => 'Persiapan: Bandung; pelaksanaan: TBA',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Persiapan: 30 orang panitia; pelaksanaan: 150 orang',
                        'nominal' => 140_000_000,
                        'catatan_belanja' => "PJ: Kak Yomanius Untung | {$reviewPuslitbangda}",
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-III-RENBANG',
                'bidang_kode' => 'RENBANG',
                'nama_program' => 'III. Perencanaan dan Pengembangan',
                'latar_belakang' => 'Perencanaan, sinkronisasi, dan evaluasi program kerja Kwartir Daerah Gerakan Pramuka Jawa Barat bersumber dari NPHD TA 2026.',
                'penanggung_jawab' => 'Waka Bidang Perencanaan dan Pengembangan',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Perencanaan dan Pengembangan Program Kwarda',
                        'waktu' => 'Januari–Desember 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan Bidang Renbang & Perwakilan Bidang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Sesuai NPHD 2026 Bidang III (Perencanaan dan Pengembangan).',
                    ],
                    [
                        'nama_kegiatan' => 'B. Evaluasi Program Kerja Kwarda Jawa Barat Tahun 2025-2030',
                        'waktu' => 'Triwulan II & IV 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Pimpinan, Andalan Bidang & Puslitbangda',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Sesuai NPHD 2026 Bidang III (Perencanaan dan Pengembangan).',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-IV-BINAMUDA',
                'bidang_kode' => 'BINAMUDA',
                'nama_program' => 'IV. Pembinaan Anggota Muda',
                'latar_belakang' => $reviewBinamuda,
                'penanggung_jawab' => 'H.R. Yana Suryatna, S.Ip., M.Si.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Kursus Pengelola Dewan Kerja (Program Penguatan & Peningkatan Kapasitas SDM Dewan Kerja)',
                        'waktu' => 'Minggu ke-1 bulan Juli 2026',
                        'lokasi' => 'Sukabumi',
                        'wilayah' => 'Kabupaten Sukabumi',
                        'peserta' => '85 orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Kit Kegiatan, HVS, Flip Chart, Spanduk, Baligo, Makan Berat/Ringan, Uang Harian, Honorarium Narasumber.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pendidikan dan Pelatihan Instruktur Muda / PPIM (Program Penguatan SDM Dewan Kerja)',
                        'waktu' => 'Minggu ke-4 bulan September 2026',
                        'lokasi' => 'Buper Kiarapayung',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => '108 orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => $reviewBinamuda,
                    ],
                    [
                        'nama_kegiatan' => 'C. Sidang Paripurna Daerah 2026',
                        'waktu' => '16 Mei 2026',
                        'lokasi' => 'Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '75 orang',
                        'nominal' => 25_000_000,
                        'catatan_belanja' => $reviewBinamuda,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XVI-PARTISIPASI',
                'bidang_kode' => 'BINAMUDA',
                'nama_program' => 'XVI. Partisipasi (Jambore Nasional & JOTA/JOTI)',
                'latar_belakang' => $reviewBinamuda,
                'penanggung_jawab' => 'H.R. Yana Suryatna, S.Ip., M.Si.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Jambore Nasional Kontingen Daerah Jawa Barat 2026',
                        'waktu' => '13–21 Agustus 2026',
                        'lokasi' => 'Buperta Cibubur',
                        'wilayah' => 'Kota Depok',
                        'peserta' => '12 orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => $reviewBinamuda,
                    ],
                    [
                        'nama_kegiatan' => 'B. Jambore On The Air & Jambore On The Internet (JOTA & JOTI) 2026',
                        'waktu' => '17–19 Oktober 2026',
                        'lokasi' => 'Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '15 orang',
                        'nominal' => 10_000_000,
                        'catatan_belanja' => $reviewBinamuda,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-V-BINAWASA',
                'bidang_kode' => 'BINAWASA',
                'nama_program' => 'V. Pembinaan Anggota Dewasa (BINAWASA)',
                'latar_belakang' => $reviewBinawasa,
                'penanggung_jawab' => 'Wakabinawasa',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Penyegaran Pelatih "Penyusunan Pedoman Pramuka Pancawaluya Ngajati Diri"',
                        'waktu' => '13–15 Juni 2026',
                        'lokasi' => 'Sekretariat – Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Binawasa, Pusdiklatda, dan perwakilan tiap bidang (20 orang)',
                        'nominal' => 50_824_800,
                        'catatan_belanja' => 'PJ: Kak Firman Oktora | Tahapan: Rapat persiapan, Pembahasan, Review, Pemaparan, Penyusunan & penggandaan modul.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan & Pengembangan Lembaga Pendidikan "PUP Pramuka Pancawaluya Ngajati Diri"',
                        'waktu' => '19–22 Juni 2026',
                        'lokasi' => 'Buper Jatinangor',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => 'Kapusdiklatcab dan Pusdiklatda (69 orang)',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'PJ: Kak Ari | Tahapan: Persiapan & Pengelolaan diklat.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Kursus (Bimbel) Calon Peserta Beasiswa Garuda Sarjana',
                        'waktu' => '20–24 Juni 2026',
                        'lokasi' => 'Sekretariat – Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '54 PIC (2 per Kwarcab); target 200 Penegak',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'PJ: Kak Firman Oktora | Tahapan: Rapat persiapan, Sosialisasi, Bimbingan belajar, Finalisasi berkas.',
                    ],
                    [
                        'nama_kegiatan' => 'D. Pengembangan Anggota Dewasa Satuan Karya Pramuka',
                        'waktu' => '21–25 Oktober 2026',
                        'lokasi' => 'Buper Jatinangor',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => 'Pamong Saka tiap Kwarcab (54 orang)',
                        'nominal' => 49_175_000,
                        'catatan_belanja' => 'PJ: Kak Hamid | Tahapan: Persiapan & Pelaksanaan kursus.',
                    ],
                    [
                        'nama_kegiatan' => 'E. Gelang Ajar Pembina Pramuka Pancawaluya Ngajati Diri',
                        'waktu' => '1–3 Juli 2026',
                        'lokasi' => 'Buper Jatinangor',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => 'Pembina Pramuka (54 orang)',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'PJ: Kak Asrul | Tahapan: Rapat persiapan & Pelaksanaan.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VI-KERMA',
                'bidang_kode' => 'KERMA',
                'nama_program' => 'VI. Kerja Sama dan Kemitraan',
                'latar_belakang' => $reviewKerma,
                'penanggung_jawab' => 'Sekretaris Bidang / Kak Embun Pragnyamartha',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Evaluasi dan Peningkatan Kerja Sama',
                        'waktu' => 'Oktober, minggu ke-3',
                        'lokasi' => 'Bogor',
                        'wilayah' => 'Kota Bogor',
                        'peserta' => 'Mitra Kwarda Jabar (60 peserta)',
                        'nominal' => 67_075_000,
                        'catatan_belanja' => $reviewKerma,
                    ],
                    [
                        'nama_kegiatan' => 'B. Program Kerja Sama (Verifikasi Peserta Japres Pramuka)',
                        'waktu' => '1–30 Juni 2026',
                        'lokasi' => 'Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Siswa kelas 12 berprestasi Pramuka (target 500 orang)',
                        'nominal' => 18_975_000,
                        'catatan_belanja' => $reviewKerma,
                    ],
                    [
                        'nama_kegiatan' => 'C. Kegiatan Kerja Sama Langsung (Penjajakan Mitra Baru)',
                        'waktu' => 'Juni dan Juli (menyesuaikan pihak mitra)',
                        'lokasi' => 'Tersebar di Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Mitra baru Kwarda (target 5 kampus dan 2 pihak swasta)',
                        'nominal' => 13_950_000,
                        'catatan_belanja' => $reviewKerma,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VIII-HUMASDIG',
                'bidang_kode' => 'HUMASDIG',
                'nama_program' => 'VIII. Kehumasan, Komunikasi dan Digital (KOMDIGI)',
                'latar_belakang' => $reviewKomdigi,
                'penanggung_jawab' => 'Irfan Paturohman (Kapusdatin) & Irma Yuliawantini, S.STP., M.AP. (Protokol)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Membangun Citra Gerakan Pramuka (Media Gathering, Press Release, Pramuka Bicara, Bercerita, Update Medsos, Alat Humas)',
                        'waktu' => 'Agustus–Desember 2026',
                        'lokasi' => 'Bandung / Bogor',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '42 orang & Admin Medsos Kwarcab se-Jawa Barat',
                        'nominal' => 202_075_000,
                        'catatan_belanja' => "Pramuka Bicara Rp50jt; Pramuka Bercerita Rp50jt; Media Gathering Rp27,7jt; Press Release Rp24,375jt; Update Medsos Rp12,5jt; Alat Humas Rp37,5jt. | {$reviewKomdigi}",
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan Kehumasan Gerakan Pramuka Jawa Barat',
                        'waktu' => 'November 2026',
                        'lokasi' => 'Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Perwakilan Kwarcab (3 orang/Kwarcab), Kwarda, dan panitia',
                        'nominal' => 100_007_500,
                        'catatan_belanja' => $reviewKomdigi,
                    ],
                    [
                        'nama_kegiatan' => 'C. Pusat Data dan Informasi / PUSDATIN (Upgrading Super Apps Coding & AI + Pendataan Anggota)',
                        'waktu' => '1 bulan, 2 kali kegiatan',
                        'lokasi' => 'Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Pusdatin Kwarcab se-Jawa Barat (70 orang)',
                        'nominal' => 96_362_500,
                        'catatan_belanja' => "Super Apps Coding & AI Rp50jt; Pendataan Anggota Rp46,3625jt. | {$reviewKomdigi}",
                    ],
                    [
                        'nama_kegiatan' => 'D. Satuan Kegiatan Keprotokolan (Peningkatan Kapasitas SDM Satgiat Protokol)',
                        'waktu' => 'Oktober 2026',
                        'lokasi' => 'Bandung / KBB',
                        'wilayah' => 'Kabupaten Bandung Barat',
                        'peserta' => '2 orang Satgiat Protokol perwakilan Kwarcab se-Jawa Barat',
                        'nominal' => 51_555_000,
                        'catatan_belanja' => 'PJ: Irma Yuliawantini, S.STP., M.AP. | Satuan protokol agar meningkatkan kapasitas anggota (tata tempat & tata lokasi tamu).',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-IX-SAKA',
                'bidang_kode' => 'SAKA',
                'nama_program' => 'IX. Satuan Karya, Satuan Komunitas dan Gugus Darma',
                'latar_belakang' => $reviewSaka,
                'penanggung_jawab' => 'Drs. M. Syachrul Koswara, M.M. (Waka Bidang Saka, Sako dan Gugus Darma)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Rakor Kwarda dengan Instansi Pengampu Saka, Sako & Gusdar Tingkat Jabar serta Bimtek Kesakaan',
                        'waktu' => 'Minggu ke-IV bulan Juni 2026',
                        'lokasi' => 'Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Pimpinan Saka/Sako/Gusdar Jabar (54 org) & Andalan Cabang (27 org)',
                        'nominal' => 49_999_500,
                        'catatan_belanja' => $reviewSaka,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-X-MENSBUD',
                'bidang_kode' => 'MENSBUD',
                'nama_program' => 'X. Mental Spiritual dan Budaya',
                'latar_belakang' => $reviewMensbud,
                'penanggung_jawab' => 'Dr. Hj. Sri Nurhayati, M.Si. (Waka Bidang Mensprit dan Budaya)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Semarak Hari Raya Idul Qurban (Pembelian & Penyaluran 2 Sapi & 10 Domba)',
                        'waktu' => '27–31 Mei 2026',
                        'lokasi' => 'Kwarda Jabar, Buper Kiarapayung & 10 Kwarcab (Garut, Purwakarta, Bogor, dll.)',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => 'Masyarakat kurang mampu secara ekonomi',
                        'nominal' => 103_500_000,
                        'catatan_belanja' => $reviewMensbud,
                    ],
                    [
                        'nama_kegiatan' => 'B. Peringatan Hari Besar Keagamaan (PHBI)',
                        'waktu' => 'Tahun Anggaran 2026',
                        'lokasi' => 'Soreang / Kwarda Jawa Barat',
                        'wilayah' => 'Kabupaten Bandung',
                        'peserta' => 'Kwarcab dan Gugus Depan se-Jawa Barat',
                        'nominal' => 76_500_000,
                        'catatan_belanja' => 'Sesuai NPHD TA 2026 Bidang X (Mental dan Spiritual).',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XI-WASBANG',
                'bidang_kode' => 'WASBANG',
                'nama_program' => 'XI. Wawasan Kebangsaan dan Bela Negara',
                'latar_belakang' => $reviewWasbang,
                'penanggung_jawab' => 'Waka Wasbang dan Bela Negara',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Patriot Pancawaluya',
                        'waktu' => 'Menyesuaikan dengan jadwal Bidang Abdimas terkait RTL hidroponik',
                        'lokasi' => 'Bumi Perkemahan H. Mashudi, Jatinangor',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => '81 orang (3 orang per Kwarcab)',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => $reviewWasbang,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XII-SARPRAS',
                'bidang_kode' => 'SARPRAS',
                'nama_program' => 'XII. Aset dan Sarana Prasarana',
                'latar_belakang' => $reviewSarpras,
                'penanggung_jawab' => 'H. Asep Supriatna, S.IP., S.AN., M.M. (Waka Bidang Aset)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Program Pengamanan Aset (Labelisasi, Pemeriksaan Fisik, CCTV, Koordinasi)',
                        'waktu' => 'Triwulan III–IV (Juli–Desember)',
                        'lokasi' => 'Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan Kwarda, staf, dan stakeholder Kwarda Jawa Barat',
                        'nominal' => 18_000_000,
                        'catatan_belanja' => $reviewSarpras,
                    ],
                    [
                        'nama_kegiatan' => 'B. Program Pengadaan Sarana (Laptop, Smartphone, Lensa, Sound System, Hard Disk)',
                        'waktu' => 'Triwulan II–III (Juni–Juli)',
                        'lokasi' => 'Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan Kwarda, staf, dan stakeholder Kwarda Jawa Barat',
                        'nominal' => 32_000_000,
                        'catatan_belanja' => $reviewSarpras,
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XIII-EKOKRAF',
                'bidang_kode' => 'EKOKRAF',
                'nama_program' => 'XIII. Kewirausahaan, Koperasi dan Ekonomi Kreatif',
                'latar_belakang' => $reviewEkokraf,
                'penanggung_jawab' => 'Uum Umuludin & Syarif Muhoyidin, M.Pd.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Program Peningkatan Usaha Kwartir (Pengembangan Ekosistem Ekonomi Digital Kwarda Jabar)',
                        'waktu' => '10 September 2026',
                        'lokasi' => 'Kwarda Jawa Barat (konfirmasi lokasi)',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Anggota Pramuka wirausaha & Andalan Kwarcab Ekokraf (total 54 orang)',
                        'nominal' => 38_777_000,
                        'catatan_belanja' => 'PJ: Uum Umuludin | Rapat bidang, inventarisasi usaha, web store/marketplace, ekosistem ekonomi digital.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pelatihan Calon Pengurus Koperasi dan Pembentukan Koperasi di Kwarcab se-Jawa Barat',
                        'waktu' => '12 November 2026',
                        'lokasi' => 'Kwarda Jawa Barat (konfirmasi lokasi)',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan Kwarcab Ekokraf & calon pengurus koperasi (total 54 orang)',
                        'nominal' => 41_223_000,
                        'catatan_belanja' => 'PJ: Syarif Muhoyidin, M.Pd. | Open recruitment, RAT Luar Biasa, inventarisasi koperasi, pelatihan & pembentukan.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XIV-SEKRETARIAT',
                'bidang_kode' => 'ORG',
                'nama_program' => 'XIV. Sekretariat & Operasional Kwarda',
                'latar_belakang' => $reviewSekretariat,
                'penanggung_jawab' => 'Sekretaris Kwarda',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Operasional Sekretariat (Kerumahtanggaan, ATK, Perjadin, Mamin, Pajak, Kendaraan, Gaji/Tunjangan, LPK, KAP)',
                        'waktu' => 'Januari–Desember 2026',
                        'lokasi' => 'Sekretariat Kwarda',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Andalan/pengurus, pengurus BKOP, staf, Kwarcab, dan lainnya',
                        'nominal' => 1_110_003_200,
                        'catatan_belanja' => 'Kerumahtanggaan Rp131.800.000; ATK/Operasional Rp43.837.744; Perjadin Rp231.795.000; Mamin Rp86.982.500; Pajak & PBB Rp72.983.000; Pemeliharaan Kendaraan Rp58.000.000; Gaji Karyawan Rp320.880.000; Tunjangan Rp83.724.956; LPK Rp40.000.000; Audit KAP Rp40.000.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VII-ABDIMAS',
                'bidang_kode' => 'ABDIMAS',
                'nama_program' => 'VII. Pengabdian Masyarakat, Tanggap Bencana dan Lingkungan Hidup',
                'latar_belakang' => $reviewAbdimas,
                'penanggung_jawab' => 'Anne Hermadianne Adnan, S.Sos., M.A. (Sekretaris Bidang)',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. GEMBBIRA – Budidaya Lele di Kolam Terpal bagi Anggota Pramuka',
                        'waktu' => 'Mei–Oktober 2026',
                        'lokasi' => 'KBB, Kab. Bandung, Tasikmalaya, Ciamis, Bekasi, Karawang, Subang, Cirebon, Purwakarta, Indramayu, Kota Banjar',
                        'wilayah' => 'Kabupaten Bandung Barat',
                        'peserta' => '110 orang',
                        'nominal' => 184_621_000,
                        'catatan_belanja' => $reviewAbdimas,
                    ],
                    [
                        'nama_kegiatan' => 'B. GEMBBIRA – Penyebaran Bibit Domba untuk 10 Kelompok Anggota Pramuka',
                        'waktu' => 'Mei–Oktober 2026',
                        'lokasi' => 'Garut, Cianjur, Majalengka, Indramayu, Pangandaran, KBB, Kab. Bandung, Bogor, Sumedang, Purwakarta',
                        'wilayah' => 'Kabupaten Garut',
                        'peserta' => '100 orang',
                        'nominal' => 287_494_200,
                        'catatan_belanja' => $reviewAbdimas,
                    ],
                    [
                        'nama_kegiatan' => 'C. GEMBBIRA – Pembagian Bibit Hortikultura dan Ternak Ayam',
                        'waktu' => 'Mei–Oktober 2026',
                        'lokasi' => 'Sumedang, Majalengka, Tasikmalaya, Sukabumi, Kab/Kota Bandung, Kota Bogor, Cimahi, Ciamis, Subang, Kuningan',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => '130 orang',
                        'nominal' => 350_833_700,
                        'catatan_belanja' => $reviewAbdimas,
                    ],
                    [
                        'nama_kegiatan' => 'D. GEMBBIRA – Monitoring Penerima Paket Bantuan Sosial (3 kali setahun)',
                        'waktu' => 'Juli, September, dan Desember 2026',
                        'lokasi' => 'Lokasi penerima paket bantuan sosial (se-Jawa Barat)',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Tim Monitoring & Penerima Paket Bantuan',
                        'nominal' => 50_639_300,
                        'catatan_belanja' => $reviewAbdimas,
                    ],
                    [
                        'nama_kegiatan' => 'E. Pramuka Peduli – Bakti Sosial Terpadu',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Kota Bandung, Kabupaten Indramayu, dan Kabupaten Garut',
                        'wilayah' => 'Kabupaten Indramayu',
                        'peserta' => '280 orang',
                        'nominal' => 68_189_000,
                        'catatan_belanja' => 'Pengobatan gratis, pembagian sembako, santunan anak yatim & lansia, serta donor darah serentak Kwarcab.',
                    ],
                    [
                        'nama_kegiatan' => 'F. Pramuka GAUL – Gerakan Aksi untuk Lingkungan',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Kabupaten Bandung Barat, Kabupaten Bandung, Cirebon, Bekasi, dan Bogor',
                        'wilayah' => 'Kabupaten Cirebon',
                        'peserta' => '350 orang',
                        'nominal' => 104_211_900,
                        'catatan_belanja' => 'Penanaman pohon & rehabilitasi lahan kritis, bersih sungai, kampanye anti plastik, edukasi sampah & hemat energi.',
                    ],
                    [
                        'nama_kegiatan' => 'G. Pramuka Peduli Kesehatan',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Kabupaten Bandung Barat, Kabupaten Bandung, Karawang, dan Bekasi',
                        'wilayah' => 'Kabupaten Karawang',
                        'peserta' => '70 orang',
                        'nominal' => 46_877_700,
                        'catatan_belanja' => 'Kampanye gizi & stunting, edukasi PHBS, serta aksi peduli disabilitas.',
                    ],
                    [
                        'nama_kegiatan' => 'H. Pramuka SIGAP – Sosialisasi Kesiapsiagaan dan Mitigasi Bencana',
                        'waktu' => 'Juli–September 2026',
                        'lokasi' => 'Kota Bandung, Kabupaten Bogor, dan Kabupaten Sukabumi',
                        'wilayah' => 'Kabupaten Bogor',
                        'peserta' => '150 orang',
                        'nominal' => 99_220_000,
                        'catatan_belanja' => 'Kampanye PRB, edukasi Sekolah Aman Bencana, dan pembinaan desa siaga berbasis gugus depan.',
                    ],
                    [
                        'nama_kegiatan' => 'I. Pramuka SIGAP – Peningkatan Kapasitas Relawan / Jabar Scout Rescue',
                        'waktu' => 'Juli–September 2026',
                        'lokasi' => 'Kabupaten Garut, Kabupaten Tasikmalaya, dan Kota Bandung',
                        'wilayah' => 'Kabupaten Tasikmalaya',
                        'peserta' => '100 orang',
                        'nominal' => 57_772_000,
                        'catatan_belanja' => 'Pelatihan pertolongan pertama & evakuasi dasar (Rescue Dasar) serta pendataan relawan.',
                    ],
                    [
                        'nama_kegiatan' => 'J. Pramuka SIGAP – Pengadaan dan Penyiapan Rescue',
                        'waktu' => 'Juni–Juli 2026',
                        'lokasi' => 'Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Tim Jabar Scout Rescue',
                        'nominal' => 29_520_000,
                        'catatan_belanja' => 'Pengadaan APD rescue, perlengkapan evakuasi dasar, dan paket logistik siaga (Pramuka Siaga Kit).',
                    ],
                    [
                        'nama_kegiatan' => 'K. Pramuka SIGAP – Kegiatan Tanggap Darurat Bencana',
                        'waktu' => 'Mei–Desember 2026',
                        'lokasi' => 'Kabupaten Bandung dan Kabupaten Bandung Barat',
                        'wilayah' => 'Kabupaten Bandung',
                        'peserta' => '150 orang',
                        'nominal' => 70_621_200,
                        'catatan_belanja' => 'Dukungan evakuasi saat bencana dan dukungan dapur umum.',
                    ],
                ],
            ],
        ];

        foreach ($programs as $progData) {
            $bidang = $bidangs->get($progData['bidang_kode']);
            if (! $bidang) {
                continue;
            }

            $program = RencanaProgram::create([
                'periode_id' => $periode->id,
                'bidang_id' => $bidang->id,
                'tahun' => 2026,
                'kode' => $progData['kode'],
                'nama_program' => $progData['nama_program'],
                'latar_belakang' => $progData['latar_belakang'],
                'penanggung_jawab' => $progData['penanggung_jawab'] ?: ($bidang->penanggung_jawab ?? 'Andalan Bidang'),
                'sumber_dana' => $sumberDana,
                'status' => 'Ditetapkan',
            ]);

            foreach ($progData['kegiatans'] as $keg) {
                $program->kegiatans()->create([
                    'nama_kegiatan' => $keg['nama_kegiatan'],
                    'waktu' => $keg['waktu'],
                    'lokasi' => $keg['lokasi'],
                    'wilayah' => $keg['wilayah'],
                    'peserta' => $keg['peserta'],
                    'anggaran_usulan' => $keg['nominal'],
                    'bantuan_nphd' => $keg['nominal'],
                    'realisasi_serap' => 0,
                    'progres' => 0,
                    'catatan_belanja' => $keg['catatan_belanja'],
                    'status' => 'Ditetapkan',
                ]);
            }
        }
    }
}
