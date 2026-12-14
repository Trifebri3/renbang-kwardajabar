<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import AdminLayout from '../layouts/AdminLayout.vue';
import BidangPerformanceGrid from '../components/BidangPerformanceGrid.vue';
import JawaBaratMap from '../components/JawaBaratMap.vue';
import MonitoringKwarcabSlide from '../components/MonitoringKwarcabSlide.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const toast = useToastStore();

const monitoring = ref(null);
const loading = ref(true);

const selectedYear = ref(2026);
const selectedBidang = ref('all');
const selectedProgram = ref('all');
const selectedWilayah = ref('all');
const activeTab = ref('dashboard');
const showKwarcabSlide = ref(false);
const detailModalProgram = ref(null);
const detailModalKegiatan = ref(null);

function openProgramDetail(item) {
    detailModalKegiatan.value = null;
    detailModalProgram.value = item;
}

function openKegiatanDetail(k) {
    detailModalProgram.value = null;
    detailModalKegiatan.value = k;
}

function closeDetailModal() {
    detailModalProgram.value = null;
    detailModalKegiatan.value = null;
}

function handleMapLayerChange(layer) {
    showKwarcabSlide.value = layer === 'kwarcab';
}

const years = ref([2026, 2027, 2028, 2029]);

const allMonitoringKegiatan = computed(() => {
    const rows = [];
    (monitoring.value?.items || []).forEach((prog) => {
        (prog.kegiatan_items || []).forEach((k) => {
            rows.push({
                ...k,
                bidang: prog.bidang,
                nama_program: prog.nama_program,
                kode_program: prog.kode,
            });
        });
    });
    return rows;
});

const groupedMonitoringKegiatan = computed(() => {
    const groups = [];
    const map = {};
    allMonitoringKegiatan.value.forEach((k) => {
        const progName = (k.nama_program || '').toUpperCase();
        const key = progName.startsWith('XIV.') || progName.startsWith('XV.')
            ? 'Sekretariat & Keuangan (Unsur Sekretaris & Bendahara)'
            : (k.bidang || 'Bidang');
        if (!map[key]) {
            map[key] = {
                bidang: key,
                total_pagu: 0,
                total_serap: 0,
                items: [],
            };
            groups.push(map[key]);
        }
        map[key].total_pagu += k.bantuan_nphd || 0;
        map[key].total_serap += k.realisasi_serap || 0;
        map[key].items.push(k);
    });
    return groups;
});

const monitoringKegiatanTotals = computed(() => {
    const totalPagu = groupedMonitoringKegiatan.value.reduce((sum, g) => sum + (g.total_pagu || 0), 0);
    const totalSerap = groupedMonitoringKegiatan.value.reduce((sum, g) => sum + (g.total_serap || 0), 0);
    const persen = totalPagu > 0 ? ((totalSerap / totalPagu) * 100).toFixed(1) : '0.0';
    return {
        total_kegiatan: allMonitoringKegiatan.value.length,
        total_pagu: totalPagu,
        total_serap: totalSerap,
        persen,
    };
});

const statusClasses = {
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Ditetapkan: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Berjalan: 'bg-sky-50 text-sky-700 border-sky-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
    'Perlu Perhatian': 'bg-amber-50 text-amber-700 border-amber-200',
};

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

const totalKegiatan = computed(() => {
    if (!monitoring.value?.items) return 0;
    return monitoring.value.items.reduce((sum, item) => sum + (item.kegiatan_count || 0), 0);
});

const maxPeriodJuta = computed(() => {
    const rows = monitoring.value?.charts?.antar_periode || [];
    const maxVal = Math.max(100, ...rows.map((r) => Math.max(r.usulan_juta || 0, r.realisasi_juta || 0)));
    return Math.ceil(maxVal / 500) * 500;
});

async function fetchMonitoring(notify = false) {
    loading.value = true;
    try {
        const { data } = await api.get('/api/admin/monitoring', {
            params: {
                tahun: selectedYear.value,
                bidang: selectedBidang.value,
                program: selectedProgram.value,
                wilayah: selectedWilayah.value,
            },
        });
        monitoring.value = data;
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (notify) {
            toast.success(
                `Filter diterapkan (${selectedYear.value})`,
                `Menampilkan ${data.summary?.total_program ?? 0} program kerja.`,
            );
        }
    } catch (error) {
        toast.error('Gagal memuat monitoring', error.response?.data?.message || 'Terjadi kesalahan saat mengambil data.');
    } finally {
        loading.value = false;
    }
}

function handleCreateReport() {
    toast.info('Membuka Evaluasi & Laporan', `Menyiapkan rekap laporan monitoring tahun ${selectedYear.value}.`);
    router.push('/admin/evaluasi-laporan');
}

