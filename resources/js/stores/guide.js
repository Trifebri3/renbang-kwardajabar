import { defineStore } from 'pinia';
import { computed, nextTick, ref } from 'vue';

const KNOWLEDGE_BASE = [
    {
        match: ['data intelligence', 'intelligence'],
        badge: 'Menu · Analitik',
        title: 'Data Intelligence Center',
        description: 'Pusat olah data otomatis: penyelarasan ke Sasaran Strategis Renstra, kelengkapan Output/Outcome, frekuensi kegiatan, matriks 4 kuadran bidang, peta masalah, serta generator laporan AI & PDF.',
    },
    {
        match: ['rencana & belanja', 'rencana dan belanja', 'pengajuan renja'],
        badge: 'Menu · Perencanaan',
        title: 'Rencana, Belanja & Jadwal Renja',
        description: 'Kelola Program & Kegiatan NPHD per periode, buka/tutup jadwal pengajuan Renja Bidang beserta deadline, dan tekan ACC/Tetapkan agar rencana terkunci dan pelaporan Bidang terbuka.',
    },
    {
        match: ['periode & renstra', 'periode dan renstra', 'renstra'],
        badge: 'Menu · Strategis',
        title: 'Periode Kepengurusan & Renstra',
        description: 'Mengatur Masa Bakti aktif (2025–2030), Visi Pancawaluya, 4 Pilar, dan 5 Sasaran Strategis (SS-1 s.d. SS-5) beserta IKU yang menjadi acuan seluruh analisis RENBANG.',
    },
    {
        match: ['manajemen bidang', '13 bidang'],
        badge: 'Menu · Organisasi',
        title: 'Manajemen 13 Bidang & Tautan Akun',
        description: 'Mengelola struktur 13 Bidang Kwarda Jabar dan menautkan akun login masing-masing Bidang agar tiap bidang bisa mengajukan Renja dan mengisi laporan realisasi sendiri.',
    },
    {
        match: ['monitoring', 'rekapitulasi'],
        badge: 'Menu · Monitoring',
        title: 'Monitoring Program, Kegiatan & Anggaran',
        description: 'Memantau realisasi serapan NPHD vs Pagu, progres fisik, capaian peserta, Output, Outcome, serta detail lokasi kegiatan yang tersinkron ke Peta Publik.',
    },
    {
        match: ['mode operator', 'operator renbang'],
        badge: 'Workspace · Input Cepat',
        title: 'Mode Operator RENBANG',
        description: 'Workspace khusus Operator untuk menginput cepat realisasi serapan anggaran, progres fisik (0–100%), capaian peserta, Output, Outcome, dan unggah dokumentasi foto/PDF.',
    },
    {
        match: ['evaluasi & laporan', 'evaluasi dan laporan'],
        badge: 'Menu · Evaluasi',
        title: 'Evaluasi & Laporan',
        description: 'Menyajikan konsolidasi kinerja bidang, Data Intelligence, Koordinasi tindak lanjut, dan laporan tahunan resmi berstatus Approved.',
    },
    {
        match: ['kwarcab se-jabar', 'kwarcab'],
        badge: 'Menu · Daerah',
        title: 'Direktori 27 Kwarcab Se-Jawa Barat',
        description: 'Memantau data 27 Kwartir Cabang Kabupaten/Kota se-Jabar serta respon formulir publik yang dikirimkan oleh pengurus cabang.',
    },
    {
        match: ['panduan & presentasi', 'tutorial'],
        badge: 'Menu · Panduan',
        title: 'Pusat Tutorial, SOP & Auto-Presentasi',
        description: 'Berisi panduan rinci setiap fitur, checklist SOP Tim Renbang, aktivasi Mode Panduan Kursor, dan Auto-Jelajah seluruh fitur dengan narasi suara.',
    },
    {
        match: ['it tools'],
        badge: 'Menu · Teknis',
        title: 'IT Tools & Keamanan',
        description: 'Alat diagnostik teknis, log sistem, dan pemeliharaan khusus Super Admin.',
    },
    {
        match: ['pagu nphd', 'total pagu'],
        badge: 'Indikator Keuangan',
        title: 'Total Pagu Anggaran NPHD',
        description: 'Plafon anggaran hibah NPHD yang ditetapkan untuk program/kegiatan. Angka ini bersifat internal dan tidak diekspos ke portal publik kwardajabar.id.',
    },
    {
        match: ['serapan', 'realisasi serap'],
        badge: 'Indikator Keuangan',
        title: 'Realisasi Serapan Keuangan',
        description: 'Nominal dan persentase dana NPHD yang sudah terealisasi/terserap. Dicatat terpisah dari progres fisik agar evaluasi keuangan dan pelaksanaan tetap objektif.',
    },
    {
        match: ['progres fisik', 'rata-rata progres'],
        badge: 'Indikator Fisik',
        title: 'Progres Fisik / Pelaksanaan',
        description: 'Persentase ketuntasan pelaksanaan kegiatan di lapangan (0–100%), diukur terpisah dari serapan anggaran.',
    },
    {
        match: ['output', 'outcome'],
        badge: 'Indikator Dampak',
        title: 'Capaian Output & Outcome',
        description: 'Output adalah keluaran langsung kegiatan (mis. jumlah peserta lulus/dokumen terbit), sedangkan Outcome adalah dampak jangka menengah bagi organisasi dan masyarakat.',
    },
    {
        match: ['kuadran', 'matriks'],
        badge: 'Analitik Matriks',
        title: 'Matriks 4 Kuadran Kinerja Bidang',
        description: 'Memetakan bidang berdasarkan Serapan Keuangan (%) vs Progres Fisik (%): Optimal (>=50% keduanya), Fisik Cepat, Serapan Tinggi, dan Perlu Akselerasi.',
    },
    {
        match: ['frekuensi', 'tema', 'wilayah pelaksanaan'],
        badge: 'Analitik Sebaran',
        title: 'Frekuensi Kegiatan, Tema & Wilayah',
        description: 'Menunjukkan jenis kegiatan yang paling sering dilaksanakan, bidang paling aktif, distribusi bulan sibuk, dan sebaran wilayah Kab/Kota.',
    },
    {
        match: ['masalah', 'deviasi', 'kendala', 'koordinasi'],
        badge: 'Analitik Risiko',
        title: 'Peta Masalah, Deviasi & Koordinasi',
        description: 'Mendeteksi otomatis ketimpangan serapan vs progres, Output/Outcome yang masih kosong, serta menampilkan kendala koordinasi lapangan beserta PIC tindak lanjutnya.',
    },
    {
        match: ['generate analisis ai', 'ai / llm'],
        badge: 'Aksi AI Engine',
        title: 'Generate Analisis AI / LLM',
        description: 'Membuat draf Laporan Kinerja Tahunan secara otomatis dari data konsolidasi real-time, lengkap dengan ringkasan eksekutif dan rekomendasi pencapaian Renstra.',
    },
    {
        match: ['live pdf', 'download pdf'],
        badge: 'Ekspor Dokumen',
        title: 'Pratinjau & Unduh Laporan PDF',
        description: 'Menampilkan atau mengunduh Annual Performance Report resmi dalam format PDF siap cetak dan paparan pimpinan.',
    },
    {
        match: ['tetapkan', 'acc'],
        badge: 'Aksi Pengesahan',
        title: 'Tetapkan / ACC Program Renja',
        description: 'Mengesahkan usulan Renja dari status Direncanakan menjadi Ditetapkan. Setelah di-ACC, perencanaan terkunci bagi Bidang dan form Isi Laporan otomatis terbuka.',
    },
    {
        match: ['simpan jadwal', 'deadline pengajuan'],
        badge: 'Kontrol Renja',
        title: 'Pengaturan Jadwal & Deadline Renja',
        description: 'Membuka atau menutup periode pengajuan Renja Bidang untuk tahun tertentu beserta batas waktu (deadline) otomatis.',
    },
];

