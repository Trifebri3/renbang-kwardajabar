<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Bidang;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\Seeder;

class Sk222BidangSeeder extends Seeder
{
    public function run(): void
    {
        $periode = Periode::query()->where('nama', 'Masa Bakti 2025–2030')->first();

        if (! $periode) {
            return;
        }

        $structures = [
            'ORG' => [
                ['kode' => 'a', 'nama' => 'Penataan dan Inovasi Organisasi', 'members' => [
                    ['nama' => 'Drs. Hari Radianto, M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Tatan Munandar, S.Pd., M.M.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Penataan Kelembagaan', 'members' => [
                    ['nama' => 'Yoyo Yahya, S.H.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Drs. Eri Kustiaman, M.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Wilayah 1 Pakuan Pajajaran', 'members' => [
                    ['nama' => 'Agus Ridhallah, S.H., M.H., M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah I Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah II Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah V Prov. Jabar', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'd', 'nama' => 'Wilayah 2 Purwasukasi', 'members' => [
                    ['nama' => 'H. Aep Syaepuloh, S.E.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah III Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah IV Prov. Jabar', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'e', 'nama' => 'Wilayah 3 Ciayumajakuning', 'members' => [
                    ['nama' => 'Drs. H. Eman Suherman, M.M.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah IX Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah X Prov. Jabar', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'f', 'nama' => 'Wilayah 4 Priangan Timur', 'members' => [
                    ['nama' => 'H. Usep Ependi, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah XI Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah XII Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah XIII Prov. Jabar', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'g', 'nama' => 'Wilayah 5 Bandung Raya dan Sumedang', 'members' => [
                    ['nama' => 'Drs. Heri Hernawan.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah VI Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah VII Prov. Jabar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kepala Cabang Dinas Pendidikan Wilayah VIII Prov. Jabar', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'h', 'nama' => 'Puslitbangda (Ex-Officio)', 'members' => [
                    ['nama' => 'H. Yomanius Untung, S.Pd.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Kepala Puslitbangda'],
                    ['nama' => 'Hj. Siti Muntamah, S.AP.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Wakil Kepala Puslitbangda'],
                ]],
            ],
            'RENBANG' => [
                ['kode' => 'a', 'nama' => 'Perencanaan dan Kajian Program', 'members' => [
                    ['nama' => 'Dr. Azis Zulficar Aly Yusca, S.STP., M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ane Carolina, S.Si., M.Eng.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Anno Suyatno, S.Pd., M.M.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Evaluasi Pelaksanaan Program', 'members' => [
                    ['nama' => 'Drs. Ade Afriandi, M.T.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Angga Nugraha, S.STP., M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Nina Shaqina', 'jabatan' => 'Andalan'],
                ]],
            ],
            'ADVOKUM' => [
                ['kode' => 'a', 'nama' => 'Kajian dan Pengembangan Regulasi', 'members' => [
                    ['nama' => 'Prof. Dr. Cecep Darmawan, S.H., S.I.P., S.A.P., S.Pd., M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ade Supriadi', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pelayanan Advokasi', 'members' => [
                    ['nama' => 'Billy Adam Fisher, S.H., M.H.', 'jabatan' => 'Andalan'],
                    ['nama' => 'AKP Rina Lestari, S.E.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Yogi Gautama Jaelani, S.H., M.T.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Bantuan Hukum', 'members' => [
                    ['nama' => 'Dr. Cece Suryana, S.H., M.M.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Bima Bramasta', 'jabatan' => 'Andalan'],
                    ['nama' => 'Arif Nadjemudin, S.H., M.Hum.', 'jabatan' => 'Andalan'],
                ]],
            ],
            'BINAMUDA' => [
                ['kode' => 'a', 'nama' => 'Pembinaan Peserta Didik Putera', 'members' => [
                    ['nama' => 'Fdj. Indra Kurniawan, S.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dadi Barkah', 'jabatan' => 'Andalan'],
                    ['nama' => 'Asep Sudarso, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pembinaan Peserta Didik Puteri', 'members' => [
                    ['nama' => 'Dian Anggraeni, S.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dra. Hj. Roery Veri Soesapti', 'jabatan' => 'Andalan'],
                    ['nama' => 'Aristanti Setiawati, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Pembinaan Peserta Didik Berkebutuhan Khusus', 'members' => [
                    ['nama' => 'Agus Muharam, S.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Hayat Nur Isnaini Juniarti, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'd', 'nama' => 'Pengembangan Scouting Skill dan Pramuka Prestasi', 'members' => [
                    ['nama' => 'Nenden Tatin Maryati, S.STP., M.A.B', 'jabatan' => 'Andalan'],
                    ['nama' => 'H. Sujatmiko Huda', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dede Yusuf S.Kom', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'e', 'nama' => 'Dewan Kerja Daerah (Ex-Officio)', 'members' => [
                    ['nama' => 'Bahari Hidayat', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Ketua DKD'],
                    ['nama' => 'Melati Fitria', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Wakil Ketua DKD'],
                ]],
            ],
            'BINAWASA' => [
                ['kode' => 'a', 'nama' => 'Pembinaan dan Pengembangan SDM Anggota Dewasa Putera', 'members' => [
                    ['nama' => 'Asrul Roza', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dr. Firman Oktora, S.Si., M.Pd., M.Kom.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Kusnaedi, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pembinaan dan Pengembangan SDM Anggota Dewasa Puteri', 'members' => [
                    ['nama' => 'Dr. Yuliana, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Neni Nurliana, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dr. Irma Anggraeni, M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dra. Nita Sundari.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Pusdiklatda (Ex-Officio)', 'members' => [
                    ['nama' => 'Ari Hariyanto, S.Pd., M.M.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Kepala Pusdiklatda'],
                ]],
            ],
            'KERMA' => [
                ['kode' => 'a', 'nama' => 'Penguatan dan Kerjasama Kelembagaan', 'members' => [
                    ['nama' => 'Drs. H. Jana Surjana, M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Giri Nugroho, S.Ip., M.Ap.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Rd. Ageung Permana, S.IP.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ade Sukalsah, S.STP., MAP.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dr. H. Encep Iwa Sudrajat, A.P., M.Si.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pemberdayaan dan Tindak Lanjut Kemitraan', 'members' => [
                    ['nama' => 'Haris Nurmansyah, S.Kom.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ronny Hermawan', 'jabatan' => 'Andalan'],
                    ['nama' => 'Bayu Rakhmana, S.STP., M.H.', 'jabatan' => 'Andalan'],
                    ['nama' => 'H. Buldansah, AP., M.M.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Devi Susanti, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
            ],
            'ABDIMAS' => [
                ['kode' => 'a', 'nama' => 'Pengabdian Masyarakat, Pencegahan dan Pengendalian Operasi Kebencanaan', 'members' => [
                    ['nama' => 'Deden Deny Nugraha, S.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Edwin Zulkarnain, MAP.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Penerapan dan Pengelolaan Lingkungan Hidup', 'members' => [
                    ['nama' => 'Drs.H. Asep Tatang Iskandar, M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Deni Kuswaya, S.Hut.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Jabar Scout Rescue (Ex-Officio)', 'members' => [
                    ['nama' => 'Usman Mawardi, S.P.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Ketua Jabar Scout Rescue'],
                ]],
            ],
            'HUMASDIG' => [
                ['kode' => 'a', 'nama' => 'Pengembangan Informasi Kehumasan dan Hubungan Media', 'members' => [
                    ['nama' => 'Dr. Almadina Rakhmaniar, S.Psi., M.I.Kom.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Maart Adi Waskita, S.T.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Abby Aditya Ersa Putra.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Inovasi Teknologi Informasi dan Digitalisasi', 'members' => [
                    ['nama' => 'H. Mark Aditya, S.E., M.T.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ahmad Nugraha', 'jabatan' => 'Andalan'],
                    ['nama' => 'Arif Samsudin', 'jabatan' => 'Andalan'],
                    ['nama' => 'Jajang Badru', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Pusdatin & Protokol (Ex-Officio)', 'members' => [
                    ['nama' => 'Irfan Paturohman, M.I.Pol.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Kepala Pusat Data dan Informasi'],
                    ['nama' => 'Irma Yuliawantini, S.STP., M.AP.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Ketua Satuan Kegiatan Protokol'],
                ]],
            ],
            'SAKA' => [
                ['kode' => 'a', 'nama' => 'Pembinaan Satuan Karya Pramuka', 'members' => [
                    ['nama' => 'Dr. H. Ohan Burhan, M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Rochmanah Sari, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pembinaan Satuan Komunitas, Gugus Darma dan Kepramukaan di Lapas', 'members' => [
                    ['nama' => 'H. Tata Setiawan, S.Pd., M.M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Iing Kuswandi.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Pimpinan Saka & Sako (Ex-Officio)', 'members' => [
                    ['nama' => 'Ketua Pimpinan Saka Wanabakti', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Bahari', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Dirgantara', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Bhayangkara', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Bakti Husada', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Kencana', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Taruna Bumi', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Wira Kartika', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Pariwisata', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Kalpataru', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Widaya Budaya Bakti', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Saka Pengawas Obat dan Makanan', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Rintisan Saka Adhyasta Pemilu', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Rintisan Saka Amal Bakti', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Sako Pasundan', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Sako LDII', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Sako Ma\'arif', 'jabatan' => 'Ex-Officio'],
                    ['nama' => 'Ketua Pimpinan Sako Sekolah Islam Terpadu', 'jabatan' => 'Ex-Officio'],
                ]],
            ],
            'MENSBUD' => [
                ['kode' => 'a', 'nama' => 'Pembinaan Keimanan dan Ketaqwaan', 'members' => [
                    ['nama' => 'H. Jajang Jamaludin, S.Pd., M.M.', 'jabatan' => 'Andalan'],
                    ['nama' => 'H. Anwar Sadeli, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pembinaan Mental, Kepribadian dan Karakter', 'members' => [
                    ['nama' => 'Prof. Dr. H. Ali Anwar', 'jabatan' => 'Andalan'],
                    ['nama' => 'Muslih Hidayat, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Olahraga dan Seni Budaya', 'members' => [
                    ['nama' => 'Nana Sarana, S.Kom.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Moch Irfan Efrizal, S.IP.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Selmy Noer Oksprimy Effendy, S.Pd.', 'jabatan' => 'Andalan'],
                ]],
            ],
            'WASBANG' => [
                ['kode' => 'a', 'nama' => 'Pembinaan Cinta Tanah Air, Nilai Kebangsaan dan Patriot', 'members' => [
                    ['nama' => 'Drs. Nendi Sunendar, M.Si.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Rumondang Rumapea, S.AP.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Suryana, S.Pd., M.Pd.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Penguatan Pendidikan Bela Negara', 'members' => [
                    ['nama' => 'Jujun Juaeni, S.Sos', 'jabatan' => 'Andalan'],
                    ['nama' => 'Pedro K. Wijaya, S.E., M.Si.', 'jabatan' => 'Andalan'],
                ]],
            ],
            'SARPRAS' => [
                ['kode' => 'a', 'nama' => 'Perencanaan Sarana Prasarana dan Aset', 'members' => [
                    ['nama' => 'Edi Sofyan, S.Sos., M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Dicky Maulana, SH, M.Ap.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pengelolaan dan Pengembangan Sarana Prasarana dan Aset', 'members' => [
                    ['nama' => 'Suharyono Adhi S.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Ridwan Saputra, S.IP.', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'c', 'nama' => 'Badan Usaha Kwartir (Ex-Officio)', 'members' => [
                    ['nama' => 'Dr. H. Mustofa Jamaludin.', 'jabatan' => 'Ex-Officio', 'keterangan' => 'Kepala Badan Usaha Kwartir'],
                ]],
            ],
            'EKOKRAF' => [
                ['kode' => 'a', 'nama' => 'Pengelolaan dan Pengembangan Kewirausahaan', 'members' => [
                    ['nama' => 'Uum Umuludin', 'jabatan' => 'Andalan'],
                ]],
                ['kode' => 'b', 'nama' => 'Pengelolaan dan Pengembangan Koperasi dan Ekonomi Kreatif', 'members' => [
                    ['nama' => 'Syarif Muhoyidin, M.Pd.', 'jabatan' => 'Andalan'],
                    ['nama' => 'Nowardi, ST, S.Kom.', 'jabatan' => 'Andalan'],
                ]],
            ],
        ];

        foreach ($structures as $kode => $subList) {
            $bidang = Bidang::query()
                ->where('periode_id', $periode->id)
                ->where('kode', $kode)
                ->first();

            if (! $bidang) {
                continue;
            }

            // Buat akun akses login khusus untuk Bidang ini
            $candidateEmail = strtolower(trim((string) ($bidang->email ?: strtolower($bidang->kode) . '@kwardajabar.id')));
            $existingOtherRole = User::query()
                ->where('email', $candidateEmail)
                ->where('role', '!=', UserRole::Bidang->value)
                ->exists();
            $loginEmail = $existingOtherRole
                ? 'bidang.' . strtolower($bidang->kode) . '@kwardajabar.id'
                : $candidateEmail;

            $account = User::updateOrCreate(
                ['email' => $loginEmail],
                [
                    'name' => $bidang->penanggung_jawab ?: $bidang->nama,
                    'password' => 'password123',
                    'role' => UserRole::Bidang,
                    'email_verified_at' => now(),
                ],
            );
            $bidang->update(['user_id' => $account->id]);

            // Reset & seed real structure from SK Kwarnas 222/2025 cleanly
            $bidang->members()->delete();
            $bidang->subBidangs()->delete();

            $memberOrder = 1;
            if ($bidang->waka_bidang) {
                $bidang->members()->create([
                    'nama' => $bidang->waka_bidang,
                    'jabatan' => 'Waka Bidang',
                    'urutan' => $memberOrder++,
                ]);
            }
            if ($bidang->penanggung_jawab) {
                $bidang->members()->create([
                    'nama' => $bidang->penanggung_jawab,
                    'jabatan' => 'Sekretaris',
                    'urutan' => $memberOrder++,
                ]);
            }

            foreach ($subList as $subIdx => $subData) {
                $sub = $bidang->subBidangs()->create([
                    'kode' => $subData['kode'],
                    'nama' => $subData['nama'],
                    'urutan' => $subIdx + 1,
                ]);

                foreach ($subData['members'] as $m) {
                    $bidang->members()->create([
                        'sub_bidang_id' => $sub->id,
                        'nama' => $m['nama'],
                        'jabatan' => $m['jabatan'],
                        'keterangan' => $m['keterangan'] ?? null,
                        'urutan' => $memberOrder++,
                    ]);
                }
            }
        }
    }
}
