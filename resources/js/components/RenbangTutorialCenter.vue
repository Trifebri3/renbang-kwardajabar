<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/lib/axios';
import { useGuideStore } from '@/stores/guide';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    mode: {
        type: String,
        default: 'super_admin', // 'super_admin' | 'admin'
    },
});

const router = useRouter();
const guide = useGuideStore();
const toast = useToastStore();

const activeTab = ref('features'); // 'features' | 'sop' | 'presentation'
const searchQuery = ref('');
const selectedModuleId = ref('ekosistem');

// Live snapshot for presentation slides (optional real metrics from API)
const liveConsolidation = ref(null);

async function fetchLiveSnapshot() {
    try {
        const prefix = props.mode === 'super_admin' ? '/api/super-admin' : '/api/admin';
        const { data } = await api.get(`${prefix}/intelligence`, { params: { tahun: 2026 } });
        liveConsolidation.value = data?.consolidation || null;
    } catch {
        liveConsolidation.value = null;
    }
}

// =========================================================================
// 1. DETAIL FITUR DARI BESAR SAMPAI KECIL (KHUSUS TIM RENBANG)
// =========================================================================
const featureModules = [
    {
        id: 'ekosistem',
        badge: '01 · Arsitektur Besar',
        title: 'Ekosistem RENBANG & Portal Publik',
        summary: 'Pemisahan sistem internal (renbang.kwardajabar.id) dan portal transparansi publik (kwardajabar.id) dalam satu sumber data.',
        routeSuperAdmin: '/super-admin/dashboard',
        routeAdmin: '/admin/monitoring',
        voiceScript: 'Modul pertama membahas arsitektur besar ekosistem RENBANG. Seluruh data perencanaan, anggaran NPHD, dan realisasi dikelola di sistem internal renbang.kwardajabar.id. Portal publik kwardajabar.id mengambil data melalui Public Data Layer yang secara ketat menyembunyikan rincian keuangan internal, sehingga hanya informasi program, lokasi peta, dan capaian peserta yang tampil ke masyarakat.',
        bigPicture: [
            'Single Source of Truth: Tim Renbang dan Bidang cukup menginput data satu kali di RENBANG.',
            'Public Data Layer: API publik (/api/public/*) hanya mengekspos nama program, bidang, lokasi peta, status, output/outcome, dan capaian peserta.',
            'Keamanan Data Keuangan: Pagu detail NPHD, rincian belanja, dan catatan evaluasi internal TIDAK dikirim ke portal publik.',
        ],
        details: [
            {
                title: 'Pembagian 5 Peran Pengguna (Role)',
                items: [
                    'Super Admin: Mengatur Periode & Renstra, 13 Bidang, Rencana & Belanja, Jadwal Pengajuan Renja, ACC Program, Data Intelligence, dan IT Tools.',
                    'Admin Renbang: Memantau Monitoring (Program, Kegiatan, Anggaran, Data), Perencanaan, Evaluasi & Laporan, Kwarcab, dan Koordinasi.',
                    'Mode Operator (/admin/operator): Workspace khusus input cepat realisasi serapan, progres fisik, capaian peserta, output, outcome, dan unggah dokumentasi.',
                    'Akun Bidang: Mengajukan Program/Kegiatan Renja saat jadwal dibuka, dan mengisi laporan pelaksanaan setelah program di-ACC.',
                    'Pimpinan: Melihat ringkasan eksekutif, capaian Renstra, dan laporan yang telah berstatus Approved.',
                ],
            },
            {
                title: 'Aturan Akses & Keamanan',
                items: [
                    'Autentikasi SPA menggunakan Laravel Sanctum dengan pembatasan middleware per-role.',
                    'Akun Bidang hanya dapat melihat dan mengubah program milik bidangnya sendiri (dicek lewat bidangs.user_id).',
                    'Halaman 404/error menampilkan identitas resmi Kwarda Jawa Barat agar ramah pengguna.',
                ],
            },
        ],
        tips: 'Gunakan tombol "Beralih ke Workspace Renbang" di sidebar Super Admin untuk masuk ke panel Monitoring & Operator tanpa logout.',
    },
    {
        id: 'renstra',
        badge: '02 · Fondasi 5 Tahun',
        title: 'Periode Kepengurusan & Renstra (SS-1 s.d. SS-5)',
        summary: 'Acuan strategis 1 masa bakti (Visi, Misi, Tujuan, 4 Pilar, 5 Sasaran Strategis, IKU, dan Roadmap) yang mengikat seluruh analisis.',
        routeSuperAdmin: '/super-admin/periode',
        routeAdmin: '/admin/perencanaan',
        voiceScript: 'Modul kedua adalah Periode dan Renstra. Renstra menjadi kompas utama seluruh sistem RENBANG. Di dalamnya terdapat Visi Pancawaluya Ngajati Diri Pramuka Jabar Istimewa, empat pilar strategi, dan lima Sasaran Strategis dari SS-1 hingga SS-5 beserta Indikator Kinerja Utama. Semua data program dan rekomendasi di Data Intelligence diarahkan untuk memastikan kelima Sasaran Strategis ini tercapai.',
        bigPicture: [
            '1 Periode Aktif (contoh: Masa Bakti 2025–2030) menjadi induk bagi seluruh data Bidang, Renstra, dan Program Tahunan.',
            '5 Sasaran Strategis (SS-1 Karakter Pancawaluya, SS-2 Kualitas Pendidikan & SDM, SS-3 Kapasitas Kelembagaan, SS-4 Pengabdian & Kebencanaan, SS-5 Kemandirian & Digitalisasi).',
            'Setiap analisis Data Intelligence otomatis memetakan program bidang ke SS-1 sampai SS-5.',
        ],
        details: [
            {
                title: 'Detail Isian Form Periode & Renstra',
                items: [
                    'Periode: Nama Masa Bakti, Tahun Mulai, Tahun Selesai, dan Status Aktif (hanya 1 periode aktif utama).',
                    'Renstra Header: Judul Renstra, Visi, Tagline, serta unggah dokumen PDF Renstra resmi.',
                    'Misi, Tujuan, & Isu Strategis: Daftar terstruktur yang tampil di halaman Renstra dan menjadi acuan evaluasi.',
                    'Sasaran Strategis: Kode (SS-1..SS-5), Judul, Pilar terkait, Deskripsi, IKU (Indikator Kinerja Utama), dan Sumber Data.',
                ],
            },
        ],
        tips: 'Pastikan Periode Masa Bakti sudah berstatus Aktif sebelum membuka pengajuan Renja tahunan kepada Bidang.',
    },
    {
        id: 'bidang',
        badge: '03 · Struktur 13 Bidang',
        title: 'Manajemen Bidang & Penautan Akun',
        summary: 'Pengelolaan 13 Bidang pelaksana Kwarda Jabar dan penautan akun login masing-masing Bidang.',
        routeSuperAdmin: '/super-admin/bidang',
        routeAdmin: '/admin/monitoring',
        voiceScript: 'Modul ketiga adalah Manajemen Bidang. Sistem mempertahankan struktur resmi 13 Bidang Kwarda Jawa Barat. Super Admin menautkan akun pengguna ber-role Bidang ke masing-masing bidang di menu Manajemen Bidang agar setiap bidang dapat masuk ke workspace-nya sendiri.',
        bigPicture: [
            'Struktur 13 Bidang pelaksana dijaga konsisten dari Perencanaan hingga Monitoring dan Evaluasi.',
            'Setiap Bidang memiliki Kode (mis. ORG, BINAMUDA, ABDIMAS), Nama Bidang, Waka Bidang, Penanggung Jawab, dan Akun User tertaut.',
        ],
        details: [
            {
                title: 'Detail Pengelolaan & Fitur Kecil',
                items: [
                    'Penautan Akun (user_id): Pilih user dengan role Bidang pada form Edit Bidang. Tanpa tautan ini, akun Bidang akan melihat peringatan belum tertaut.',
                    'Impersonasi / Uji Akses: Super Admin dapat menguji tampilan akun Bidang tertentu untuk memverifikasi data yang tampil.',
                    'Filter Bidang: Seluruh tabel di Perencanaan dan Monitoring dapat difilter berdasarkan bidang tertentu.',
                ],
            },
        ],
        tips: 'Jangan mengubah kode/struktur 13 Bidang secara sembarangan karena sinkronisasi NPHD dan pemetaan Renstra bergantung pada kode bidang.',
    },
    {
        id: 'renja',
        badge: '04 · Siklus Renja & ACC',
        title: 'Rencana & Belanja, Jadwal Renja & Kunci Pasca-ACC',
        summary: 'Mekanisme pembukaan periode pengajuan Renja oleh Super Admin dengan deadline, pengisian oleh Bidang, dan penguncian otomatis setelah ACC.',
        routeSuperAdmin: '/super-admin/perencanaan',
        routeAdmin: '/admin/perencanaan',
        voiceScript: 'Modul keempat adalah Rencana Belanja, Jadwal Renja, dan Kunci Pasca-ACC. Super Admin membuka atau menutup pengajuan Renja per tahun disertai tanggal deadline dan catatan instruksi. Selama status masih Direncanakan dan jadwal masih buka, Bidang dapat mengajukan dan mengedit program serta kegiatan. Begitu Super Admin menekan tombol Tetapkan atau ACC, perencanaan otomatis terkunci dan tombol Isi Laporan langsung terbuka untuk Bidang.',
        bigPicture: [
            'Kontrol Jadwal Terpusat: Super Admin mengatur tombol Dibuka/Ditutup, Deadline (tanggal & jam), dan Catatan per Tahun Anggaran.',
            'Validasi Deadline Otomatis: Jika waktu sudah melewati deadline_at, sistem otomatis menolak pengajuan baru/edit dari Bidang.',
            'State Machine Program: Direncanakan (bisa edit perencanaan, laporan terkunci) -> Ditetapkan / ACC (perencanaan terkunci, laporan terbuka).',
        ],
        details: [
            {
                title: 'Detail Panel Jadwal Pengajuan Renja (Super Admin)',
                items: [
                    'Pill Tahun di pojok kanan panel: Menampilkan status ringkas tiap tahun (Dibuka / Ditutup) dan bisa diklik untuk langsung memilih tahun.',
                    'Status Pengajuan: Klik untuk toggle antara Dibuka dan Ditutup.',
                    'Deadline Pengajuan: Format tanggal dan jam (WIB). Kosongkan jika tanpa batas jam otomatis.',
                    'Tombol Simpan Jadwal: Menyimpan ke tabel renja_submission_windows.',
                ],
            },
            {
                title: 'Detail Aksi CRUD Program & Kegiatan',
                items: [
                    'Tambah/Edit Program: Bidang, Tahun, Nama Program, Penanggung Jawab, Sumber Dana, dan Latar Belakang/Hasil Review.',
                    'Tambah/Edit Kegiatan: Nama Kegiatan, Waktu Pelaksanaan, Lokasi, Wilayah (Kab/Kota), Target Peserta, Output, Outcome, Usulan Anggaran, Bantuan NPHD, dan Catatan Belanja.',
                    'Tombol Tetapkan (ACC): Mengubah status Program dari Direncanakan menjadi Ditetapkan sehingga masuk resmi ke daftar pelaksanaan & Monitoring.',
                ],
            },
        ],
        tips: 'Gunakan fitur Import/Export Excel di halaman Rencana & Belanja untuk sinkronisasi massal format review NPHD.',
    },
    {
        id: 'monitoring',
        badge: '05 · Monitoring & Operator',
        title: 'Monitoring Program, Kegiatan, Anggaran & Mode Operator',
        summary: 'Pemantauan realisasi serapan NPHD, progres fisik, capaian peserta, Output, Outcome, dan unggah dokumentasi.',
        routeSuperAdmin: '/admin/monitoring',
        routeAdmin: '/admin/monitoring',
        voiceScript: 'Modul kelima adalah Monitoring dan Mode Operator. Halaman Monitoring membagi tampilan menjadi Dashboard, Monitoring Program, Monitoring Kegiatan, Monitoring Anggaran, dan Monitoring Data. Setiap rincian kegiatan memiliki tombol Detail dan form pelaporan yang mencakup realisasi serapan, progres fisik, capaian peserta, Output, Outcome, serta unggahan foto atau PDF dokumentasi.',
        bigPicture: [
            'Rekap Total NPHD vs Terserap selalu tampil di header dan per-bidang (contoh format: Serapan / Pagu NPHD).',
            'Pengelompokan Bidang yang Rapi: Nama Bidang menjadi pembatas grup yang jelas tanpa pengulangan teks yang mengganggu.',
            'Sinkronisasi End-to-End: Setiap simpan di Mode Operator atau Akun Bidang langsung memperbarui status Program induknya.',
        ],
        details: [
            {
                title: 'Detail Field Form Pelaporan (Operator & Bidang)',
                items: [
                    'Waktu, Tempat/Lokasi, Wilayah (Kab/Kota), Target Peserta: Dapat diperbarui sesuai realisasi lapangan.',
                    'Realisasi Serap NPHD (Rp): Nominal dana yang benar-benar terserap (terpisah dari progres fisik).',
                    'Progres Pelaksanaan (0–100%): Persentase kemajuan fisik/substansi kegiatan.',
                    'Capaian Peserta (Orang): Jumlah peserta riil yang hadir/terlibat.',
                    'Output Kegiatan: Keluaran langsung kegiatan (mis. 165 asesor tersertifikasi, dokumen pedoman terbit).',
                    'Outcome Kegiatan: Dampak/hasil jangka menengah bagi organisasi atau masyarakat.',
                    'Dokumentasi Kegiatan: Upload file JPG, PNG, WEBP, atau PDF maksimal 5 MB.',
                ],
            },
        ],
        tips: 'Jangan samakan persentase serapan keuangan dengan progres fisik; kegiatan bisa saja 100% terlaksana secara fisik sementara SPJ keuangan baru 80%.',
    },
    {
        id: 'peta',
        badge: '06 · Geospasial Jabar',
        title: 'Peta Interaktif & Auto-Deteksi Multi-Wilayah',
        summary: 'Konversi otomatis teks lokasi/wilayah (termasuk singkatan & multi-kabupaten) menjadi titik koordinat di peta satelit kwardajabar.id.',
        routeSuperAdmin: '/admin/monitoring',
        routeAdmin: '/admin/monitoring',
        voiceScript: 'Modul keenam adalah Peta Interaktif dan Deteksi Multi-Wilayah. Tim tidak perlu repot mencari titik koordinat lintang dan bujur secara manual. Cukup ketik nama kabupaten, kota, atau singkatannya seperti KBB, Kab. Bandung, Tasikmalaya, hingga Kota Banjar dipisahkan tanda koma. Sistem JabarGeoResolver otomatis memecah teks tersebut dan menampilkan seluruh titik lokasi secara akurat di peta satelit portal publik.',
        bigPicture: [
            'Mendukung 27 Kabupaten/Kota (Kwarcab) se-Jawa Barat lengkap dengan koordinat akurat.',
            'Multi-Lokasi dalam 1 Kegiatan: Teks seperti "KBB, Kab. Bandung, Tasikmalaya, Ciamis, Bekasi, Karawang, Subang, Cirebon, Purwakarta, Indramayu, Kota Banjar" otomatis menjadi 11 pin berbeda di peta.',
            'Mendukung singkatan umum (KBB, PWK, Tasik, Kab./Kota) serta nama lokasi spesifik (Kiara Payung, Jatinangor, Gedung Pakuan, Cikutra, Cikarang, Cibinong, Singaparna, Palabuhanratu).',
        ],
        details: [
            {
                title: 'Aturan Penulisan Lokasi Agar Terdeteksi Maksimal',
                items: [
                    'Pisahkan beberapa wilayah dengan koma (,) atau garis miring (/).',
                    'Bedakan "Kota Bandung" vs "Kab. Bandung" dan "Kota Bekasi" vs "Kab. Bekasi" agar pin tidak tertukar.',
                    'Untuk kegiatan serentak seluruh daerah tanpa daftar kota, tulis "27 Kwarcab" atau "Se-Jawa Barat" agar otomatis tersebar ke seluruh 27 Kwarcab.',
                ],
            },
        ],
        tips: 'Output, Outcome, dan foto dokumentasi yang diunggah di RENBANG otomatis muncul pada detail popup marker di peta publik.',
    },
    {
        id: 'intelligence',
        badge: '07 · Analitik & Paparan',
        title: 'Data Intelligence Center, Matriks & Peta Masalah',
        summary: 'Olah data otomatis untuk bahan presentasi pimpinan: Keterkaitan Renstra, Output/Outcome, Frekuensi Kegiatan, Matriks Kuadran, dan AI Report.',
        routeSuperAdmin: '/super-admin/intelligence',
        routeAdmin: '/admin/evaluasi-laporan',
        voiceScript: 'Modul ketujuh adalah Data Intelligence Center. Di sini seluruh data mentah diolah menjadi bahan paparan siap presentasi: mulai dari penyelarasan ke lima Sasaran Strategis Renstra, kelengkapan Output dan Outcome, frekuensi tema dan wilayah kegiatan paling sering, matriks empat kuadran kinerja bidang, hingga deteksi otomatis masalah dan deviasi data. Pengelola juga dapat menghasilkan laporan AI atau PDF resmi.',
        bigPicture: [
            '4-Step Pipeline: 01. Consolidate Data -> 02. AI/LLM Processing -> 03. Human Validation & Review -> 04. Approved PDF Output.',
            '5 Sub-Tampilan Paparan: Keterkaitan Renstra, Output & Outcome, Frekuensi Kegiatan, Matriks Bidang (4 Kuadran), dan Peta Masalah.',
            'Koordinasi & Tindak Lanjut: Mencatat kendala lapangan, PIC, dan batas waktu penyelesaian.',
        ],
        details: [
            {
                title: 'Penjelasan 4 Kuadran Matriks Kinerja Bidang',
                items: [
                    'Optimal: Serapan keuangan >= 50% DAN Progres fisik >= 50%.',
                    'Fisik Cepat: Progres fisik >= 50%, namun serapan keuangan masih < 50% (perlu percepatan SPJ/pencairan).',
                    'Serapan Tinggi: Serapan keuangan >= 50%, namun progres fisik masih < 50% (perlu pengawalan pelaksanaan).',
                    'Perlu Akselerasi: Keduanya masih < 50%.',
                ],
            },
            {
                title: 'Deteksi Masalah Otomatis Sistem',
                items: [
                    'Deviasi Keuangan: Progres fisik >= 50% tetapi serapan masih Rp 0.',
                    'Deviasi Fisik: Anggaran sudah terserap tetapi progres fisik masih 0%.',
                    'Output/Outcome Kosong: Status kegiatan sudah Berjalan/Selesai namun kolom Output/Outcome belum diisi.',
                ],
            },
        ],
        tips: 'Gunakan filter "Semua (Paparan)" saat rapat pimpinan atau tekan "Generate Analisis AI / LLM" lalu review sebelum klik "Setujui & Publikasikan".',
    },
    {
        id: 'kwarcab',
        badge: '08 · Data Daerah',
        title: 'Kwarcab Se-Jabar & Formulir Publik',
        summary: 'Direktori 27 Kwartir Cabang se-Jawa Barat serta pengumpulan respon/usulan dari Kwarcab melalui formulir publik.',
        routeSuperAdmin: '/admin/kwarcab',
        routeAdmin: '/admin/kwarcab',
        voiceScript: 'Modul kedelapan adalah Kwarcab Se-Jabar. Menu ini menyimpan profil 27 Kwartir Cabang Kabupaten dan Kota se-Jawa Barat serta memantau respon yang dikirimkan Kwarcab melalui formulir publik.',
        bigPicture: [
            'Mencakup seluruh 27 Kwarcab di Jawa Barat.',
            'Terhubung dengan formulir publik (/form-kwarcab) untuk pengumpulan data dan aspirasi dari cabang.',
        ],
        details: [
            {
                title: 'Fitur Utama',
                items: [
                    'Lihat daftar 27 Kwarcab beserta status kelengkapan datanya.',
                    'Pantau respon formulir yang masuk dari pengurus Kwarcab.',
                ],
            },
        ],
        tips: 'Bagikan tautan formulir publik Kwarcab saat Rakerda atau Rakorwil untuk memperbarui data wilayah secara cepat.',
    },
];

