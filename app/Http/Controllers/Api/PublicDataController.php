<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public Data Layer API for kwardajabar.id Public Portal.
 * Strictly exposes curated public-approved fields (excludes internal budgets, NPHD, and financial details).
 */
class PublicDataController extends Controller
{
    public function summary(): JsonResponse
    {
        $programs = $this->programList();
        $locations = $this->locationList();

        return response()->json([
            'data' => [
                'bidang_count' => 12,
                'program_count' => count($programs),
                'location_count' => count($locations),
                'beneficiaries_count' => 48500,
                'years' => [2025, 2026, 2027, 2028],
                'bidang_list' => $this->bidangList(),
                'program_categories' => [
                    'Ketangguhan & Kebencanaan',
                    'Lingkungan Hidup',
                    'Kepemimpinan Pemuda',
                    'Pendidikan & Kepramukaan',
                    'Inovasi & Digital',
                    'Pengabdian Masyarakat',
                ],
                'article_categories' => [
                    'Berita Organisasi',
                    'Kegiatan',
                    'Opini & Gagasan',
                    'Lingkungan',
                    'Inovasi',
                    'Dampak Program',
                    'Publikasi',
                ],
            ],
        ]);
    }

    public function mapLocations(Request $request): JsonResponse
    {
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $bidang = $request->input('bidang');
        $category = $request->input('category');
        $status = $request->input('status');
        $search = $request->filled('q') ? mb_strtolower(trim($request->input('q'))) : null;

        $filtered = [];
        foreach ($this->locationList() as $loc) {
            $matchingPrograms = array_values(array_filter($loc['programs'], function ($p) use ($year, $bidang, $category, $status, $search, $loc) {
                if ($year && $p['year'] !== $year) {
                    return false;
                }
                if ($bidang && $p['bidang'] !== $bidang) {
                    return false;
                }
                if ($category && $p['category'] !== $category) {
                    return false;
                }
                if ($status && $p['status'] !== $status) {
                    return false;
                }
                if ($search) {
                    $haystack = mb_strtolower($loc['name'].' '.$loc['district'].' '.$loc['regency'].' '.$p['title'].' '.$p['bidang']);
                    if (! str_contains($haystack, $search)) {
                        return false;
                    }
                }
                return true;
            }));

            if (count($matchingPrograms) > 0) {
                $loc['programs'] = $matchingPrograms;
                $filtered[] = $loc;
            }
        }

        return response()->json(['data' => $filtered]);
    }

