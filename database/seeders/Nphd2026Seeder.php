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
        $periode = Periode::query()->where('nama', 'Masa Bakti 2025–2030')->first();

        if (! $periode) {
            return;
        }

        $bidangs = Bidang::query()
            ->where('periode_id', $periode->id)
            ->get()
            ->keyBy('kode');

        // Hapus data 2026 sebelumnya agar idempotent dan bersih sesuai NPHD final
        RencanaProgram::query()
            ->where('periode_id', $periode->id)
            ->where('tahun', 2026)
            ->delete();

        $sumberDana = 'NPHD / Hibah Pemerintah (No. 1360/KU.03.11.02/Bidyanmud 02/09.00/2026)';

        $programs = [
            [
                'kode' => 'NPHD-I-ORG',
                'bidang_kode' => 'ORG',
                'nama_program' => 'I. Organisasi — Tata Kelola Kelembagaan, Hari Pramuka, Rakerda & Penghargaan',
                'latar_belakang' => 'Pelaksanaan Peringatan Hari Pramuka, Rakerda, Tanda Penghargaan Gerakan Pramuka, dan Pembekalan Pengurus Kwarda Masa Bakti 2025–2030.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Peringatan Hari Pramuka Tingkat Provinsi Jawa Barat',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Gedung Pakuan & TMP Cikutra, Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '3.000 Orang',
                        'nominal' => 180_000_000,
                        'catatan_belanja' => 'Persiapan Rp 10.200.000; Ziarah, Tabur Bunga & Tumpeng Rp 8.625.000; Pelaksanaan Resepsi (incl. stimulan 27 Kwarcab @ Rp 2 jt) Rp 161.175.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Rapat Kerja Daerah (Rakerda) Gerakan Pramuka Jawa Barat',
                        'waktu' => 'Mei 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat, Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '399 Orang',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'Persiapan Rp 7.525.000; Pelaksanaan (Kit, konsumsi, narasumber, uang harian) Rp 92.475.000.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Tanda Penghargaan Gerakan Pramuka',
                        'waktu' => 'Agustus 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '1.000 Paket',
                        'nominal' => 150_000_000,
                        'catatan_belanja' => 'Persiapan Rp 1.800.000; Pengadaan Lencana Pancawarsa & Piagam Rp 135.000.000; Sidang Penetapan Nasional Rp 6.600.000; Sidang Daerah Rp 6.600.000.',
                    ],
                    [
                        'nama_kegiatan' => 'D. Pembekalan Pengurus Kwarda Masa Bakti 2025–2030',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '125 Orang',
                        'nominal' => 49_997_500,
                        'catatan_belanja' => 'Rapat Persiapan Rp 3.272.500; Pelaksanaan (Fullday meeting, narasumber, uang harian) Rp 46.725.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-II-LITBANG',
                'bidang_kode' => 'ORG',
                'nama_program' => 'II. Puslitbangda — Akreditasi Gugus Depan & Pengembangan Penelitian Kwartir',
                'latar_belakang' => 'Penguatan kelembagaan kwartir dan gugus depan melalui akreditasi serta pengembangan lembaga penelitian kwartir.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Penguatan Kelembagaan Kwartir & Gugus Depan Melalui Akreditasi',
                        'waktu' => 'Triwulan II–III 2026',
                        'lokasi' => '27 Kwarcab Se-Jawa Barat',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => '165 Orang',
                        'nominal' => 200_000_000,
                        'catatan_belanja' => 'Persiapan Penguji Rp 7.700.000; Penyusunan Instrumen Rp 7.700.000; Seleksi Asesor Rp 8.200.000; Bimtek Asesor Akreditasi Rp 176.400.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pengembangan Penelitian Kwartir & Monev Akreditasi Gudep',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Jakarta & Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '85 Orang',
                        'nominal' => 75_000_000,
                        'catatan_belanja' => 'Akselerasi Puslitbangda dengan Puslitbangnas Rp 25.000.000; Monev Akreditasi Gudep Rp 50.000.000.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Program Pengembangan Lembaga Penelitian Kwartir',
                        'waktu' => 'Triwulan III–IV 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '150 Orang',
                        'nominal' => 140_000_000,
                        'catatan_belanja' => 'Persiapan Rp 5.775.000; Pelaksanaan (Seminar kit, full day meeting, narasumber) Rp 134.225.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-III-RENBANG',
                'bidang_kode' => 'RENBANG',
                'nama_program' => 'III. Perencanaan & Pengembangan — Program Kerja, Roadmap & Evaluasi Kwarda',
                'latar_belakang' => 'Penyusunan rancangan program, forum sinkronisasi, asistensi Kwarcab, Road Map Renja 2026–2030, serta evaluasi tengah & akhir tahun.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Perencanaan dan Pengembangan Program Kwarda (incl. Road Map 2026–2030)',
                        'waktu' => 'Triwulan I–IV 2026',
                        'lokasi' => 'Kwarda & 3 Lokasi Korwil Kwarcab',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '110 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Penyusunan Rancangan Program Rp 12.250.000; Forum Sinkronisasi Rp 9.011.000; Koordinasi & Asistensi Kwarcab (3 Lokasi) Rp 18.964.000; Road Map Renja 2026–2030 Rp 9.775.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Evaluasi Program Kerja Kwarda Jawa Barat Tahun 2025–2030',
                        'waktu' => 'Semester I & II 2026',
                        'lokasi' => 'Kwarda & Sampling 4 Lokasi Kwarcab',
                        'wilayah' => 'Kota Cimahi',
                        'peserta' => '180 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Rapat Evaluasi Tengah Tahun Rp 8.000.000; Evaluasi Akhir Tahun (Pleno) Rp 9.300.000; Penyusunan & Penyajian Laporan Evaluasi Rp 32.700.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-IV-BINAMUDA',
                'bidang_kode' => 'BINAMUDA',
                'nama_program' => 'IV. Pembinaan Anggota Muda — Kapasitas Dewan Kerja & Golongan Penegak Pandega',
                'latar_belakang' => 'Penguatan dan peningkatan kapasitas kelembagaan SDM Dewan Kerja serta pembinaan golongan Penegak dan Pandega.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Penguatan Kapasitas Kelembagaan & SDM Dewan Kerja (Gelombang I)',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Jawa Barat',
                        'wilayah' => 'Kabupaten Bandung',
                        'peserta' => '125 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Kit kegiatan (scraft, kaos, sertifikat, brivet), konsumsi 14 kl, uang harian 5 hr, honorarium narasumber.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan Kapasitas Kelembagaan & SDM Dewan Kerja (Gelombang II)',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Jawa Barat',
                        'wilayah' => 'Kabupaten Bogor',
                        'peserta' => '145 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Kit kegiatan 145 org, konsumsi, uang harian panitia/pelatih, honorarium narasumber.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Program Kepramukaan Golongan Penegak dan Pandega',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '80 Orang',
                        'nominal' => 25_000_000,
                        'catatan_belanja' => 'Kit kegiatan 80 org, cetak bahan sidang, makan minum kegiatan, uang harian, honorarium narasumber.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-V-BINAWASA',
                'bidang_kode' => 'BINAWASA',
                'nama_program' => 'V. Pembinaan Anggota Dewasa — Penyegaran Pelatih, Diklat, Garuda & Gelang Ajar',
                'latar_belakang' => 'Peningkatan kompetensi pelatih, pengelola diklat, pendampingan Beasiswa Garuda Sarjana, Pamong Saka, dan Gelang Ajar Pembina.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Kegiatan Penyegaran Pelatih',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Pusdiklatda Kwarda Jabar',
                        'wilayah' => 'Kabupaten Bandung',
                        'peserta' => '80 Orang',
                        'nominal' => 50_824_800,
                        'catatan_belanja' => 'Rapat Persiapan Rp 3.850.000; Pembahasan Rp 6.600.000; Review Rp 13.524.800; Pemaparan Rp 4.700.000; Modul Rp 22.150.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan Lembaga Pendidikan (Kursus Pengelolaan Diklat)',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Pusdiklatda Kwarda Jabar',
                        'wilayah' => 'Kabupaten Bandung',
                        'peserta' => '69 Orang',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'Persiapan Rp 2.887.500; Kursus Pengelolaan Diklat (kemeja, penginapan 3 hr, narasumber, transport) Rp 97.112.500.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Kursus (Bimbel) Calon Peserta Beasiswa Garuda Sarjana',
                        'waktu' => 'Triwulan II–III 2026',
                        'lokasi' => 'Hybrid (27 Kwarcab se-Jawa Barat)',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '54 PIC & 27 Peserta',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'Persiapan Rp 1.445.000; Sosialisasi Rp 10.950.000; Pelaksanaan (TOEFL, tes IQ, kuota, narasumber) Rp 81.440.000; Pemberkasan Rp 6.165.000.',
                    ],
                    [
                        'nama_kegiatan' => 'D. Pengembangan Anggota Dewasa Satuan Karya Pramuka',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Buper Kiarapayung',
                        'wilayah' => 'Kabupaten Sumedang',
                        'peserta' => '65 Orang',
                        'nominal' => 49_175_000,
                        'catatan_belanja' => 'Persiapan Rp 962.500; Pelaksanaan (kaos, konsumsi, tiket buper, honor pelatih) Rp 48.212.500.',
                    ],
                    [
                        'nama_kegiatan' => 'E. Gelang Ajar Pembina Pramuka Pancawaluya Ngajatidiri',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Buper Jawa Barat',
                        'wilayah' => 'Kabupaten Bandung Barat',
                        'peserta' => '54 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Rapat Persiapan Rp 3.850.000; Pelaksanaan (konsumsi, perlengkapan praktek, honor narasumber, uang harian) Rp 46.150.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VI-KERMA',
                'bidang_kode' => 'KERMA',
                'nama_program' => 'VI. Kerjasama & Kemitraan — Evaluasi, Penguatan & Kerjasama Langsung',
                'latar_belakang' => 'Evaluasi kemitraan strategis, penyusunan MoU/PKS, dan koordinasi kerjasama langsung dengan pemangku kepentingan.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Program Evaluasi dan Peningkatan Kerjasama',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '60 Orang',
                        'nominal' => 67_075_000,
                        'catatan_belanja' => 'Persiapan Rp 1.925.000; Pelaksanaan (Fullboard 60 org, kit, plakat, foto 24R, uang harian) Rp 65.150.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Program Kerjasama & Tindak Lanjut Kemitraan',
                        'waktu' => 'Triwulan II–IV 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '15 Orang',
                        'nominal' => 18_975_000,
                        'catatan_belanja' => 'Persiapan Rp 3.075.000; Pelaksanaan Rp 15.900.000.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Kegiatan Kerjasama Langsung (Jakarta & Kab/Kota)',
                        'waktu' => 'Triwulan II–IV 2026',
                        'lokasi' => 'DKI Jakarta & Kab. Bogor',
                        'wilayah' => 'Kabupaten Bogor',
                        'peserta' => '10 Orang',
                        'nominal' => 13_950_000,
                        'catatan_belanja' => 'Perjalanan dinas luar kota & DKI Jakarta, BBM, dan biaya tol.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VII-ABDIMAS',
                'bidang_kode' => 'ABDIMAS',
                'nama_program' => 'VII. Pengabdian Masyarakat — Bansos GEMBBIRA, Pramuka Peduli & Tanggap Bencana (SIGAP)',
                'latar_belakang' => 'Program ketahanan pangan GEMBBIRA (lele, domba, ayam & hortikultura), aksi sosial Pramuka Peduli, serta tanggap bencana Jabar Scout Rescue.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A.1 Budidaya Ikan Lele di Kolam Terpal (11 Kwarcab)',
                        'waktu' => 'Triwulan II–III 2026',
                        'lokasi' => '11 Kwarcab Jawa Barat',
                        'wilayah' => 'Kabupaten Bekasi',
                        'peserta' => '11 Kwarcab',
                        'nominal' => 184_621_000,
                        'catatan_belanja' => 'Kolam terpal galvanis, aerasi, pompa, benih 1.500 ekor x 11, pakan, probiotik, dan perjadin monitoring.',
                    ],
                    [
                        'nama_kegiatan' => 'A.2 Pengadaan Domba Garut, Pakan, Bimtek & Monitoring (10 Kwarcab)',
                        'waktu' => 'Triwulan II–III 2026',
                        'lokasi' => '10 Kwarcab Jawa Barat',
                        'wilayah' => 'Kabupaten Garut',
                        'peserta' => '10 Kwarcab',
                        'nominal' => 358_314_400,
                        'catatan_belanja' => 'Pengadaan domba Garut & pakan Rp 287.494.200; Bimtek Kelompok Rp 44.250.000; Perjalanan Dinas Verifikasi & Monitoring Rp 26.570.200.',
                    ],
                    [
                        'nama_kegiatan' => 'A.3 Ayam Petelur, Hortikultura Sayur/Buah & Monitoring Abdimas (13 Kab/Kota)',
                        'waktu' => 'Triwulan II–IV 2026',
                        'lokasi' => '13 Kab/Kota Jawa Barat',
                        'wilayah' => 'Kabupaten Majalengka',
                        'peserta' => '13 Kab/Kota',
                        'nominal' => 330_650_800,
                        'catatan_belanja' => 'Bibit ayam 18 minggu, kandang galvanis, benih sayur & jeruk lemon, media tanam, serta monitoring bidang Abdimas.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan Aksi Pramuka Peduli (Baksos, Lingkungan & Kesehatan)',
                        'waktu' => 'Agustus & Nataru 2026',
                        'lokasi' => 'Kota Bandung, Indramayu, Garut, Cirebon, Bekasi, Karawang',
                        'wilayah' => 'Kabupaten Indramayu',
                        'peserta' => '500+ Penerima Manfaat',
                        'nominal' => 219_278_600,
                        'catatan_belanja' => 'Bakti sosial terpadu (pengobatan gratis, Nataru, donor darah) Rp 68.189.000; Aksi Peduli Lingkungan (tanam pohon, bersih sungai) Rp 104.211.900; Peduli Kesehatan & Disabilitas Rp 46.877.700.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Program Tanggap Bencana Tahun 2026 (Pramuka SIGAP / Jabar Scout Rescue)',
                        'waktu' => 'Sepanjang 2026',
                        'lokasi' => 'Bogor, Sukabumi, Garut, Tasikmalaya, Cianjur, Bandung',
                        'wilayah' => 'Kabupaten Cianjur',
                        'peserta' => '300+ Relawan',
                        'nominal' => 257_135_200,
                        'catatan_belanja' => 'Kampanye PRB Rp 37.532.500; Sekolah Aman Bencana Rp 30.502.000; Desa Siaga Rp 36.137.500; Rescue Dasar Rp 37.161.200; Pendataan JSR Rp 14.120.000; APD & Logistik Siaga Rp 29.520.000; Tanggap Darurat & Dapur Umum Rp 72.162.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-VIII-HUMAS',
                'bidang_kode' => 'HUMASDIG',
                'nama_program' => 'VIII. Kehumasan, Komunikasi, Pusdatin & Satgiat Protokol',
                'latar_belakang' => 'Pembangunan citra Gerakan Pramuka, penguatan kehumasan, pengembangan Super Apps & AI Pusdatin, serta peningkatan SDM Protokol.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Membangun Citra Gerakan Pramuka (Pramuka Bicara, Bercerita, Media Gathering, Alat)',
                        'waktu' => 'Triwulan II–IV 2026',
                        'lokasi' => 'Studio & Sekretariat Kwarda Jabar',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '200+ Orang',
                        'nominal' => 202_075_000,
                        'catatan_belanja' => 'Pramuka Bicara Rp 50.000.000; Pramuka Bercerita Rp 50.000.000; Media Gathering Rp 27.700.000; Press Release Rp 24.375.000; Update Medsos Rp 12.500.000; Alat Pendukung Kehumasan Rp 37.500.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Penguatan Kehumasan Gerakan Pramuka Jawa Barat',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '100 Orang',
                        'nominal' => 100_007_500,
                        'catatan_belanja' => 'Persiapan Rp 3.657.500; Pelaksanaan (Fullboard 100 org, seragam, narasumber, transport) Rp 96.350.000.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Pusat Data & Informasi (Super Apps Coding & AI + Pendataan Anggota)',
                        'waktu' => 'Triwulan II–IV 2026',
                        'lokasi' => 'Kwarda & 27 Kwarcab se-Jawa Barat',
                        'wilayah' => 'Kota Cirebon',
                        'peserta' => '137 Orang',
                        'nominal' => 96_362_500,
                        'catatan_belanja' => 'Upgrading Super Apps Coding & AI Rp 50.000.000; Pendataan Anggota Pramuka ke Kwarcab Rp 46.362.500.',
                    ],
                    [
                        'nama_kegiatan' => 'D. Satuan Kegiatan Keprotokolan (Peningkatan Kapasitas SDM Protokol)',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '70 Orang',
                        'nominal' => 51_555_000,
                        'catatan_belanja' => 'Fullboard 70 org, ID card, lanyard, notebook, sertifikat, narasumber, uang harian panitia.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-IX-SAKA',
                'bidang_kode' => 'SAKA',
                'nama_program' => 'IX. Satuan Karya, Satuan Komunitas dan Gugus Darma',
                'latar_belakang' => 'Program kelembagaan Satuan Karya Pramuka, Satuan Komunitas, dan Gugus Darma se-Jawa Barat.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Program Kelembagaan Satuan Karya Pramuka',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '100 Orang',
                        'nominal' => 49_999_500,
                        'catatan_belanja' => 'Rapat Persiapan Rp 637.500; Pelaksanaan (Fullboard 100 org, kit, band lokal, narasumber Kwarnas/daerah, BBM & tol) Rp 49.362.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-X-MENSBUD',
                'bidang_kode' => 'MENSBUD',
                'nama_program' => 'X. Mental dan Spiritual — Hewan Qurban & Peringatan Hari Besar Keagamaan',
                'latar_belakang' => 'Pembinaan keimanan, ketaqwaan, serta kepedulian sosial melalui pengadaan hewan qurban dan peringatan hari besar keagamaan.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Pembelian Hewan Qurban (Sapi & Domba)',
                        'waktu' => 'Juni 2026 (Idul Adha)',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '2 Sapi & 10 Domba',
                        'nominal' => 103_500_000,
                        'catatan_belanja' => '2 ekor Sapi Qurban Rp 50.000.000 + pemeliharaan Rp 7.500.000; 10 ekor Domba Qurban Rp 40.000.000 + pemeliharaan Rp 6.000.000.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Peringatan Hari Besar Keagamaan',
                        'waktu' => 'Triwulan II–III 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '150 Orang',
                        'nominal' => 76_500_000,
                        'catatan_belanja' => 'Sewa gedung pertemuan Rp 25.000.000, kit kaos & scraft 135 org, piala, dewan juri, uang pembinaan juara 1–3.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XI-WASBANG',
                'bidang_kode' => 'WASBANG',
                'nama_program' => 'XI. Wawasan Kebangsaan dan Bela Negara',
                'latar_belakang' => 'Penguatan cinta tanah air, nilai kebangsaan, dan pendidikan bela negara bagi anggota Pramuka Jawa Barat.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Kemah / Pendidikan Wawasan Kebangsaan dan Bela Negara',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Jawa Barat',
                        'wilayah' => 'Kabupaten Bandung Barat',
                        'peserta' => '64 Orang',
                        'nominal' => 100_000_000,
                        'catatan_belanja' => 'Rapat Persiapan Rp 4.620.000; Rakor Kwarcab & KCD Rp 6.320.000; Pelaksanaan 5 hari (tenda, velbed, sound, pakaian lapangan, konsumsi, narasumber) Rp 84.660.000; Evaluasi Rp 4.400.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XII-SARPRAS',
                'bidang_kode' => 'SARPRAS',
                'nama_program' => 'XII. Sarana dan Prasarana — Pengadaan Aset, Alat Kerja & Digital',
                'latar_belakang' => 'Inventarisasi aset, pengadaan CCTV, laptop, smartphone, dan perlengkapan digital audio Kwarda Jawa Barat.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Pengadaan Sarana Prasarana, Alat Kerja Kantor & Digital Audio',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Unit Sekretariat',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Inventarisasi & CCTV Rp 18.000.000; Laptop Core i5, Hardisk 2TB & Smartphone Rp 23.500.000; Lensa Canon & Sound System Portable Rp 8.500.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XIII-EKOKRAF',
                'bidang_kode' => 'EKOKRAF',
                'nama_program' => 'XIII. Aset dan Usaha — Peningkatan Usaha Kwartir & Koperasi Kwarcab',
                'latar_belakang' => 'Pengembangan web store Badan Usaha Kwartir serta pelatihan calon pengurus dan pembentukan koperasi di 27 Kwarcab.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Program Peningkatan Usaha Kwartir (incl. Web Store)',
                        'waktu' => 'Triwulan II 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '64 Orang',
                        'nominal' => 38_777_000,
                        'catatan_belanja' => 'Pengembangan web store Rp 20.000.000, full day meeting 64 org, narasumber, kit.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pelatihan Calon Pengurus Koperasi & Pembentukan Koperasi Kwarcab se-Jabar',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Kota Bandung',
                        'wilayah' => 'Kota Bekasi',
                        'peserta' => '64 Orang',
                        'nominal' => 41_223_000,
                        'catatan_belanja' => 'Paket meeting full day 2 kl, buku bahan serahan, honorarium narasumber, uang harian panitia.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XIV-SEKRETARIAT',
                'bidang_kode' => 'ORG',
                'nama_program' => 'XIV. Kesekretariatan — Operasional Kantor, Perjadin, Makan Minum & Kendaraan',
                'latar_belakang' => 'Dukungan operasional rutin Sekretariat Kwarda Jawa Barat sepanjang Tahun Anggaran 2026.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Kerumahtanggaan & Penunjang Operasional Kantor (ATK, Piala, Listrik, Server)',
                        'waktu' => 'Jan–Des 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Operasional Rutin',
                        'nominal' => 175_637_744,
                        'catatan_belanja' => 'Kerumahtanggaan (listrik, internet, server, kebersihan) Rp 131.800.000; Penunjang Operasional Kantor (ATK Rp 15.800.000, Piala Rp 9.500.000, Perlengkapan/BBM harian Rp 18.537.744) Rp 43.837.744.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Perjalanan Dinas & Makan Minum Rapat/Tamu Kwarda',
                        'waktu' => 'Jan–Des 2026',
                        'lokasi' => 'Jawa Barat & Luar Provinsi',
                        'wilayah' => 'Kota Depok',
                        'peserta' => 'Pimpinan, Andalan & Staf',
                        'nominal' => 318_777_500,
                        'catatan_belanja' => 'Perjalanan Dinas (dalam & luar provinsi, tol, penginapan, travel, tiket) Rp 231.795.000; Makan & Minum Rapat/Tamu Rp 86.982.500.',
                    ],
                    [
                        'nama_kegiatan' => 'C. Pajak Kendaraan, PBB & Pemeliharaan Kendaraan Dinas',
                        'waktu' => 'Jan–Des 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '10 Unit Kendaraan & PBB',
                        'nominal' => 130_983_000,
                        'catatan_belanja' => 'Pajak Kendaraan Roda 2/4, KIR & PBB Rp 72.983.000; Pemeliharaan Kendaraan (6 R4 & 4 R2) Rp 58.000.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XV-KEUANGAN',
                'bidang_kode' => 'RENBANG',
                'nama_program' => 'XV. Keuangan — Gaji Staf, Tunjangan, Pemeriksaan LPK & Audit Eksternal (KAP)',
                'latar_belakang' => 'Pembayaran gaji dan tunjangan staf sekretariat Kwarda serta akuntabilitas pemeriksaan keuangan internal dan eksternal.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Gaji & Tunjangan Karyawan / Staf Kwarda (BPJS, THR, Gaji ke-13)',
                        'waktu' => 'Jan–Des 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '6 Staf Kwarda',
                        'nominal' => 404_604_956,
                        'catatan_belanja' => 'Gaji Karyawan/Staf 12 bulan Rp 320.880.000; Tunjangan BPJS Kesehatan, Ketenagakerjaan, THR & Gaji ke-13 Rp 83.724.956.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Pemeriksaan Lembaga Pemeriksa Keuangan (LPK) & Audit Eksternal (KAP)',
                        'waktu' => 'Triwulan IV 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => 'Tim LPK & KAP',
                        'nominal' => 80_000_000,
                        'catatan_belanja' => 'Pemeriksaan Lembaga Pemeriksa Keuangan (LPK) Kwarda Rp 40.000.000; Audit Eksternal KAP Rp 40.000.000.',
                    ],
                ],
            ],
            [
                'kode' => 'NPHD-XVI-PARTISIPASI',
                'bidang_kode' => 'BINAMUDA',
                'nama_program' => 'XVI. Partisipasi Nasional — Jambore Nasional & JOTA-JOTI',
                'latar_belakang' => 'Partisipasi Kontingen Daerah Jawa Barat pada Jambore Nasional serta kegiatan JOTA dan JOTI tingkat nasional.',
                'kegiatans' => [
                    [
                        'nama_kegiatan' => 'A. Partisipasi Jambore Nasional (Kontingen Daerah Jawa Barat)',
                        'waktu' => 'Triwulan III 2026',
                        'lokasi' => 'Buperta Cibubur, Jakarta',
                        'wilayah' => 'Kabupaten Bekasi',
                        'peserta' => '16 Orang',
                        'nominal' => 50_000_000,
                        'catatan_belanja' => 'Camp fee kontingen 12 org Rp 13.800.000, uang harian pimpinan/pendukung, konsumsi 24 kl, pentas seni, BBM.',
                    ],
                    [
                        'nama_kegiatan' => 'B. Partisipasi Kegiatan Nasional Lainnya (JOTA dan JOTI)',
                        'waktu' => 'Oktober 2026',
                        'lokasi' => 'Sekretariat Kwarda Jawa Barat',
                        'wilayah' => 'Kota Bandung',
                        'peserta' => '25 Orang',
                        'nominal' => 10_000_000,
                        'catatan_belanja' => 'Tanda ikut (TISKA), sewa perangkat radio amatir & antena, konsumsi, honorarium narasumber.',
                    ],
                ],
            ],
        ];

        foreach ($programs as $p) {
            $bidang = $bidangs->get($p['bidang_kode']);
            if (! $bidang) {
                continue;
            }

            $program = RencanaProgram::create([
                'periode_id' => $periode->id,
                'bidang_id' => $bidang->id,
                'tahun' => 2026,
                'kode' => $p['kode'],
                'nama_program' => $p['nama_program'],
                'latar_belakang' => $p['latar_belakang'],
                'penanggung_jawab' => $bidang->penanggung_jawab,
                'sumber_dana' => $sumberDana,
                'status' => 'Ditetapkan',
            ]);

            foreach ($p['kegiatans'] as $k) {
                $program->kegiatans()->create([
                    'nama_kegiatan' => $k['nama_kegiatan'],
                    'waktu' => $k['waktu'],
                    'lokasi' => $k['lokasi'],
                    'wilayah' => $k['wilayah'],
                    'peserta' => $k['peserta'],
                    'anggaran_usulan' => $k['nominal'],
                    'bantuan_nphd' => $k['nominal'],
                    'realisasi_serap' => 0,
                    'progres' => 0,
                    'catatan_belanja' => $k['catatan_belanja'],
                    'status' => 'Ditetapkan',
                ]);
            }
        }
    }
}
