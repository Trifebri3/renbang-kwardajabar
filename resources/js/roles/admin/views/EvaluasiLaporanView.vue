<script setup>
import { computed, onMounted, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();
const evaluasi = ref(null);
const selectedYear = ref(2026);
const activeLayer = ref('kwarda');
const selectedKwarcabFormId = ref(null);
const activeSubmodule = ref('kpi');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const loading = ref(true);
const showLivePdfModal = ref(false);
const pdfTimestamp = ref(Date.now());

const livePdfUrl = computed(() => `/api/admin/evaluasi-laporan/pdf?tahun=${selectedYear.value}&inline=1&t=${pdfTimestamp.value}`);

const submodules = [
    { key: 'kpi', label: 'Evaluasi Kinerja & KPI' },
    { key: 'keuangan', label: 'Evaluasi Keuangan' },
    { key: 'program', label: 'Evaluasi Program' },
    { key: 'dampak', label: 'Hasil & Dampak' },
    { key: 'manajemen', label: 'Tinjauan Manajemen' },
    { key: 'laporan', label: 'Laporan & Jejak Audit' },
    { key: 'datascience', label: 'Data Sains, NLP & Systems Thinking' },
];

const statusClasses = {
    Terverifikasi: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Menunggu Review': 'bg-amber-50 text-amber-700 border-amber-200',
};

const reportComponentLabels = [
    { key: 'executive_summary', title: '1. Ringkasan Eksekutif', subtitle: 'Gambaran umum performa organisasi.' },
    { key: 'strategic_achievement', title: '2. Capaian Strategis', subtitle: 'Ketercapaian sasaran Renstra.' },
    { key: 'financial_performance', title: '3. Kinerja Keuangan', subtitle: 'Analisis realisasi dan efisiensi anggaran.' },
    { key: 'program_performance', title: '4. Kinerja Program', subtitle: 'Capaian output dan pelaksanaan kegiatan.' },
    { key: 'challenges_findings', title: '5. Kendala & Temuan', subtitle: 'Deviasi, kendala, dan isu koordinasi.' },
    { key: 'strategic_recommendations', title: '6. Rekomendasi Strategis', subtitle: 'Langkah perbaikan dan tindak lanjut.' },
    { key: 'next_year_planning', title: '7. Perencanaan Tahun Berikutnya', subtitle: 'Masukan untuk siklus Renja mendatang.' },
];

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

function formatNumber(num) {
    return new Intl.NumberFormat('id-ID').format(num || 0);
}

const maxTrendPagu = computed(() => {
    const rows = evaluasi.value?.annual_review?.trend_by_year || [];
    return Math.max(1, ...rows.map((r) => Math.max(r.pagu || 0, r.serapan || 0)));
});

const comparisonInsight = computed(() => {
    const ar = evaluasi.value?.annual_review;
    if (!ar) return '';
    const dev = Number(ar.deviasi_keuangan_vs_fisik || 0);
    const devText =
        dev === 0
            ? 'seimbang (0 poin deviasi)'
            : dev > 0
              ? `serapan anggaran lebih tinggi ${dev} poin dibanding progres fisik`
              : `progres fisik lebih tinggi ${Math.abs(dev)} poin dibanding serapan anggaran`;

    return `Pada TA ${selectedYear.value}, total pagu sebesar ${formatRupiah(ar.anggaran_pagu)} dengan realisasi ${formatRupiah(ar.anggaran_serapan)} (${ar.penyerapan_anggaran}%) dan penyelesaian program ${ar.rata_rata_ketercapaian}% (${ar.kegiatan_selesai}/${ar.total_kegiatan} kegiatan selesai). Kondisi keuangan vs fisik saat ini ${devText}.`;
});

async function fetchEvaluasi(year, notify = false) {
    loading.value = true;
    selectedYear.value = year;
    try {
        const { data } = await api.get('/api/admin/evaluasi-laporan', {
            params: {
                tahun: year,
                ...(selectedKwarcabFormId.value ? { form_id: selectedKwarcabFormId.value } : {}),
            },
        });
        evaluasi.value = data;
        if (!selectedKwarcabFormId.value && data.kwarcab_evaluation?.selected_form?.id) {
            selectedKwarcabFormId.value = data.kwarcab_evaluation.selected_form.id;
        }
        pdfTimestamp.value = Date.now();
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (notify) {
            toast.info(`Tahun ${year} dipilih`, `Menampilkan evaluasi kinerja organisasi TA ${year}.`);
        }
    } catch (error) {
        toast.error('Gagal memuat evaluasi & laporan', error.response?.data?.message || 'Terjadi kesalahan saat mengambil data.');
    } finally {
        loading.value = false;
    }
}

function downloadAnnualPdf() {
    window.open(`/api/admin/evaluasi-laporan/pdf?tahun=${selectedYear.value}`, '_blank');
    toast.success('Mengunduh Laporan Resmi PDF', `Laporan Kinerja Tahunan TA ${selectedYear.value} beserta grafik statistik sedang diunduh.`);
}

function openLivePdf() {
    pdfTimestamp.value = Date.now();
    showLivePdfModal.value = true;
}

onMounted(() => fetchEvaluasi(selectedYear.value, false));
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <!-- Executive IOPMS Header -->
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                        IOPMS · Satu Organisasi, Satu Sistem Data, Satu Dashboard Kinerja
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold mt-1">
                        Evaluasi &amp; Laporan Kinerja Organisasi ({{ selectedYear }})
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-1">
                        Status: <strong class="text-white">{{ evaluasi?.annual_review?.status || 'Memuat...' }}</strong>
                        <span v-if="evaluasi?.annual_review?.approved_by"> · Disetujui oleh {{ evaluasi.annual_review.approved_by }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <div class="flex items-center gap-1 bg-white/10 border border-white/15 rounded-xl p-1">
                        <button
                            type="button"
                            @click="activeLayer = 'kwarda'"
                            :class="activeLayer === 'kwarda' ? 'bg-white text-slate-900' : 'text-slate-200 hover:text-white'"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                        >
                            LAYER KWARDA
                        </button>
                        <button
                            type="button"
                            @click="activeLayer = 'kwarcab'"
                            :class="activeLayer === 'kwarcab' ? 'bg-purple-700 text-white' : 'text-slate-200 hover:text-white'"
                            class="rounded-lg px-3 py-1.5 text-xs font-bold transition"
                        >
                            LAYER KWARCAB
                        </button>
                    </div>

                    <div class="flex items-center gap-1 bg-white/10 border border-white/15 rounded-xl p-1">
                        <button
                            v-for="year in years"
                            :key="year"
                            type="button"
                            @click="fetchEvaluasi(year, true)"
                            :disabled="loading && selectedYear === year"
                            :class="[
                                'rounded-lg px-2.5 py-1.5 text-xs font-semibold transition tabular-nums',
                                selectedYear === year ? 'bg-purple-700 text-white' : 'text-slate-200 hover:text-white',
                            ]"
                        >
                            {{ year }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="openLivePdf"
                        class="rounded-xl border border-purple-400/40 bg-purple-700/80 text-white px-3.5 py-2 text-xs font-semibold hover:bg-purple-600 transition"
                    >
                        Live Preview PDF
                    </button>

                    <button
                        type="button"
                        @click="downloadAnnualPdf"
                        class="rounded-xl bg-white text-slate-900 px-3.5 py-2 text-xs font-semibold hover:bg-slate-100 transition"
                    >
                        Download Laporan PDF
                    </button>
                </div>
            </div>

            <!-- LAYER KWARDA -->
            <template v-if="activeLayer === 'kwarda'">
            <!-- 4 Core IOPMS KPI Cards -->
            <div v-if="evaluasi?.annual_review" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Capaian KPI Organisasi</p>
                    <p class="text-2xl sm:text-3xl font-bold text-purple-700 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.kpi_achievement }}%
                    </p>
                    <p class="text-xs text-slate-500 mt-1">Target: 100% (40% Fisik · 40% Keu · 20% Dampak)</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Serapan Anggaran</p>
                    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.penyerapan_anggaran }}%
                    </p>
                    <p class="text-xs text-slate-500 mt-1 tabular-nums">
                        {{ formatRupiah(evaluasi.annual_review.anggaran_serapan) }} dari {{ formatRupiah(evaluasi.annual_review.anggaran_pagu) }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Penyelesaian Program</p>
                    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.rata_rata_ketercapaian }}%
                    </p>
                    <p class="text-xs text-slate-500 mt-1 tabular-nums">
                        {{ evaluasi.annual_review.kegiatan_selesai }}/{{ evaluasi.annual_review.total_kegiatan }} kegiatan · {{ evaluasi.annual_review.program_dievaluasi }} program
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Capaian Dampak</p>
                    <p class="text-2xl sm:text-3xl font-bold text-purple-700 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.peserta_persen }}%
                    </p>
                    <p class="text-xs text-slate-500 mt-1 tabular-nums">
                        {{ formatNumber(evaluasi.annual_review.capaian_peserta) }} peserta · {{ evaluasi.annual_review.kwarcab_terisi }}/27 Kwarcab
                    </p>
                </div>
            </div>

            <!-- 6 Submodul Navigation -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-1.5 shadow-2xs flex flex-nowrap sm:flex-wrap overflow-x-auto gap-1">
                <button
                    v-for="sub in submodules"
                    :key="sub.key"
                    type="button"
                    @click="activeSubmodule = sub.key"
                    :class="[
                        'rounded-lg px-3.5 py-2 text-xs font-semibold transition whitespace-nowrap shrink-0',
                        activeSubmodule === sub.key ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100',
                    ]"
                >
                    {{ sub.label }}
                </button>
            </div>

            <!-- SUBMODUL 1: EVALUASI KINERJA & KPI -->
            <template v-if="activeSubmodule === 'kpi' && evaluasi?.annual_review">
                <!-- 5 Pertanyaan Kunci Pimpinan -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">5 Pertanyaan Kunci Eksekutif Pimpinan</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Ringkasan cepat untuk menjawab rencana, capaian, anggaran, dampak, dan perbaikan berikutnya.</p>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-purple-700">1. Apa yang Direncanakan?</p>
                            <p class="font-semibold text-slate-900">{{ evaluasi.annual_review.five_questions.planned }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-purple-700">2. Apa yang Dicapai?</p>
                            <p class="font-semibold text-slate-900">{{ evaluasi.annual_review.five_questions.achieved }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-purple-700">3. Berapa Anggaran Terpakai?</p>
                            <p class="font-semibold text-slate-900">{{ evaluasi.annual_review.five_questions.spent }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-purple-700">4. Dampak yang Dihasilkan?</p>
                            <p class="font-semibold text-slate-900">{{ evaluasi.annual_review.five_questions.impact }}</p>
                        </div>
                        <div class="rounded-xl bg-purple-50/60 border border-purple-200 p-3.5 space-y-1">
                            <p class="text-[10px] font-bold uppercase text-purple-800">5. Apa Perlu Ditingkatkan?</p>
                            <p class="text-slate-800 line-clamp-3">{{ evaluasi.annual_review.five_questions.improve_next }}</p>
                        </div>
                    </div>
                </div>

                <!-- Grafik Perbandingan Antar Tahun & Ringkasan KPI -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Perbandingan Pagu vs Realisasi Antar Tahun (2025–2030)</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Tren alokasi pagu NPHD dan realisasi serapan sepanjang masa bakti.</p>
                            </div>
                            <div class="flex items-center gap-3 text-xs text-slate-600 shrink-0">
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-slate-900" /> Pagu</span>
                                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-purple-700" /> Realisasi</span>
                            </div>
                        </div>
                        <div class="space-y-2.5">
                            <div
                                v-for="row in evaluasi.annual_review.trend_by_year || []"
                                :key="row.tahun"
                                class="rounded-xl p-2.5"
                                :class="row.tahun === selectedYear ? 'bg-purple-50/70 border border-purple-200' : 'bg-slate-50/50 border border-slate-100'"
                            >
                                <div class="flex items-center justify-between text-xs mb-1.5">
                                    <span class="font-bold" :class="row.tahun === selectedYear ? 'text-purple-800' : 'text-slate-800'">
                                        TA {{ row.tahun }} <span class="font-normal text-slate-500">({{ row.programs }} prog · {{ row.kegiatans }} keg)</span>
                                    </span>
                                    <span class="font-semibold text-slate-700 tabular-nums">{{ formatRupiah(row.pagu) }} · Serap {{ row.serapan_persen }}%</span>
                                </div>
                                <div class="space-y-1">
                                    <div class="h-2 rounded-full bg-slate-200/70 overflow-hidden">
                                        <div class="h-full rounded-full bg-slate-900" :style="{ width: `${row.pagu > 0 ? Math.max(4, Math.round((row.pagu / maxTrendPagu) * 100)) : 0}%` }" />
                                    </div>
                                    <div class="h-2 rounded-full bg-slate-200/70 overflow-hidden">
                                        <div class="h-full rounded-full bg-purple-700" :style="{ width: `${row.serapan > 0 ? Math.max(4, Math.round((row.serapan / maxTrendPagu) * 100)) : 0}%` }" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col justify-between gap-4">
                        <div class="space-y-4">
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">Ikhtisar Kinerja KPI ({{ selectedYear }})</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Perbandingan 4 dimensi utama performa organisasi.</p>
                            </div>
                            <div class="space-y-3 text-xs">
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span class="text-slate-800">Penyelesaian Program (Fisik)</span>
                                        <span class="tabular-nums">{{ evaluasi.annual_review.rata_rata_ketercapaian }}%</span>
                                    </div>
                                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-slate-900" :style="{ width: `${evaluasi.annual_review.rata_rata_ketercapaian}%` }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span class="text-purple-700">Serapan Anggaran (Keuangan)</span>
                                        <span class="tabular-nums text-purple-700">{{ evaluasi.annual_review.penyerapan_anggaran }}%</span>
                                    </div>
                                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-purple-700" :style="{ width: `${evaluasi.annual_review.penyerapan_anggaran}%` }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span class="text-slate-700">Capaian KPI Komposit</span>
                                        <span class="tabular-nums">{{ evaluasi.annual_review.kpi_achievement }}%</span>
                                    </div>
                                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-purple-500" :style="{ width: `${evaluasi.annual_review.kpi_achievement}%` }" />
                                    </div>
                                </div>
                                <div>
                                    <div class="flex justify-between font-semibold mb-1">
                                        <span class="text-slate-700">Capaian Dampak (Peserta)</span>
                                        <span class="tabular-nums">{{ evaluasi.annual_review.peserta_persen }}%</span>
                                    </div>
                                    <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full rounded-full bg-emerald-600" :style="{ width: `${evaluasi.annual_review.peserta_persen}%` }" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Evaluasi Berbasis AI &amp; Penjelasan Statistik</p>
                            <p class="text-xs text-slate-700 leading-relaxed">{{ comparisonInsight }}</p>
                        </div>
                    </div>
                </div>
            </template>

            <!-- SUBMODUL 2: EVALUASI KEUANGAN -->
            <div v-else-if="activeSubmodule === 'keuangan' && evaluasi?.annual_review" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Evaluasi Keuangan: Pagu vs Serapan &amp; Progres Fisik per Bidang ({{ selectedYear }})</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Perbandingan persentase serapan anggaran (ungu) dan capaian fisik pelaksanaan (hitam/slate).</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-purple-700" /> Serapan (%)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-slate-900" /> Fisik (%)</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div v-for="b in evaluasi.annual_review.bidang_chart || []" :key="b.kode" class="rounded-xl border border-slate-100 bg-slate-50/50 p-3.5 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-slate-900 truncate">{{ b.kode }} · {{ b.nama }}</span>
                            <span class="text-[11px] font-semibold text-slate-600 shrink-0 tabular-nums">{{ formatRupiah(b.pagu) }}</span>
                        </div>
                        <div class="space-y-1.5">
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="w-16 text-purple-700 font-semibold">Serapan</span>
                                <div class="flex-1 h-2 rounded-full bg-slate-200/80 overflow-hidden">
                                    <div class="h-full rounded-full bg-purple-700" :style="{ width: `${b.serapan_persen}%` }" />
                                </div>
                                <span class="w-10 text-right font-semibold text-purple-700 tabular-nums">{{ b.serapan_persen }}%</span>
                            </div>
                            <div class="flex items-center gap-2 text-[11px]">
                                <span class="w-16 text-slate-700 font-semibold">Fisik</span>
                                <div class="flex-1 h-2 rounded-full bg-slate-200/80 overflow-hidden">
                                    <div class="h-full rounded-full bg-slate-900" :style="{ width: `${b.progres_fisik_persen}%` }" />
                                </div>
                                <span class="w-10 text-right font-semibold text-slate-900 tabular-nums">{{ b.progres_fisik_persen }}%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SUBMODUL 3: EVALUASI PROGRAM -->
            <div v-else-if="activeSubmodule === 'program'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">Evaluasi Efektivitas &amp; Progres Program ({{ selectedYear }})</h2>
                    <span v-if="loading" class="text-xs text-slate-400">Memuat data...</span>
                </div>
                <div v-if="evaluasi?.reports?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-xs font-medium uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Kode</th>
                                <th class="py-3 px-4">Program Kerja</th>
                                <th class="py-3 px-4">Bidang</th>
                                <th class="py-3 px-4 text-right">Pagu NPHD</th>
                                <th class="py-3 px-4 text-center">Progres Fisik</th>
                                <th class="py-3 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="report in evaluasi.reports" :key="report.kode" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500 whitespace-nowrap">{{ report.kode }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">{{ report.judul }}</td>
                                <td class="py-3.5 px-4 text-slate-600">{{ report.bidang }}</td>
                                <td class="py-3.5 px-4 text-right font-semibold text-slate-700 tabular-nums whitespace-nowrap">{{ formatRupiah(report.pagu) }}</td>
                                <td class="py-3.5 px-4 text-center font-semibold text-purple-700 tabular-nums">{{ report.progres }}%</td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium" :class="statusClasses[report.status]">
                                        {{ report.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else class="p-6 text-sm text-slate-500">Belum ada data program untuk tahun {{ selectedYear }}.</div>
            </div>

            <!-- SUBMODUL 4: HASIL & DAMPAK -->
            <div v-else-if="activeSubmodule === 'dampak' && evaluasi?.annual_review" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Partisipasi Peserta</p>
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ formatNumber(evaluasi.annual_review.capaian_peserta) }} / {{ formatNumber(evaluasi.annual_review.target_peserta) }}</p>
                    <p class="text-xs text-slate-500">Capaian keterlibatan peserta pada program kerja TA {{ selectedYear }} ({{ evaluasi.annual_review.peserta_persen }}%).</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Jangkauan 27 Kwarcab</p>
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ evaluasi.annual_review.kwarcab_terisi }} / 27 Kwarcab</p>
                    <p class="text-xs text-slate-500">Kwartir Cabang Kabupaten/Kota se-Jawa Barat yang telah menyampaikan laporan/rencana.</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Penyelesaian Koordinasi</p>
                    <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ evaluasi.annual_review.koordinasi_selesai }} / {{ evaluasi.annual_review.koordinasi_total }}</p>
                    <p class="text-xs text-slate-500">Isu kendala pelaksanaan yang telah diselesaikan melalui modul Koordinasi.</p>
                </div>
            </div>

            <!-- SUBMODUL 5: TINJAUAN MANAJEMEN -->
            <div v-else-if="activeSubmodule === 'manajemen' && evaluasi?.annual_review" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Alur Persetujuan &amp; Tinjauan Manajemen</h2>
                        <p class="text-xs text-slate-500">Prinsip Tata Kelola: AI membantu analisis, keputusan final melalui review &amp; persetujuan pimpinan/Super Admin.</p>
                    </div>
                    <span class="rounded-full bg-purple-50 border border-purple-200 px-3 py-1 text-xs font-bold uppercase text-purple-800">
                        {{ evaluasi.annual_review.workflow_status }}
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                    <div class="rounded-xl border border-slate-200 p-4 space-y-1">
                        <p class="text-slate-400 font-semibold uppercase">Tahap 1 · Review Pengelola</p>
                        <p class="font-bold text-slate-900">{{ evaluasi.annual_review.reviewed_by || 'Menunggu review' }}</p>
                        <p class="text-slate-500">{{ evaluasi.annual_review.reviewed_at || '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-4 space-y-1">
                        <p class="text-slate-400 font-semibold uppercase">Tahap 2 · Persetujuan Pimpinan</p>
                        <p class="font-bold text-slate-900">{{ evaluasi.annual_review.approved_by || 'Menunggu persetujuan' }}</p>
                        <p class="text-slate-500">{{ evaluasi.annual_review.approved_at || '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-4 space-y-1">
                        <p class="text-slate-400 font-semibold uppercase">Catatan Validasi</p>
                        <p class="text-slate-700">{{ evaluasi.annual_review.catatan_validasi || 'Belum ada catatan validasi.' }}</p>
                    </div>
                </div>
            </div>

            <!-- SUBMODUL 6: LAPORAN, REKOMENDASI & JEJAK AUDIT -->
            <div v-else-if="activeSubmodule === 'laporan'" class="space-y-5">
                <div
                    v-if="evaluasi?.annual_review?.components && !evaluasi?.annual_review?.is_approved"
                    class="rounded-2xl border border-purple-200 bg-purple-50/70 px-5 py-3.5 text-xs sm:text-sm text-purple-900 flex flex-wrap items-center justify-between gap-2"
                >
                    <div>
                        <strong class="uppercase">[{{ evaluasi.annual_review.workflow_status }}]</strong>
                        Hasil simpan draft / review laporan TA {{ selectedYear }} sudah tampil di Evaluasi &amp; Laporan dan Live PDF. Menunggu persetujuan akhir pimpinan.
                    </div>
                    <button
                        type="button"
                        @click="openLivePdf"
                        class="rounded-lg bg-purple-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-800 transition"
                    >
                        Buka Live PDF
                    </button>
                </div>

                <div v-if="evaluasi?.annual_review?.components" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="comp in reportComponentLabels"
                        :key="comp.key"
                        class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-2"
                        :class="comp.key === 'executive_summary' ? 'md:col-span-2' : ''"
                    >
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">{{ comp.title }}</h2>
                            <p class="text-[11px] text-purple-700 font-medium">{{ comp.subtitle }}</p>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">
                            {{ evaluasi.annual_review.components[comp.key] }}
                        </p>
                    </div>
                </div>
                <div v-else class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-xs sm:text-sm text-amber-900">
                    <strong>Belum Ada Draft Laporan ({{ selectedYear }}):</strong>
                    Generate dan simpan draft/review laporan melalui Data Intelligence Center agar narasi 7 komponen tampil di sini.
                </div>

                <!-- Live PDF Preview Inline -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">Live Preview PDF · Annual Performance Report TA {{ selectedYear }}</h3>
                            <p class="text-xs text-slate-500">Pratinjau langsung dokumen PDF sesuai data terbaru (Draft / Reviewed / Approved).</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="pdfTimestamp = Date.now()"
                                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                            >
                                Muat Ulang PDF
                            </button>
                            <button
                                type="button"
                                @click="downloadAnnualPdf"
                                class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700"
                            >
                                Download PDF
                            </button>
                        </div>
                    </div>
                    <div class="bg-slate-100 p-3">
                        <iframe
                            :src="livePdfUrl"
                            title="Live Preview PDF Laporan Tahunan"
                            class="w-full h-[680px] rounded-xl border border-slate-200 bg-white"
                        />
                    </div>
                </div>

                <!-- Audit Trail Table -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900">Jejak Audit (Audit Trail) Evaluasi &amp; Persetujuan</h3>
                    </div>
                    <div v-if="evaluasi?.audit_trail?.length" class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 px-6">Laporan</th>
                                    <th class="py-2.5 px-4">Dibuat Oleh</th>
                                    <th class="py-2.5 px-4">Direview Oleh</th>
                                    <th class="py-2.5 px-4">Disetujui Oleh</th>
                                    <th class="py-2.5 px-6 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="a in evaluasi.audit_trail" :key="a.id">
                                    <td class="py-3 px-6 font-semibold text-slate-900">{{ a.judul }} <span class="text-slate-400 font-normal">({{ a.ai_provider }})</span></td>
                                    <td class="py-3 px-4 text-slate-600">{{ a.creator }} · {{ a.created_at }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ a.reviewer || '-' }} <span v-if="a.reviewed_at">· {{ a.reviewed_at }}</span></td>
                                    <td class="py-3 px-4 text-slate-600">{{ a.approver || '-' }} <span v-if="a.approved_at">· {{ a.approved_at }}</span></td>
                                    <td class="py-3 px-6 text-right font-bold uppercase text-purple-700">{{ a.status }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="p-6 text-xs text-slate-500">Belum ada riwayat evaluasi untuk tahun {{ selectedYear }}.</p>
                </div>
            </div>

            <!-- SUBMODUL 7: DATA SAINS, NLP, SENTIMEN, PREDIKSI & SYSTEMS THINKING -->
            <div v-else-if="activeSubmodule === 'datascience' && evaluasi?.data_science" class="space-y-5">
                <div class="rounded-2xl bg-gradient-to-r from-slate-900 to-purple-950 text-white p-5 sm:p-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-200">
                            Python Data Science · NLP Bahasa Indonesia · Systems Thinking
                        </p>
                        <h2 class="text-lg sm:text-xl font-bold mt-1">
                            Analitik Cerdas &amp; Rekomendasi Efisiensi (Bahasa Sederhana)
                        </h2>
                        <p class="text-xs text-slate-300 mt-1">
                            Mengolah seluruh data program, koordinasi, dan laporan Kwarcab menjadi insight praktis yang mudah dipahami pimpinan.
                        </p>
                    </div>
                    <span class="rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[11px] font-semibold text-purple-100">
                        Engine: {{ evaluasi.data_science.engine }}
                    </span>
                </div>

                <!-- 3 Kartu Utama: Prediksi, Sentimen NLP, Indeks Efisiensi -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
                    <!-- Prediksi -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Prediksi &amp; Tren</span>
                            <span class="rounded-full bg-purple-50 px-2.5 py-0.5 text-[11px] font-semibold text-purple-800">
                                {{ evaluasi.data_science.forecast.arah_tren }}
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 bg-slate-50 rounded-xl p-3">
                            <div>
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">Proyeksi Serapan {{ evaluasi.data_science.forecast.target_tahun }}</p>
                                <p class="text-xl font-bold text-slate-900 tabular-nums">{{ evaluasi.data_science.forecast.prediksi_serapan_persen }}%</p>
                            </div>
                            <div>
                                <p class="text-[10px] text-slate-400 uppercase font-semibold">Proyeksi Fisik {{ evaluasi.data_science.forecast.target_tahun }}</p>
                                <p class="text-xl font-bold text-purple-700 tabular-nums">{{ evaluasi.data_science.forecast.prediksi_progres_persen }}%</p>
                            </div>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            <strong class="text-slate-900">Artinya:</strong> {{ evaluasi.data_science.forecast.penjelasan_mudah }}
                        </p>
                        <p class="text-[11px] text-slate-400">Metode: {{ evaluasi.data_science.forecast.metode }}</p>
                    </div>

                    <!-- Sentimen & NLP -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Sentimen &amp; NLP Teks</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800">
                                {{ evaluasi.data_science.nlp_sentiment.label }}
                            </span>
                        </div>
                        <div class="flex items-baseline gap-2 bg-slate-50 rounded-xl p-3">
                            <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ evaluasi.data_science.nlp_sentiment.score }}</p>
                            <span class="text-xs text-slate-500">skala -100 s.d. +100 ({{ evaluasi.data_science.nlp_sentiment.positif_count }} positif · {{ evaluasi.data_science.nlp_sentiment.negatif_count }} risiko)</span>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            <strong class="text-slate-900">Artinya:</strong> {{ evaluasi.data_science.nlp_sentiment.penjelasan_mudah }}
                        </p>
                        <div v-if="evaluasi.data_science.nlp_sentiment.top_topics?.length" class="flex flex-wrap gap-1.5 pt-1">
                            <span
                                v-for="t in evaluasi.data_science.nlp_sentiment.top_topics.slice(0, 6)"
                                :key="t.kata"
                                class="rounded-full bg-purple-50 border border-purple-100 px-2.5 py-0.5 text-[11px] font-medium text-purple-800"
                            >
                                #{{ t.kata }} ({{ t.frekuensi }})
                            </span>
                        </div>
                    </div>

                    <!-- Efisiensi & Deteksi Anomali -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Indeks Efisiensi &amp; Anomali</span>
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800">
                                Z-Score Check
                            </span>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3">
                            <p class="text-[10px] text-slate-400 uppercase font-semibold">Rata-rata Efisiensi Organisasi</p>
                            <p class="text-2xl font-bold text-slate-900 tabular-nums">{{ evaluasi.data_science.efficiency_anomalies.rata_efisiensi }} <span class="text-xs font-normal text-slate-500">/ 100</span></p>
                        </div>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            <strong class="text-slate-900">Artinya:</strong> {{ evaluasi.data_science.efficiency_anomalies.penjelasan_mudah }}
                        </p>
                        <div v-if="evaluasi.data_science.efficiency_anomalies.anomali?.length" class="space-y-1.5 pt-1">
                            <div
                                v-for="(an, idx) in evaluasi.data_science.efficiency_anomalies.anomali"
                                :key="idx"
                                class="rounded-lg border border-amber-200 bg-amber-50/60 p-2.5 text-[11px] text-amber-900"
                            >
                                <strong>{{ an.bidang }} ({{ an.jenis }}):</strong> {{ an.detail }} — <em>{{ an.saran_mudah }}</em>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Systems Thinking: Program Serupa & Rekomendasi Sinergi -->
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Systems Thinking · Deteksi Kemiripan TF-IDF &amp; Cosine Similarity</p>
                        <h3 class="text-base font-bold text-slate-900 mt-0.5">Peluang Sinergi Program Serupa Lintas Bidang</h3>
                        <p class="text-xs text-slate-600 mt-1">{{ evaluasi.data_science.systems_thinking.penjelasan_mudah }}</p>
                    </div>

                    <div v-if="evaluasi.data_science.systems_thinking.program_serupa?.length" class="space-y-3">
                        <div
                            v-for="(item, idx) in evaluasi.data_science.systems_thinking.program_serupa"
                            :key="idx"
                            class="rounded-xl border border-slate-200 p-4 space-y-2 bg-slate-50/50"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="text-xs font-bold text-slate-900">
                                    {{ item.program_a }} <span class="text-slate-400 font-normal">({{ item.bidang_a }})</span>
                                    <span class="mx-1.5 text-purple-700">↔</span>
                                    {{ item.program_b }} <span class="text-slate-400 font-normal">({{ item.bidang_b }})</span>
                                </div>
                                <span class="rounded-full bg-purple-700 text-white px-2.5 py-0.5 text-[11px] font-bold">
                                    Kemiripan {{ item.similarity_pct }}%
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500">{{ item.alasan_irisan }}</p>
                            <p class="text-xs text-slate-800 bg-white rounded-lg border border-purple-100 p-3 leading-relaxed">
                                <strong class="text-purple-700">Rekomendasi Efisien &amp; Efektif:</strong> {{ item.rekomendasi_mudah }}
                            </p>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-500">Belum ada pasangan program dengan tingkat irisan signifikan pada tahun ini.</p>

                    <!-- Causal Loops dalam Bahasa Sederhana -->
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-2">
                        <div
                            v-for="loop in evaluasi.data_science.systems_thinking.causal_loops"
                            :key="loop.judul"
                            class="rounded-xl border border-slate-200 p-4 space-y-1.5"
                        >
                            <p class="text-xs font-bold text-slate-900">{{ loop.judul }}</p>
                            <p class="text-[11px] font-semibold text-purple-700">{{ loop.dampak }}</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ loop.penjelasan_mudah }}</p>
                        </div>
                    </div>
                </div>
            </div>
            </template>

            <!-- LAYER KWARCAB: ANALISIS DATA ISIAN 27 KWARCAB -->
            <template v-else-if="evaluasi?.kwarcab_evaluation">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Layer Kwarcab · Analisis Data Sains &amp; NLP</p>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900">
                            {{ evaluasi.kwarcab_evaluation.selected_form?.judul || `Evaluasi Kwartir Cabang TA ${selectedYear}` }}
                        </h2>
                    </div>
                    <select
                        v-if="evaluasi.kwarcab_evaluation.forms?.length"
                        v-model="selectedKwarcabFormId"
                        @change="fetchEvaluasi(selectedYear, false)"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-purple-700 focus:outline-none"
                    >
                        <option v-for="f in evaluasi.kwarcab_evaluation.forms" :key="f.id" :value="f.id">
                            {{ f.judul }} ({{ f.submissions_count }} jawaban)
                        </option>
                    </select>
                </div>

                <!-- 4 KPI Cards Kwarcab -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kwarcab Melapor</p>
                        <p class="text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
                            {{ evaluasi.kwarcab_evaluation.summary.kwarcab_terisi }} / {{ evaluasi.kwarcab_evaluation.summary.total_kwarcab }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">{{ evaluasi.kwarcab_evaluation.summary.total_submissions }} total isian masuk</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Kegiatan Kwarcab</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatNumber(evaluasi.kwarcab_evaluation.summary.total_kegiatan) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">Rencana kegiatan seluruh cabang</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rencana Anggaran Cabang</p>
                        <p class="text-xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatRupiah(evaluasi.kwarcab_evaluation.summary.total_anggaran) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">Akumulasi anggaran dari formulir</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Realisasi Terlapor</p>
                        <p class="text-xl font-bold text-emerald-700 mt-1.5 tabular-nums">
                            {{ formatRupiah(evaluasi.kwarcab_evaluation.summary.total_realisasi) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">{{ evaluasi.kwarcab_evaluation.summary.realisasi_persen }}% terserap</p>
                    </div>
                </div>

                <!-- Ringkasan Analitik Bahasa Sederhana & Sentimen Kwarcab -->
                <div v-if="evaluasi.kwarcab_evaluation.analytics" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Ekstraksi Teks &amp; NLP · Python Data Science</p>
                            <h3 class="text-base font-bold text-slate-900 mt-0.5">Kendala Terbesar yang Dihadapi Kwarcab</h3>
                        </div>
                        <p class="text-xs sm:text-sm text-slate-700 bg-purple-50/60 border border-purple-100 rounded-xl p-3.5 leading-relaxed">
                            <strong class="text-purple-800">Kesimpulan Mudah:</strong> {{ evaluasi.kwarcab_evaluation.analytics.penjelasan_mudah }}
                        </p>

                        <div v-if="evaluasi.kwarcab_evaluation.analytics.kendala_terbesar?.length" class="space-y-3">
                            <div v-for="k in evaluasi.kwarcab_evaluation.analytics.kendala_terbesar" :key="k.tema" class="space-y-1.5 border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-slate-900">{{ k.tema }}</span>
                                    <span class="font-semibold text-purple-700 tabular-nums">{{ k.jumlah_kwarcab }} Kwarcab ({{ k.persentase }}%)</span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-purple-700" :style="{ width: `${Math.min(100, k.persentase)}%` }" />
                                </div>
                                <p v-if="k.kwarcab_sampel?.length" class="text-[11px] text-slate-500">
                                    Kwarcab terkait: {{ k.kwarcab_sampel.join(', ') }}
                                </p>
                                <p v-if="k.contoh" class="text-[11px] text-slate-600 italic">"{{ k.contoh }}"</p>
                            </div>
                        </div>
                        <p v-else class="text-xs text-slate-500">Belum ada pola kendala yang terdeteksi pada jawaban teks Kwarcab.</p>
                    </div>

                    <div class="lg:col-span-5 space-y-5">
                        <!-- Sentimen & Topik -->
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Sentimen &amp; Topik Jawaban</span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800">
                                    {{ evaluasi.kwarcab_evaluation.analytics.nlp_sentiment?.label }} ({{ evaluasi.kwarcab_evaluation.analytics.nlp_sentiment?.score }})
                                </span>
                            </div>
                            <p class="text-xs text-slate-700 leading-relaxed">
                                {{ evaluasi.kwarcab_evaluation.analytics.nlp_sentiment?.penjelasan_mudah }}
                            </p>
                            <div v-if="evaluasi.kwarcab_evaluation.analytics.nlp_sentiment?.top_topics?.length" class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="t in evaluasi.kwarcab_evaluation.analytics.nlp_sentiment.top_topics.slice(0, 8)"
                                    :key="t.kata"
                                    class="rounded-full bg-purple-50 border border-purple-100 px-2.5 py-0.5 text-[11px] font-medium text-purple-800"
                                >
                                    #{{ t.kata }} ({{ t.frekuensi }})
                                </span>
                            </div>
                        </div>

                        <!-- Systems Thinking: Klaster Sinergi Wilayah -->
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-purple-700">Systems Thinking · Rekomendasi Kwarda</span>
                                <h3 class="text-sm font-bold text-slate-900 mt-0.5">Klaster Penanganan Terpadu Antar-Kwarcab</h3>
                            </div>
                            <div v-if="evaluasi.kwarcab_evaluation.analytics.klaster_sinergi?.length" class="space-y-2.5">
                                <div v-for="kl in evaluasi.kwarcab_evaluation.analytics.klaster_sinergi" :key="kl.fokus" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1">
                                    <p class="text-xs font-bold text-slate-900">{{ kl.fokus }} ({{ kl.jumlah_kwarcab }} Kwarcab)</p>
                                    <p class="text-xs text-slate-700 leading-relaxed">{{ kl.rekomendasi_mudah }}</p>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">Belum ada klaster isu serupa lintas Kwarcab.</p>
                        </div>
                    </div>
                </div>

                <!-- Tabel Ringkas Jawaban & Kendala per Kwarcab -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100">
                        <h3 class="text-sm font-bold text-slate-900">Rekapitulasi Jawaban &amp; Kendala per Kwarcab</h3>
                    </div>
                    <div v-if="evaluasi.kwarcab_evaluation.rows?.length" class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/70 text-[10px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 px-6">Kwarcab</th>
                                    <th class="py-2.5 px-4">Pengisi</th>
                                    <th class="py-2.5 px-4 text-right">Rencana Anggaran</th>
                                    <th class="py-2.5 px-4 text-right">Realisasi</th>
                                    <th class="py-2.5 px-6">Kendala / Catatan Utama</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="r in evaluasi.kwarcab_evaluation.rows" :key="r.id">
                                    <td class="py-3 px-6 font-bold text-slate-900">{{ r.kwarcab_nama }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ r.nama_pengisi }}</td>
                                    <td class="py-3 px-4 text-right tabular-nums text-slate-700">{{ formatRupiah(r.anggaran_cabang) }}</td>
                                    <td class="py-3 px-4 text-right tabular-nums font-semibold text-emerald-700">{{ formatRupiah(r.realisasi_cabang) }}</td>
                                    <td class="py-3 px-6 text-slate-700 max-w-md">{{ r.kendala_ringkas }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="p-6 text-xs text-slate-500">Belum ada data isian Kwarcab untuk tahun {{ selectedYear }}.</p>
                </div>
            </template>
        </div>

        <!-- Modal Live Preview PDF -->
        <div
            v-if="showLivePdfModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 backdrop-blur-xs p-4"
            @click.self="showLivePdfModal = false"
        >
            <div class="w-full max-w-5xl rounded-2xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
                <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Live Preview PDF · Annual Performance Report TA {{ selectedYear }}</h3>
                        <p class="text-xs text-slate-500">Status: {{ evaluasi?.annual_review?.status || 'Memuat...' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="pdfTimestamp = Date.now()"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Muat Ulang
                        </button>
                        <button
                            type="button"
                            @click="downloadAnnualPdf"
                            class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700"
                        >
                            Download PDF
                        </button>
                        <button
                            type="button"
                            @click="showLivePdfModal = false"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
                <div class="flex-1 bg-slate-100 p-3 overflow-hidden">
                    <iframe
                        :src="livePdfUrl"
                        title="Live Preview PDF"
                        class="w-full h-[76vh] rounded-xl border border-slate-200 bg-white"
                    />
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
