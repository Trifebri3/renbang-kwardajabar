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

        // Hapus data 2026 sebelumnya agar idempotent dan bersih sesuai Sinkronisasi Final Review NPHD 2026 SK 222
        RencanaProgram::query()
            ->where('periode_id', $periode->id)
            ->where('tahun', 2026)
            ->delete();

        $sumberDana = 'NPHD / Hibah Pemerintah (SK 222/2025 - TA 2026)';

        $programs = array (
  0 => 
  array (
    'kode' => 'NPHD-I-ORGANISASI',
    'bidang_kode' => 'ORG',
    'nama_program' => 'I. ORGANISASI',
    'latar_belakang' => 'Program kerja Bidang Organisasi dan Kelembagaan bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => '1. Peringatan Hari Pramuka (Baim Setiawan) 2. Rapat Kerja Daerah (Tatan Munandar, S.Pd., M.M.) 3. Tanda Penghargaan Gerakan Pramuka (Nanang Permana, MH.)',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Peringatan Hari Pramuka',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 180000000,
        'catatan_belanja' => 'Padanan Review: Bid. 1: Peringatan Hari Pramuka',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Rapat Kerja Daerah',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 100000000,
        'catatan_belanja' => 'Padanan Review: Bid. 1: Rapat Kerja Daerah',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Tanda Penghargaan Gerakan Pramuka',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 150000000,
        'catatan_belanja' => 'Padanan Review: Bid. 1: Tanda Penghargaan Gerakan Pramuka',
      ),
      3 => 
      array (
        'nama_kegiatan' => 'D. Kegiatan Pembekalan Pengurus Kwarda Masa Bakti 2025-2030',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 49997500,
        'catatan_belanja' => 'Padanan Review: Bid. 1: Catatan Review #2 (Outbond Pengurus Baru)',
      ),
    ),
  ),
  1 => 
  array (
    'kode' => 'NPHD-II-PUSLITBANGDA',
    'bidang_kode' => 'ORG',
    'nama_program' => 'II. PUSLITBANGDA (Ex-Officio Bid. 1)',
    'latar_belakang' => 'Program kerja Bidang Organisasi dan Kelembagaan bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => '1. Peringatan Hari Pramuka (Baim Setiawan) 2. Rapat Kerja Daerah (Tatan Munandar, S.Pd., M.M.) 3. Tanda Penghargaan Gerakan Pramuka (Nanang Permana, MH.)',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Penguatan Kelembagaan Kwartir dan Gugus Depan Melalui Akreditasi Gugus Depan',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 200000000,
        'catatan_belanja' => 'Padanan Review: Bid. 2 (lama): Puslitbangda Program A',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Program Pengembangan Penelitian Kwartir (Akselerasi & Monev Akreditasi)',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 75000000,
        'catatan_belanja' => 'Padanan Review: Bid. 2 (lama): Puslitbangda Program B',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Program Pengembangan Lembaga Penelitian Kwartir',
        'waktu' => '1. Peringatan Hari Pramuka (September) 2. Rapat Kerja Daerah (21 Mei 2026) 3....',
        'lokasi' => '1. Peringatan Hari Pramuka (Gedung Pakuan Rumah Dinas Gubernur) 2. Rapat Kerja Daerah (Sekretariat Kwartir Daerah Jawa Barat) 3. Tanda Penghargaan Gerakan Pramuka (Kwartir Daerah dan Kwartir Nasional)',
        'wilayah' => 'Kota Bandung',
        'peserta' => '1. Peringatan Hari Pramuka (Peserta Didik, Anggota Dewasa dan Masyarakat 3000...',
        'nominal' => 140000000,
        'catatan_belanja' => 'Padanan Review: Bid. 2 (lama): Puslitbangda Program C',
      ),
    ),
  ),
  2 => 
  array (
    'kode' => 'NPHD-III-PERENCANAAN-DAN-',
    'bidang_kode' => 'RENBANG',
    'nama_program' => 'III. PERENCANAAN DAN PENGEMBANGAN',
    'latar_belakang' => 'Program kerja Bidang Perencanaan dan Pengembangan bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => '-',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Perencanaan dan Pengembangan Program Kwarda',
        'waktu' => '-',
        'lokasi' => '-',
        'wilayah' => 'Kota Bandung',
        'peserta' => '-',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Belum tercantum di Final Review lama',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Evaluasi Program Kerja Kwarda Jawa Barat Tahun 2025-2030',
        'waktu' => '-',
        'lokasi' => '-',
        'wilayah' => 'Kota Bandung',
        'peserta' => '-',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Belum tercantum di Final Review lama',
      ),
    ),
  ),
  3 => 
  array (
    'kode' => 'NPHD-IV-PEMBINAAN-ANGGOTA',
    'bidang_kode' => 'BINAMUDA',
    'nama_program' => 'IV. PEMBINAAN ANGGOTA MUDA',
    'latar_belakang' => 'Program kerja Bidang Pembinaan Anggota Muda bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'H.R. Yana Suryatna, S.Ip., M.Si.',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Kursus Pengelola Dewan Kerja (Program Penguatan SDM Dewan Kerja)',
        'waktu' => '1. Minggu Ke-1 Bulan Juli, 2. Minggu Ke-4 Bulan September, 3. 16 Mei, 4.13-21...',
        'lokasi' => '1. Sukabumi, 2. Buper Kiarapayung, 3.Kwarda Jabar, 4.Buperta Cibubur, 5.Kwarda Jabar',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '1. 85 Orang, 2. 108 Orang, 3. 75 Orang, 4.12 Orang, 5.15 Orang.',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Bid. 3 (lama): 1. Kursus Pengelola Dewan Kerja',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Pendidikan dan Pelatihan Instruktur Muda / PPIM (Program Penguatan SDM Dewan Kerja)',
        'waktu' => '1. Minggu Ke-1 Bulan Juli, 2. Minggu Ke-4 Bulan September, 3. 16 Mei, 4.13-21...',
        'lokasi' => '1. Sukabumi, 2. Buper Kiarapayung, 3.Kwarda Jabar, 4.Buperta Cibubur, 5.Kwarda Jabar',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '1. 85 Orang, 2. 108 Orang, 3. 75 Orang, 4.12 Orang, 5.15 Orang.',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Bid. 3 (lama): 2. Diklat Instruktur Muda (PPIM)',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Sidang Paripurna Daerah 2026 (Program Kepramukaan Penegak & Pandega)',
        'waktu' => '1. Minggu Ke-1 Bulan Juli, 2. Minggu Ke-4 Bulan September, 3. 16 Mei, 4.13-21...',
        'lokasi' => '1. Sukabumi, 2. Buper Kiarapayung, 3.Kwarda Jabar, 4.Buperta Cibubur, 5.Kwarda Jabar',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '1. 85 Orang, 2. 108 Orang, 3. 75 Orang, 4.12 Orang, 5.15 Orang.',
        'nominal' => 25000000,
        'catatan_belanja' => 'Padanan Review: Bid. 3 (lama): 3. Sidang Paripurna Daerah 2026',
      ),
    ),
  ),
  4 => 
  array (
    'kode' => 'NPHD-XVI-PARTISIPASI',
    'bidang_kode' => 'BINAMUDA',
    'nama_program' => 'XVI. PARTISIPASI',
    'latar_belakang' => 'Program kerja Bidang Pembinaan Anggota Muda bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'H.R. Yana Suryatna, S.Ip., M.Si.',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Jambore Nasional',
        'waktu' => '1. Minggu Ke-1 Bulan Juli, 2. Minggu Ke-4 Bulan September, 3. 16 Mei, 4.13-21...',
        'lokasi' => '1. Sukabumi, 2. Buper Kiarapayung, 3.Kwarda Jabar, 4.Buperta Cibubur, 5.Kwarda Jabar',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '1. 85 Orang, 2. 108 Orang, 3. 75 Orang, 4.12 Orang, 5.15 Orang.',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Bid. 3 (lama): 4. Jambore Nasional Kontingen Jabar',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Program Partisipasi Pada Kegiatan Nasional Lainnya (JOTA dan JOTI)',
        'waktu' => '1. Minggu Ke-1 Bulan Juli, 2. Minggu Ke-4 Bulan September, 3. 16 Mei, 4.13-21...',
        'lokasi' => '1. Sukabumi, 2. Buper Kiarapayung, 3.Kwarda Jabar, 4.Buperta Cibubur, 5.Kwarda Jabar',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '1. 85 Orang, 2. 108 Orang, 3. 75 Orang, 4.12 Orang, 5.15 Orang.',
        'nominal' => 10000000,
        'catatan_belanja' => 'Padanan Review: Bid. 3 (lama): 5. JOTA & JOTI 2026',
      ),
    ),
  ),
  5 => 
  array (
    'kode' => 'NPHD-V-PEMBINAAN-ANGGOTA-',
    'bidang_kode' => 'BINAWASA',
    'nama_program' => 'V. PEMBINAAN ANGGOTA DEWASA',
    'latar_belakang' => 'Program kerja Bidang Pembinaan Anggota Dewasa bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Wakabinawasa, Ketua Pelaksana : A. Penyegaran : Kak Firman Oktora, B. Penguatan : Kak Ari, C. Bimbel : Kak Firman Oktora, D. SAKA : KakHamid , E. Gelang Ajar : Kak Asrul',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Kegiatan Penyegaran Pelatih',
        'waktu' => 'A : 13-15 Juni 2026, B. 19-22 Juni 2026, C. 20-24 Juni 2026, D. 21 - 25 Oktob...',
        'lokasi' => 'A. Sekretariat - Bandung, B. Buper Jatinagor, C. Sekretariat - Bandung, D. Buper Jatinangor, E. Buper Jatinangor',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Kegiatan A : Binawasa, Pusdiklatda, perwakilan tiap BIdang : 20 Orang, kegiat...',
        'nominal' => 50824800,
        'catatan_belanja' => 'Padanan Review: Bid. 4 (lama): A. Penyegaran Pelatih Pancawaluya',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Program Penguatan dan Pengembangan Lembaga Pendidikan (Kursus Pengelolaan Diklat)',
        'waktu' => 'A : 13-15 Juni 2026, B. 19-22 Juni 2026, C. 20-24 Juni 2026, D. 21 - 25 Oktob...',
        'lokasi' => 'A. Sekretariat - Bandung, B. Buper Jatinagor, C. Sekretariat - Bandung, D. Buper Jatinangor, E. Buper Jatinangor',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Kegiatan A : Binawasa, Pusdiklatda, perwakilan tiap BIdang : 20 Orang, kegiat...',
        'nominal' => 100000000,
        'catatan_belanja' => 'Padanan Review: Bid. 4 (lama): B. Penguatan Lemdik PUP Pancawaluya',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Kursus (Bimbel) Calon Peserta Beasiswa Garuda Sarjana',
        'waktu' => 'A : 13-15 Juni 2026, B. 19-22 Juni 2026, C. 20-24 Juni 2026, D. 21 - 25 Oktob...',
        'lokasi' => 'A. Sekretariat - Bandung, B. Buper Jatinagor, C. Sekretariat - Bandung, D. Buper Jatinangor, E. Buper Jatinangor',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Kegiatan A : Binawasa, Pusdiklatda, perwakilan tiap BIdang : 20 Orang, kegiat...',
        'nominal' => 100000000,
        'catatan_belanja' => 'Padanan Review: Bid. 4 (lama): C. Bimbel Beasiswa Garuda Sarjana',
      ),
      3 => 
      array (
        'nama_kegiatan' => 'D. Program Pengembangan Anggota Dewasa Satuan Karya Pramuka',
        'waktu' => 'A : 13-15 Juni 2026, B. 19-22 Juni 2026, C. 20-24 Juni 2026, D. 21 - 25 Oktob...',
        'lokasi' => 'A. Sekretariat - Bandung, B. Buper Jatinagor, C. Sekretariat - Bandung, D. Buper Jatinangor, E. Buper Jatinangor',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Kegiatan A : Binawasa, Pusdiklatda, perwakilan tiap BIdang : 20 Orang, kegiat...',
        'nominal' => 49175000,
        'catatan_belanja' => 'Padanan Review: Bid. 4 (lama): D. Pengembangan Anggota Dewasa Saka',
      ),
      4 => 
      array (
        'nama_kegiatan' => 'E. Gelang Ajar Pembina Pramuka Pancawaluya Ngajatidiri',
        'waktu' => 'A : 13-15 Juni 2026, B. 19-22 Juni 2026, C. 20-24 Juni 2026, D. 21 - 25 Oktob...',
        'lokasi' => 'A. Sekretariat - Bandung, B. Buper Jatinagor, C. Sekretariat - Bandung, D. Buper Jatinangor, E. Buper Jatinangor',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Kegiatan A : Binawasa, Pusdiklatda, perwakilan tiap BIdang : 20 Orang, kegiat...',
        'nominal' => 50000000,
        'catatan_belanja' => 'Padanan Review: Bid. 4 (lama): E. Gelang Ajar Pembina Pramuka',
      ),
    ),
  ),
  6 => 
  array (
    'kode' => 'NPHD-VI-KERJASAMA-DAN-KEM',
    'bidang_kode' => 'KERMA',
    'nama_program' => 'VI. KERJASAMA DAN KEMITRAAN',
    'latar_belakang' => 'Program kerja Bidang Kerjasama dan Kemitraan bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Sekretaris Bidang/Kak Embun Pragnyamartha',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Program Evaluasi dan Peningkatan Kerjasama',
        'waktu' => '1. Oktober Minggu ke 3 ||| 2. 1 Juni s.d. 30 Juni ||| 3. Juni dan Juli (Menye...',
        'lokasi' => '1. Bogor ||| 2. Kwarda Jabar ||| 3. Tersebar se Jawa Barat',
        'wilayah' => 'Kabupaten Bogor',
        'peserta' => '1. Mitra Kwarda Jabar sebanyak 60 Peserta ||| 2. Siswa kelas 12 Berprestasi P...',
        'nominal' => 67075000,
        'catatan_belanja' => 'Padanan Review: Bid. 5 (lama): 1. Evaluasi & Peningkatan Kerjasama (67,1jt)',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Program Kerjasama',
        'waktu' => '1. Oktober Minggu ke 3 ||| 2. 1 Juni s.d. 30 Juni ||| 3. Juni dan Juli (Menye...',
        'lokasi' => '1. Bogor ||| 2. Kwarda Jabar ||| 3. Tersebar se Jawa Barat',
        'wilayah' => 'Kabupaten Bogor',
        'peserta' => '1. Mitra Kwarda Jabar sebanyak 60 Peserta ||| 2. Siswa kelas 12 Berprestasi P...',
        'nominal' => 18975000,
        'catatan_belanja' => 'Padanan Review: Bid. 5 (lama): 2. Verifikasi Japres Pramuka',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Kegiatan Kerjasama Langsung',
        'waktu' => '1. Oktober Minggu ke 3 ||| 2. 1 Juni s.d. 30 Juni ||| 3. Juni dan Juli (Menye...',
        'lokasi' => '1. Bogor ||| 2. Kwarda Jabar ||| 3. Tersebar se Jawa Barat',
        'wilayah' => 'Kabupaten Bogor',
        'peserta' => '1. Mitra Kwarda Jabar sebanyak 60 Peserta ||| 2. Siswa kelas 12 Berprestasi P...',
        'nominal' => 13950000,
        'catatan_belanja' => 'Padanan Review: Bid. 5 (lama): 3. Penjajagan Mitra Baru (13,925jt)',
      ),
    ),
  ),
  7 => 
  array (
    'kode' => 'NPHD-VII-PENGABDIAN-MASYA',
    'bidang_kode' => 'ABDIMAS',
    'nama_program' => 'VII. PENGABDIAN MASYARAKAT',
    'latar_belakang' => 'Program kerja Bidang Pengabdian Masyarakat, Tanggap Bencana dan Lingkungan Hidup bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Sekretaris Bidang/ Anne Hermadianne Adnan, S.Sos., M.A.',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Program Bantuan Sosial Kemasyarakatan (Lele 184,621jt, Domba 287,4942jt, Ayam & Bibit Sayur/Buah 350,8337jt, Monitoring 50,6393jt)',
        'waktu' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) meilpu...',
        'lokasi' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) Kabupaten Bandung Barat, Kab Bandung, Kab Tasik, Kab Ciamis, Kab Bekasi, Kab Karawang, Kab Subang, Kab Cirebon, Kab Purwakarta dan Kab Indramayu, kota Banjar, Penyebaran Bibit Domba...',
        'wilayah' => 'Kabupaten Bandung Barat',
        'peserta' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) 110 Or...',
        'nominal' => 873588200,
        'catatan_belanja' => 'Padanan Review: Bid. 13 (lama): Program Bansos / GEMBBIRA (~890jt)',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Program Penguatan Aksi Pramuka Peduli (Baksos Terpadu 68,189jt, Lingkungan/GAUL 104,2119jt, Kesehatan 46,8777jt)',
        'waktu' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) meilpu...',
        'lokasi' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) Kabupaten Bandung Barat, Kab Bandung, Kab Tasik, Kab Ciamis, Kab Bekasi, Kab Karawang, Kab Subang, Kab Cirebon, Kab Purwakarta dan Kab Indramayu, kota Banjar, Penyebaran Bibit Domba...',
        'wilayah' => 'Kabupaten Bandung Barat',
        'peserta' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) 110 Or...',
        'nominal' => 219278600,
        'catatan_belanja' => 'Padanan Review: Bid. 13 (lama): Program Aksi Pramuka Peduli (~210jt)',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Program Tanggap Bencana Tahun 2026 (PRB, Sekolah Aman, Desa Siaga, Rescue Dasar, Pendataan, Pengadaan Rescue, Tanggap Darurat)',
        'waktu' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) meilpu...',
        'lokasi' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) Kabupaten Bandung Barat, Kab Bandung, Kab Tasik, Kab Ciamis, Kab Bekasi, Kab Karawang, Kab Subang, Kab Cirebon, Kab Purwakarta dan Kab Indramayu, kota Banjar, Penyebaran Bibit Domba...',
        'wilayah' => 'Kabupaten Bandung Barat',
        'peserta' => 'Kegiatan Gerakan Menanam dan Beternak bersama Insan Pramuka (GEMBBIRA) 110 Or...',
        'nominal' => 257133200,
        'catatan_belanja' => 'Padanan Review: Bid. 13 (lama): Program Tanggap Darurat / SIGAP (~250jt)',
      ),
    ),
  ),
  8 => 
  array (
    'kode' => 'NPHD-VIII-KEHUMASAN',
    'bidang_kode' => 'HUMASDIG',
    'nama_program' => 'VIII. KEHUMASAN',
    'latar_belakang' => 'Program kerja Bidang Kehumasan, Komunikasi dan Digital bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Irfan Paturohman (Andalan Komdigi/Kapusdatin)',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Membangun Citra Gerakan Pramuka (Pramuka Bicara 50jt, Pramuka Bercerita 50jt, Media Gathering 27,7jt, Press Release 24,375jt, Update Medsos 12,5jt, Alat Humas 37,5jt)',
        'waktu' => 'Media Gathering : Desember 2026, Release : situasional Agustus - Desember 202...',
        'lokasi' => 'Bandung, Wilayah di Jawa Barat yang membutuhkan pendampingan, Bandung, Bogor / Bandung, Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => '42 orang, Admin Medsos Kwarcab se-Jawa Barat, Perwakilan Kwarcab @3org + Kwar...',
        'nominal' => 202075000,
        'catatan_belanja' => 'Padanan Review: Bid. 6 (lama): Media Gathering, Update Medsos, Pramuka Bicara',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Penguatan Kehumasan Gerakan Pramuka Jawa Barat',
        'waktu' => 'Media Gathering : Desember 2026, Release : situasional Agustus - Desember 202...',
        'lokasi' => 'Bandung, Wilayah di Jawa Barat yang membutuhkan pendampingan, Bandung, Bogor / Bandung, Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => '42 orang, Admin Medsos Kwarcab se-Jawa Barat, Perwakilan Kwarcab @3org + Kwar...',
        'nominal' => 100007500,
        'catatan_belanja' => 'Padanan Review: Bid. 6 (lama): 3. Penguatan Kehumasan GP (50jt)',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Pusat Data dan Informasi / PUSDATIN (Upgrading Super Apps Coding & AI 50jt, Pendataan Anggota 46,3625jt)',
        'waktu' => 'Media Gathering : Desember 2026, Release : situasional Agustus - Desember 202...',
        'lokasi' => 'Bandung, Wilayah di Jawa Barat yang membutuhkan pendampingan, Bandung, Bogor / Bandung, Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => '42 orang, Admin Medsos Kwarcab se-Jawa Barat, Perwakilan Kwarcab @3org + Kwar...',
        'nominal' => 96362500,
        'catatan_belanja' => 'Padanan Review: Bid. 6 (lama): 5. Pendataan Anggota Pramuka (100jt)',
      ),
      3 => 
      array (
        'nama_kegiatan' => 'D. Satuan Kegiatan Keprotokolan (Peningkatan Kapasitas SDM Satgiat Protokol)',
        'waktu' => 'Media Gathering : Desember 2026, Release : situasional Agustus - Desember 202...',
        'lokasi' => 'Bandung, Wilayah di Jawa Barat yang membutuhkan pendampingan, Bandung, Bogor / Bandung, Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => '42 orang, Admin Medsos Kwarcab se-Jawa Barat, Perwakilan Kwarcab @3org + Kwar...',
        'nominal' => 51555000,
        'catatan_belanja' => 'Padanan Review: Baris terpisah di Review: Satgiat Keprotokolan',
      ),
    ),
  ),
  9 => 
  array (
    'kode' => 'NPHD-IX-SATUAN-KARYA-SATU',
    'bidang_kode' => 'SAKA',
    'nama_program' => 'IX. SATUAN KARYA, SATUAN KOMUNITAS DAN GUGUS DARMA',
    'latar_belakang' => 'Program kerja Bidang Satuan Karya Pramuka, Satuan Komunitas Pramuka dan Gugus Darma bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Wakil Ketua Bidang Saka Sako dan Gugus Darma/ Drs. M. Syachrul Koswara, MM',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Program Kelembagaan Satuan Karya Pramuka (Rakor & Bimtek Kesakaan)',
        'waktu' => 'Minggu ke IV bulan Juni 2026',
        'lokasi' => 'Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Pimpinan Saka/Sako/Gusdar tk. Jawa Barat 54 Orang. Andalan Urusan Sakoma Caba...',
        'nominal' => 49999500,
        'catatan_belanja' => 'Padanan Review: Bid. 7 (lama): Rakor & Bimtek Kesakaan (49,5jt)',
      ),
    ),
  ),
  10 => 
  array (
    'kode' => 'NPHD-X-MENTAL-DAN-SPIRITU',
    'bidang_kode' => 'MENSBUD',
    'nama_program' => 'X. MENTAL DAN SPIRITUAL',
    'latar_belakang' => 'Program kerja Bidang Mental Spiritual dan Budaya bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'DR. HJ. SRI NURHAYATI, M.SI./ WAKA BIDANG MENSPRIT DAN BUDAYA',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Pembelian Hewan Qurban (2 Sapi & 10 Domba + Operasional)',
        'waktu' => 'PENYEMBIHAN DARI TANGGAL 27 SD. 31 MEI 2026',
        'lokasi' => 'A. 2 EKOR SAPI 1. SEKRETARIAT KWARDA JAWA BARAT 2. BUMI PERKEMAHAN KIARA PAYUNG JATINANGOR B. 10 EKOR DOMBA 1. KWARCAB KAB GARUT 2. KWARCAB KAB PURWAKARTA 3. KWARCAB KAB. BOGOR 4. KWARCAB KAB. BANDUNG 5. KWARCAB KAB MAJALENGKA 6. KWARCAB KAB CIAMIS 7. ...',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'SASARAN MASYARAKAT KURANG MAMPU SECARA EKONOMI',
        'nominal' => 103500000,
        'catatan_belanja' => 'Padanan Review: Bid. 8 (lama): Semarak Idul Qurban (103,5jt)',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Peringatan Hari Besar Keagamaan',
        'waktu' => 'PENYEMBIHAN DARI TANGGAL 27 SD. 31 MEI 2026',
        'lokasi' => 'A. 2 EKOR SAPI 1. SEKRETARIAT KWARDA JAWA BARAT 2. BUMI PERKEMAHAN KIARA PAYUNG JATINANGOR B. 10 EKOR DOMBA 1. KWARCAB KAB GARUT 2. KWARCAB KAB PURWAKARTA 3. KWARCAB KAB. BOGOR 4. KWARCAB KAB. BANDUNG 5. KWARCAB KAB MAJALENGKA 6. KWARCAB KAB CIAMIS 7. ...',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'SASARAN MASYARAKAT KURANG MAMPU SECARA EKONOMI',
        'nominal' => 76500000,
        'catatan_belanja' => 'Padanan Review: Belum tercantum di Final Review lama',
      ),
    ),
  ),
  11 => 
  array (
    'kode' => 'NPHD-XI-WAWASAN-KEBANGSAA',
    'bidang_kode' => 'WASBANG',
    'nama_program' => 'XI. WAWASAN KEBANGSAAN DAN BELA NEGARA',
    'latar_belakang' => 'Program kerja Bidang Wawasan Kebangsaan dan Bela Negara bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Waka Wasbang dan BN',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'Patriot Pancawaluya (Persiapan, Rakor Kwarcab/KCD, Pelaksanaan, Evaluasi)',
        'waktu' => 'Menyesuaikan dengan jadwal Bidang Abdimas terkait RTL hidroponik suporting pe...',
        'lokasi' => 'Bumi perkemahan H.Mashudi jatinangor',
        'wilayah' => 'Kabupaten Sumedang',
        'peserta' => '81 orang ( per Kwarcab 3 org)',
        'nominal' => 100000000,
        'catatan_belanja' => 'Padanan Review: Bid. 9 (lama): Patriot Pancawaluya',
      ),
    ),
  ),
  12 => 
  array (
    'kode' => 'NPHD-XII-SARANA-DAN-PRASA',
    'bidang_kode' => 'SARPRAS',
    'nama_program' => 'XII. SARANA DAN PRASARANA',
    'latar_belakang' => 'Program kerja Bidang Aset dan Sarana Prasarana bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Waka Bidang Aset / H. Asep Supriatna, S.IP, S.AN, MM',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Program Pengadaan Sarana Prasarana (Pengamanan Aset)',
        'waktu' => 'A. Program Pengamanan Aset : TW 3 - TW 4 (Juli-Desember) B. Program Pengadaan...',
        'lokasi' => 'Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan Kwarda, Staff, dan Stakeholder Kwarda Jabar',
        'nominal' => 18000000,
        'catatan_belanja' => 'Padanan Review: Bid. 10 (lama): A. Program Pengamanan Aset (18jt)',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Pengadaan Alat Kerja Kantor (Laptop & Smartphone)',
        'waktu' => 'A. Program Pengamanan Aset : TW 3 - TW 4 (Juli-Desember) B. Program Pengadaan...',
        'lokasi' => 'Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan Kwarda, Staff, dan Stakeholder Kwarda Jabar',
        'nominal' => 23500000,
        'catatan_belanja' => 'Padanan Review: Bid. 10 (lama): B. Pengadaan Sarana (Laptop & HP)',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Pengadaan Perlengkapan Digital dan Audio (Lensa, Sound System, Hardisk)',
        'waktu' => 'A. Program Pengamanan Aset : TW 3 - TW 4 (Juli-Desember) B. Program Pengadaan...',
        'lokasi' => 'Bandung',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan Kwarda, Staff, dan Stakeholder Kwarda Jabar',
        'nominal' => 8500000,
        'catatan_belanja' => 'Padanan Review: Bid. 10 (lama): B. Pengadaan Sarana (Lensa, Sound, HDD)',
      ),
    ),
  ),
  13 => 
  array (
    'kode' => 'NPHD-XIII-ASET-DAN-USAHA',
    'bidang_kode' => 'EKOKRAF',
    'nama_program' => 'XIII. ASET DAN USAHA',
    'latar_belakang' => 'Program kerja Bidang Kewirausahaan, Koperasi dan Ekonomi Kreatif bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => '1. Program Peningkatan Usaha Kwartir ( Pengembangan Ekosistem Ekonomi Digital Di Lingkungan Kwarda Jawa Barat ) = Andalan Pengelolaan dan Pengembangan Kewirausahaan = Uum Umuludin 2. Pelaksanaan program kerja : Pelatihan Calon Pengrusus Koperasi dan Pe...',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Program Peningkatan Usaha Kwartir',
        'waktu' => '1. Kegiatan Program Peningkatan Usaha Kwartir = 38.777.000. 2. Kegiatan Pelat...',
        'lokasi' => '1. Kegiatan Program Peningkatan Usaha Kwartir = 10 September 2026. 2. Kegiatan Pelatihan Calon Pengurus Koprasi dan Pembentukan Koprasi di Kwartir Cabang Se-Jawa Barat = 12 November 2026',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'A. Kegiatan Program Peningkatan Usaha Kwartir = 1. Anggota Pramuka Jawa Barat...',
        'nominal' => 38777000,
        'catatan_belanja' => 'Padanan Review: Bid. 11 (lama): 1. Peningkatan Usaha Kwartir',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Pelatihan Calon Pengurus Koperasi dan Pembentukan Koperasi di Kwarcab se-Jawa Barat',
        'waktu' => '1. Kegiatan Program Peningkatan Usaha Kwartir = 38.777.000. 2. Kegiatan Pelat...',
        'lokasi' => '1. Kegiatan Program Peningkatan Usaha Kwartir = 10 September 2026. 2. Kegiatan Pelatihan Calon Pengurus Koprasi dan Pembentukan Koprasi di Kwartir Cabang Se-Jawa Barat = 12 November 2026',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'A. Kegiatan Program Peningkatan Usaha Kwartir = 1. Anggota Pramuka Jawa Barat...',
        'nominal' => 41223000,
        'catatan_belanja' => 'Padanan Review: Bid. 11 (lama): 2. Pelatihan & Pembentukan Koperasi',
      ),
    ),
  ),
  14 => 
  array (
    'kode' => 'NPHD-XIV-KESEKRETARIATAN',
    'bidang_kode' => 'ORG',
    'nama_program' => 'XIV. KESEKRETARIATAN',
    'latar_belakang' => 'Program kerja Sekretariat & Keuangan (Unsur Sekretaris & Bendahara) bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Sekretaris Kwarda',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Kerumahtanggaan',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 131800000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 1. Kerumahtanggaan',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Penunjang Operasional Kantor (ATK, Piala/Cinderamata, Perlengkapan)',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 43837744,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 2. Penunjang Operasional Kantor',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Perjalanan Dinas',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 231795000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 3. Perjalanan Dinas Non Kegiatan',
      ),
      3 => 
      array (
        'nama_kegiatan' => 'D. Makan dan Minum',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 86982500,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 4. Makan Minum Non Kegiatan',
      ),
      4 => 
      array (
        'nama_kegiatan' => 'E. Pajak Kendaraan dan PBB',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 72983000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 5. Pajak Kendaraan dan PBB',
      ),
      5 => 
      array (
        'nama_kegiatan' => 'F. Pemeliharaan Kendaraan',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 58000000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 6. Pemeliharaan Kendaraan (54jt)',
      ),
    ),
  ),
  15 => 
  array (
    'kode' => 'NPHD-XV-KEUANGAN',
    'bidang_kode' => 'ORG',
    'nama_program' => 'XV. KEUANGAN',
    'latar_belakang' => 'Program kerja Sekretariat & Keuangan (Unsur Sekretaris & Bendahara) bersumber dari NPHD Tahun Anggaran 2026 (Sinkronisasi SK 222/2025).',
    'penanggung_jawab' => 'Sekretaris Kwarda',
    'kegiatans' => 
    array (
      0 => 
      array (
        'nama_kegiatan' => 'A. Gaji Karyawan / Staf Kwarda',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 320880000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 7. Gaji Karyawan',
      ),
      1 => 
      array (
        'nama_kegiatan' => 'B. Tunjangan Karyawan / Staf Kwarda',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 83724956,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 8. Tunjangan Karyawan',
      ),
      2 => 
      array (
        'nama_kegiatan' => 'C. Pemeriksaan Lembaga Pemeriksa Keuangan (LPK) Kwarda',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 40000000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 9. LPK',
      ),
      3 => 
      array (
        'nama_kegiatan' => 'D. Audit Eksternal (KAP)',
        'waktu' => 'Januari - Desember',
        'lokasi' => 'Sekretariat Kwarda',
        'wilayah' => 'Kota Bandung',
        'peserta' => 'Andalan/ Pengurus, Pengurus BKOP, Staf, Kwarcab dan lainnya',
        'nominal' => 40000000,
        'catatan_belanja' => 'Padanan Review: Bid. 12 (lama): 10. Audit Eksternal (KAP)',
      ),
    ),
  ),
);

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