function buildTourSteps(role) {
    const isSuper = role === 'super_admin';
    const steps = [];

    if (isSuper) {
        steps.push({
            id: 'tour-dashboard',
            route: '/super-admin/dashboard',
            selector: 'main',
            badge: 'Langkah 1 · Ringkasan Eksekutif',
            title: 'Dashboard Utama Super Admin RENBANG',
            description: 'Titik kendali utama untuk memantau ringkasan sistem, pengguna aktif, serta kondisi periode kepengurusan.',
            narration: 'Selamat datang di Auto-Jelajah Sistem RENBANG. Kita mulai dari Dashboard Utama Super Admin, pusat kendali untuk memantau ringkasan pengguna, peran, dan status sistem secara menyeluruh.',
        });
        steps.push({
            id: 'tour-periode',
            route: '/super-admin/periode',
            selector: 'main',
            badge: 'Langkah 2 · Fondasi Strategis',
            title: 'Periode Kepengurusan & Renstra (SS-1 s.d. SS-5)',
            description: 'Mengatur Masa Bakti aktif, Visi Pancawaluya, 4 Pilar, dan 5 Sasaran Strategis beserta IKU yang mengikat seluruh analisis.',
            narration: 'Berikutnya adalah menu Periode dan Renstra. Di halaman ini Tim Renbang menetapkan Visi, Misi, empat pilar, dan lima Sasaran Strategis dari SS-1 sampai SS-5 yang menjadi kompas seluruh program dan rekomendasi.',
        });
        steps.push({
            id: 'tour-bidang',
            route: '/super-admin/bidang',
            selector: 'main',
            badge: 'Langkah 3 · 13 Bidang Pelaksana',
            title: 'Manajemen Bidang & Penautan Akun',
            description: 'Struktur resmi 13 Bidang Kwarda Jawa Barat beserta penautan akun login masing-masing Bidang.',
            narration: 'Sekarang kita berada di Manajemen Bidang. Struktur tiga belas bidang dijaga konsisten di sini, termasuk penautan akun pengguna masing-masing bidang agar mereka dapat login dan mengelola Renja bidangnya.',
        });
        steps.push({
            id: 'tour-perencanaan',
            route: '/super-admin/perencanaan',
            selector: 'main',
            badge: 'Langkah 4 · Jadwal Renja & ACC',
            title: 'Rencana & Belanja, Jadwal Renja & Kunci Pasca-ACC',
            description: 'Membuka jadwal pengajuan Renja per tahun dengan deadline, mengelola pagu NPHD, dan melakukan ACC program.',
            narration: 'Di menu Rencana dan Belanja, Super Admin dapat membuka atau menutup jadwal pengajuan Renja Bidang per tahun lengkap dengan tanggal deadline. Program yang sudah di-ACC akan otomatis terkunci untuk edit dan terbuka untuk pelaporan.',
        });
    }

    steps.push({
        id: 'tour-monitoring',
        route: '/admin/monitoring',
        selector: 'main',
        badge: isSuper ? 'Langkah 5 · Monitoring Realisasi' : 'Langkah 1 · Monitoring Realisasi',
        title: 'Monitoring Program, Kegiatan & Anggaran NPHD',
        description: 'Memantau rekap Pagu NPHD vs Serapan, progres fisik, capaian peserta, Output, Outcome, dan detail per kegiatan.',
        narration: 'Sekarang kita masuk ke halaman Monitoring. Di sini Tim Renbang memantau rekapitulasi anggaran NPHD dan serapan per bidang, progres fisik kegiatan, capaian peserta, serta rincian Output dan Outcome.',
    });

    steps.push({
        id: 'tour-operator',
        route: '/admin/operator',
        selector: 'main',
        badge: isSuper ? 'Langkah 6 · Input Cepat Operator' : 'Langkah 2 · Input Cepat Operator',
        title: 'Mode Operator · Pelaporan & Dokumentasi',
        description: 'Workspace input cepat realisasi serapan, progres fisik, Output, Outcome, dan unggah dokumentasi foto/PDF.',
        narration: 'Ini adalah Mode Operator RENBANG. Operator atau Tim Renbang dapat memperbarui realisasi serapan, progres fisik, jumlah peserta, Output, Outcome, serta mengunggah bukti dokumentasi kegiatan secara cepat.',
    });

    steps.push({
        id: 'tour-intelligence',
        route: isSuper ? '/super-admin/intelligence' : '/admin/evaluasi-laporan',
        selector: 'main',
        badge: isSuper ? 'Langkah 7 · Data Intelligence & Paparan' : 'Langkah 3 · Evaluasi & Analitik',
        title: 'Data Intelligence, Matriks Kinerja & Keterkaitan Renstra',
        description: 'Olah data siap presentasi: Keterkaitan Renstra, Output/Outcome, Frekuensi Kegiatan, Matriks 4 Kuadran, Peta Masalah, dan Export PDF.',
        narration: 'Di Data Intelligence Center, seluruh data diolah otomatis menjadi bahan paparan: keterkaitan ke lima Sasaran Strategis Renstra, kelengkapan Output dan Outcome, frekuensi kegiatan terbanyak, matriks empat kuadran bidang, peta masalah, hingga laporan PDF resmi.',
    });

    steps.push({
        id: 'tour-kwarcab',
        route: '/admin/kwarcab',
        selector: 'main',
        badge: isSuper ? 'Langkah 8 · 27 Kwarcab Se-Jabar' : 'Langkah 4 · 27 Kwarcab Se-Jabar',
        title: 'Direktori 27 Kwarcab & Formulir Publik',
        description: 'Memantau profil 27 Kwartir Cabang Kabupaten/Kota se-Jawa Barat beserta respon formulir publik.',
        narration: 'Terakhir, di menu Kwarcab Se-Jabar, Tim Renbang dapat memantau direktori dua puluh tujuh Kwartir Cabang Kabupaten dan Kota se-Jawa Barat. Demikian penjelajahan otomatis seluruh fitur utama sistem RENBANG. Terima kasih.',
    });

    return steps;
}