const filteredModules = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return featureModules;
    return featureModules.filter((m) => {
        const hay = [
            m.title,
            m.summary,
            ...m.bigPicture,
            ...m.details.flatMap((d) => [d.title, ...d.items]),
        ]
            .join(' ')
            .toLowerCase();
        return hay.includes(q);
    });
});

const activeModule = computed(() => {
    return (
        filteredModules.value.find((m) => m.id === selectedModuleId.value) ||
        filteredModules.value[0] ||
        featureModules[0]
    );
});

function openModuleRoute(mod) {
    const target = props.mode === 'super_admin' ? mod.routeSuperAdmin : mod.routeAdmin;
    if (target) {
        router.push(target);
    }
}

// =========================================================================
// 2. PANDUAN & CHECKLIST SOP TIM RENBANG
// =========================================================================
const SOP_STORAGE_KEY = 'renbang_tim_sop_checklist_v1';
const sopGroups = [
    {
        id: 'awal_periode',
        title: 'A. Persiapan Awal Periode & Renstra (Tahunan / Awal Masa Bakti)',
        steps: [
            { id: 'sop-1', text: 'Pastikan Periode Kepengurusan aktif (2025–2030) sudah dibuat dan berstatus Aktif di menu Periode & Renstra.' },
            { id: 'sop-2', text: 'Verifikasi Visi, Misi, 4 Pilar, dan 5 Sasaran Strategis (SS-1 s.d. SS-5) beserta IKU Renstra sudah terisi lengkap.' },
            { id: 'sop-3', text: 'Pastikan 13 Bidang pelaksana aktif dan seluruh akun login Bidang sudah tertaut (user_id) di Manajemen Bidang.' },
        ],
    },
    {
        id: 'siklus_renja',
        title: 'B. Siklus Pengajuan Renja Bidang & ACC Super Admin',
        steps: [
            { id: 'sop-4', text: 'Buka jadwal Pengajuan Renja untuk tahun anggaran target di menu Rencana & Belanja, atur Deadline dan Catatan instruksi.' },
            { id: 'sop-5', text: 'Informasikan kepada 13 Bidang untuk menginput usulan Program, Kegiatan, Target Peserta, Lokasi/Wilayah, Output, Outcome, dan Usulan Anggaran.' },
            { id: 'sop-6', text: 'Lakukan review dan sinkronisasi pagu NPHD pada setiap pengajuan.' },
            { id: 'sop-7', text: 'Klik tombol Tetapkan / ACC pada Program yang disetujui agar perencanaan terkunci dan form Isi Laporan Bidang terbuka.' },
        ],
    },
    {
        id: 'monitoring_triwulan',
        title: 'C. Siklus Monitoring, Pelaporan & Peta Publik (Bulanan / Triwulanan)',
        steps: [
            { id: 'sop-8', text: 'Ingatkan Bidang atau gunakan Mode Operator untuk memperbarui Realisasi Serapan, Progres Fisik, Capaian Peserta, Output, Outcome, dan Dokumentasi.' },
            { id: 'sop-9', text: 'Periksa format penulisan Wilayah/Lokasi agar multi-kota dan singkatan (KBB, Kab. Bandung, Kota Banjar, dll.) terbaca di Peta Publik.' },
            { id: 'sop-10', text: 'Catat kendala lapangan beserta PIC dan batas waktu pada tab Koordinasi & Tindak Lanjut.' },
        ],
    },
    {
        id: 'paparan_pimpinan',
        title: 'D. Persiapan Rapat Pimpinan & Presentasi Data Intelligence',
        steps: [
            { id: 'sop-11', text: 'Buka Data Intelligence Center dan periksa 5 panel paparan (Keterkaitan Renstra, Output/Outcome, Frekuensi, Matriks Bidang, Peta Masalah).' },
            { id: 'sop-12', text: 'Klik Generate Analisis AI / LLM, tinjau narasi rekomendasi, lalu klik Simpan Review dan Setujui & Publikasikan.' },
            { id: 'sop-13', text: 'Unduh Annual Performance Report (PDF) atau jalankan Mode Auto-Presentasi Bersuara saat paparan.' },
        ],
    },
];