    public function programs(Request $request): JsonResponse
    {
        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $bidang = $request->input('bidang');
        $status = $request->input('status');
        $search = $request->filled('q') ? mb_strtolower(trim($request->input('q'))) : null;

        $programs = array_values(array_filter($this->programList(), function ($p) use ($year, $bidang, $status, $search) {
            if ($year && $p['year'] !== $year) {
                return false;
            }
            if ($bidang && $p['bidang'] !== $bidang) {
                return false;
            }
            if ($status && $p['status'] !== $status) {
                return false;
            }
            if ($search) {
                $haystack = mb_strtolower($p['title'].' '.$p['regency'].' '.$p['location_name'].' '.$p['bidang']);
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        }));

        return response()->json(['data' => $programs]);
    }

    public function agendas(Request $request): JsonResponse
    {
        $items = [
            [
                'id' => 1,
                'year' => 2026,
                'type' => 'Realisasi',
                'status' => 'Selesai',
                'date_label' => '14 - 16 Februari 2026',
                'title' => 'Simulasi Tanggap Bencana Desa Mekarsari',
                'description' => 'Pelatihan evakuasi banjir dan aktivasi posko Pramuka Peduli di Kecamatan Baleendah.',
                'regency' => 'Kabupaten Bandung',
                'bidang' => 'Bidang Lingkungan dan Kebencanaan',
                'approved_for_public' => true,
            ],
            [
                'id' => 2,
                'year' => 2026,
                'type' => 'Agenda',
                'status' => 'Berjalan',
                'date_label' => '10 - 20 Desember 2026',
                'title' => 'Bimbingan Teknis Pemetaan GIS Kwartir Cabang',
                'description' => 'Sosialisasi dan pendampingan input koordinat lokasi program pada dashboard REN BANG.',
                'regency' => 'Kabupaten Bandung Barat',
                'bidang' => 'Bidang Inovasi & Teknologi Kepramukaan',
                'approved_for_public' => true,
            ],
            [
                'id' => 3,
                'year' => 2027,
                'type' => 'Rencana Program',
                'status' => 'Rencana',
                'date_label' => 'Triwulan II 2027',
                'title' => 'Program Penguatan Kapasitas Pemuda',
                'description' => 'Pengembangan kapasitas dan kepemimpinan pemuda lintas Kwartir Cabang se-Jawa Barat.',
                'regency' => 'Kabupaten Bandung',
                'bidang' => 'Bidang Pembinaan Anggota Muda',
                'approved_for_public' => true,
            ],
            [
                'id' => 4,
                'year' => 2027,
                'type' => 'Rencana Program',
                'status' => 'Rencana',
                'date_label' => 'Triwulan III 2027',
                'title' => 'Program Ketahanan Lingkungan',
                'description' => 'Pemberdayaan masyarakat melalui kegiatan konservasi lingkungan dan penghijauan hulu sungai.',
                'regency' => 'Kabupaten Garut',
                'bidang' => 'Bidang Lingkungan dan Kebencanaan',
                'approved_for_public' => true,
            ],
            [
                'id' => 5,
                'year' => 2028,
                'type' => 'Rencana Program',
                'status' => 'Rencana',
                'date_label' => 'Semester I 2028',
                'title' => 'Forum Riset & Indeks Dampak Kepramukaan Jabar',
                'description' => 'Rencana publikasi riset dampak sosial program pembinaan generasi muda tingkat provinsi.',
                'regency' => 'Kota Bogor',
                'bidang' => 'Bidang Penelitian & Pengembangan',
                'approved_for_public' => true,
            ],
        ];

        $year = $request->filled('year') ? (int) $request->input('year') : null;
        $status = $request->input('status');

        $filtered = array_values(array_filter($items, function ($item) use ($year, $status) {
            if (! $item['approved_for_public']) {
                return false;
            }
            if ($year && $item['year'] !== $year) {
                return false;
            }
            if ($status && $item['status'] !== $status) {
                return false;
            }
            return true;
        }));

        return response()->json(['data' => $filtered]);
    }

    public function articles(Request $request): JsonResponse
    {
        $category = $request->input('category');
        $search = $request->filled('q') ? mb_strtolower(trim($request->input('q'))) : null;

        $filtered = array_values(array_filter($this->articleList(), function ($a) use ($category, $search) {
            if ($category && $a['category'] !== $category) {
                return false;
            }
            if ($search) {
                $haystack = mb_strtolower($a['title'].' '.$a['excerpt'].' '.$a['category'].' '.$a['location_label']);
                if (! str_contains($haystack, $search)) {
                    return false;
                }
            }
            return true;
        }));

        return response()->json(['data' => $filtered]);
    }

    public function article(string $slug): JsonResponse
    {
        $found = collect($this->articleList())->firstWhere('slug', $slug);
        if (! $found) {
            return response()->json(['message' => 'Artikel tidak ditemukan.'], 404);
        }

        return response()->json(['data' => $found]);
    }

    public function impacts(): JsonResponse
    {
        return response()->json([
            'data' => [
                'highlights' => [
                    ['label' => 'Penerima Manfaat Terjangkau', 'value' => '48.500+', 'note' => 'Agregat peserta & warga terdampak'],
                    ['label' => 'Wilayah Kabupaten/Kota', 'value' => '27', 'note' => 'Cakupan Kwartir Cabang se-Jawa Barat'],
                    ['label' => 'Relawan & Pembina Aktif', 'value' => '3.420', 'note' => 'Terlibat dalam program lapangan'],
                    ['label' => 'Tingkat Keterlaksanaan', 'value' => '91%', 'note' => 'Realisasi program tahun berjalan'],
                ],
                'by_bidang' => [
                    ['bidang' => 'Bidang Lingkungan dan Kebencanaan', 'programs' => 14, 'completion' => 92, 'beneficiaries' => 14200],
                    ['bidang' => 'Bidang Pembinaan Anggota Muda', 'programs' => 18, 'completion' => 89, 'beneficiaries' => 16800],
                    ['bidang' => 'Bidang Pengabdian Masyarakat', 'programs' => 11, 'completion' => 94, 'beneficiaries' => 9400],
                    ['bidang' => 'Bidang Pembinaan Anggota Dewasa', 'programs' => 9, 'completion' => 88, 'beneficiaries' => 4100],
                    ['bidang' => 'Bidang Inovasi & Teknologi Kepramukaan', 'programs' => 7, 'completion' => 86, 'beneficiaries' => 4000],
                ],
            ],
        ]);
    }

    public function gallery(Request $request): JsonResponse
    {
        $items = [
            [
                'id' => 1,
                'title' => 'Simulasi Siaga Bencana Desa Mekarsari',
                'location' => 'Kabupaten Bandung',
                'year' => 2026,
                'bidang' => 'Bidang Lingkungan dan Kebencanaan',
                'image' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'id' => 2,
                'title' => 'Penanaman Mangrove Pesisir Cirebon',
                'location' => 'Kota Cirebon',
                'year' => 2026,
                'bidang' => 'Bidang Pengabdian Masyarakat',
                'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'id' => 3,
                'title' => 'Workshop Pemetaan GIS Pramuka',
                'location' => 'Kabupaten Bandung Barat',
                'year' => 2026,
                'bidang' => 'Bidang Inovasi & Teknologi Kepramukaan',
                'image' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'id' => 4,
                'title' => 'Kursus Mahir Pembina Sukabumi',
                'location' => 'Kota Sukabumi',
                'year' => 2026,
                'bidang' => 'Bidang Pembinaan Anggota Dewasa',
                'image' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'id' => 5,
                'title' => 'Inkubasi Wirausaha Pemuda Priangan Timur',
                'location' => 'Kota Tasikmalaya',
                'year' => 2026,
                'bidang' => 'Bidang Kerja Sama & Kemitraan',
                'image' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=900&q=80',
            ],
            [
                'id' => 6,
                'title' => 'Aksi Bank Sampah & Hijaukan Bantaran',
                'location' => 'Kabupaten Bandung',
                'year' => 2026,
                'bidang' => 'Bidang Pengabdian Masyarakat',
                'image' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=900&q=80',
            ],
        ];

        $bidang = $request->input('bidang');
        if ($bidang) {
            $items = array_values(array_filter($items, fn ($i) => $i['bidang'] === $bidang));
        }

        return response()->json(['data' => $items]);
    }

    public function organization(): JsonResponse
    {
        return response()->json([
            'data' => [
                'name' => 'Kwartir Daerah Gerakan Pramuka Jawa Barat',
                'portal_name' => 'REN BANG Public Portal',
                'tagline' => 'Connecting Programs, Mapping Impact, Empowering Communities.',
                'description' => 'Portal transparansi kegiatan, perencanaan strategis, dan pemetaan dampak pembangunan organisasi berbasis geospasial yang terintegrasi langsung dengan REN BANG System.',
                'vision' => 'Mewujudkan Gerakan Pramuka Jawa Barat yang modern, transparan, berdampak, dan berdaya saing dalam membina generasi muda.',
                'missions' => [
                    'Menyelenggarakan pendidikan kepramukaan yang adaptif terhadap perkembangan teknologi dan isu lingkungan.',
                    'Mendorong transparansi spasial program dan capaian organisasi melalui integrasi Public Data Layer REN BANG.',
                    'Memperkuat kolaborasi antara Kwartir Daerah, 27 Kwartir Cabang, pemerintah daerah, dan masyarakat.',
                ],
                'bidang_list' => $this->bidangList(),
                'address' => 'Jl. Cikutra No. 276A, Kota Bandung, Jawa Barat',
                'email' => 'humas@kwardajabar.id',
            ],
        ]);
    }

    private function bidangList(): array
    {
        return [
            'Bidang Pembinaan Anggota Muda',
            'Bidang Pembinaan Anggota Dewasa',
            'Bidang Organisasi & Hukum',
            'Bidang Keuangan, Usaha & Sarpras',
            'Bidang Pengabdian Masyarakat',
            'Bidang Lingkungan dan Kebencanaan',
            'Bidang Hubungan Masyarakat & Media',
            'Bidang Penelitian & Pengembangan',
            'Bidang Perencanaan & Program (Renbang)',
            'Bidang Kerja Sama & Kemitraan',
            'Bidang Inovasi & Teknologi Kepramukaan',
            'Bidang Bela Negara & Wawasan Kebangsaan',
        ];
    }

    private function locationList(): array
    {
        return [
            [
                'id' => 1,
                'name' => 'Desa Mekarsari',
                'district' => 'Kecamatan Baleendah',
                'regency' => 'Kabupaten Bandung',
                'lat' => -7.0018,
                'lng' => 107.6258,
                'programs' => [
                    [
                        'id' => 101,
                        'title' => 'Program Penguatan Ketangguhan Masyarakat',
                        'bidang' => 'Bidang Lingkungan dan Kebencanaan',
                        'category' => 'Ketangguhan & Kebencanaan',
                        'year' => 2026,
                        'status' => 'Selesai',
                        'visibility' => 'Publik',
                        'description' => 'Pelatihan relawan desa tangguh bencana, pemetaan jalur evakuasi banjir Citarum, dan simulasi tanggap darurat berbasis gugus depan.',
                        'impact' => '320 warga dan 85 anggota Pramuka Penegak terlatih; 4 posko siaga bencana aktif di tingkat RW.',
                        'output_target' => '4 Posko Siaga & 300+ Relawan Terlatih',
                        'photo' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=900&q=80',
                        'articles' => [
                            ['slug' => 'desa-mekarsari-tangguh-banjir-citarum', 'title' => 'Desa Mekarsari Perkuat Kesiapsiagaan Banjir Bersama Pramuka Peduli'],
                        ],
                    ],
                    [
                        'id' => 102,
                        'title' => 'Bank Sampah & Pemulihan Bantaran Sungai',
                        'bidang' => 'Bidang Pengabdian Masyarakat',
                        'category' => 'Lingkungan Hidup',
                        'year' => 2026,
                        'status' => 'Berjalan',
                        'visibility' => 'Publik',
                        'description' => 'Pengelolaan sampah rumah tangga berbasis komunitas dan penanaman 1.200 bibit pohon pelindung di sempadan sungai.',
                        'impact' => 'Pengurangan 2,4 ton sampah plastik per bulan dan terbentuknya 3 unit bank sampah aktif.',
                        'output_target' => '1.200 Bibit Pohon & 3 Bank Sampah',
                        'photo' => 'https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=900&q=80',
                        'articles' => [],
                    ],
                ],
            ],
            [
                'id' => 2,
                'name' => 'Kecamatan Tarogong Kidul',
                'district' => 'Kecamatan Tarogong Kidul',
                'regency' => 'Kabupaten Garut',
                'lat' => -7.2165,
                'lng' => 107.9087,
                'programs' => [
                    [
                        'id' => 103,
                        'title' => 'Program Ketahanan Lingkungan & Konservasi Hulu',
                        'bidang' => 'Bidang Lingkungan dan Kebencanaan',
                        'category' => 'Lingkungan Hidup',
                        'year' => 2027,
                        'status' => 'Rencana',
                        'visibility' => 'Publik Terbatas',
                        'description' => 'Rencana tahunan 2027 untuk rehabilitasi lahan kritis dan edukasi konservasi air bagi anggota muda di Garut.',
                        'impact' => 'Target 5.000 bibit pohon keras dan 25 sekolah binaan Adiwiyata Pramuka.',
                        'output_target' => '5.000 Bibit & 25 Sekolah Binaan',
                        'photo' => 'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?auto=format&fit=crop&w=900&q=80',
                        'articles' => [],
                    ],
                ],
            ],
            [
                'id' => 3,
                'name' => 'Kawasan Kota Baru',
                'district' => 'Kecamatan Padalarang',
                'regency' => 'Kabupaten Bandung Barat',
                'lat' => -6.8442,
                'lng' => 107.4792,
                'programs' => [
                    [
                        'id' => 104,
                        'title' => 'Program Penguatan Kapasitas Pemuda',
                        'bidang' => 'Bidang Pembinaan Anggota Muda',
                        'category' => 'Kepemimpinan Pemuda',
                        'year' => 2027,
                        'status' => 'Rencana',
                        'visibility' => 'Publik',
                        'description' => 'Akademi kepemimpinan dan kewirausahaan sosial bagi Pramuka Penegak dan Pandega se-Jawa Barat.',
                        'impact' => 'Target 600 peserta kader pemimpin muda dari 27 Kwartir Cabang.',
                        'output_target' => '600 Kader Pemimpin Muda',
                        'photo' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=900&q=80',
                        'articles' => [
                            ['slug' => 'rencana-akademi-kepemimpinan-pemuda-2027', 'title' => 'Menyiapkan Kader Pemimpin Muda Jawa Barat Menuju 2027'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 4,
                'name' => 'Desa Cikole',
                'district' => 'Kecamatan Lembang',
                'regency' => 'Kabupaten Bandung Barat',
                'lat' => -6.7833,
                'lng' => 107.6489,
                'programs' => [
                    [
                        'id' => 105,
                        'title' => 'Smart Scouting & Pemetaan Digital Wilayah',
                        'bidang' => 'Bidang Inovasi & Teknologi Kepramukaan',
                        'category' => 'Inovasi & Digital',
                        'year' => 2026,
                        'status' => 'Berjalan',
                        'visibility' => 'Publik',
                        'description' => 'Pelatihan pemetaan partisipatif berbasis GIS dan pelaporan kegiatan lapangan secara real-time untuk pembina dan DKD.',
                        'impact' => '27 Kwarcab mulai mengadopsi pelaporan geospasial terintegrasi REN BANG.',
                        'output_target' => '27 Kwarcab Terintegrasi GIS',
                        'photo' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=900&q=80',
                        'articles' => [
                            ['slug' => 'transformasi-digital-renbang-kwarda-jabar', 'title' => 'Transformasi Digital REN BANG: Transparansi Spasial Kwarda Jabar'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 5,
                'name' => 'Kecamatan Kesambi',
                'district' => 'Kecamatan Kesambi',
                'regency' => 'Kota Cirebon',
                'lat' => -6.7320,
                'lng' => 108.5523,
                'programs' => [
                    [
                        'id' => 106,
                        'title' => 'Pramuka Peduli Pesisir & Mangrove Pantura',
                        'bidang' => 'Bidang Pengabdian Masyarakat',
                        'category' => 'Lingkungan Hidup',
                        'year' => 2026,
                        'status' => 'Selesai',
                        'visibility' => 'Publik',
                        'description' => 'Penanaman 10.000 bibit mangrove dan edukasi mitigasi abrasi bersama masyarakat pesisir Cirebon.',
                        'impact' => '3,5 hektare kawasan pesisir tertanami mangrove dengan tingkat tumbuh 87%.',
                        'output_target' => '10.000 Bibit Mangrove',
                        'photo' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=900&q=80',
                        'articles' => [
                            ['slug' => 'aksi-mangrove-pantura-cirebon', 'title' => '10.000 Mangrove untuk Pesisir Pantura Jawa Barat'],
                        ],
                    ],
                ],
            ],
            [
                'id' => 6,
                'name' => 'Kecamatan Cikole',
                'district' => 'Kecamatan Cikole',
                'regency' => 'Kota Sukabumi',
                'lat' => -6.9175,
                'lng' => 106.9271,
                'programs' => [
                    [
                        'id' => 107,
                        'title' => 'Kursus Mahir Pembina Berbasis Kompetensi',
                        'bidang' => 'Bidang Pembinaan Anggota Dewasa',
                        'category' => 'Pendidikan & Kepramukaan',
                        'year' => 2026,
                        'status' => 'Selesai',
                        'visibility' => 'Publik',
                        'description' => 'Peningkatan kapasitas pembina gugus depan dalam metode pembelajaran aktif dan manajemen risiko kegiatan alam terbuka.',
                        'impact' => '210 pembina tersertifikasi dan aktif membina di 95 gugus depan.',
                        'output_target' => '210 Pembina Tersertifikasi',
                        'photo' => 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=900&q=80',
                        'articles' => [],
                    ],
                ],
            ],
            [
                'id' => 7,
                'name' => 'Kecamatan Cihideung',
                'district' => 'Kecamatan Cihideung',
                'regency' => 'Kota Tasikmalaya',
                'lat' => -7.3274,
                'lng' => 108.2207,
                'programs' => [
                    [
                        'id' => 108,
                        'title' => 'Sentra Kewirausahaan Muda Priangan Timur',
                        'bidang' => 'Bidang Kerja Sama & Kemitraan',
                        'category' => 'Kepemimpinan Pemuda',
                        'year' => 2026,
                        'status' => 'Berjalan',
                        'visibility' => 'Publik',
                        'description' => 'Pendampingan UMKM pemuda dan inkubasi produk kreatif berbasis potensi lokal Priangan Timur.',
                        'impact' => '45 unit usaha rintisan pemuda mendapatkan pendampingan legalitas dan pemasaran digital.',
                        'output_target' => '45 UMKM Pemuda Terdampingi',
                        'photo' => 'https://images.unsplash.com/photo-1556761175-b413da4baf72?auto=format&fit=crop&w=900&q=80',
                        'articles' => [],
                    ],
                ],
            ],
            [
                'id' => 8,
                'name' => 'Kecamatan Bogor Tengah',
                'district' => 'Kecamatan Bogor Tengah',
                'regency' => 'Kota Bogor',
                'lat' => -6.5971,
                'lng' => 106.8060,
                'programs' => [
                    [
                        'id' => 109,
                        'title' => 'Forum Riset & Kebijakan Kepemudaan Jabar',
                        'bidang' => 'Bidang Penelitian & Pengembangan',
                        'category' => 'Inovasi & Digital',
                        'year' => 2028,
                        'status' => 'Rencana',
                        'visibility' => 'Publik',
                        'description' => 'Kajian tahunan dampak pendidikan karakter kepramukaan terhadap ketahanan sosial generasi muda Jawa Barat.',
                        'impact' => 'Publikasi indeks dampak kepramukaan Jawa Barat dan rekomendasi kebijakan.',
                        'output_target' => '1 Dokumen Indeks Dampak Publik',
                        'photo' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=900&q=80',
                        'articles' => [],
                    ],
                ],
            ],
        ];
    }

    private function programList(): array
    {
        $programs = [];
        foreach ($this->locationList() as $loc) {
            foreach ($loc['programs'] as $prog) {
                $programs[] = array_merge($prog, [
                    'location_name' => $loc['name'],
                    'district' => $loc['district'],
                    'regency' => $loc['regency'],
                    'lat' => $loc['lat'],
                    'lng' => $loc['lng'],
                ]);
            }
        }

        return $programs;
    }

    private function articleList(): array
    {
        return [
            [
                'slug' => 'desa-mekarsari-tangguh-banjir-citarum',
                'title' => 'Desa Mekarsari Perkuat Kesiapsiagaan Banjir Bersama Pramuka Peduli',
                'category' => 'Kegiatan',
                'published_at' => '2026-11-18',
                'author' => 'Tim Media Kwarda Jabar',
                'program_title' => 'Program Penguatan Ketangguhan Masyarakat',
                'location_label' => 'Desa Mekarsari, Kabupaten Bandung',
                'image' => 'https://images.unsplash.com/photo-1593113598332-cd288d649433?auto=format&fit=crop&w=1000&q=80',
                'excerpt' => 'Sebanyak 85 anggota Pramuka Penegak dan warga Desa Mekarsari menggelar simulasi evakuasi serta pemetaan titik rawan banjir di bantaran Citarum.',
                'content' => "Kwartir Daerah Gerakan Pramuka Jawa Barat melalui Bidang Lingkungan dan Kebencanaan menuntaskan rangkaian pelatihan ketangguhan masyarakat di Desa Mekarsari, Kecamatan Baleendah.\n\nKegiatan ini melibatkan 320 warga dan 85 anggota Pramuka Penegak untuk memetakan jalur evakuasi, menyiapkan posko siaga di 4 RW, serta menyusun protokol komunikasi darurat berbasis komunitas.\n\nSeluruh hasil pemetaan lokasi dan dokumentasi lapangan terhubung langsung ke sistem REN BANG sehingga publik dapat memantau sebaran titik siaga melalui Peta Program.",
            ],
            [
                'slug' => 'transformasi-digital-renbang-kwarda-jabar',
                'title' => 'Transformasi Digital REN BANG: Transparansi Spasial Kwarda Jabar',
                'category' => 'Inovasi',
                'published_at' => '2026-11-29',
                'author' => 'Bidang Renbang & Inovasi',
                'program_title' => 'Smart Scouting & Pemetaan Digital Wilayah',
                'location_label' => 'Desa Cikole, Kabupaten Bandung Barat',
                'image' => 'https://images.unsplash.com/photo-1551288049-bebda4e38f71?auto=format&fit=crop&w=1000&q=80',
                'excerpt' => 'Melalui Public Data Layer pada sistem REN BANG, masyarakat kini dapat menelusuri program organisasi secara spasial tanpa mengekspos data internal.',
                'content' => "Integrasi antara REN BANG System dan Public Portal dirancang menggunakan arsitektur Public Data Layer. Setiap data program yang diinput sekali oleh bidang pelaksana hanya akan tampil di portal publik setelah melewati kurasi dan persetujuan publikasi.\n\nPendekatan ini memastikan rincian anggaran internal dan dokumen administratif tetap terlindungi, sementara informasi program, lokasi geospasial, jadwal, dan dampaknya dapat diakses terbuka oleh masyarakat.",
            ],
            [
                'slug' => 'aksi-mangrove-pantura-cirebon',
                'title' => '10.000 Mangrove untuk Pesisir Pantura Jawa Barat',
                'category' => 'Lingkungan',
                'published_at' => '2026-10-12',
                'author' => 'Bidang Pengabdian Masyarakat',
                'program_title' => 'Pramuka Peduli Pesisir & Mangrove Pantura',
                'location_label' => 'Kecamatan Kesambi, Kota Cirebon',
                'image' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1000&q=80',
                'excerpt' => 'Penanaman 10.000 bibit mangrove di kawasan pesisir Cirebon berhasil memulihkan 3,5 hektare sabuk hijau penahan abrasi.',
                'content' => "Program Pramuka Peduli Pesisir di Kota Cirebon menjadi salah satu capaian strategis bidang pengabdian masyarakat pada tahun 2026.\n\nSelain penanaman 10.000 bibit mangrove, relawan muda juga melakukan pemantauan berkala terhadap tingkat tumbuh bibit yang kini mencapai 87 persen.",
            ],
            [
                'slug' => 'rencana-akademi-kepemimpinan-pemuda-2027',
                'title' => 'Menyiapkan Kader Pemimpin Muda Jawa Barat Menuju 2027',
                'category' => 'Berita Organisasi',
                'published_at' => '2026-12-05',
                'author' => 'Humas Kwarda Jabar',
                'program_title' => 'Program Penguatan Kapasitas Pemuda',
                'location_label' => 'Padalarang, Kabupaten Bandung Barat',
                'image' => 'https://images.unsplash.com/photo-1523580494863-6f3031224c94?auto=format&fit=crop&w=1000&q=80',
                'excerpt' => 'Rencana program 2027 yang telah disetujui untuk publikasi siap menjangkau 600 kader Penegak dan Pandega dari 27 Kwartir Cabang.',
                'content' => "Bidang Pembinaan Anggota Muda merancang Akademi Kepemimpinan Pemuda sebagai bagian dari rencana program tahun 2027.\n\nProgram ini difokuskan pada penguatan kepemimpinan kolaboratif, literasi digital, dan kewirausahaan sosial bagi anggota muda di seluruh Jawa Barat.",
            ],
            [
                'slug' => 'laporan-dampak-publik-2026',
                'title' => 'Ringkasan Capaian & Dampak Program Organisasi Tahun 2026',
                'category' => 'Publikasi',
                'published_at' => '2026-12-10',
                'author' => 'Bidang Perencanaan & Program',
                'program_title' => 'Agregat Capaian Organisasi',
                'location_label' => 'Provinsi Jawa Barat',
                'image' => 'https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?auto=format&fit=crop&w=1000&q=80',
                'excerpt' => 'Publikasi ringkas capaian agregat 12 bidang pelaksana sepanjang tahun 2026 beserta sebaran penerima manfaat di kabupaten/kota.',
                'content' => "Sepanjang tahun 2026, program publik Kwarda Jawa Barat telah menjangkau lebih dari 48.500 penerima manfaat di berbagai wilayah kabupaten dan kota.\n\nLaporan ini merangkum capaian non-keuangan dan dampak sosial secara agregat sebagai wujud akuntabilitas kepada masyarakat dan pemangku kepentingan.",
            ],
        ];
    }
}
