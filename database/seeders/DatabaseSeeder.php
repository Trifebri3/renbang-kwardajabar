<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Tri (Super Admin)',
                'email' => 'tri@kwardajabar.id',
                'role' => UserRole::SuperAdmin,
            ],
            [
                'name' => 'Admin Renbang',
                'email' => 'renbang@kwardajabar.id',
                'role' => UserRole::Admin,
            ],
            [
                'name' => 'Akun Bidang',
                'email' => 'bidang@kwardajabar.id',
                'role' => UserRole::Bidang,
            ],
            [
                'name' => 'Akun Pimpinan',
                'email' => 'pimpinan@kwardajabar.id',
                'role' => UserRole::Pimpinan,
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
        }

        // Pastikan Periode aktif dibuat terlebih dahulu agar Bidang menempel ke Periode
        $periode = Periode::updateOrCreate(
            ['nama' => 'Masa Bakti 2025–2030'],
            [
                'tahun_mulai' => 2025,
                'tahun_selesai' => 2030,
                'ketua_kwarda' => 'Dr. Drs. H. Herman Suryatman, M.Si.',
                'sk_nomor' => 'SK Kwarnas Nomor 222 Tahun 2025',
                'keterangan' => 'Periode Kepengurusan Kwartir Daerah Gerakan Pramuka Jawa Barat Masa Bakti 2025–2030.',
                'is_active' => true,
            ],
        );

        // 13 Bidang Resmi sesuai SK Kwarnas No. 222 Tahun 2025 (Masa Bakti 2025-2030)
        $bidangs = [
            [
                'kode' => 'ORG',
                'nama' => 'Bidang Organisasi dan Kelembagaan',
                'singkatan' => 'Orgakum & Kelembagaan',
                'waka_bidang' => 'H. Baim Setiawan, S.Ag., M.Si.',
                'penanggung_jawab' => 'Yudi Kuncoro AP., M.M.',
                'email' => 'organisasi@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Penataan dan Inovasi Organisasi, Penataan Kelembagaan, Wilayah 1–5 (Pakuan Pajajaran, Purwasukasi, Ciayumajakuning, Priangan Timur, Bandung Raya & Sumedang), serta Puslitbangda.',
                'warna' => 'slate',
                'is_active' => true,
            ],
            [
                'kode' => 'RENBANG',
                'nama' => 'Bidang Perencanaan dan Pengembangan',
                'singkatan' => 'Renbang',
                'waka_bidang' => 'Dr. H. Dedi Supandi, S.STP, M.Si',
                'penanggung_jawab' => 'Diah Restu Susanti, S.Pd., M.Pd., Ed.D.',
                'email' => 'renbang@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Perencanaan dan Kajian Program, serta Evaluasi Pelaksanaan Program Kwartir Daerah Gerakan Pramuka Jawa Barat.',
                'warna' => 'teal',
                'is_active' => true,
            ],
            [
                'kode' => 'ADVOKUM',
                'nama' => 'Bidang Advokasi dan Bantuan Hukum',
                'singkatan' => 'Advokum',
                'waka_bidang' => 'Dr. Joni Martiyus Sikumbang, S.H., M.H.',
                'penanggung_jawab' => 'Aiptu Yadi Supriadinata',
                'email' => 'advokasi@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Kajian dan Pengembangan Regulasi, Pelayanan Advokasi, dan Bantuan Hukum.',
                'warna' => 'slate',
                'is_active' => true,
            ],
            [
                'kode' => 'BINAMUDA',
                'nama' => 'Bidang Pembinaan Anggota Muda',
                'singkatan' => 'Binamuda',
                'waka_bidang' => 'H.R. Yana Suyatna, S.Ip., M.Si.',
                'penanggung_jawab' => 'Dr. Deden Saepul Hidayat, S.Pd., M.Pd.',
                'email' => 'binamuda@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pembinaan Peserta Didik Putera, Puteri, Berkebutuhan Khusus, Pengembangan Scouting Skill dan Pramuka Prestasi, serta Dewan Kerja Daerah (DKD).',
                'warna' => 'amber',
                'is_active' => true,
            ],
            [
                'kode' => 'BINAWASA',
                'nama' => 'Bidang Pembinaan Anggota Dewasa',
                'singkatan' => 'Binawasa',
                'waka_bidang' => 'Dr. H. Purwanto, M.Pd.',
                'penanggung_jawab' => 'Tri Kurniati, M.M.Pd.',
                'email' => 'binawasa@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pembinaan dan Pengembangan Sumber Daya Anggota Dewasa Putera & Puteri, serta Pusdiklatda.',
                'warna' => 'sky',
                'is_active' => true,
            ],
            [
                'kode' => 'KERMA',
                'nama' => 'Bidang Kerjasama dan Kemitraan',
                'singkatan' => 'Kerma',
                'waka_bidang' => 'Ir. Prasetyawati, M.M.',
                'penanggung_jawab' => 'Drs. H. Embun Pragnyamartha, M.M.',
                'email' => 'kerjasama@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Penguatan dan Kerjasama Kelembagaan, serta Pemberdayaan dan Tindak Lanjut Kemitraan.',
                'warna' => 'teal',
                'is_active' => true,
            ],
            [
                'kode' => 'ABDIMAS',
                'nama' => 'Bidang Pengabdian Masyarakat, Tanggap Bencana dan Lingkungan Hidup',
                'singkatan' => 'Abdimasgana & LH',
                'waka_bidang' => 'Drs. H. Wahyu Wibisono, M.Si.',
                'penanggung_jawab' => 'Anne Hermadianne Adnan, S.Sos., M.A.',
                'email' => 'abdimas@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pengabdian Masyarakat, Pencegahan dan Pengendalian Operasi Kebencanaan, Penerapan dan Pengelolaan Lingkungan Hidup, serta Jabar Scout Rescue.',
                'warna' => 'emerald',
                'is_active' => true,
            ],
            [
                'kode' => 'HUMASDIG',
                'nama' => 'Bidang Kehumasan, Komunikasi dan Digital',
                'singkatan' => 'Huminfo & Digital',
                'waka_bidang' => 'Dr. Drs. H. R. Iip Hidajat, M.Pd.',
                'penanggung_jawab' => 'Teguh Gusmantaram M.Kom.',
                'email' => 'humas@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pengembangan Informasi Kehumasan dan Hubungan Media, Inovasi Teknologi Informasi dan Digitalisasi, Pusat Data dan Informasi, serta Protokol.',
                'warna' => 'sky',
                'is_active' => true,
            ],
            [
                'kode' => 'SAKA',
                'nama' => 'Bidang Satuan Karya Pramuka, Satuan Komunitas Pramuka dan Gugus Darma',
                'singkatan' => 'Saka, Sako & Gudarma',
                'waka_bidang' => 'Drs. H. M. Syachrul Koswara, M.M.',
                'penanggung_jawab' => 'Acep Agus Janzani, S.Ag.',
                'email' => 'saka@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pembinaan Satuan Karya Pramuka (Saka), Satuan Komunitas Pramuka (Sako), Gugus Darma, dan Kepramukaan di Lembaga Permasyarakatan.',
                'warna' => 'emerald',
                'is_active' => true,
            ],
            [
                'kode' => 'MENSBUD',
                'nama' => 'Bidang Mental Spiritual dan Budaya',
                'singkatan' => 'Mensbud',
                'waka_bidang' => 'Dr. Hj. Sri Nurhayati, M.SI.',
                'penanggung_jawab' => 'Dr. H. Cece Hidayat.',
                'email' => 'mensbud@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pembinaan Keimanan dan Ketaqwaan, Pembinaan Mental, Kepribadian dan Karakter, serta Olahraga dan Seni Budaya.',
                'warna' => 'amber',
                'is_active' => true,
            ],
            [
                'kode' => 'WASBANG',
                'nama' => 'Bidang Wawasan Kebangsaan dan Bela Negara',
                'singkatan' => 'Wasbang & Belneg',
                'waka_bidang' => 'Ahmad Bajuri, S.E., M.M.',
                'penanggung_jawab' => 'Eka Novianto, M.Pd.',
                'email' => 'wasbang@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pembinaan Cinta Tanah Air, Nilai Kebangsaan dan Patriot, serta Penguatan Pendidikan Bela Negara.',
                'warna' => 'rose',
                'is_active' => true,
            ],
            [
                'kode' => 'SARPRAS',
                'nama' => 'Bidang Aset dan Sarana Prasarana',
                'singkatan' => 'Aset & Sarpras',
                'waka_bidang' => 'Asep Supriatna, S.IP., S.AN., M.M.',
                'penanggung_jawab' => 'H. Aris Dwi Subiantoro, S.Hut., M.Sc.',
                'email' => 'sarpras@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Perencanaan Sarana Prasarana dan Aset, Pengelolaan dan Pengembangan Sarana Prasarana dan Aset, serta Badan Usaha Kwartir.',
                'warna' => 'slate',
                'is_active' => true,
            ],
            [
                'kode' => 'EKOKRAF',
                'nama' => 'Bidang Kewirausahaan, Koperasi dan Ekonomi Kreatif',
                'singkatan' => 'Kewirausahaan & Ekokraf',
                'waka_bidang' => 'Budi Kurnia, S.Ag., M.M.',
                'penanggung_jawab' => 'Dedeh Fahriah, S.E., M.M.',
                'email' => 'ekokraf@kwardajabar.id',
                'telepon' => null,
                'deskripsi' => 'Pengelolaan dan Pengembangan Kewirausahaan, serta Pengelolaan dan Pengembangan Koperasi dan Ekonomi Kreatif.',
                'warna' => 'amber',
                'is_active' => true,
            ],
        ];

        Bidang::where('periode_id', $periode->id)
            ->whereNotIn('kode', array_column($bidangs, 'kode'))
            ->delete();

        foreach ($bidangs as $bidang) {
            Bidang::updateOrCreate(
                ['periode_id' => $periode->id, 'kode' => $bidang['kode']],
                $bidang,
            );
        }

        // Seed seluruh Sub-Bidang & Tim real dari SK Kwarnas No. 222 Tahun 2025 untuk semua 13 Bidang
        $this->call(Sk222BidangSeeder::class);

        // Seed data final NPHD Tahun Anggaran 2026 (Rp 5.000.000.000)
        $this->call(Nphd2026Seeder::class);

        // Seed Formulir & 8 Respon Resmi Kwarcab Se-Jawa Barat Tahun 2026
        $this->call(KwarcabForm2026Seeder::class);

        // Renstra 2025-2030 (Acuan Resmi Periode Masa Bakti 2025-2030)
        $periode->renstra()->updateOrCreate(
            ['periode_id' => $periode->id],
            [
                'judul' => 'Rencana Strategis Gerakan Pramuka Jawa Barat Masa Bakti 2025–2030',
                'visi' => 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa',
                'tagline' => 'Cageur • Bageur • Bener • Pinter • Singer',
                'misi' => [
                    [
                        'kode' => 'MISI 1',
                        'judul' => 'KARAKTER',
                        'deskripsi' => 'Menginternalisasikan Tri Satya dan Dasa Darma yang selaras dengan nilai kearifan lokal budaya Sunda dalam seluruh proses pembinaan kepramukaan.',
                    ],
                    [
                        'kode' => 'MISI 2',
                        'judul' => 'KELEMBAGAAN',
                        'deskripsi' => 'Memperkuat kelembagaan dan tata kelola Gerakan Pramuka dari tingkat Kwarda hingga Kwarcab, Kwarran, Gugus Depan, Saka, Sako, dan Gugus Darma.',
                    ],
                    [
                        'kode' => 'MISI 3',
                        'judul' => 'SDM',
                        'deskripsi' => 'Membangun sumber daya manusia Pramuka yang berkarakter Pancawaluya, berdaya saing, berwawasan kebangsaan, dan adaptif terhadap perkembangan zaman.',
                    ],
                    [
                        'kode' => 'MISI 4',
                        'judul' => 'INOVASI',
                        'deskripsi' => 'Mengembangkan kreativitas dan inovasi kepramukaan melalui pembaruan metode pembinaan, pelatihan, komunikasi, dan pemanfaatan teknologi digital.',
                    ],
                ],
                'tujuan' => [
                    'Terwujudnya anggota Pramuka yang berkarakter Pancawaluya, berintegritas, mandiri, dan mengamalkan Kode Kehormatan.',
                    'Meningkatnya kualitas pendidikan kepramukaan, kecakapan anggota muda, dan kompetensi anggota dewasa.',
                    'Meningkatnya kapasitas dan kualitas kelembagaan seluruh tingkatan organisasi.',
                    'Meningkatnya peran dan kontribusi Pramuka dalam pengabdian masyarakat, penanggulangan bencana, pelestarian lingkungan, dan pemberdayaan.',
                    'Terwujudnya organisasi yang inovatif, adaptif, mandiri, bermitra, dan akuntabel.',
                ],
                'sasaran_strategis' => [
                    [
                        'kode' => 'SS-1',
                        'judul' => 'Karakter Pancawaluya',
                        'pilar' => 'Pilar 1: Pendidikan & Karakter',
                        'deskripsi' => 'Karakter Pancawaluya (Cageur, Bageur, Bener, Pinter, Singer) berlandaskan Tri Satya, Dasa Darma, Pancasila, dan kearifan lokal.',
                        'iku' => '% anggota dengan peningkatan penerapan nilai Pancawaluya',
                        'sumber_data' => 'Persentase / data asesmen dan laporan pembinaan',
                    ],
                    [
                        'kode' => 'SS-2',
                        'judul' => 'Kualitas Pendidikan & SDM',
                        'pilar' => 'Pilar 1: Pendidikan & Karakter',
                        'deskripsi' => 'Kualitas pendidikan kepramukaan serta kompetensi anggota muda dan anggota dewasa.',
                        'iku' => 'Jumlah anggota muda dan dewasa lulus diklat; % tenaga pendidik memenuhi standar',
                        'sumber_data' => 'Jumlah/persentase; data Pusdiklat dan sertifikat',
                    ],
                    [
                        'kode' => 'SS-3',
                        'judul' => 'Kapasitas Kelembagaan',
                        'pilar' => 'Pilar 2: Kelembagaan & Tata Kelola',
                        'deskripsi' => 'Kapasitas kelembagaan dan kualitas tata kelola Kwarda hingga satuan.',
                        'iku' => '% Gudep terakreditasi; % Kwarcab lapor lengkap dan tepat waktu',
                        'sumber_data' => 'Persentase/jumlah; data kelembagaan dan akreditasi',
                    ],
                    [
                        'kode' => 'SS-4',
                        'judul' => 'Pengabdian & Kebencanaan',
                        'pilar' => 'Pilar 3: Pengabdian & Lingkungan',
                        'deskripsi' => 'Kontribusi dalam pengabdian masyarakat, kebencanaan, lingkungan, dan pemberdayaan.',
                        'iku' => 'Jumlah relawan terlatih dan aktif; jumlah program pengabdian terverifikasi',
                        'sumber_data' => 'Jumlah; laporan kegiatan dan penerima manfaat',
                    ],
                    [
                        'kode' => 'SS-5',
                        'judul' => 'Kemandirian & Digitalisasi',
                        'pilar' => 'Pilar 4: Digital, Inovasi & Kemitraan',
                        'deskripsi' => 'Kemandirian, inovasi, kemitraan, transformasi digital, dan akuntabilitas.',
                        'iku' => '% data anggota tervalidasi; jumlah kemitraan aktif; % ketepatan laporan dan tindak lanjut evaluasi',
                        'sumber_data' => 'Persentase; Pusdatin, laporan bidang, audit dan monitoring',
                    ],
                ],
                'isu_strategis' => [
                    'Penguatan karakter Pancawaluya dan jati diri anggota.',
                    'Peningkatan kualitas dan pemerataan kompetensi SDM kepramukaan.',
                    'Penguatan tata kelola dan kemandirian kelembagaan.',
                    'Peningkatan pengabdian masyarakat, kebencanaan, dan lingkungan hidup.',
                    'Penguatan kemitraan dan kemandirian ekonomi organisasi.',
                    'Transformasi digital, integrasi data, dan komunikasi publik.',
                    'Peningkatan akuntabilitas program, keuangan, dan pengelolaan aset.',
                ],
                'pilar_strategi' => [
                    [
                        'nomor' => 1,
                        'judul' => 'PENDIDIKAN & KARAKTER',
                        'deskripsi' => 'Pendidikan kepramukaan dan pembentukan karakter Pancawaluya.',
                    ],
                    [
                        'nomor' => 2,
                        'judul' => 'KELEMBAGAAN & TATA KELOLA',
                        'deskripsi' => 'Penguatan kelembagaan, tata kelola, mutu Gudep, dan kapasitas organisasi.',
                    ],
                    [
                        'nomor' => 3,
                        'judul' => 'PENGABDIAN & LINGKUNGAN',
                        'deskripsi' => 'Pengabdian masyarakat, kepedulian sosial, tanggap bencana, dan lingkungan hidup.',
                    ],
                    [
                        'nomor' => 4,
                        'judul' => 'DIGITAL, INOVASI & KEMANDIRIAN',
                        'deskripsi' => 'Transformasi digital, inovasi, kemitraan, dan kemandirian organisasi.',
                    ],
                ],
                'roadmap_data' => [
                    'baseline' => [
                        'kwarcab' => 27,
                        'bidang' => 13,
                        'anggota_terdata' => '5.398.069',
                        'catatan_anggota' => 'Rakor Pusdatin, 25 Okt 2026 (dalam penyelarasan data resmi tervalidasi)',
                        'unsur_pendukung' => ['Puslitbangda', 'Pusdiklatda', 'DKD', 'Jabar Scout Rescue', 'Pusdatin', 'Satuan Protokol', 'Badan Usaha Kwartir'],
                        'catatan_dokumen' => 'Target tahunan 2028–2030 & pagu indikatif ditetapkan setelah baseline bidang dan 27 Kwarcab terkumpul. Matriks 5.2 baris 6 perlu verifikasi penyusun.',
                    ],
                    'penahapan' => [
                        [
                            'fase' => 'Fase 1 · Fondasi',
                            'periode' => '2025–2026',
                            'fokus' => 'Kepengurusan SK Kwarnas 222/2025, review program, pendataan anggota (AyoPramuka), dan penetapan baseline.',
                        ],
                        [
                            'fase' => 'Fase 2 · Percepatan',
                            'periode' => '2027',
                            'fokus' => 'Program prioritas 2027, Koperasi Kwarcab (Sep–Nov), Pusdatin (Jul–Okt), target opini audit WTP, dan Jambore Dunia Polandia.',
                        ],
                        [
                            'fase' => 'Fase 3 · Penguatan',
                            'periode' => '2028–2029',
                            'fokus' => 'Percepatan akreditasi Gudep, pemerataan SDM pembina/pelatih, perluasan kemitraan, dan sinkronisasi Renstra Nasional 2029–2034.',
                        ],
                        [
                            'fase' => 'Fase 4 · Evaluasi & Serah Terima',
                            'periode' => '2030',
                            'fokus' => 'Evaluasi akhir capaian Renstra vs realisasi, laporan pertanggungjawaban masa bakti, dan bahan Renstra periode berikutnya.',
                        ],
                    ],
                    'program_prioritas_2027' => [
                        ['sasaran' => 'SS-1', 'program' => 'Pendidikan Patriot Pancawaluya, Ngajati Diri, Kemah Bela Negara', 'jadwal' => 'Semester I/II 2027 (target menunggu baseline)'],
                        ['sasaran' => 'SS-2', 'program' => 'KPDK (Kursus Pengelola Dewan Kerja)', 'jadwal' => 'Target: 81 pengurus Dewan Kerja'],
                        ['sasaran' => 'SS-2', 'program' => 'PPIM (Pelatihan Pengelola Informasi Muda)', 'jadwal' => 'Target: Minimal 108 kader'],
                        ['sasaran' => 'SS-2', 'program' => 'Sidparda, Gelang Ajar & Penyegaran Pelatih, Kursus Pamong Saka, Bimbel Beasiswa Garuda Sarjana', 'jadwal' => 'Sesuai jadwal 2027'],
                        ['sasaran' => 'SS-3', 'program' => 'Rakerda, Evaluasi Renstra, Percepatan Akreditasi Gudep, Penguatan Pusdiklatda/Puslitbangda/Saka/Sako', 'jadwal' => 'Sesuai jadwal 2027'],
                        ['sasaran' => 'SS-4', 'program' => 'Pramuka SIGAP / Jabar Scout Rescue', 'jadwal' => 'Relawan terlatih (target menunggu baseline)'],
                        ['sasaran' => 'SS-4', 'program' => 'GEMBBIRA (lele, domba, hortikultura, ayam)', 'jadwal' => '27 Kab/Kota · Monitoring 3x setahun'],
                        ['sasaran' => 'SS-4', 'program' => 'GAUL dan Pramuka Peduli', 'jadwal' => 'Se-Jawa Barat'],
                        ['sasaran' => 'SS-5', 'program' => 'Koperasi Kwarcab', 'jadwal' => '27 Kwarcab · Sep–Nov 2027'],
                        ['sasaran' => 'SS-5', 'program' => 'Pusdatin dan Humas Digital', 'jadwal' => 'Jul–Okt 2027'],
                        ['sasaran' => 'SS-5', 'program' => 'Inventarisasi Aset & Audit Eksternal', 'jadwal' => 'Berkala · Target opini WTP dari KAP'],
                    ],
                    'agenda_kwarnas_2027' => [
                        ['nama' => 'Jambore Dunia ke-26 (Gdansk, Polandia)', 'jadwal' => '30 Jul – 8 Agu 2027', 'sifat' => 'Mandatoris (SE Kwarnas 0055-00-J: 2 peserta/Kwarda)'],
                        ['nama' => 'LT-V Penggalang & Pitaran Pelatih', 'jadwal' => 'Tahun 2027', 'sifat' => 'Mandatoris Kwarnas'],
                        ['nama' => 'Rakernas, Hari Pramuka ke-66 & Sosialisasi Postur 2045', 'jadwal' => 'Tahun 2027', 'sifat' => 'Agenda Nasional'],
                        ['nama' => 'Penyusunan Renstra Gerakan Pramuka 2029–2034', 'jadwal' => 'Sinkronisasi 2028–2029', 'sifat' => 'Pemicu Penyesuaian Renstra Kwarda'],
                    ],
                    'kontrol_monev' => [
                        'rumus' => 'Capaian = (Realisasi ÷ Target) × 100%',
                        'frekuensi' => 'Evaluasi minimal 2x setahun (tengah dan akhir tahun), dilaporkan di Rakerda.',
                        'alur' => 'Laporan Kegiatan → Rekap → Verifikasi → Evaluasi → Tindak Lanjut',
                    ],
                ],
            ],
        );
    }
}