const completedSop = ref({});
function loadSopState() {
    try {
        const raw = localStorage.getItem(SOP_STORAGE_KEY);
        completedSop.value = raw ? JSON.parse(raw) : {};
    } catch {
        completedSop.value = {};
    }
}
function toggleSop(stepId) {
    completedSop.value = {
        ...completedSop.value,
        [stepId]: !completedSop.value[stepId],
    };
    try {
        localStorage.setItem(SOP_STORAGE_KEY, JSON.stringify(completedSop.value));
    } catch {
        // ignore storage quota errors
    }
}
function resetSop() {
    completedSop.value = {};
    localStorage.removeItem(SOP_STORAGE_KEY);
    toast.info('Checklist Direset', 'Semua item panduan SOP dikembalikan ke belum selesai.');
}
const totalSopSteps = sopGroups.reduce((acc, g) => acc + g.steps.length, 0);
const completedSopCount = computed(() => Object.values(completedSop.value).filter(Boolean).length);

// =========================================================================
// 3. AUTO-PRESENTASI & NARASI SUARA (WEB SPEECH API id-ID)
// =========================================================================
const presentationSlides = computed(() => {
    const s = liveConsolidation.value;
    const formatRp = (val) =>
        new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(val || 0);

    const totalProg = s?.total_program ?? 'seluruh';
    const totalGiat = s?.total_kegiatan ?? 'seluruh';
    const paguText = s ? formatRp(s.anggaran_pagu) : 'pagu NPHD aktif';
    const serapPct = s?.serapan_persen ?? 0;
    const fisikPct = s?.progres_fisik_persen ?? 0;
    const outPct = s?.output_outcome?.output_pct ?? 0;
    const outcomePct = s?.output_outcome?.outcome_pct ?? 0;
    const ssTerpetakan = s?.renstra_alignment?.sasaran_terpetakan ?? 5;
    const ssTotal = s?.renstra_alignment?.total_sasaran ?? 5;
    const detectedProblems = s?.problem_analysis?.detected_count ?? 0;

    return [
        {
            number: 1,
            kicker: 'Pembukaan · Sistem RENBANG Kwarda Jawa Barat',
            title: 'Ekosistem Perencanaan, Monitoring & Transparansi Publik',
            bullets: [
                'Satu sumber data terpadu antara sistem internal (renbang.kwardajabar.id) dan peta transparansi publik (kwardajabar.id).',
                'Mengelola 13 Bidang pelaksana di bawah acuan Renstra Masa Bakti 2025–2030.',
                'Data keuangan internal terlindungi; publik melihat sebaran program, lokasi, status, dan capaian dampak.',
            ],
            narration:
                'Selamat datang di paparan resmi Sistem Perencanaan dan Pengembangan, atau RENBANG, Kwartir Daerah Gerakan Pramuka Jawa Barat. Sistem ini mengintegrasikan pengelolaan internal tiga belas bidang dengan portal transparansi geospasial publik secara aman dan terstruktur dalam satu sumber data.',
        },
        {
            number: 2,
            kicker: 'Kompas Strategis · Renstra 2025–2030',
            title: 'Visi Pancawaluya & 5 Sasaran Strategis (SS-1 s.d. SS-5)',
            bullets: [
                'Visi: Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa.',
                '4 Pilar Strategi: Pendidikan & Karakter, Kelembagaan & Tata Kelola, Pengabdian & Lingkungan, serta Digital, Inovasi & Kemitraan.',
                `Saat ini ${ssTerpetakan} dari ${ssTotal} Sasaran Strategis telah terpetakan ke program kerja tahunan.`,
            ],
            narration: `Seluruh program kerja di RENBANG mengacu pada Visi Renstra Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa, melalui empat pilar dan lima Sasaran Strategis. Saat ini ${ssTerpetakan} dari ${ssTotal} Sasaran Strategis telah terpetakan langsung pada program kerja aktif.`,
        },
        {
            number: 3,
            kicker: 'Siklus Pengajuan · Kontrol Jadwal & ACC',
            title: 'Alur Pengajuan Renja Bidang & Penguncian Pasca-ACC',
            bullets: [
                'Super Admin membuka jadwal pengajuan Renja per tahun lengkap dengan batas waktu (deadline) dan catatan.',
                'Selama berstatus Direncanakan, Akun Bidang dapat menyusun, mengubah, dan menambah rincian kegiatan.',
                'Setelah di-ACC (Ditetapkan), perencanaan otomatis terkunci dan form Isi Laporan langsung terbuka.',
            ],
            narration:
                'Pada siklus perencanaan, Super Admin membuka jadwal pengajuan Renja beserta batas waktunya. Akun Bidang mengajukan program dan kegiatan selama jadwal terbuka. Begitu disetujui atau di-ACC oleh Super Admin, rencana kerja otomatis terkunci agar tidak berubah sepihak, dan akses pelaporan realisasi langsung terbuka bagi bidang.',
        },
        {
            number: 4,
            kicker: 'Kinerja Anggaran & Fisik · Live Snapshot TA 2026',
            title: 'Pemisahan Ketat Serapan Keuangan vs Progres Fisik',
            bullets: [
                `Cakupan kelolaan: ${totalProg} program kerja dan ${totalGiat} rincian kegiatan (${paguText}).`,
                `Realisasi serapan keuangan: ${serapPct}% | Rata-rata progres fisik pelaksanaan: ${fisikPct}%.`,
                'Pemisahan dua indikator ini mencegah bias laporan antara pencairan dana dan ketuntasan kegiatan.',
            ],
            narration: s
                ? `Berdasarkan data konsolidasi langsung tahun anggaran 2026, terdapat ${totalProg} program dan ${totalGiat} kegiatan dengan total pagu ${paguText}. Realisasi serapan keuangan tercatat ${serapPct} persen, sedangkan rata-rata progres fisik berada di ${fisikPct} persen. Keduanya dicatat terpisah sebagai sumber kebenaran kinerja.`
                : 'Sistem RENBANG memisahkan persentase serapan keuangan NPHD dan persentase progres fisik kegiatan secara ketat, sehingga pimpinan dapat melihat secara objektif mana kegiatan yang sudah terlaksana secara fisik namun administrasi keuangannya masih berjalan.',
        },
        {
            number: 5,
            kicker: 'Kualitas Pelaporan · Output, Outcome & Dokumentasi',
            title: 'Pengukuran Keluaran Nyata dan Dampak Organisasi',
            bullets: [
                `Kelengkapan Output tercatat ${outPct}% dan Outcome tercatat ${outcomePct}% dari seluruh kegiatan.`,
                'Setiap bidang dan operator wajib melengkapi Output (keluaran langsung), Outcome (dampak), serta bukti foto atau PDF.',
                'Data Output, Outcome, dan dokumentasi otomatis terhubung ke laporan tahunan dan popup peta publik.',
            ],
            narration: `Selain anggaran dan progres, sistem memantau kualitas dampak melalui kolom Output dan Outcome. Saat ini kelengkapan Output tercatat ${outPct} persen dan Outcome ${outcomePct} persen, lengkap dengan unggahan bukti dokumentasi kegiatan.`,
        },
        {
            number: 6,
            kicker: 'Transparansi Spasial · JabarGeoResolver',
            title: 'Peta Interaktif & Deteksi Otomatis 27 Kwarcab Se-Jabar',
            bullets: [
                'Satu kegiatan dengan banyak wilayah (mis. KBB, Kab. Bandung, Tasikmalaya, Kota Banjar) otomatis dipecah menjadi titik peta terpisah.',
                'Mengenali singkatan dan lokasi strategis di seluruh 27 Kabupaten dan Kota Jawa Barat.',
                'Memudahkan masyarakat dan pemangku kepentingan melihat pemerataan program secara geografis.',
            ],
            narration:
                'Pada sisi geospasial, mesin deteksi wilayah otomatis mengenali dua puluh tujuh Kabupaten dan Kota di Jawa Barat beserta singkatannya. Jika satu kegiatan dilaksanakan di beberapa daerah sekaligus, sistem otomatis menampilkannya pada masing-masing titik peta di portal publik.',
        },
        {
            number: 7,
            kicker: 'Data Intelligence · Matriks & Deteksi Masalah',
            title: 'Matriks Kuadran Bidang, Frekuensi & Peta Deviasi',
            bullets: [
                'Mengelompokkan bidang ke 4 kuadran: Optimal, Fisik Cepat, Serapan Tinggi, dan Perlu Akselerasi.',
                'Menampilkan tema kegiatan paling sering (Bimtek, Rakerda, Pembinaan, Akreditasi) serta bulan dan wilayah tersibuk.',
                `Sistem mendeteksi ${detectedProblems} temuan data otomatis yang disandingkan dengan modul Koordinasi & Tindak Lanjut.`,
            ],
            narration: `Melalui Data Intelligence Center, seluruh bidang dipetakan ke dalam empat kuadran kinerja serta dianalisis frekuensi tema dan sebaran wilayahnya. Sistem juga mendeteksi ${detectedProblems} temuan anomali data secara otomatis untuk ditindaklanjuti pada modul koordinasi.`,
        },
        {
            number: 8,
            kicker: 'Penutup · Langkah Strategis Tim Renbang',
            title: 'Validasi Manusia, Approved PDF & Arah Pencapaian Renstra',
            bullets: [
                'Gunakan fitur Generate Analisis AI/LLM sebagai draf awal, lalu lakukan validasi dan review oleh Tim Renbang.',
                'Publikasikan laporan berstatus Approved dan unduh Annual Performance Report dalam format PDF resmi.',
                'Gunakan rekomendasi berbasis Sasaran Strategis (SS-1 s.d. SS-5) sebagai dasar penetapan Renja tahun berikutnya.',
            ],
            narration:
                'Sebagai penutup, seluruh olahan data diakhiri dengan validasi oleh Tim Renbang sebelum disetujui menjadi laporan resmi PDF. Dengan alur ini, setiap rupiah NPHD, setiap kegiatan bidang, dan setiap rekomendasi evaluasi selalu terarah pada tercapainya Renstra Kwarda Jawa Barat. Terima kasih.',
        },
    ];
});

