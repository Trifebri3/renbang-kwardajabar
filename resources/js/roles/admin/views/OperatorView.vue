<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import OperatorLayout from '../layouts/OperatorLayout.vue';
import DataIntelligencePanel from '@/components/DataIntelligencePanel.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const toast = useToastStore();

const operatorData = ref(null);
const loading = ref(true);
const saving = ref(false);
const selectedYear = ref(2026);
const selectedBidangId = ref('all');
const allowedTabs = ['realisasi', 'bidang', 'koordinasi', 'intelligence'];
const activeTab = ref(allowedTabs.includes(String(route.query.tab || '')) ? String(route.query.tab) : 'realisasi');

watch(
    () => route.query.tab,
    (val) => {
        const next = String(val || 'realisasi');
        activeTab.value = allowedTabs.includes(next) ? next : 'realisasi';
    },
);
const search = ref('');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const excelInput = ref(null);

const editModalOpen = ref(false);
const editingKegiatan = ref(null);
const dokumentasiFile = ref(null);
const editForm = reactive({
    waktu: '',
    lokasi: '',
    wilayah: '',
    peserta: '',
    realisasi_serap: 0,
    progres: 0,
    capaian_peserta: 0,
    output: '',
    outcome: '',
    status: 'Ditetapkan',
});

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

const statusClasses = {
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Berjalan: 'bg-purple-50 text-purple-700 border-purple-200',
    Ditetapkan: 'bg-slate-100 text-slate-700 border-slate-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
};

const filteredKegiatans = computed(() => {
    const rows = operatorData.value?.kegiatan_rows || [];
    const q = search.value.trim().toLowerCase();
    if (!q) return rows;
    return rows.filter(
        (k) =>
            k.kode_bidang.toLowerCase().includes(q) ||
            k.nama_bidang.toLowerCase().includes(q) ||
            k.nama_program.toLowerCase().includes(q) ||
            k.nama_kegiatan.toLowerCase().includes(q),
    );
});

const filteredBidangs = computed(() => {
    const rows = operatorData.value?.bidang_rows || [];
    const q = search.value.trim().toLowerCase();
    if (!q) return rows;
    return rows.filter(
        (b) =>
            b.kode.toLowerCase().includes(q) ||
            b.nama.toLowerCase().includes(q) ||
            (b.akun_email || '').toLowerCase().includes(q) ||
            (b.penanggung_jawab || '').toLowerCase().includes(q),
    );
});

