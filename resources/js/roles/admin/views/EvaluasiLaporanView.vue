<script setup>
import { onMounted, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();
const evaluasi = ref(null);
const selectedYear = ref(2026);
const years = ref([2026, 2027, 2028, 2029]);
const loading = ref(true);

const statusClasses = {
    Terverifikasi: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Menunggu Review': 'bg-amber-50 text-amber-700 border-amber-200',
};

async function fetchEvaluasi(year, notify = false) {
    loading.value = true;
    selectedYear.value = year;
    try {
        const { data } = await api.get('/api/admin/evaluasi-laporan', {
            params: { tahun: year },
        });
        evaluasi.value = data;
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (notify) {
            toast.info(`Tahun ${year} dipilih`, `Menampilkan evaluasi & laporan tahun ${year}.`);
        }
    } catch (error) {
        toast.error('Gagal memuat evaluasi & laporan', error.response?.data?.message || 'Terjadi kesalahan saat mengambil data.');
    } finally {
        loading.value = false;
    }
}

onMounted(() => fetchEvaluasi(selectedYear.value, false));
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">
                        Admin · Renbang
                    </p>
                    <h1 class="text-xl sm:text-2xl font-semibold text-slate-900 mt-1">
                        {{ evaluasi?.title || `Evaluasi & Laporan ${selectedYear}` }}
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        {{ evaluasi?.description || 'Rekapitulasi evaluasi kinerja perencanaan, capaian indikator, dan laporan berkala.' }}
                    </p>
                </div>

                <div class="flex items-center gap-1.5 bg-white border border-slate-200/80 rounded-xl p-1 shadow-2xs self-start sm:self-auto">
                    <span class="text-xs font-medium text-slate-500 px-2">Tahun:</span>
                    <button
                        v-for="year in years"
                        :key="year"
                        type="button"
                        @click="fetchEvaluasi(year, true)"
                        :disabled="loading && selectedYear === year"
                        :class="[
                            'rounded-lg px-3 py-1.5 text-xs font-semibold transition tabular-nums',
                            selectedYear === year
                                ? 'bg-slate-900 text-white shadow-2xs'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                        ]"
                    >
                        {{ year }}
                    </button>
                </div>
            </div>

            <div v-if="evaluasi?.summary" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Laporan</p>
                    <p class="text-2xl font-semibold text-slate-900 mt-2 tabular-nums">
                        {{ evaluasi.summary.total_laporan }}
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-emerald-500" />
                        <p class="text-xs font-medium text-slate-500">Terverifikasi</p>
                    </div>
                    <p class="text-2xl font-semibold text-slate-900 mt-2 tabular-nums">
                        {{ evaluasi.summary.terverifikasi }}
                    </p>
                </div>
                <div class="bg-white rounded-xl border border-slate-200/80 p-5 shadow-2xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-amber-500" />
                        <p class="text-xs font-medium text-slate-500">Menunggu Review</p>
                    </div>
                    <p class="text-2xl font-semibold text-slate-900 mt-2 tabular-nums">
                        {{ evaluasi.summary.menunggu_review }}
                    </p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Arsip Evaluasi &amp; Laporan ({{ selectedYear }})
                    </h2>
                    <span v-if="loading" class="text-xs text-slate-400">Memuat data...</span>
                </div>

                <div v-if="evaluasi?.reports?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Kode</th>
                                <th class="py-3 px-4">Judul Laporan</th>
                                <th class="py-3 px-4">Bidang</th>
                                <th class="py-3 px-4">Tanggal</th>
                                <th class="py-3 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="report in evaluasi.reports" :key="report.kode" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500 whitespace-nowrap">
                                    {{ report.kode }}
                                </td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">
                                    {{ report.judul }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ report.bidang }}
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    {{ report.tanggal }}
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium"
                                        :class="statusClasses[report.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                    >
                                        {{ report.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="!loading" class="p-6">
                    <p class="text-sm text-slate-500">
                        Belum ada laporan evaluasi untuk tahun {{ selectedYear }}.
                    </p>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