const currentSlideIndex = ref(0);
const isAutoPlaying = ref(false);
const isSpeaking = ref(false);
const voiceEnabled = ref(true);
const speechRate = ref(1.0);
const availableVoices = ref([]);
const selectedVoiceURI = ref('');
const presentationContainerRef = ref(null);

const speechSupported = typeof window !== 'undefined' && 'speechSynthesis' in window;
let fallbackTimer = null;

const currentSlide = computed(() => presentationSlides.value[currentSlideIndex.value] || presentationSlides.value[0]);

function loadVoices() {
    if (!speechSupported) return;
    const all = window.speechSynthesis.getVoices() || [];
    // Prioritize Indonesian voices first, then all others
    const sorted = [...all].sort((a, b) => {
        const aId = a.lang.toLowerCase().startsWith('id') ? 0 : 1;
        const bId = b.lang.toLowerCase().startsWith('id') ? 0 : 1;
        return aId - bId;
    });
    availableVoices.value = sorted;
    if (!selectedVoiceURI.value && sorted.length > 0) {
        const indonesian = sorted.find((v) => v.lang.toLowerCase().startsWith('id'));
        selectedVoiceURI.value = (indonesian || sorted[0]).voiceURI;
    }
}

function stopSpeech() {
    if (fallbackTimer) {
        clearTimeout(fallbackTimer);
        fallbackTimer = null;
    }
    if (speechSupported) {
        window.speechSynthesis.cancel();
    }
    isSpeaking.value = false;
}