async function fetchOperator(notify = false) {
    loading.value = true;
    try {
        const { data } = await api.get('/api/admin/operator', {
            params: {
                tahun: selectedYear.value,
                bidang_id: selectedBidangId.value,
            },
        });
        operatorData.value = data;
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (notify) {
            toast.info(`Dashboard Operator (${selectedYear.value})`, 'Data operasional berhasil diperbarui.');
        }
    } catch (error) {
        toast.error('Gagal memuat Dashboard Operator', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function openEditModal(keg) {
    editingKegiatan.value = keg;
    dokumentasiFile.value = null;
    editForm.waktu = keg.waktu === '-' ? '' : (keg.waktu || '');
    editForm.lokasi = keg.lokasi === '-' ? '' : (keg.lokasi || '');
    editForm.wilayah = keg.wilayah === '-' ? '' : (keg.wilayah || '');
    editForm.peserta = keg.peserta === '-' ? '' : (keg.peserta || '');
    editForm.realisasi_serap = keg.realisasi_serap || 0;
    editForm.progres = keg.progres || 0;
    editForm.capaian_peserta = keg.capaian_peserta || 0;
    editForm.output = keg.output || '';
    editForm.outcome = keg.outcome || '';
    editForm.status = keg.status || 'Ditetapkan';
    editModalOpen.value = true;
}

function handleDokumentasiChange(event) {
    dokumentasiFile.value = event.target.files?.[0] || null;
}

async function submitRealisasi() {
    if (!editingKegiatan.value) return;
    saving.value = true;
    try {
        const formData = new FormData();
        formData.append('waktu', editForm.waktu || '');
        formData.append('lokasi', editForm.lokasi || '');
        formData.append('wilayah', editForm.wilayah || '');
        formData.append('peserta', editForm.peserta || '');
        formData.append('realisasi_serap', String(editForm.realisasi_serap));
        formData.append('progres', String(editForm.progres));
        formData.append('capaian_peserta', String(editForm.capaian_peserta));
        formData.append('output', editForm.output || '');
        formData.append('outcome', editForm.outcome || '');
        formData.append('status', editForm.status || 'Ditetapkan');
        if (dokumentasiFile.value) {
            formData.append('dokumentasi', dokumentasiFile.value);
        }

        const { data } = await api.post(`/api/admin/operator/kegiatan/${editingKegiatan.value.id}`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success('Realisasi Tersimpan', data.message);
        editModalOpen.value = false;
        await fetchOperator(false);
    } catch (error) {
        const firstMsg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal menyimpan realisasi', firstMsg || 'Periksa kembali angka yang dimasukkan.');
    } finally {
        saving.value = false;
    }
}

function buildExcelQuery() {
    const params = new URLSearchParams();
    params.set('tahun', String(selectedYear.value));
    if (selectedBidangId.value !== 'all') {
        params.set('bidang_id', String(selectedBidangId.value));
    }
    return params.toString();
}

function downloadTemplate() {
    window.open(`/api/admin/operator/template?${buildExcelQuery()}`, '_blank');
    toast.info(
        'Mengunduh Template Realisasi NPHD',
        selectedBidangId.value === 'all'
            ? 'Template berisi seluruh kegiatan NPHD semua bidang.'
            : 'Template berisi kegiatan NPHD bidang terpilih.',
    );
}

function exportExcel() {
    window.open(`/api/admin/operator/export?${buildExcelQuery()}`, '_blank');
    toast.success('Export Realisasi NPHD', `Mengunduh laporan realisasi & ketercapaian tahun ${selectedYear.value}.`);
}

async function handleImportExcel(event) {
    const file = event.target.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('file', file);

    saving.value = true;
    try {
        const { data } = await api.post('/api/admin/operator/import', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success('Import Excel Berhasil', data.message);
        await fetchOperator(false);
    } catch (error) {
        toast.error('Gagal import Excel', error.response?.data?.message || 'Pastikan format berkas .xlsx sesuai template.');
    } finally {
        saving.value = false;
        if (excelInput.value) excelInput.value.value = '';
    }
}

onMounted(() => fetchOperator(false));
</script>

<template>
    <OperatorLayout>
        <div class="space-y-6">
            <!-- Header Card -->
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                            Mode Operator Terpusat · {{ operatorData?.active_periode?.nama || 'Masa Bakti 2025–2030' }}
                        </p>
                        <h1 class="text-xl sm:text-2xl font-bold mt-1">
                            {{ operatorData?.title || 'Dashboard Operator Renbang' }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                            {{ operatorData?.description || 'Input realisasi, serapan NPHD, progres, dan capaian peserta untuk semua bidang secara langsung atau via Excel.' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <select
                            v-model.number="selectedYear"
                            @change="fetchOperator(true)"
                            class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-xs sm:text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-purple-400"
                        >
                            <option v-for="y in years" :key="y" :value="y" class="text-slate-900">
                                Renja {{ y }}
                            </option>
                        </select>

                        <button
                            type="button"
                            @click="fetchOperator(true)"
                            :disabled="loading"
                            class="rounded-xl bg-purple-700 hover:bg-purple-600 px-3.5 py-2 text-xs sm:text-sm font-semibold text-white transition disabled:opacity-60"
                        >
                            {{ loading ? 'Memuat...' : 'Segarkan Data' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 4 Operational KPI Cards -->
            <div v-if="operatorData?.summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Bidang &amp; Akun Akses
                    </p>
                    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ operatorData.summary.bidang_dengan_akun }} / {{ operatorData.summary.bidang_total }}
                    </p>
                    <p class="text-xs text-purple-700 font-medium mt-2">
                        {{ operatorData.summary.bidang_aktif }} bidang aktif terhubung
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Program &amp; Kegiatan ({{ selectedYear }})
                    </p>
                    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ operatorData.summary.total_kegiatan }}
                        <span class="text-sm font-medium text-slate-400">kegiatan</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-2 tabular-nums">
                        {{ operatorData.summary.total_program }} program NPHD
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Alokasi Pagu NPHD
                    </p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ formatRupiah(operatorData.summary.total_nphd) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2">
                        Plafon hibah ditetapkan
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Total Realisasi Serap
                    </p>
                    <p class="text-xl sm:text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
                        {{ formatRupiah(operatorData.summary.total_serap) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2 tabular-nums">
                        {{
                            operatorData.summary.total_nphd > 0
                                ? ((operatorData.summary.total_serap / operatorData.summary.total_nphd) * 100).toFixed(1)
                                : '0'
                        }}% terserap · Sinkron ke Monitoring
                    </p>
                </div>
            </div>

            <!-- TAB 1: INPUT REALISASI & EXCEL (SEMUA BIDANG) -->
            <div v-if="activeTab === 'realisasi'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900">
                                Input Realisasi NPHD Semua Bidang ({{ selectedYear }})
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Edit langsung per kegiatan atau unduh Template Excel yang sudah berisi daftar NPHD lalu import kembali.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="downloadTemplate"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                            >
                                Download Template Excel
                            </button>
                            <button
                                type="button"
                                @click="exportExcel"
                                class="rounded-xl border border-purple-200 bg-purple-50 px-3 py-2 text-xs font-semibold text-purple-800 hover:bg-purple-100 transition"
                            >
                                Export Excel (.xlsx)
                            </button>
                            <label class="cursor-pointer rounded-xl bg-purple-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-800 transition">
                                <span>{{ saving ? 'Mengimport...' : 'Import Excel Realisasi' }}</span>
                                <input
                                    ref="excelInput"
                                    type="file"
                                    accept=".xlsx,.xls,.csv"
                                    class="hidden"
                                    :disabled="saving"
                                    @change="handleImportExcel"
                                />
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <select
                            v-model="selectedBidangId"
                            @change="fetchOperator(false)"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm text-slate-800 focus:border-purple-700 focus:outline-none"
                        >
                            <option value="all">Semua Bidang (Seluruh NPHD)</option>
                            <option v-for="b in operatorData?.bidang_rows || []" :key="b.id" :value="b.id">
                                {{ b.kode }} — {{ b.nama }}
                            </option>
                        </select>

                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari nama kegiatan, program, atau kode bidang..."
                            class="rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm focus:border-purple-700 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-5">Bidang</th>
                                <th class="py-3 px-4">Kegiatan &amp; Program NPHD</th>
                                <th class="py-3 px-4 text-right">Pagu NPHD</th>
                                <th class="py-3 px-4 text-right">Realisasi Serap</th>
                                <th class="py-3 px-4">Progres</th>
                                <th class="py-3 px-4 text-center">Peserta</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                            <tr v-for="k in filteredKegiatans" :key="k.id" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <span class="rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold">
                                        {{ k.kode_bidang }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 max-w-sm">
                                    <p class="font-semibold text-slate-900">{{ k.nama_kegiatan }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5 line-clamp-1">{{ k.nama_program }}</p>
                                </td>
                                <td class="py-3.5 px-4 text-right font-medium text-slate-700 tabular-nums whitespace-nowrap">
                                    {{ formatRupiah(k.bantuan_nphd) }}
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    <p class="font-semibold text-purple-700">{{ formatRupiah(k.realisasi_serap) }}</p>
                                    <p class="text-[11px] text-slate-400">
                                        {{ k.bantuan_nphd > 0 ? Math.round((k.realisasi_serap / k.bantuan_nphd) * 100) : 0 }}%
                                    </p>
                                </td>
                                <td class="py-3.5 px-4 min-w-[120px]">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-slate-100 overflow-hidden">
                                            <div class="h-full rounded-full bg-purple-700" :style="{ width: `${k.progres}%` }" />
                                        </div>
                                        <span class="text-xs font-semibold text-slate-700 tabular-nums w-8 text-right">{{ k.progres }}%</span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-center text-xs tabular-nums whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">{{ formatNumber(k.capaian_peserta) }}</span>
                                    <span class="block text-[11px] text-slate-400">{{ k.peserta }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="statusClasses[k.status] || statusClasses.Ditetapkan"
                                    >
                                        {{ k.status }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openEditModal(k)"
                                        class="rounded-lg border border-purple-200 bg-purple-50 px-2.5 py-1 text-xs font-semibold text-purple-800 hover:bg-purple-100 transition"
                                    >
                                        Input Realisasi
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!filteredKegiatans.length">
                                <td colspan="8" class="py-8 text-center text-xs text-slate-500">
                                    Tidak ada kegiatan NPHD untuk filter/tahun yang dipilih.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: KESIAPAN & AKUN BIDANG -->
            <div v-else-if="activeTab === 'bidang'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">
                            Kesiapan Operasional &amp; Akun Bidang ({{ filteredBidangs.length }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Ringkasan akun login, jumlah program/kegiatan, dan pagu NPHD per bidang tahun {{ selectedYear }}.
                        </p>
                    </div>
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Cari bidang, kode, atau email akun..."
                        class="w-full sm:w-72 rounded-xl border border-slate-200 px-3.5 py-2 text-xs sm:text-sm focus:border-purple-700 focus:outline-none"
                    />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-5 sm:px-6">Kode &amp; Bidang</th>
                                <th class="py-3 px-4">Akun Login Bidang</th>
                                <th class="py-3 px-4 text-center">Program / Kegiatan</th>
                                <th class="py-3 px-4 text-right">Pagu NPHD</th>
                                <th class="py-3 px-5 sm:px-6 text-right">Realisasi Serap</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                            <tr v-for="row in filteredBidangs" :key="row.id" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5 sm:px-6">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold">
                                            {{ row.kode }}
                                        </span>
                                        <span class="font-semibold text-slate-900">{{ row.nama }}</span>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">PJ: {{ row.penanggung_jawab }}</p>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        v-if="row.has_account"
                                        class="inline-flex items-center rounded-md bg-purple-50 border border-purple-200 px-2.5 py-0.5 text-xs font-medium text-purple-800"
                                    >
                                        {{ row.akun_email }}
                                    </span>
                                    <span v-else class="text-xs text-amber-700 font-medium">
                                        Belum ada akun
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-center tabular-nums whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">{{ row.program_count }}</span> prog ·
                                    <span class="font-semibold text-purple-700">{{ row.kegiatan_count }}</span> keg
                                </td>
                                <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                    {{ formatRupiah(row.pagu_nphd) }}
                                </td>
                                <td class="py-3.5 px-5 sm:px-6 text-right font-semibold text-purple-700 tabular-nums whitespace-nowrap">
                                    {{ formatRupiah(row.realisasi_serap) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3 & 4: KOORDINASI & DATA INTELLIGENCE (AI) -->
            <DataIntelligencePanel
                v-else
                api-prefix="/api/admin"
                :initial-year="selectedYear"
                :initial-tab="activeTab === 'koordinasi' ? 'koordinasi' : 'intelligence'"
                :hide-tabs="true"
            />
        </div>

        <!-- MODAL INPUT REALISASI KEGIATAN -->
        <Teleport to="body">
            <div v-if="editModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (editModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />

                <div class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Input Realisasi &amp; Ketercapaian</h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ editingKegiatan?.kode_bidang }} · Pagu: {{ formatRupiah(editingKegiatan?.bantuan_nphd) }}</p>
                        </div>
                        <button type="button" @click="editModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <form @submit.prevent="submitRealisasi" class="p-6 space-y-4">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                            <p class="text-xs font-semibold text-slate-900">{{ editingKegiatan?.nama_kegiatan }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ editingKegiatan?.nama_program }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Pelaksanaan (Bulan)</label>
                                <input
                                    v-model="editForm.waktu"
                                    type="text"
                                    placeholder="Misal: Agustus 2026"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Peserta</label>
                                <input
                                    v-model="editForm.peserta"
                                    type="text"
                                    placeholder="Misal: 300 Orang"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat / Lokasi Kegiatan</label>
                                <input
                                    v-model="editForm.lokasi"
                                    type="text"
                                    placeholder="Tempat pelaksanaan..."
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Wilayah (Kab/Kota)</label>
                                <input
                                    v-model="editForm.wilayah"
                                    type="text"
                                    placeholder="Misal: Kota Bandung"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Realisasi Serap NPHD (Rp) *</label>
                                <input
                                    v-model.number="editForm.realisasi_serap"
                                    type="number"
                                    min="0"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Progres Pelaksanaan (0–100%) *</label>
                                <input
                                    v-model.number="editForm.progres"
                                    type="number"
                                    min="0"
                                    max="100"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Capaian Peserta (Orang) *</label>
                                <input
                                    v-model.number="editForm.capaian_peserta"
                                    type="number"
                                    min="0"
                                    required
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                                <p class="text-[11px] text-slate-400 mt-1">Target: {{ editingKegiatan?.peserta || '-' }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Pelaksanaan</label>
                                <select
                                    v-model="editForm.status"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                >
                                    <option value="Ditetapkan">Ditetapkan</option>
                                    <option value="Berjalan">Berjalan</option>
                                    <option value="Selesai">Selesai</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Output Kegiatan</label>
                                <textarea
                                    v-model="editForm.output"
                                    rows="2"
                                    placeholder="Keluaran langsung kegiatan..."
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Outcome Kegiatan</label>
                                <textarea
                                    v-model="editForm.outcome"
                                    rows="2"
                                    placeholder="Dampak / hasil kegiatan..."
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-purple-700 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dokumentasi Kegiatan (Foto / PDF, maks 5 MB)</label>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                @change="handleDokumentasiChange"
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-slate-700"
                            />
                            <a
                                v-if="editingKegiatan?.dokumentasi_url"
                                :href="editingKegiatan.dokumentasi_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-block text-[11px] font-semibold text-purple-700 hover:underline mt-1.5"
                            >
                                Lihat dokumentasi yang sudah diunggah &rarr;
                            </a>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                            <button
                                type="button"
                                @click="editModalOpen = false"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="saving"
                                class="rounded-xl bg-purple-700 px-5 py-2 text-sm font-semibold text-white hover:bg-purple-800 disabled:opacity-60"
                            >
                                {{ saving ? 'Menyimpan...' : 'Simpan Realisasi' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </OperatorLayout>
</template>
