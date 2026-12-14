<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    apiPrefix: {
        type: String,
        default: '/api/super-admin',
    },
    initialYear: {
        type: Number,
        default: 2026,
    },
    initialTab: {
        type: String,
        default: 'intelligence', // 'intelligence' | 'koordinasi'
    },
    hideTabs: {
        type: Boolean,
        default: false,
    },
});

const toast = useToastStore();

const activeTab = ref(props.initialTab);
const analyticsView = ref('all'); // 'all' | 'output' | 'frequency' | 'matrix' | 'problems'
const selectedYear = ref(props.initialYear);
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const loading = ref(true);
const processing = ref(false);

const intelligence = ref(null);
const selectedReport = ref(null);
const focusNote = ref('');

const reportForm = reactive({
    executive_summary: '',
    strategic_achievement: '',
    financial_performance: '',
    program_performance: '',
    challenges_findings: '',
    strategic_recommendations: '',
    next_year_planning: '',
    catatan_validasi: '',
});

const koordinasi = ref(null);
const koordinasiForm = reactive({
    bidang_id: '',
    rencana_program_id: '',
    kendala: '',
    catatan_koordinasi: '',
    tindak_lanjut: '',
    pic: '',
    batas_waktu: '',
});

watch(
    () => props.initialTab,
    (val) => {
        activeTab.value = val;
    },
);

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

const reportStatusBadges = {
    draft: 'bg-amber-50 text-amber-800 border-amber-200',
    reviewed: 'bg-purple-50 text-purple-800 border-purple-200',
    approved: 'bg-emerald-50 text-emerald-800 border-emerald-200',
};

const koordinasiStatusBadges = {
    terbuka: 'bg-rose-50 text-rose-700 border-rose-200',
    dalam_proses: 'bg-amber-50 text-amber-800 border-amber-200',
    selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
};

const filteredProgramsForKoordinasi = computed(() => {
    const progs = koordinasi.value?.program_options || [];
    if (!koordinasiForm.bidang_id) return progs;
    return progs.filter((p) => p.bidang_id === Number(koordinasiForm.bidang_id));
});

const consolidation = computed(() => intelligence.value?.consolidation || null);
const outputOutcome = computed(() => consolidation.value?.output_outcome || {});
const freqAnalysis = computed(() => consolidation.value?.frequency_analysis || {});
const perfMatrix = computed(() => consolidation.value?.performance_matrix || {});
const probAnalysis = computed(() => consolidation.value?.problem_analysis || {});
const renstraAlignment = computed(() => consolidation.value?.renstra_alignment || {});

const renstraStatusClasses = {
    'Tercapai / Kuat': 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Berjalan: 'bg-sky-50 text-sky-700 border-sky-200',
    'Belum Terealisasi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Belum Terpetakan': 'bg-rose-50 text-rose-700 border-rose-200',
};

const maxBidangCount = computed(() => Math.max(1, ...(freqAnalysis.value.by_bidang || []).map((b) => b.kegiatan_count || 0)));
const maxBulanCount = computed(() => Math.max(1, ...(freqAnalysis.value.by_bulan || []).map((m) => m.count || 0)));
const maxThemeCount = computed(() => Math.max(1, ...(freqAnalysis.value.top_themes || []).map((t) => t.count || 0)));

const quadrantClasses = {
    Optimal: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Fisik Cepat': 'bg-sky-50 text-sky-700 border-sky-200',
    'Serapan Tinggi': 'bg-amber-50 text-amber-800 border-amber-200',
    'Perlu Akselerasi': 'bg-rose-50 text-rose-700 border-rose-200',
};

function selectReport(rep) {
    selectedReport.value = rep;
    if (!rep) return;
    reportForm.executive_summary = rep.executive_summary || '';
    reportForm.strategic_achievement = rep.strategic_achievement || '';
    reportForm.financial_performance = rep.financial_performance || '';
    reportForm.program_performance = rep.program_performance || '';
    reportForm.challenges_findings = rep.challenges_findings || '';
    reportForm.strategic_recommendations = rep.strategic_recommendations || '';
    reportForm.next_year_planning = rep.next_year_planning || '';
    reportForm.catatan_validasi = rep.catatan_validasi || '';
}