function speakText(text, onEndCallback = null) {
    stopSpeech();

    if (!voiceEnabled.value || !speechSupported) {
        if (onEndCallback) {
            fallbackTimer = setTimeout(onEndCallback, 6500);
        }
        return;
    }

    const utterance = new SpeechSynthesisUtterance(text);
    utterance.lang = 'id-ID';
    utterance.rate = speechRate.value;

    const chosen = availableVoices.value.find((v) => v.voiceURI === selectedVoiceURI.value);
    if (chosen) {
        utterance.voice = chosen;
    }

    utterance.onstart = () => {
        isSpeaking.value = true;
    };
    utterance.onend = () => {
        isSpeaking.value = false;
        if (onEndCallback) onEndCallback();
    };
    utterance.onerror = () => {
        isSpeaking.value = false;
        if (onEndCallback) {
            fallbackTimer = setTimeout(onEndCallback, 3000);
        }
    };

    window.speechSynthesis.speak(utterance);
}

function playCurrentSlide(autoAdvance = false) {
    const slide = currentSlide.value;
    if (!slide) return;

    speakText(slide.narration, () => {
        if (!isAutoPlaying.value || !autoAdvance) return;
        if (currentSlideIndex.value < presentationSlides.value.length - 1) {
            currentSlideIndex.value++;
            playCurrentSlide(true);
        } else {
            isAutoPlaying.value = false;
            toast.success('Auto-Presentasi Selesai', 'Seluruh 8 slide paparan RENBANG telah selesai dibacakan.');
        }
    });
}