export const useGuideStore = defineStore('guide', () => {
    const hoverGuideEnabled = ref(false);
    const voiceEnabled = ref(true);
    const speechRate = ref(1.0);
    const isSpeaking = ref(false);
    const availableVoices = ref([]);
    const selectedVoiceURI = ref('');

    const hoverTargetRect = ref(null);
    const hoverInfo = ref(null);

    const tourActive = ref(false);
    const tourPaused = ref(false);
    const tourStepIndex = ref(0);
    const tourRole = ref('super_admin');
    const tourTargetRect = ref(null);

    const speechSupported = typeof window !== 'undefined' && 'speechSynthesis' in window;
    let fallbackTimer = null;

    const tourSteps = computed(() => buildTourSteps(tourRole.value));
    const currentTourStep = computed(() => tourSteps.value[tourStepIndex.value] || null);

    function loadVoices() {
        if (!speechSupported) return;
        const all = window.speechSynthesis.getVoices() || [];
        const sorted = [...all].sort((a, b) => {
            const aId = a.lang.toLowerCase().startsWith('id') ? 0 : 1;
            const bId = b.lang.toLowerCase().startsWith('id') ? 0 : 1;
            return aId - bId;
        });
        availableVoices.value = sorted;
        if (!selectedVoiceURI.value && sorted.length > 0) {
            const idVoice = sorted.find((v) => v.lang.toLowerCase().startsWith('id'));
            selectedVoiceURI.value = (idVoice || sorted[0]).voiceURI;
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

    function speak(text, onEnd = null) {
        stopSpeech();
        if (!text) {
            if (onEnd) onEnd();
            return;
        }

        if (!voiceEnabled.value || !speechSupported) {
            if (onEnd) {
                fallbackTimer = setTimeout(onEnd, 6000);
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
            if (onEnd) onEnd();
        };
        utterance.onerror = () => {
            isSpeaking.value = false;
            if (onEnd) {
                fallbackTimer = setTimeout(onEnd, 3500);
            }
        };

        window.speechSynthesis.speak(utterance);
    }

    function resolveElementGuide(rawEl) {
        if (!rawEl || !(rawEl instanceof Element)) return null;
        if (rawEl.closest('[data-guide-ignore="true"]')) return null;

        const explicit = rawEl.closest('[data-guide]');
        if (explicit) {
            return {
                el: explicit,
                badge: explicit.getAttribute('data-guide-badge') || 'Panduan Fitur',
                title: explicit.getAttribute('data-guide-title') || 'Elemen RENBANG',
                description: explicit.getAttribute('data-guide') || '',
            };
        }

        const candidate = rawEl.closest('aside a, aside button, header button, main button, main a, table, th, canvas, svg, select, input, textarea, .rounded-2xl, .rounded-xl');
        if (!candidate) return null;

        const textContent = (
            candidate.getAttribute('aria-label') ||
            candidate.getAttribute('placeholder') ||
            candidate.textContent ||
            ''
        )
            .replace(/\s+/g, ' ')
            .trim();

        const lower = textContent.toLowerCase();
        for (const entry of KNOWLEDGE_BASE) {
            if (entry.match.some((kw) => lower.includes(kw))) {
                return {
                    el: candidate,
                    badge: entry.badge,
                    title: entry.title,
                    description: entry.description,
                };
            }
        }

        const tag = candidate.tagName.toLowerCase();
        if (tag === 'canvas' || tag === 'svg') {
            return {
                el: candidate,
                badge: 'Visualisasi / Grafik',
                title: 'Grafik & Indikator Visual',
                description: 'Menampilkan visualisasi capaian data RENBANG secara real-time berdasarkan filter tahun dan bidang yang dipilih.',
            };
        }
        if (tag === 'table') {
            return {
                el: candidate,
                badge: 'Tabel Data',
                title: 'Tabel Rekapitulasi RENBANG',
                description: 'Menampilkan daftar rincian data terstruktur. Gunakan filter di atas tabel atau tombol aksi di kolom kanan untuk mengelola data.',
            };
        }
        if (tag === 'select' || tag === 'input' || tag === 'textarea') {
            return {
                el: candidate,
                badge: 'Kontrol Input / Filter',
                title: candidate.getAttribute('placeholder') || 'Kolom Isian / Filter Data',
                description: 'Gunakan kolom ini untuk menyaring tampilan data atau mengisi informasi program, kegiatan, dan pelaporan.',
            };
        }
        if (tag === 'button' || tag === 'a') {
            if (!textContent || textContent.length > 80) return null;
            return {
                el: candidate,
                badge: 'Tombol Aksi / Navigasi',
                title: textContent,
                description: `Klik "${textContent}" untuk menjalankan aksi atau membuka tampilan terkait pada sistem RENBANG.`,
            };
        }

        return null;
    }

    function toggleHoverGuide(forceState = null) {
        const next = forceState !== null ? Boolean(forceState) : !hoverGuideEnabled.value;
        hoverGuideEnabled.value = next;
        if (!next) {
            hoverTargetRect.value = null;
            hoverInfo.value = null;
            if (!tourActive.value) stopSpeech();
        } else {
            loadVoices();
        }
    }

    async function runCurrentTourStep(router) {
        const step = currentTourStep.value;
        if (!step || !tourActive.value || tourPaused.value) return;

        if (router.currentRoute.value.path !== step.route) {
            await router.push(step.route);
        }

        await nextTick();
        let targetEl = null;
        for (let attempt = 0; attempt < 15; attempt++) {
            targetEl = document.querySelector(step.selector);
            if (targetEl) break;
            await new Promise((r) => setTimeout(r, 150));
        }

        if (targetEl) {
            targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            const rect = targetEl.getBoundingClientRect();
            tourTargetRect.value = {
                top: Math.max(8, rect.top),
                left: Math.max(8, rect.left),
                width: Math.min(window.innerWidth - 16, rect.width),
                height: Math.min(window.innerHeight - 16, rect.height),
            };
        } else {
            tourTargetRect.value = null;
        }

        speak(step.narration, () => {
            if (!tourActive.value || tourPaused.value) return;
            if (tourStepIndex.value < tourSteps.value.length - 1) {
                tourStepIndex.value++;
                runCurrentTourStep(router);
            } else {
                tourActive.value = false;
                tourTargetRect.value = null;
            }
        });
    }

    function startTour(router, role = 'super_admin') {
        loadVoices();
        tourRole.value = role === 'admin' ? 'admin' : 'super_admin';
        tourStepIndex.value = 0;
        tourPaused.value = false;
        tourActive.value = true;
        runCurrentTourStep(router);
    }

    function pauseTour() {
        tourPaused.value = true;
        stopSpeech();
    }

    function resumeTour(router) {
        if (!tourActive.value) return;
        tourPaused.value = false;
        runCurrentTourStep(router);
    }

    function nextStep(router) {
        if (!tourActive.value) return;
        if (tourStepIndex.value < tourSteps.value.length - 1) {
            tourStepIndex.value++;
            tourPaused.value = false;
            runCurrentTourStep(router);
        }
    }

    function prevStep(router) {
        if (!tourActive.value) return;
        if (tourStepIndex.value > 0) {
            tourStepIndex.value--;
            tourPaused.value = false;
            runCurrentTourStep(router);
        }
    }

    function stopTour() {
        tourActive.value = false;
        tourPaused.value = false;
        tourTargetRect.value = null;
        stopSpeech();
    }

    return {
        hoverGuideEnabled,
        voiceEnabled,
        speechRate,
        isSpeaking,
        availableVoices,
        selectedVoiceURI,
        hoverTargetRect,
        hoverInfo,
        tourActive,
        tourPaused,
        tourStepIndex,
        tourSteps,
        currentTourStep,
        tourTargetRect,
        speechSupported,
        loadVoices,
        speak,
        stopSpeech,
        resolveElementGuide,
        toggleHoverGuide,
        startTour,
        pauseTour,
        resumeTour,
        nextStep,
        prevStep,
        stopTour,
    };
});