function handleFilterByBidang(bidangName) {
    selectedBidang.value = bidangName;
    fetchMonitoring(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

onMounted(() => fetchMonitoring(false));
</script>

<template>
    <AdminLayout>
        <div class="space-y-5">
            <!-- Header + Filter Card -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                            {{ monitoring?.title || 'Monitoring Terpadu' }}
                        </h1>
                        <p class="text-sm text-slate-500 mt-0.5">
                            {{ monitoring?.description || 'Pantau perkembangan program, kegiatan, penyerapan anggaran, dan kualitas data secara real-time.' }}
                        </p>
                    </div>

                    <button
                        type="button"
                        @click="handleCreateReport"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-slate-800 transition shrink-0 self-start sm:self-auto"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>Buat Laporan Monitoring</span>
                    </button>
                </div>

                <!-- 4-Column Filter Bar -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                    <div>
                        <label class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Tahun / Periode</span>
                        </label>
                        <select
                            v-model.number="selectedYear"
                            @change="fetchMonitoring(true)"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15"
                        >
                            <option v-for="y in years" :key="y" :value="y">
                                Renja {{ y }} {{ y === 2026 ? '(Aktif)' : '' }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                            <span>Bidang</span>
                        </label>
                        <select
                            v-model="selectedBidang"
                            @change="fetchMonitoring(true)"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15"
                        >
                            <option value="all">Semua Bidang</option>
                            <option v-for="b in monitoring?.filters?.bidang || []" :key="b" :value="b">
                                {{ b }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                            </svg>
                            <span>Program</span>
                        </label>
                        <select
                            v-model="selectedProgram"
                            @change="fetchMonitoring(true)"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15"
                        >
                            <option value="all">Semua Program</option>
                            <option v-for="p in monitoring?.filters?.program || []" :key="p" :value="p">
                                {{ p }}
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Wilayah</span>
                        </label>
                        <select
                            v-model="selectedWilayah"
                            @change="fetchMonitoring(true)"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15"
                        >
                            <option value="all">Semua Kabupaten/Kota</option>
                            <option v-for="w in monitoring?.filters?.wilayah || []" :key="w" :value="w">
                                {{ w }}
                            </option>
                        </select>
                    </div>

                    <button
                        type="button"
                        @click="fetchMonitoring(true)"
                        :disabled="loading"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>{{ loading ? 'Memuat...' : 'Terapkan' }}</span>
                    </button>
                </div>
            </div>

            <!-- Sub-navigation Tabs -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-1.5 shadow-2xs flex flex-nowrap sm:flex-wrap overflow-x-auto gap-1">
                <button
                    type="button"
                    @click="activeTab = 'dashboard'"
                    :class="[
                        'rounded-lg px-3.5 sm:px-4 py-2 text-xs sm:text-sm font-semibold transition whitespace-nowrap shrink-0',
                        activeTab === 'dashboard'
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    Monitoring Dashboard
                </button>
                <button
                    type="button"
                    @click="activeTab = 'program'"
                    :class="[
                        'rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'program'
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    Monitoring Program ({{ monitoring?.summary?.total_program || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'kegiatan'"
                    :class="[
                        'rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'kegiatan'
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    Monitoring Kegiatan ({{ totalKegiatan }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'anggaran'"
                    :class="[
                        'rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'anggaran'
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    Monitoring Anggaran
                </button>
                <button
                    type="button"
                    @click="activeTab = 'data'"
                    :class="[
                        'rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition',
                        activeTab === 'data'
                            ? 'bg-slate-900 text-white'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                    ]"
                >
                    Monitoring Data ({{ monitoring?.kpi?.dataset_count || 0 }})
                </button>
            </div>

            <!-- TAB 1: MONITORING DASHBOARD -->
            <template v-if="activeTab === 'dashboard'">
                <MonitoringKwarcabSlide
                    v-if="showKwarcabSlide"
                    :tahun="selectedYear"
                    @close="showKwarcabSlide = false"
                    @updated="fetchMonitoring(false)"
                />
                <template v-else>
                <!-- 4 KPI Cards -->
                <div v-if="monitoring?.kpi" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Progres Pelaksanaan
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ monitoring.kpi.progres_pelaksanaan }}%
                        </p>
                        <div class="mt-3 h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div
                                class="h-full rounded-full bg-purple-600 transition-all duration-300"
                                :style="{ width: `${monitoring.kpi.progres_pelaksanaan}%` }"
                            />
                        </div>
                        <p class="text-xs text-slate-500 mt-2.5">
                            {{ monitoring.kpi.selesai }} selesai · {{ monitoring.kpi.berjalan }} berjalan · {{ monitoring.kpi.perlu_perhatian }} perhatian
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Penyerapan Anggaran
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-purple-600 mt-1.5 tabular-nums">
                            {{ monitoring.kpi.penyerapan_persen }}%
                        </p>
                        <p class="text-sm font-semibold text-slate-900 mt-2 tabular-nums">
                            {{ formatRupiah(monitoring.kpi.anggaran_serapan) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1 tabular-nums">
                            Sisa: {{ formatRupiah(monitoring.kpi.anggaran_sisa) }}
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Capaian Peserta
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatNumber(monitoring.kpi.capaian_peserta) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-3 tabular-nums">
                            Dari target {{ formatNumber(monitoring.kpi.target_peserta) }} peserta ({{ monitoring.kpi.peserta_persen }}%)
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                Kualitas &amp; Kesehatan Data
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ monitoring.kpi.kualitas_data }}%
                        </p>
                        <p class="text-xs text-slate-500 mt-3 tabular-nums">
                            {{ monitoring.kpi.dataset_count }} dataset · {{ formatNumber(monitoring.kpi.data_rows) }} baris data
                        </p>
                    </div>
                </div>

                <!-- 2 Side-by-Side Charts -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <!-- Chart 1: Progres & Penyerapan per Bidang -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">
                                    Progres &amp; Penyerapan per Bidang
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Perbandingan persentase progres kegiatan dan serapan anggaran.
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-5 mt-4 text-xs font-medium text-slate-600">
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-2.5 rounded-xs bg-slate-900 inline-block" />
                                <span>Progres Kegiatan (%)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-2.5 rounded-xs bg-purple-600 inline-block" />
                                <span>Serapan Anggaran (%)</span>
                            </div>
                        </div>

                        <div v-if="monitoring?.charts?.per_bidang?.length" class="mt-6">
                            <div class="relative h-56 flex items-end gap-4 sm:gap-6 border-l border-b border-slate-200 pl-8 pb-2 pt-2">
                                <!-- Y-axis labels -->
                                <div class="absolute inset-y-0 left-0 flex flex-col justify-between text-[10px] text-slate-400 pr-2 py-1 select-none">
                                    <span>100</span>
                                    <span>80</span>
                                    <span>60</span>
                                    <span>40</span>
                                    <span>20</span>
                                    <span>0</span>
                                </div>

                                <div
                                    v-for="row in monitoring.charts.per_bidang"
                                    :key="row.bidang"
                                    class="flex-1 h-full flex flex-col justify-end items-center group"
                                >
                                    <div class="w-full h-full flex items-end justify-center gap-1.5 px-1">
                                        <div
                                            class="w-4 sm:w-5 rounded-t-md bg-slate-900 transition-all duration-300 relative"
                                            :style="{ height: `${Math.max(4, row.progres)}%` }"
                                            :title="`${row.bidang} — Progres: ${row.progres}%`"
                                        />
                                        <div
                                            class="w-4 sm:w-5 rounded-t-md bg-purple-600 transition-all duration-300 relative"
                                            :style="{ height: `${Math.max(4, row.serapan)}%` }"
                                            :title="`${row.bidang} — Serapan: ${row.serapan}%`"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div class="pl-8 flex gap-4 sm:gap-6 mt-2">
                                <div
                                    v-for="row in monitoring.charts.per_bidang"
                                    :key="row.bidang"
                                    class="flex-1 text-center text-[11px] font-medium text-slate-600 truncate"
                                    :title="row.bidang"
                                >
                                    {{ row.label }}
                                </div>
                            </div>
                        </div>
                        <p v-else class="text-sm text-slate-400 py-16 text-center">
                            Tidak ada data grafik untuk filter yang dipilih.
                        </p>
                    </div>

                    <!-- Chart 2: Perbandingan Antar Periode -->
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                Perbandingan Antar Periode
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Usulan anggaran vs realisasi penyerapan lintas periode (Juta Rp).
                            </p>
                        </div>

                        <div class="flex items-center gap-5 mt-4 text-xs font-medium text-slate-600">
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-2.5 rounded-xs border-2 border-slate-800 bg-slate-100 inline-block" />
                                <span>Usulan (Juta Rp)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-4 h-2.5 rounded-xs border-2 border-purple-600 bg-purple-50 inline-block" />
                                <span>Realisasi (Juta Rp)</span>
                            </div>
                        </div>

                        <div v-if="monitoring?.charts?.antar_periode?.length" class="mt-6">
                            <div class="relative h-56 flex items-end gap-5 border-l border-b border-slate-200 pl-12 pb-2 pt-2">
                                <!-- Y-axis labels -->
                                <div class="absolute inset-y-0 left-0 flex flex-col justify-between text-[10px] text-slate-400 pr-2 py-1 select-none tabular-nums">
                                    <span>{{ formatNumber(maxPeriodJuta) }}</span>
                                    <span>{{ formatNumber(Math.round(maxPeriodJuta * 0.75)) }}</span>
                                    <span>{{ formatNumber(Math.round(maxPeriodJuta * 0.5)) }}</span>
                                    <span>{{ formatNumber(Math.round(maxPeriodJuta * 0.25)) }}</span>
                                    <span>0</span>
                                </div>

                                <div
                                    v-for="row in monitoring.charts.antar_periode"
                                    :key="row.tahun"
                                    class="flex-1 h-full flex flex-col justify-end items-center"
                                >
                                    <div class="w-full h-full flex items-end justify-center gap-2">
                                        <div
                                            class="w-5 sm:w-6 rounded-t-md border-2 border-slate-800 bg-slate-100 transition-all duration-300"
                                            :style="{ height: `${Math.max(4, Math.round((row.usulan_juta / maxPeriodJuta) * 100))}%` }"
                                            :title="`Tahun ${row.tahun} — Usulan: Rp ${formatNumber(row.usulan_juta)} Juta`"
                                        />
                                        <div
                                            class="w-5 sm:w-6 rounded-t-md border-2 border-purple-600 bg-purple-50 transition-all duration-300"
                                            :style="{ height: `${Math.max(4, Math.round((row.realisasi_juta / maxPeriodJuta) * 100))}%` }"
                                            :title="`Tahun ${row.tahun} — Realisasi: Rp ${formatNumber(row.realisasi_juta)} Juta`"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div class="pl-12 flex gap-5 mt-2">
                                <div
                                    v-for="row in monitoring.charts.antar_periode"
                                    :key="row.tahun"
                                    class="flex-1 text-center text-xs font-semibold tabular-nums"
                                    :class="row.tahun === selectedYear ? 'text-purple-700' : 'text-slate-600'"
                                >
                                    {{ row.tahun }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Indikator Kinerja Kwarda (IKK) + Kategori Sunda -->
                <div v-if="monitoring?.ikk" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <!-- Formal Slate-Purple IKK Card -->
                    <div class="lg:col-span-7 rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm flex flex-col justify-between gap-6">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                            <div>
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                                    Indikator Kinerja Kwarda (IKK) · Periode: Renja {{ selectedYear }}
                                </p>
                                <h2 class="text-xl sm:text-2xl font-bold mt-1.5">
                                    Laju Kinerja Organisasi
                                </h2>
                            </div>

                            <!-- Dynamic Maskot Kinerja -->
                            <div class="rounded-xl bg-white/10 border border-white/15 px-3.5 py-2.5 flex items-center gap-3 self-start">
                                <div class="w-12 h-12 rounded-lg bg-white/10 overflow-hidden flex items-center justify-center shrink-0">
                                    <img
                                        :src="monitoring.ikk.animasi"
                                        :alt="`Maskot ${monitoring.ikk.label}`"
                                        class="w-full h-full object-contain"
                                    />
                                </div>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wider text-purple-200">
                                        Maskot Kinerja
                                    </p>
                                    <p class="text-sm font-bold tracking-wide text-white">
                                        {{ monitoring.ikk.label }}
                                    </p>
                                    <p class="text-[11px] text-slate-200 leading-tight">
                                        {{ monitoring.ikk.tagline }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-xl bg-white/10 border border-white/15 p-3.5">
                                <p class="text-[10px] font-semibold uppercase tracking-wider text-purple-200">
                                    Skor Komposit
                                </p>
                                <p class="text-2xl font-bold mt-1 tabular-nums">
                                    {{ monitoring.ikk.skor_komposit }}%
                                </p>
                                <p class="text-[11px] text-slate-200 mt-1 leading-tight">
                                    {{ monitoring.ikk.tagline }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-white/10 border border-white/15 p-3.5">
                                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-purple-200">
                                    <span>Laporan Monev</span>
                                    <span class="text-white tabular-nums">{{ monitoring.ikk.monev_persen }}%</span>
                                </div>
                                <div class="mt-2.5 h-1.5 w-full rounded-full bg-white/15 overflow-hidden">
                                    <div class="h-full rounded-full bg-purple-300" :style="{ width: `${monitoring.ikk.monev_persen}%` }" />
                                </div>
                                <p class="text-[11px] text-slate-300 mt-2 tabular-nums">
                                    {{ monitoring.kpi.selesai }} dari {{ monitoring.summary.total_program }} program
                                </p>
                            </div>

                            <div class="rounded-xl bg-white/10 border border-white/15 p-3.5">
                                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-purple-200">
                                    <span>Serap Anggaran</span>
                                    <span class="text-white tabular-nums">{{ monitoring.ikk.serapan_persen }}%</span>
                                </div>
                                <div class="mt-2.5 h-1.5 w-full rounded-full bg-white/15 overflow-hidden">
                                    <div class="h-full rounded-full bg-purple-400" :style="{ width: `${monitoring.ikk.serapan_persen}%` }" />
                                </div>
                                <p class="text-[11px] text-slate-300 mt-2">
                                    Status: {{ monitoring.ikk.serapan_kategori }}
                                </p>
                            </div>

                            <div class="rounded-xl bg-white/10 border border-white/15 p-3.5">
                                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-purple-200">
                                    <span>Capaian Peserta</span>
                                    <span class="text-white tabular-nums">{{ monitoring.ikk.peserta_persen }}%</span>
                                </div>
                                <div class="mt-2.5 h-1.5 w-full rounded-full bg-white/15 overflow-hidden">
                                    <div class="h-full rounded-full bg-slate-300" :style="{ width: `${monitoring.ikk.peserta_persen}%` }" />
                                </div>
                                <p class="text-[11px] text-slate-300 mt-2 tabular-nums">
                                    {{ formatNumber(monitoring.kpi.capaian_peserta) }} Peserta
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Kategori Indikator Kinerja Sunda -->
                    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                Kategori Indikator Kinerja Sunda
                            </h3>
                            <span class="text-[11px] text-slate-400">Standar Renbang</span>
                        </div>

                        <div class="space-y-2.5">
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-3 flex items-center gap-3">
                                <img src="/animasi/lumpat.gif" alt="Animasi Lumpat" class="w-10 h-10 rounded-lg object-contain bg-white border border-emerald-100 shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700">
                                            <span class="rounded bg-emerald-600 text-white px-1.5 py-0.5 text-[10px]">LUMPAT</span>
                                            &ge; 80%
                                        </span>
                                        <span class="text-[11px] font-medium text-emerald-700">Melaju Kencang</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                                        Target output tercapai tepat waktu, realisasi anggaran efektif dan terdokumentasi penuh.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-3 flex items-center gap-3">
                                <img src="/animasi/lempang.gif" alt="Animasi Lempang" class="w-10 h-10 rounded-lg object-contain bg-white border border-amber-100 shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-amber-700">
                                            <span class="rounded bg-amber-500 text-white px-1.5 py-0.5 text-[10px]">LEMPANG</span>
                                            50% - 79%
                                        </span>
                                        <span class="text-[11px] font-medium text-amber-700">Stabil Terkendali</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                                        Sebagian besar kegiatan berjalan sesuai perencanaan, butuh pengawalan realisasi akhir.
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-xl border border-rose-200 bg-rose-50/40 p-3 flex items-center gap-3">
                                <img src="/animasi/ngorondang.gif" alt="Animasi Ngorondang" class="w-10 h-10 rounded-lg object-contain bg-white border border-rose-100 shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700">
                                            <span class="rounded bg-rose-600 text-white px-1.5 py-0.5 text-[10px]">NGORONDANG</span>
                                            &lt; 50%
                                        </span>
                                        <span class="text-[11px] font-medium text-rose-700">Perlu Akselerasi</span>
                                    </div>
                                    <p class="text-[11px] text-slate-600 mt-1 leading-snug">
                                        Terdapat keterlambatan pelaporan atau kendala serapan, memerlukan atensi pimpinan.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-400">
                            Formula: 40% Monev + 40% Serapan + 20% Peserta
                        </p>
                    </div>
                </div>

                <!-- 4 Budget Summary Cards -->
                <div v-if="monitoring?.kpi" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                Total Usulan
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-xl font-bold text-slate-900 mt-2 tabular-nums">
                            {{ formatRupiah(monitoring.kpi.anggaran_pagu) }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1.5">
                            {{ monitoring.ikk?.total_kegiatan || 0 }} Kegiatan Terdaftar
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                                Plafon Hibah (NPHD)
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-xl font-bold text-slate-900 mt-2 tabular-nums">
                            {{ formatRupiah(monitoring.kpi.anggaran_pagu) }}
                        </p>
                        <p class="text-xs text-sky-600 mt-1.5 font-medium">
                            Persetujuan Pemprov Jabar
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">
                                Realisasi Serap
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-xl font-bold text-slate-900 mt-2 tabular-nums">
                            {{ formatRupiah(monitoring.kpi.anggaran_serapan) }}
                        </p>
                        <p class="text-xs text-emerald-600 mt-1.5 font-medium tabular-nums">
                            {{ monitoring.kpi.penyerapan_persen }}% terserap
                            <span v-if="!monitoring.kpi.anggaran_serapan" class="text-slate-400 font-normal">
                                · Menunggu laporan bidang
                            </span>
                        </p>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-amber-600">
                                Sisa Efisiensi
                            </p>
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                        </div>
                        <p class="text-xl font-bold text-slate-900 mt-2 tabular-nums">
                            {{ formatRupiah(monitoring.kpi.anggaran_sisa) }}
                        </p>
                        <p class="text-xs text-amber-600 mt-1.5 font-medium">
                            Saldo efisiensi terkelola
                        </p>
                    </div>
                </div>

                <!-- Peta Persebaran Kegiatan & Kinerja Wilayah (27 Kab/Kota Jawa Barat) -->
                <JawaBaratMap
                    :wilayah-stats="monitoring?.wilayah_stats || {}"
                    :kwarcab-stats="monitoring?.kwarcab_stats || {}"
                    @layer-change="handleMapLayerChange"
                />

                <!-- Laju Kinerja & Animasi per Bidang Pelaksana -->
                <BidangPerformanceGrid
                    :items="monitoring?.bidang_performance || []"
                    @filter-bidang="handleFilterByBidang"
                />
                </template>
            </template>

            <!-- TAB 2-5: FOCUSED DETAIL TABLES -->
            <div v-else class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">
                        <template v-if="activeTab === 'program'">Daftar Monitoring Program ({{ selectedYear }})</template>
                        <template v-else-if="activeTab === 'kegiatan'">Rekapitulasi Kegiatan &amp; Peserta ({{ selectedYear }})</template>
                        <template v-else-if="activeTab === 'anggaran'">Rincian Pagu &amp; Penyerapan Anggaran ({{ selectedYear }})</template>
                        <template v-else>Kualitas &amp; Kelengkapan Dataset ({{ selectedYear }})</template>
                    </h2>
                    <span v-if="loading" class="text-xs text-slate-400">Memuat data...</span>
                </div>

                <div v-if="activeTab === 'kegiatan' && groupedMonitoringKegiatan.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-5">Program &amp; Kegiatan</th>
                                <th class="py-3 px-4">Waktu, Tempat &amp; Peserta</th>
                                <th class="py-3 px-4 text-right">Anggaran &amp; Penyerapan</th>
                                <th class="py-3 px-4">Output &amp; Outcome</th>
                                <th class="py-3 px-4 text-center">Dokumentasi</th>
                                <th class="py-3 px-5 text-right">Detail</th>
                            </tr>
                        </thead>
                        <template v-for="(group, gIdx) in groupedMonitoringKegiatan" :key="`group-${group.bidang}`">
                            <tbody>
                                <tr :class="gIdx > 0 ? 'border-t-4 border-slate-300' : ''" class="bg-purple-50/80 border-b border-purple-200/80 border-l-4 border-l-purple-700">
                                    <td colspan="6" class="py-3 px-5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5">
                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-purple-700 text-white text-[11px] font-bold">
                                                    {{ gIdx + 1 }}
                                                </span>
                                                <span class="text-sm font-bold text-slate-900">{{ group.bidang }}</span>
                                                <span class="rounded-full bg-white border border-purple-200 px-2.5 py-0.5 text-[11px] font-semibold text-purple-800">
                                                    {{ group.items.length }} kegiatan
                                                </span>
                                            </div>
                                            <div class="text-xs text-slate-700 tabular-nums">
                                                Serapan / Pagu: <strong class="text-purple-700">{{ formatRupiah(group.total_serap) }}</strong>
                                                <span class="text-slate-400 mx-1">/</span>
                                                <strong class="text-slate-900">{{ formatRupiah(group.total_pagu) }}</strong>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr v-for="(k, idx) in group.items" :key="`monev-${gIdx}-${idx}`" class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3.5 px-5 max-w-[280px]">
                                        <span class="text-[11px] text-slate-500 block truncate">{{ k.nama_program }}</span>
                                        <span class="font-semibold text-slate-900 line-clamp-2">{{ k.nama }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600 max-w-[240px]">
                                        <span class="font-medium text-slate-800 block truncate">{{ k.waktu }}</span>
                                        <span class="block truncate">{{ k.lokasi }}</span>
                                        <span class="text-[11px] text-slate-500 block truncate">Peserta: {{ k.capaian_peserta }} / {{ k.peserta_label }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap">
                                        <span class="block text-slate-600">Pagu: {{ formatRupiah(k.bantuan_nphd) }}</span>
                                        <span class="block font-bold text-purple-700">Serapan: {{ formatRupiah(k.realisasi_serap) }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 max-w-[220px] space-y-1">
                                        <p class="truncate"><span class="font-semibold text-slate-500">Output:</span> {{ k.output || '-' }}</p>
                                        <p class="truncate"><span class="font-semibold text-slate-500">Outcome:</span> {{ k.outcome || '-' }}</p>
                                    </td>
                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                        <a
                                            v-if="k.dokumentasi_url"
                                            :href="k.dokumentasi_url"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex items-center rounded-lg border border-purple-200 bg-purple-50 px-2.5 py-1 text-[11px] font-semibold text-purple-700 hover:bg-purple-100"
                                        >
                                            Lihat File
                                        </a>
                                        <span v-else class="text-slate-400">-</span>
                                    </td>
                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <button
                                            type="button"
                                            @click="openKegiatanDetail(k)"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Detail
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </template>
                        <tfoot>
                            <tr class="bg-slate-900 text-white text-xs">
                                <td colspan="2" class="py-4 px-5 font-bold uppercase tracking-wider">
                                    Total Rekapan NPHD ({{ selectedYear }}) · {{ monitoringKegiatanTotals.total_kegiatan }} Kegiatan
                                </td>
                                <td colspan="4" class="py-4 px-5 text-right tabular-nums">
                                    <span class="text-slate-300 mr-2">Terserap / Total NPHD:</span>
                                    <span class="text-sm font-extrabold text-amber-300">
                                        {{ formatRupiah(monitoringKegiatanTotals.total_serap) }}
                                    </span>
                                    <span class="text-slate-400 mx-1">/</span>
                                    <span class="text-sm font-extrabold text-white">
                                        {{ formatRupiah(monitoringKegiatanTotals.total_pagu) }}
                                    </span>
                                    <span class="ml-2 rounded-full bg-white/10 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-300">
                                        {{ monitoringKegiatanTotals.persen }}%
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div v-else-if="monitoring?.items?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Kode</th>
                                <th class="py-3 px-4">Program Kerja</th>
                                <th class="py-3 px-4">Bidang</th>
                                <th v-if="activeTab === 'program'" class="py-3 px-4">Progres</th>
                                <th v-else-if="activeTab === 'kegiatan'" class="py-3 px-4">Kegiatan / Peserta</th>
                                <th v-else-if="activeTab === 'anggaran'" class="py-3 px-4">Pagu vs Serapan</th>
                                <th v-else class="py-3 px-4">Dataset &amp; Kualitas</th>
                                <th class="py-3 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="item in monitoring.items" :key="item.kode" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ item.kode }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="font-medium text-slate-900">{{ item.nama_program }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ item.wilayah }} · {{ item.triwulan }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ item.bidang }}
                                </td>

                                <td v-if="activeTab === 'program'" class="py-3.5 px-4 min-w-[160px]">
                                    <div class="flex items-center gap-2.5">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div
                                                class="h-full rounded-full bg-purple-600 transition-all"
                                                :style="{ width: `${item.progres}%` }"
                                            />
                                        </div>
                                        <span class="text-xs font-semibold text-slate-700 tabular-nums w-9 text-right">
                                            {{ item.progres }}%
                                        </span>
                                    </div>
                                </td>

                                <td v-else-if="activeTab === 'kegiatan'" class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                    <p class="font-medium text-slate-900">{{ item.kegiatan_count }} kegiatan</p>
                                    <p class="text-xs text-slate-500">
                                        {{ formatNumber(item.capaian_peserta) }} / {{ formatNumber(item.target_peserta) }} peserta
                                    </p>
                                </td>

                                <td v-else-if="activeTab === 'anggaran'" class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                    <p class="font-medium text-purple-700">{{ formatRupiah(item.anggaran_serapan) }}</p>
                                    <p class="text-xs text-slate-500">Pagu: {{ formatRupiah(item.anggaran_pagu) }}</p>
                                </td>

                                <td v-else class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                                    <p class="font-medium text-slate-900">{{ item.kualitas_data }}% valid</p>
                                    <p class="text-xs text-slate-500">{{ item.dataset_count }} dataset · {{ formatNumber(item.data_rows) }} baris</p>
                                </td>

                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-2">
                                        <span
                                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                            :class="statusClasses[item.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                        >
                                            {{ item.status }}
                                        </span>
                                        <button
                                            type="button"
                                            @click="openProgramDetail(item)"
                                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                        >
                                            Detail
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="!loading" class="p-6">
                    <p class="text-sm text-slate-500">
                        Tidak ada data yang cocok dengan filter yang dipilih.
                    </p>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div
                v-if="detailModalProgram || detailModalKegiatan"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
            >
                <div @click="closeDetailModal" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />

                <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-start justify-between gap-4 sticky top-0 bg-white z-10">
                        <div>
                            <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">
                                {{ detailModalKegiatan ? 'Detail Monitoring & Evaluasi Kegiatan' : 'Detail Monitoring Program' }}
                            </p>
                            <h3 class="text-base font-bold text-slate-900 mt-0.5">
                                {{ detailModalKegiatan ? detailModalKegiatan.nama : detailModalProgram?.nama_program }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ detailModalKegiatan ? `${detailModalKegiatan.bidang} · ${detailModalKegiatan.nama_program}` : `${detailModalProgram?.bidang} · ${detailModalProgram?.kode}` }}
                            </p>
                        </div>
                        <button type="button" @click="closeDetailModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
                    </div>

                    <div v-if="detailModalKegiatan" class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl bg-slate-50 border border-slate-100 p-4">
                            <div>
                                <span class="text-slate-400 block">Waktu Pelaksanaan</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ detailModalKegiatan.waktu || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Tempat / Lokasi</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ detailModalKegiatan.lokasi || '-' }}</span>
                                <span class="text-[11px] text-slate-500">{{ detailModalKegiatan.wilayah || '-' }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Jumlah Peserta</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ detailModalKegiatan.capaian_peserta }} / {{ detailModalKegiatan.peserta_label }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-xl border border-slate-200 p-4">
                                <span class="text-slate-400 block">Jumlah Anggaran (Pagu NPHD)</span>
                                <span class="text-base font-bold text-slate-900 tabular-nums mt-1 block">{{ formatRupiah(detailModalKegiatan.bantuan_nphd) }}</span>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-4">
                                <span class="text-slate-400 block">Penyerapan Anggaran ({{ detailModalKegiatan.progres }}%)</span>
                                <span class="text-base font-bold text-purple-700 tabular-nums mt-1 block">{{ formatRupiah(detailModalKegiatan.realisasi_serap) }}</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-xl border border-slate-200 p-4">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Output</span>
                                <p class="text-sm text-slate-800 mt-1 leading-relaxed">{{ detailModalKegiatan.output || '-' }}</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 p-4">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Outcome</span>
                                <p class="text-sm text-slate-800 mt-1 leading-relaxed">{{ detailModalKegiatan.outcome || '-' }}</p>
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 p-4 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-400 block">Dokumentasi Kegiatan</span>
                                <p class="text-xs text-slate-600 mt-0.5">{{ detailModalKegiatan.dokumentasi_url ? 'Berkas dokumentasi tersedia' : 'Belum ada dokumentasi diunggah' }}</p>
                            </div>
                            <a
                                v-if="detailModalKegiatan.dokumentasi_url"
                                :href="detailModalKegiatan.dokumentasi_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800"
                            >
                                Buka Dokumentasi
                            </a>
                        </div>
                    </div>

                    <div v-else-if="detailModalProgram" class="p-6 space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 rounded-xl bg-slate-50 border border-slate-100 p-4">
                            <div>
                                <span class="text-slate-400 block">Jumlah Anggaran</span>
                                <span class="font-bold text-slate-900 tabular-nums mt-0.5 block">{{ formatRupiah(detailModalProgram.anggaran_pagu) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Penyerapan Anggaran</span>
                                <span class="font-bold text-purple-700 tabular-nums mt-0.5 block">{{ formatRupiah(detailModalProgram.anggaran_serapan) }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Progres &amp; Peserta</span>
                                <span class="font-bold text-slate-900 tabular-nums mt-0.5 block">{{ detailModalProgram.progres }}% · {{ detailModalProgram.capaian_peserta }}/{{ detailModalProgram.target_peserta }}</span>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <p class="font-bold text-slate-900 text-sm">Rincian Kegiatan ({{ detailModalProgram.kegiatan_items?.length || 0 }})</p>
                            <div
                                v-for="(k, i) in detailModalProgram.kegiatan_items || []"
                                :key="`prog-k-${i}`"
                                class="rounded-xl border border-slate-200 p-4 space-y-2"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <p class="font-bold text-slate-900 text-sm">{{ k.nama }}</p>
                                    <span class="font-semibold text-purple-700 tabular-nums whitespace-nowrap">{{ k.progres }}%</span>
                                </div>
                                <p class="text-slate-600">
                                    <span class="font-semibold">Waktu:</span> {{ k.waktu }} ·
                                    <span class="font-semibold">Tempat:</span> {{ k.lokasi }} ({{ k.wilayah || '-' }}) ·
                                    <span class="font-semibold">Peserta:</span> {{ k.capaian_peserta }}/{{ k.peserta_label }}
                                </p>
                                <p class="text-slate-700 tabular-nums">
                                    <span class="font-semibold">Anggaran:</span> {{ formatRupiah(k.bantuan_nphd) }} ·
                                    <span class="font-semibold">Serapan:</span> {{ formatRupiah(k.realisasi_serap) }}
                                </p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                    <div class="rounded-lg bg-slate-50 p-2.5">
                                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Output</span>
                                        <span class="text-slate-700">{{ k.output || '-' }}</span>
                                    </div>
                                    <div class="rounded-lg bg-slate-50 p-2.5">
                                        <span class="text-[10px] font-bold uppercase text-slate-400 block">Outcome</span>
                                        <span class="text-slate-700">{{ k.outcome || '-' }}</span>
                                    </div>
                                </div>
                                <div v-if="k.dokumentasi_url" class="pt-1">
                                    <a :href="k.dokumentasi_url" target="_blank" rel="noopener noreferrer" class="text-purple-700 font-semibold hover:underline">
                                        Lihat Dokumentasi Kegiatan &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </AdminLayout>
</template>