function startAutoPresentation() {
    if (isAutoPlaying.value) {
        pauseAutoPresentation();
        return;
    }
    isAutoPlaying.value = true;
    playCurrentSlide(true);
}

function pauseAutoPresentation() {
    isAutoPlaying.value = false;
    stopSpeech();
}

function goToSlide(idx) {
    const total = presentationSlides.value.length;
    currentSlideIndex.value = Math.max(0, Math.min(total - 1, idx));
    if (isAutoPlaying.value) {
        playCurrentSlide(true);
    } else if (voiceEnabled.value && isSpeaking.value) {
        playCurrentSlide(false);
    }
}

function readActiveModuleAloud() {
    const mod = activeModule.value;
    if (!mod) return;
    if (!speechSupported) {
        toast.info('Suara Tidak Didukung', 'Browser Anda belum mendukung Web Speech API.');
        return;
    }
    voiceEnabled.value = true;
    speakText(`${mod.title}. ${mod.voiceScript}`);
}

function toggleFullscreen() {
    const el = presentationContainerRef.value;
    if (!el) return;
    if (!document.fullscreenElement) {
        el.requestFullscreen?.().catch(() => {});
    } else {
        document.exitFullscreen?.().catch(() => {});
    }
}

onMounted(() => {
    loadSopState();
    fetchLiveSnapshot();
    if (speechSupported) {
        loadVoices();
        window.speechSynthesis.onvoiceschanged = loadVoices;
    }
});

onBeforeUnmount(() => {
    isAutoPlaying.value = false;
    stopSpeech();
});
</script>