async function fetchAll() {
    loading.value = true;
    try {
        const [intRes, koorRes] = await Promise.all([
            api.get(`${props.apiPrefix}/intelligence`, { params: { tahun: selectedYear.value } }),
            api.get(`${props.apiPrefix}/koordinasi`, { params: { tahun: selectedYear.value } }),
        ]);
        intelligence.value = intRes.data;
        koordinasi.value = koorRes.data;
        if (Array.isArray(intRes.data.available_years)) {
            years.value = intRes.data.available_years;
        }
        const reports = intRes.data.reports || [];
        if (reports.length) {
            const match = selectedReport.value
                ? reports.find((r) => r.id === selectedReport.value.id)
                : null;
            selectReport(match || reports[0]);
        } else {
            selectedReport.value = null;
        }
    } catch (error) {
        toast.error('Gagal memuat Data Intelligence', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

async function generateAnalysis() {
    processing.value = true;
    try {
        const { data } = await api.post(`${props.apiPrefix}/intelligence/generate`, {
            tahun: selectedYear.value,
            focus_note: focusNote.value || null,
        });
        toast.success('Analisis AI/LLM Selesai', data.message);
        focusNote.value = '';
        await fetchAll();
        if (data.data) selectReport(data.data);
    } catch (error) {
        toast.error('Gagal memproses analisis', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        processing.value = false;
    }
}

async function saveReview() {
    if (!selectedReport.value) return;
    processing.value = true;
    try {
        const { data } = await api.put(`${props.apiPrefix}/intelligence/${selectedReport.value.id}`, {
            ...reportForm,
            status: 'reviewed',
        });
        toast.success('Review Disimpan', data.message);
        await fetchAll();
    } catch (error) {
        toast.error('Gagal menyimpan review', error.response?.data?.message || 'Periksa kembali isian Anda.');
    } finally {
        processing.value = false;
    }
}

async function approveReport() {
    if (!selectedReport.value) return;
    processing.value = true;
    try {
        const { data } = await api.post(`${props.apiPrefix}/intelligence/${selectedReport.value.id}/approve`, {
            catatan_validasi: reportForm.catatan_validasi,
        });
        toast.success('Laporan Disetujui (Approved)', data.message);
        await fetchAll();
    } catch (error) {
        toast.error('Gagal menyetujui laporan', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        processing.value = false;
    }
}

function downloadReportPdf() {
    if (!selectedReport.value) return;
    window.open(`${props.apiPrefix}/intelligence/${selectedReport.value.id}/pdf`, '_blank');
    toast.success('Mengunduh PDF Laporan', `Annual Performance Report TA ${selectedReport.value.tahun} (.pdf) sedang diunduh.`);
}

const showLivePdf = ref(false);
const livePdfTs = ref(Date.now());
function openLiveReportPdf() {
    if (!selectedReport.value) return;
    livePdfTs.value = Date.now();
    showLivePdf.value = true;
}

async function submitKoordinasi() {
    processing.value = true;
    try {
        const { data } = await api.post(`${props.apiPrefix}/koordinasi`, {
            tahun: selectedYear.value,
            bidang_id: koordinasiForm.bidang_id || null,
            rencana_program_id: koordinasiForm.rencana_program_id || null,
            kendala: koordinasiForm.kendala,
            catatan_koordinasi: koordinasiForm.catatan_koordinasi || null,
            tindak_lanjut: koordinasiForm.tindak_lanjut,
            pic: koordinasiForm.pic,
            batas_waktu: koordinasiForm.batas_waktu || null,
        });
        toast.success('Koordinasi Dicatat', data.message);
        koordinasiForm.kendala = '';
        koordinasiForm.catatan_koordinasi = '';
        koordinasiForm.tindak_lanjut = '';
        koordinasiForm.pic = '';
        koordinasiForm.batas_waktu = '';
        await fetchAll();
    } catch (error) {
        toast.error('Gagal menyimpan koordinasi', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        processing.value = false;
    }
}

async function updateKoordinasiStatus(item, status) {
    try {
        const { data } = await api.put(`${props.apiPrefix}/koordinasi/${item.id}`, { status });
        toast.success('Status Diperbarui', data.message);
        await fetchAll();
    } catch (error) {
        toast.error('Gagal memperbarui status', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

async function deleteKoordinasi(item) {
    try {
        const { data } = await api.delete(`${props.apiPrefix}/koordinasi/${item.id}`);
        toast.success('Dihapus', data.message);
        await fetchAll();
    } catch (error) {
        toast.error('Gagal menghapus', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

onMounted(fetchAll);
</script>

<template>
    <div class="space-y-5">
        <!-- Top Year & Mode Controls -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div v-if="!hideTabs" class="flex flex-wrap gap-1.5">
                <button
                    type="button"
                    @click="activeTab = 'intelligence'"
                    :class="[
                        'rounded-xl px-3.5 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'intelligence' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                    ]"
                >
                    Data Intelligence Center (AI)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'koordinasi'"
                    :class="[
                        'rounded-xl px-3.5 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'koordinasi' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200',
                    ]"
                >
                    Koordinasi &amp; Tindak Lanjut ({{ koordinasi?.summary?.total || 0 }})
                </button>
            </div>
            <div v-else>
                <p class="text-sm font-bold text-slate-900">
                    {{ activeTab === 'intelligence' ? 'Data Intelligence Center (AI / LLM)' : 'Koordinasi & Tindak Lanjut' }}
                </p>
                <p class="text-xs text-slate-500">
                    {{ activeTab === 'intelligence' ? 'Konsolidasi, sintesis AI, validasi manusia, hingga publikasi laporan resmi.' : 'Catat kendala pelaksanaan, PIC tindak lanjut, batas waktu, dan penyelesaian.' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <select
                    v-model.number="selectedYear"
                    @change="fetchAll"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm font-semibold text-slate-800 focus:border-purple-700 focus:outline-none"
                >
                    <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                </select>
                <button
                    type="button"
                    @click="fetchAll"
                    :disabled="loading"
                    class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    {{ loading ? 'Memuat...' : 'Segarkan' }}
                </button>
            </div>
        </div>

        <!-- TAB 1: DATA INTELLIGENCE CENTER -->
        <template v-if="activeTab === 'intelligence'">
            <!-- 4-Step Pipeline -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">01. Data Consolidation</p>
                    <p class="text-xs font-semibold text-slate-900 mt-1">Raw Data Terstruktur</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Renstra, NPHD, realisasi keuangan, fisik &amp; koordinasi.</p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">02. AI / LLM Processing</p>
                    <p class="text-xs font-semibold text-slate-900 mt-1">Processed Data</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Analisis deviasi, efisiensi, sinergi, &amp; rekomendasi.</p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">03. Validation &amp; Review</p>
                    <p class="text-xs font-semibold text-slate-900 mt-1">Verifikasi Manusia</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Pengelola memeriksa konsistensi angka &amp; bukti.</p>
                </div>
                <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-2xs">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-purple-700">04. Approved Outputs</p>
                    <p class="text-xs font-semibold text-slate-900 mt-1">Approved Data</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">Publikasi resmi ke Evaluasi &amp; Laporan Tahunan.</p>
                </div>
            </div>

            <!-- Consolidated Metrics (Strict Separation: Keuangan vs Fisik) -->
            <div v-if="intelligence?.consolidation" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            Konsolidasi Data Terstruktur · TA {{ selectedYear }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Prinsip: Persentase penyerapan keuangan dan capaian fisik dicatat terpisah sebagai sumber kebenaran angka.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input
                            v-model="focusNote"
                            type="text"
                            placeholder="Fokus analisis tambahan (opsional)..."
                            class="w-full sm:w-64 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                        />
                        <button
                            type="button"
                            @click="generateAnalysis"
                            :disabled="processing"
                            class="rounded-xl bg-purple-700 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-800 disabled:opacity-60 transition"
                        >
                            {{ processing ? 'Memproses AI...' : 'Generate Analisis AI / LLM' }}
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <span class="text-slate-500 block">Pagu NPHD</span>
                        <span class="text-sm font-bold text-slate-900 tabular-nums mt-0.5 block">
                            {{ formatRupiah(intelligence.consolidation.anggaran_pagu) }}
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <span class="text-slate-500 block">Serapan Keuangan</span>
                        <span class="text-sm font-bold text-purple-700 tabular-nums mt-0.5 block">
                            {{ intelligence.consolidation.serapan_persen }}% ({{ formatRupiah(intelligence.consolidation.anggaran_serapan) }})
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <span class="text-slate-500 block">Progres Fisik / Output</span>
                        <span class="text-sm font-bold text-slate-900 tabular-nums mt-0.5 block">
                            {{ intelligence.consolidation.progres_fisik_persen }}% ({{ intelligence.consolidation.kegiatan_selesai }}/{{ intelligence.consolidation.total_kegiatan }})
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <span class="text-slate-500 block">Deviasi (Keu vs Fisik)</span>
                        <span class="text-sm font-bold text-slate-900 tabular-nums mt-0.5 block">
                            {{ intelligence.consolidation.deviasi_keuangan_vs_fisik }} poin
                        </span>
                    </div>
                    <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                        <span class="text-slate-500 block">Koordinasi Isu</span>
                        <span class="text-sm font-bold text-slate-900 tabular-nums mt-0.5 block">
                            {{ intelligence.consolidation.koordinasi?.terbuka || 0 }} terbuka · {{ intelligence.consolidation.koordinasi?.selesai || 0 }} selesai
                        </span>
                    </div>
                </div>
            </div>

            <!-- PRESENTATION ANALYTICS: OUTPUT/OUTCOME, FREKUENSI, MATRIKS, MASALAH -->
            <div v-if="consolidation" class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">
                            Analisis Presentasi, Matriks Kinerja &amp; Peta Masalah · TA {{ selectedYear }}
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Olah data Output/Outcome, frekuensi kegiatan paling sering, matriks kuadran bidang, serta deteksi masalah &amp; deviasi untuk bahan paparan.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="opt in [
                                { id: 'all', label: 'Semua (Paparan)' },
                                { id: 'renstra', label: 'Keterkaitan Renstra' },
                                { id: 'output', label: 'Output & Outcome' },
                                { id: 'frequency', label: 'Frekuensi Kegiatan' },
                                { id: 'matrix', label: 'Matriks Bidang' },
                                { id: 'problems', label: `Masalah (${(probAnalysis.detected_count || 0) + (consolidation.koordinasi?.terbuka || 0)})` },
                            ]"
                            :key="opt.id"
                            type="button"
                            @click="analyticsView = opt.id"
                            class="rounded-xl px-3 py-1.5 text-xs font-semibold transition"
                            :class="analyticsView === opt.id ? 'bg-purple-700 text-white shadow-xs' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                </div>

                <!-- 0. KETERKAITAN & KONTRIBUSI TERHADAP RENSTRA -->
                <div v-if="analyticsView === 'all' || analyticsView === 'renstra'" class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-purple-800">0. Penyelarasan &amp; Kontribusi terhadap Renstra</h4>
                            <p class="text-xs text-slate-600 mt-0.5">
                                Visi: <strong class="text-slate-900">{{ renstraAlignment.visi || '-' }}</strong>
                                <span v-if="renstraAlignment.sasaran_terpetakan !== undefined" class="text-slate-500"> · {{ renstraAlignment.sasaran_terpetakan }}/{{ renstraAlignment.total_sasaran }} Sasaran Strategis terpetakan</span>
                            </p>
                        </div>
                    </div>

                    <div v-if="renstraAlignment.by_sasaran?.length" class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-purple-50/60 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-600">
                                    <th class="py-2.5 px-3">Sasaran Strategis &amp; Pilar</th>
                                    <th class="py-2.5 px-3">Indikator Kinerja Utama (IKU)</th>
                                    <th class="py-2.5 px-3 text-center">Program / Giat</th>
                                    <th class="py-2.5 px-3 text-right">Serapan (%)</th>
                                    <th class="py-2.5 px-3 text-right">Fisik (%)</th>
                                    <th class="py-2.5 px-3 text-center">Output / Outcome</th>
                                    <th class="py-2.5 px-3 text-center">Status Renstra</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="ss in renstraAlignment.by_sasaran" :key="ss.kode" class="hover:bg-slate-50/70 align-top">
                                    <td class="py-2.5 px-3 max-w-[230px]">
                                        <span class="inline-block rounded bg-purple-100 px-1.5 py-0.5 text-[10px] font-bold text-purple-800">{{ ss.kode }}</span>
                                        <p class="font-bold text-slate-900 mt-1">{{ ss.judul }}</p>
                                        <p class="text-[11px] text-slate-500">{{ ss.pilar }}</p>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-700 max-w-[240px]">
                                        <p>{{ ss.iku }}</p>
                                        <p v-if="ss.contributing_bidangs?.length" class="text-[10px] text-slate-500 mt-1">
                                            Bidang: {{ ss.contributing_bidangs.join(', ') }}
                                        </p>
                                    </td>
                                    <td class="py-2.5 px-3 text-center tabular-nums">{{ ss.program_count }} / {{ ss.kegiatan_count }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-purple-700 tabular-nums">{{ ss.serapan_persen }}%</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-700 tabular-nums">{{ ss.progres_fisik_persen }}%</td>
                                    <td class="py-2.5 px-3 text-center tabular-nums">{{ ss.output_filled_count }} / {{ ss.outcome_filled_count }}</td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold" :class="renstraStatusClasses[ss.status_kontribusi] || 'bg-slate-50 text-slate-700 border-slate-200'">
                                            {{ ss.status_kontribusi }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div v-if="renstraAlignment.rekomendasi_renstra?.length" class="rounded-xl border border-purple-200/80 bg-purple-50/50 p-3.5 space-y-1.5">
                        <p class="text-xs font-bold text-purple-900">Arah Rekomendasi Pencapaian Renstra</p>
                        <ul class="list-disc list-inside text-xs text-slate-700 space-y-1">
                            <li v-for="(rec, rIdx) in renstraAlignment.rekomendasi_renstra" :key="rIdx">{{ rec }}</li>
                        </ul>
                    </div>
                </div>

                <!-- 1. OUTPUT, OUTCOME & DOKUMENTASI -->
                <div v-if="analyticsView === 'all' || analyticsView === 'output'" class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">1. Capaian Output, Outcome &amp; Dokumentasi</h4>
                        <span class="text-[11px] text-slate-500">Basis: {{ outputOutcome.total_kegiatan || 0 }} rincian kegiatan</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-700">Kelengkapan Output</span>
                                <span class="font-bold text-purple-700 tabular-nums">{{ outputOutcome.output_pct || 0 }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full bg-purple-600 rounded-full" :style="{ width: `${Math.min(100, outputOutcome.output_pct || 0)}%` }" />
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">{{ outputOutcome.with_output_count || 0 }} dari {{ outputOutcome.total_kegiatan || 0 }} kegiatan terisi</p>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-700">Kelengkapan Outcome</span>
                                <span class="font-bold text-emerald-700 tabular-nums">{{ outputOutcome.outcome_pct || 0 }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full bg-emerald-600 rounded-full" :style="{ width: `${Math.min(100, outputOutcome.outcome_pct || 0)}%` }" />
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">{{ outputOutcome.with_outcome_count || 0 }} dari {{ outputOutcome.total_kegiatan || 0 }} kegiatan terisi</p>
                        </div>
                        <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-semibold text-slate-700">Bukti Dokumentasi</span>
                                <span class="font-bold text-sky-700 tabular-nums">{{ outputOutcome.dokumentasi_pct || 0 }}%</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-200 overflow-hidden">
                                <div class="h-full bg-sky-600 rounded-full" :style="{ width: `${Math.min(100, outputOutcome.dokumentasi_pct || 0)}%` }" />
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1.5">{{ outputOutcome.with_dokumentasi_count || 0 }} dari {{ outputOutcome.total_kegiatan || 0 }} kegiatan terunggah</p>
                        </div>
                    </div>

                    <div v-if="outputOutcome.highlights?.length" class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 px-3">Bidang &amp; Kegiatan</th>
                                    <th class="py-2.5 px-3">Output Kegiatan</th>
                                    <th class="py-2.5 px-3">Outcome / Dampak</th>
                                    <th class="py-2.5 px-3 text-right">Progres</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="item in outputOutcome.highlights" :key="item.id" class="hover:bg-slate-50/70 align-top">
                                    <td class="py-2.5 px-3 max-w-[220px]">
                                        <span class="inline-block rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">{{ item.bidang_kode }}</span>
                                        <p class="font-semibold text-slate-900 mt-1">{{ item.kegiatan }}</p>
                                        <p class="text-[11px] text-slate-500">{{ item.wilayah }}</p>
                                    </td>
                                    <td class="py-2.5 px-3 text-slate-700 max-w-[240px]">{{ item.output }}</td>
                                    <td class="py-2.5 px-3 text-slate-700 max-w-[240px]">{{ item.outcome }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums whitespace-nowrap">
                                        <span class="font-bold text-slate-900">{{ item.progres }}%</span>
                                        <span class="block text-[11px] text-purple-700">{{ formatRupiah(item.serapan) }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="text-xs text-slate-500 rounded-xl bg-slate-50 border border-slate-100 p-4 text-center">
                        Belum ada isian Output / Outcome pada kegiatan TA {{ selectedYear }}. Data otomatis tampil setelah Bidang atau Operator melengkapi form pelaporan.
                    </p>
                </div>

                <!-- 2. FREKUENSI KEGIATAN PALING SERING -->
                <div v-if="analyticsView === 'all' || analyticsView === 'frequency'" class="space-y-4 pt-2 border-t border-slate-100">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">2. Frekuensi &amp; Sebaran Kegiatan Paling Sering</h4>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <!-- Tema Kegiatan Paling Sering -->
                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <p class="text-xs font-bold text-slate-900">Tema / Jenis Kegiatan Paling Sering</p>
                            <div v-if="freqAnalysis.top_themes?.length" class="space-y-2">
                                <div v-for="t in freqAnalysis.top_themes" :key="t.tema" class="space-y-1">
                                    <div class="flex justify-between text-xs">
                                        <span class="text-slate-700 font-medium">{{ t.tema }}</span>
                                        <span class="font-bold text-slate-900 tabular-nums">{{ t.count }} kegiatan</span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full bg-purple-600 rounded-full" :style="{ width: `${Math.round((t.count / maxThemeCount) * 100)}%` }" />
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">Belum ada pola tema kegiatan terdeteksi.</p>
                        </div>

                        <!-- Bidang Paling Aktif -->
                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <p class="text-xs font-bold text-slate-900">Frekuensi Kegiatan per Bidang</p>
                            <div v-if="freqAnalysis.by_bidang?.length" class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                <div v-for="b in freqAnalysis.by_bidang" :key="b.bidang_id" class="space-y-1">
                                    <div class="flex justify-between text-xs gap-2">
                                        <span class="text-slate-700 font-medium truncate">{{ b.kode }} · {{ b.nama }}</span>
                                        <span class="font-bold text-slate-900 tabular-nums shrink-0">{{ b.kegiatan_count }} giat</span>
                                    </div>
                                    <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full bg-indigo-600 rounded-full" :style="{ width: `${Math.round((b.kegiatan_count / maxBidangCount) * 100)}%` }" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Sebaran Wilayah -->
                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <p class="text-xs font-bold text-slate-900">Sebaran Wilayah Pelaksanaan Terbanyak</p>
                            <div class="space-y-1.5">
                                <div v-for="w in freqAnalysis.by_wilayah" :key="w.wilayah" class="flex items-center justify-between text-xs py-1 border-b border-slate-100 last:border-0">
                                    <span class="text-slate-700 font-medium">{{ w.wilayah }}</span>
                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-800 tabular-nums">{{ w.kegiatan_count }} kegiatan</span>
                                </div>
                            </div>
                        </div>

                        <!-- Distribusi Bulan Pelaksanaan -->
                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <p class="text-xs font-bold text-slate-900">Distribusi Bulan Pelaksanaan</p>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                <div v-for="m in freqAnalysis.by_bulan" :key="m.bulan" class="rounded-lg bg-slate-50 border border-slate-100 p-2">
                                    <div class="flex items-center justify-between text-[11px]">
                                        <span class="text-slate-600 truncate">{{ m.bulan }}</span>
                                        <span class="font-bold text-slate-900 tabular-nums">{{ m.count }}</span>
                                    </div>
                                    <div class="h-1 rounded-full bg-slate-200 mt-1 overflow-hidden">
                                        <div class="h-full bg-emerald-600 rounded-full" :style="{ width: `${Math.round((m.count / maxBulanCount) * 100)}%` }" />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. MATRIKS KINERJA BIDANG -->
                <div v-if="analyticsView === 'all' || analyticsView === 'matrix'" class="space-y-4 pt-2 border-t border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">3. Matriks Kinerja Bidang (Serapan Keuangan vs Progres Fisik)</h4>
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span v-for="(cnt, qName) in perfMatrix.quadrant_summary" :key="qName" class="rounded-full border px-2.5 py-0.5 font-semibold" :class="quadrantClasses[qName]">
                                {{ qName }}: {{ cnt }}
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-xl border border-slate-200/80">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-2.5 px-3">Bidang</th>
                                    <th class="py-2.5 px-3 text-center">Program / Giat</th>
                                    <th class="py-2.5 px-3 text-right">Pagu NPHD</th>
                                    <th class="py-2.5 px-3 text-right">Serapan (%)</th>
                                    <th class="py-2.5 px-3 text-right">Fisik (%)</th>
                                    <th class="py-2.5 px-3 text-right">Deviasi</th>
                                    <th class="py-2.5 px-3 text-center">Kuadran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="row in perfMatrix.rows" :key="row.kode" class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3">
                                        <span class="font-bold text-slate-900">{{ row.kode }}</span>
                                        <span class="block text-[11px] text-slate-500 truncate max-w-[220px]">{{ row.nama }}</span>
                                    </td>
                                    <td class="py-2.5 px-3 text-center tabular-nums">{{ row.program_count }} / {{ row.kegiatan_count }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums">{{ formatRupiah(row.pagu) }}</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-purple-700 tabular-nums">{{ row.serapan_persen }}%</td>
                                    <td class="py-2.5 px-3 text-right font-bold text-emerald-700 tabular-nums">{{ row.progres_fisik_persen }}%</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums">{{ row.deviasi }} poin</td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <span class="inline-flex rounded-full border px-2 py-0.5 text-[10px] font-semibold" :class="quadrantClasses[row.quadrant]">
                                            {{ row.quadrant }}
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 4. PETA MASALAH & DEVIASI -->
                <div v-if="analyticsView === 'all' || analyticsView === 'problems'" class="space-y-4 pt-2 border-t border-slate-100">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">4. Peta Masalah, Deviasi Data &amp; Kendala Koordinasi</h4>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <p class="text-xs font-bold text-slate-900">Temuan Otomatis Sistem ({{ probAnalysis.detected_count || 0 }})</p>
                                <span v-if="probAnalysis.zero_serapan_bidangs?.length" class="text-[11px] font-semibold text-rose-700">
                                    {{ probAnalysis.zero_serapan_bidangs.length }} bidang 0% serapan
                                </span>
                            </div>
                            <div v-if="probAnalysis.detected_items?.length" class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                <div v-for="(iss, idx) in probAnalysis.detected_items" :key="idx" class="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900">{{ iss.bidang }} · {{ iss.kategori }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold" :class="iss.severity === 'high' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'">
                                            {{ iss.severity === 'high' ? 'Prioritas' : 'Perhatian' }}
                                        </span>
                                    </div>
                                    <p class="font-medium text-slate-800 mt-1">{{ iss.kegiatan }}</p>
                                    <p class="text-[11px] text-slate-600">{{ iss.detail }}</p>
                                </div>
                            </div>
                            <p v-else class="text-xs text-emerald-700 bg-emerald-50 rounded-lg p-3">Tidak ada deviasi atau anomali data yang terdeteksi.</p>
                        </div>

                        <div class="rounded-xl border border-slate-200/80 p-4 space-y-2.5">
                            <p class="text-xs font-bold text-slate-900">Kendala Koordinasi Lapangan ({{ consolidation.koordinasi?.total || 0 }})</p>
                            <div v-if="consolidation.koordinasi?.items?.length" class="space-y-2 max-h-64 overflow-y-auto pr-1">
                                <div v-for="(koor, idx) in consolidation.koordinasi.items" :key="idx" class="rounded-lg border border-slate-100 bg-slate-50/70 p-2.5 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-900">{{ koor.bidang }} · {{ koor.program }}</span>
                                        <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold" :class="koordinasiStatusBadges[koor.status] || 'bg-slate-100 text-slate-700'">
                                            {{ koor.status }}
                                        </span>
                                    </div>
                                    <p class="text-slate-700 mt-1">{{ koor.kendala }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">Tindak lanjut: {{ koor.tindak_lanjut }} (PIC: {{ koor.pic }})</p>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500 bg-slate-50 rounded-lg p-3">Belum ada catatan kendala koordinasi untuk TA {{ selectedYear }}.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Drafts / Review / Approved Editor -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                        Riwayat Analisis ({{ intelligence?.reports?.length || 0 }})
                    </h3>
                    <div v-if="intelligence?.reports?.length" class="space-y-2">
                        <button
                            v-for="rep in intelligence.reports"
                            :key="rep.id"
                            type="button"
                            @click="selectReport(rep)"
                            class="w-full text-left rounded-xl border p-3 transition"
                            :class="selectedReport?.id === rep.id ? 'border-purple-600 bg-purple-50/50' : 'border-slate-200 hover:bg-slate-50'"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate">{{ rep.judul }}</span>
                                <span
                                    class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase"
                                    :class="reportStatusBadges[rep.status] || reportStatusBadges.draft"
                                >
                                    {{ rep.status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1">
                                Engine: {{ rep.ai_provider }} · #{{ rep.id }}
                            </p>
                        </button>
                    </div>
                    <p v-else class="text-xs text-slate-500 py-4 text-center">
                        Belum ada analisis untuk TA {{ selectedYear }}. Klik <strong>Generate Analisis AI / LLM</strong> untuk memulai.
                    </p>
                </div>

                <div v-if="selectedReport" class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ selectedReport.judul }}</h3>
                            <p class="text-xs text-slate-500">
                                Status: <strong class="uppercase">{{ selectedReport.status }}</strong>
                                <span v-if="selectedReport.approver"> · Disetujui oleh {{ selectedReport.approver.name }}</span>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                @click="openLiveReportPdf"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100 transition"
                            >
                                Live PDF
                            </button>
                            <button
                                type="button"
                                @click="downloadReportPdf"
                                class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50 transition"
                            >
                                Download PDF
                            </button>
                            <button
                                type="button"
                                @click="saveReview"
                                :disabled="processing"
                                class="rounded-xl border border-purple-200 bg-purple-50 px-3.5 py-2 text-xs font-semibold text-purple-800 hover:bg-purple-100 disabled:opacity-60"
                            >
                                Simpan Review
                            </button>
                            <button
                                type="button"
                                @click="approveReport"
                                :disabled="processing"
                                class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60"
                            >
                                Setujui &amp; Publikasikan
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3.5 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">1. Executive Summary</label>
                            <textarea v-model="reportForm.executive_summary" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">2. Strategic Achievement</label>
                                <textarea v-model="reportForm.strategic_achievement" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">3. Financial Performance</label>
                                <textarea v-model="reportForm.financial_performance" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">4. Program Performance</label>
                                <textarea v-model="reportForm.program_performance" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">5. Challenges &amp; Findings</label>
                                <textarea v-model="reportForm.challenges_findings" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">6. Strategic Recommendations</label>
                                <textarea v-model="reportForm.strategic_recommendations" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">7. Next Year Planning</label>
                                <textarea v-model="reportForm.next_year_planning" rows="3" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Catatan Validasi Pengelola / Pimpinan</label>
                            <input v-model="reportForm.catatan_validasi" type="text" placeholder="Catatan hasil verifikasi angka dan bukti dukung..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- TAB 2: KOORDINASI & TINDAK LANJUT -->
        <template v-else>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <form @submit.prevent="submitKoordinasi" class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3.5">
                    <h3 class="text-sm font-bold text-slate-900">Catat Kendala &amp; Tindak Lanjut Baru</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang</label>
                            <select v-model="koordinasiForm.bidang_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Umum / Lintas Bidang</option>
                                <option v-for="b in koordinasi?.bidang_options || []" :key="b.id" :value="b.id">{{ b.kode }} · {{ b.nama }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Program Terkait</label>
                            <select v-model="koordinasiForm.rencana_program_id" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih program (opsional)</option>
                                <option v-for="p in filteredProgramsForKoordinasi" :key="p.id" :value="p.id">{{ p.nama_program }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Identifikasi Kendala *</label>
                        <textarea v-model="koordinasiForm.kendala" rows="2" required placeholder="Jelaskan kendala pelaksanaan atau deviasi..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Penetapan Tindak Lanjut *</label>
                        <textarea v-model="koordinasiForm.tindak_lanjut" rows="2" required placeholder="Langkah korektif atau koordinasi yang disepakati..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">PIC Penanggung Jawab *</label>
                            <input v-model="koordinasiForm.pic" type="text" required placeholder="Nama PIC / Bidang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batas Waktu</label>
                            <input v-model="koordinasiForm.batas_waktu" type="date" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>
                    </div>
                    <button
                        type="submit"
                        :disabled="processing"
                        class="w-full rounded-xl bg-purple-700 py-2.5 text-xs font-semibold text-white hover:bg-purple-800 disabled:opacity-60 transition"
                    >
                        {{ processing ? 'Menyimpan...' : '+ Simpan Catatan Koordinasi' }}
                    </button>
                </form>

                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">Daftar Koordinasi &amp; Tindak Lanjut ({{ koordinasi?.items?.length || 0 }})</h3>
                        <div class="flex gap-2 text-[11px] font-semibold">
                            <span class="rounded-md bg-rose-50 text-rose-700 px-2 py-0.5">Terbuka: {{ koordinasi?.summary?.terbuka || 0 }}</span>
                            <span class="rounded-md bg-amber-50 text-amber-800 px-2 py-0.5">Proses: {{ koordinasi?.summary?.dalam_proses || 0 }}</span>
                            <span class="rounded-md bg-emerald-50 text-emerald-700 px-2 py-0.5">Selesai: {{ koordinasi?.summary?.selesai || 0 }}</span>
                        </div>
                    </div>

                    <div v-if="koordinasi?.items?.length" class="space-y-3">
                        <div v-for="item in koordinasi.items" :key="item.id" class="rounded-xl border border-slate-200/80 p-4 space-y-2">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <span class="rounded bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold mr-2">{{ item.bidang?.kode || 'UMUM' }}</span>
                                    <span class="text-xs font-semibold text-slate-700">{{ item.program?.nama_program || 'Lintas Program' }}</span>
                                </div>
                                <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-semibold uppercase" :class="koordinasiStatusBadges[item.status]">
                                    {{ item.status.replace('_', ' ') }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-900"><strong>Kendala:</strong> {{ item.kendala }}</p>
                            <p class="text-xs text-slate-700"><strong>Tindak Lanjut:</strong> {{ item.tindak_lanjut }}</p>
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100 text-[11px] text-slate-500">
                                <span>PIC: <strong>{{ item.pic }}</strong> · Batas: {{ item.batas_waktu || '-' }}</span>
                                <div class="flex items-center gap-2">
                                    <select
                                        :value="item.status"
                                        @change="(e) => updateKoordinasiStatus(item, e.target.value)"
                                        class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-medium"
                                    >
                                        <option value="terbuka">Terbuka</option>
                                        <option value="dalam_proses">Dalam Proses</option>
                                        <option value="selesai">Selesai</option>
                                    </select>
                                    <button type="button" @click="deleteKoordinasi(item)" class="text-rose-600 hover:text-rose-700 font-medium">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-500 text-center py-8">
                        Belum ada catatan kendala/koordinasi pada TA {{ selectedYear }}.
                    </p>
                </div>
            </div>
        </template>
    </div>

    <div
        v-if="showLivePdf && selectedReport"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/70 backdrop-blur-xs p-4"
        @click.self="showLivePdf = false"
    >
        <div class="w-full max-w-5xl rounded-2xl bg-white shadow-2xl overflow-hidden flex flex-col max-h-[92vh]">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Live Preview PDF · {{ selectedReport.judul }}</h3>
                    <p class="text-xs text-slate-500">Status: <strong class="uppercase">{{ selectedReport.status }}</strong></p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="livePdfTs = Date.now()"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Muat Ulang
                    </button>
                    <button
                        type="button"
                        @click="downloadReportPdf"
                        class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700"
                    >
                        Download PDF
                    </button>
                    <button
                        type="button"
                        @click="showLivePdf = false"
                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-100"
                    >
                        Tutup
                    </button>
                </div>
            </div>
            <div class="flex-1 bg-slate-100 p-3 overflow-hidden">
                <iframe
                    :src="`${apiPrefix}/intelligence/${selectedReport.id}/pdf?inline=1&t=${livePdfTs}`"
                    title="Live Preview PDF Laporan"
                    class="w-full h-[76vh] rounded-xl border border-slate-200 bg-white"
                />
            </div>
        </div>
    </div>
</template>