<template>
    <div class="space-y-6">
        <!-- Header Banner -->
        <div class="bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 rounded-2xl p-6 text-white shadow-sm">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-purple-500/20 border border-purple-400/30 px-3 py-0.5 text-[11px] font-semibold text-purple-200 mb-2">
                        Khusus Tim RENBANG Kwarda Jawa Barat
                    </span>
                    <h1 class="text-xl sm:text-2xl font-bold tracking-tight">
                        Pusat Tutorial, Panduan SOP &amp; Auto-Presentasi Bersuara
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-3xl">
                        Dokumentasi rinci setiap fitur dari arsitektur besar hingga detail tombol &amp; validasi, checklist panduan kerja Tim Renbang, serta mode presentasi otomatis dengan narasi suara Bahasa Indonesia.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2 shrink-0">
                    <button
                        v-for="tab in [
                            { id: 'features', label: 'Detail Fitur Lengkap' },
                            { id: 'sop', label: `Panduan & SOP (${completedSopCount}/${totalSopSteps})` },
                            { id: 'presentation', label: 'Auto-Presentasi + Suara' },
                        ]"
                        :key="tab.id"
                        type="button"
                        @click="activeTab = tab.id"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold transition"
                        :class="activeTab === tab.id ? 'bg-white text-slate-900 shadow-sm' : 'bg-white/10 text-white hover:bg-white/20'"
                    >
                        {{ tab.label }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Interactive Mode Launchers -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold text-emerald-800">
                        Interaktif di Semua Halaman
                    </span>
                    <h2 class="text-sm font-bold text-slate-900 mt-1">Mode Panduan Kursor + Suara</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Aktifkan lalu arahkan kursor ke menu, grafik/chart, tabel, atau tombol mana saja di seluruh aplikasi untuk melihat dan mendengar penjelasannya secara langsung.
                    </p>
                </div>
                <button
                    type="button"
                    data-guide-ignore="true"
                    @click="guide.toggleHoverGuide()"
                    class="shrink-0 rounded-xl px-4 py-2.5 text-xs font-bold text-white shadow-sm transition"
                    :class="guide.hoverGuideEnabled ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'"
                >
                    {{ guide.hoverGuideEnabled ? 'Matikan Panduan Kursor' : 'Aktifkan Panduan Kursor' }}
                </button>
            </div>

            <div class="bg-white rounded-2xl border border-indigo-200 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex rounded-full bg-indigo-100 px-2.5 py-0.5 text-[10px] font-bold text-indigo-800">
                        Live Walkthrough Lintas Halaman
                    </span>
                    <h2 class="text-sm font-bold text-slate-900 mt-1">Auto-Jelajah Semua Fitur + Suara</h2>
                    <p class="text-xs text-slate-600 mt-0.5">
                        Sistem otomatis berpindah dari Dashboard, Renstra, Bidang, Perencanaan, Monitoring, Operator, Data Intelligence, hingga Kwarcab sambil membacakan narasi suara.
                    </p>
                </div>
                <button
                    type="button"
                    data-guide-ignore="true"
                    @click="guide.tourActive ? guide.stopTour() : guide.startTour(router, props.mode)"
                    class="shrink-0 rounded-xl px-4 py-2.5 text-xs font-bold text-white shadow-sm transition"
                    :class="guide.tourActive ? 'bg-rose-600 hover:bg-rose-700' : 'bg-indigo-600 hover:bg-indigo-700'"
                >
                    {{ guide.tourActive ? 'Hentikan Auto-Jelajah' : 'Mulai Auto-Jelajah Fitur' }}
                </button>
            </div>
        </div>

        <!-- TAB 1: DETAIL FITUR DARI BESAR SAMPAI KECIL -->
        <div v-if="activeTab === 'features'" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left Navigation + Search -->
            <div class="lg:col-span-4 space-y-3">
                <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-3">
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Cari fitur, tombol, atau aturan (mis. ACC, KBB, Kuadran)..."
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-600 focus:outline-none"
                    />
                    <div class="space-y-1.5">
                        <button
                            v-for="mod in filteredModules"
                            :key="mod.id"
                            type="button"
                            @click="selectedModuleId = mod.id"
                            class="w-full text-left rounded-xl border p-3 transition"
                            :class="activeModule?.id === mod.id ? 'border-purple-600 bg-purple-50/70' : 'border-slate-100 hover:bg-slate-50'"
                        >
                            <span class="text-[10px] font-bold uppercase tracking-wider text-purple-700 block">{{ mod.badge }}</span>
                            <span class="text-xs font-bold text-slate-900 block mt-0.5">{{ mod.title }}</span>
                        </button>
                        <p v-if="filteredModules.length === 0" class="text-xs text-slate-500 py-4 text-center">
                            Tidak ada modul yang cocok dengan pencarian "{{ searchQuery }}".
                        </p>
                    </div>
                </div>
            </div>

            <!-- Right Detail View -->
            <div v-if="activeModule" class="lg:col-span-8 bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <span class="inline-flex rounded-full bg-purple-50 border border-purple-200 px-2.5 py-0.5 text-[11px] font-bold text-purple-800">
                            {{ activeModule.badge }}
                        </span>
                        <h2 class="text-lg font-bold text-slate-900 mt-1.5">{{ activeModule.title }}</h2>
                        <p class="text-xs text-slate-600 mt-1">{{ activeModule.summary }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 shrink-0">
                        <button
                            type="button"
                            @click="isSpeaking ? stopSpeech() : readActiveModuleAloud()"
                            class="rounded-xl border px-3 py-2 text-xs font-semibold transition"
                            :class="isSpeaking ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-purple-200 bg-purple-50 text-purple-800 hover:bg-purple-100'"
                        >
                            {{ isSpeaking ? 'Hentikan Suara' : 'Bacakan Penjelasan (Suara)' }}
                        </button>
                        <button
                            type="button"
                            @click="openModuleRoute(activeModule)"
                            class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                        >
                            Buka Fitur &rarr;
                        </button>
                    </div>
                </div>

                <!-- Gambaran Besar -->
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-4 space-y-2">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Gambaran Besar &amp; Konsep Utama</h3>
                    <ul class="space-y-1.5 text-xs text-slate-700 list-disc list-inside">
                        <li v-for="(bp, idx) in activeModule.bigPicture" :key="idx">{{ bp }}</li>
                    </ul>
                </div>

                <!-- Detail Rinci (Kecil-kecil) -->
                <div class="space-y-4">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700">Rincian Teknis, Field, Tombol &amp; Aturan</h3>
                    <div v-for="(sec, sIdx) in activeModule.details" :key="sIdx" class="rounded-xl border border-slate-200/80 p-4 space-y-2">
                        <p class="text-xs font-bold text-slate-900">{{ sec.title }}</p>
                        <ul class="space-y-1.5 text-xs text-slate-600">
                            <li v-for="(item, iIdx) in sec.items" :key="iIdx" class="flex items-start gap-2">
                                <span class="mt-1 h-1.5 w-1.5 rounded-full bg-purple-600 shrink-0" />
                                <span>{{ item }}</span>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Tips Tim Renbang -->
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 text-xs text-emerald-950">
                    <strong class="block text-emerald-800 mb-0.5">Tips Praktis Tim RENBANG:</strong>
                    {{ activeModule.tips }}
                </div>
            </div>
        </div>

        <!-- TAB 2: PANDUAN & CHECKLIST SOP TIM RENBANG -->
        <div v-else-if="activeTab === 'sop'" class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Panduan Kerja &amp; Checklist SOP Tim RENBANG</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Progres checklist tersimpan otomatis di browser Anda ({{ completedSopCount }} dari {{ totalSopSteps }} langkah selesai).
                    </p>
                </div>
                <button
                    type="button"
                    @click="resetSop"
                    class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 shrink-0"
                >
                    Reset Checklist
                </button>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div v-for="group in sopGroups" :key="group.id" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-3">
                    <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-2">{{ group.title }}</h3>
                    <div class="space-y-2.5">
                        <label
                            v-for="step in group.steps"
                            :key="step.id"
                            class="flex items-start gap-3 rounded-xl border p-3 cursor-pointer transition"
                            :class="completedSop[step.id] ? 'bg-emerald-50/60 border-emerald-200' : 'bg-slate-50/50 border-slate-100 hover:bg-slate-50'"
                        >
                            <input
                                type="checkbox"
                                :checked="Boolean(completedSop[step.id])"
                                @change="toggleSop(step.id)"
                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                            />
                            <span class="text-xs leading-relaxed" :class="completedSop[step.id] ? 'line-through text-slate-400' : 'text-slate-700'">
                                {{ step.text }}
                            </span>
                        </label>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 3: AUTO-PRESENTASI & NARASI SUARA -->
        <div v-else-if="activeTab === 'presentation'" ref="presentationContainerRef" class="space-y-4 bg-slate-50 rounded-2xl p-2 sm:p-4">
            <!-- Presentation Controls -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="startAutoPresentation"
                        class="rounded-xl px-4 py-2 text-xs font-bold text-white shadow-sm transition"
                        :class="isAutoPlaying ? 'bg-rose-600 hover:bg-rose-700' : 'bg-purple-700 hover:bg-purple-800'"
                    >
                        {{ isAutoPlaying ? 'Jeda Auto-Presentasi' : 'Mulai Auto-Presentasi (Dengan Suara)' }}
                    </button>
                    <button
                        type="button"
                        @click="goToSlide(currentSlideIndex - 1)"
                        :disabled="currentSlideIndex === 0"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 disabled:opacity-40"
                    >
                        &larr; Sebelumnya
                    </button>
                    <button
                        type="button"
                        @click="goToSlide(currentSlideIndex + 1)"
                        :disabled="currentSlideIndex === presentationSlides.length - 1"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 disabled:opacity-40"
                    >
                        Berikutnya &rarr;
                    </button>
                    <button
                        type="button"
                        @click="isSpeaking ? stopSpeech() : playCurrentSlide(false)"
                        class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-800 hover:bg-indigo-100"
                    >
                        {{ isSpeaking ? 'Diamkan Suara' : 'Bacakan Slide Ini' }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <label class="inline-flex items-center gap-1.5 text-slate-700 font-medium">
                        <input v-model="voiceEnabled" type="checkbox" class="rounded border-slate-300 text-purple-700" />
                        Suara Aktif
                    </label>
                    <select
                        v-if="availableVoices.length"
                        v-model="selectedVoiceURI"
                        class="max-w-[190px] rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700"
                    >
                        <option v-for="v in availableVoices" :key="v.voiceURI" :value="v.voiceURI">
                            {{ v.name }} ({{ v.lang }})
                        </option>
                    </select>
                    <select
                        v-model.number="speechRate"
                        class="rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs text-slate-700"
                    >
                        <option :value="0.85">0.85x</option>
                        <option :value="1.0">1.0x Normal</option>
                        <option :value="1.15">1.15x</option>
                        <option :value="1.3">1.3x</option>
                    </select>
                    <button
                        type="button"
                        @click="toggleFullscreen"
                        class="rounded-xl border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200"
                    >
                        Layar Penuh
                    </button>
                </div>
            </div>

            <!-- Slide Stage -->
            <div class="bg-gradient-to-br from-slate-900 via-indigo-950 to-purple-950 rounded-3xl p-6 sm:p-10 text-white shadow-lg min-h-[380px] flex flex-col justify-between">
                <div class="space-y-5">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center rounded-full bg-white/10 border border-white/15 px-3 py-1 text-xs font-semibold text-purple-200">
                            {{ currentSlide.kicker }}
                        </span>
                        <span class="text-xs font-mono text-slate-300">
                            Slide {{ currentSlide.number }} / {{ presentationSlides.length }}
                        </span>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-bold tracking-tight leading-snug">
                        {{ currentSlide.title }}
                    </h2>

                    <div class="grid grid-cols-1 gap-3 pt-2">
                        <div
                            v-for="(bullet, bIdx) in currentSlide.bullets"
                            :key="bIdx"
                            class="rounded-2xl bg-white/10 border border-white/10 px-4 py-3 text-sm text-slate-100 flex items-start gap-3"
                        >
                            <span class="mt-1 h-2 w-2 rounded-full bg-emerald-400 shrink-0" />
                            <span>{{ bullet }}</span>
                        </div>
                    </div>
                </div>

                <!-- Narration Script Subtitle Bar -->
                <div class="mt-8 pt-4 border-t border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-xs text-purple-100/90 leading-relaxed max-w-4xl">
                        <span class="font-bold uppercase tracking-wider text-emerald-300 mr-2">
                            {{ isSpeaking ? 'Sedang Membacakan:' : 'Naskah Narasi:' }}
                        </span>
                        {{ currentSlide.narration }}
                    </div>
                </div>
            </div>

            <!-- Slide Strip Selector -->
            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2">
                <button
                    v-for="(sl, idx) in presentationSlides"
                    :key="sl.number"
                    type="button"
                    @click="goToSlide(idx)"
                    class="rounded-xl border p-2.5 text-left transition"
                    :class="currentSlideIndex === idx ? 'border-purple-600 bg-purple-50 text-purple-900' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                >
                    <span class="text-[10px] font-bold block">Slide {{ sl.number }}</span>
                    <span class="text-[11px] font-semibold line-clamp-1 mt-0.5">{{ sl.title }}</span>
                </button>
            </div>
        </div>
    </div>
</template>
