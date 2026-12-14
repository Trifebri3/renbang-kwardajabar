<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import OperatorLayout from '../layouts/OperatorLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const toast = useToastStore();

const operatorData = ref(null);
const loading = ref(true);
const selectedYear = ref(2026);
const search = ref('');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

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
            params: { tahun: selectedYear.value },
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

function downloadTemplate() {
    window.open('/api/admin/perencanaan/template', '_blank');
    toast.info('Mengunduh Template Excel', 'Template input perencanaan NPHD sedang diunduh.');
}

function exportExcel() {
    window.open(`/api/admin/perencanaan/export?tahun=${selectedYear.value}`, '_blank');
    toast.success('Export Excel NPHD', `Mengunduh data perencanaan tahun ${selectedYear.value}.`);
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
                            Dashboard Khusus Operator · {{ operatorData?.active_periode?.nama || 'Masa Bakti 2025–2030' }}
                        </p>
                        <h1 class="text-xl sm:text-2xl font-bold mt-1">
                            {{ operatorData?.title || 'Dashboard Operator Renbang' }}
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                            {{ operatorData?.description || 'Pusat kendali operasional Renbang: kesiapan akun bidang, status program, dan kontrol data NPHD.' }}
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
                        Program Kerja ({{ selectedYear }})
                    </p>
                    <p class="text-2xl sm:text-3xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ operatorData.summary.total_program }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2 tabular-nums">
                        {{ operatorData.summary.program_ditetapkan }} ditetapkan · {{ operatorData.summary.program_direncanakan }} draft
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Alokasi Pagu NPHD
                    </p>
                    <p class="text-xl sm:text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
                        {{ formatRupiah(operatorData.summary.total_nphd) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2 tabular-nums">
                        {{ operatorData.summary.total_kegiatan }} rincian kegiatan
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Realisasi &amp; Laporan
                    </p>
                    <p class="text-xl sm:text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ formatRupiah(operatorData.summary.total_serap) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-2">
                        {{ operatorData.summary.total_serap > 0 ? 'Laporan serapan masuk' : 'Menunggu laporan bidang' }}
                    </p>
                </div>
            </div>

            <!-- Aksi Cepat Operator -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <button
                    type="button"
                    @click="router.push('/admin/monitoring')"
                    class="text-left rounded-2xl border border-slate-200/80 bg-white p-4 hover:border-purple-300 hover:bg-purple-50/40 transition shadow-2xs"
                >
                    <p class="text-xs font-bold text-purple-700 uppercase tracking-wider">Monitoring</p>
                    <p class="text-sm font-semibold text-slate-900 mt-1">Monitoring Terpadu &amp; Peta</p>
                    <p class="text-xs text-slate-500 mt-0.5">Pantau progres, IKK, dan sebaran wilayah.</p>
                </button>

                <button
                    type="button"
                    @click="router.push('/admin/perencanaan')"
                    class="text-left rounded-2xl border border-slate-200/80 bg-white p-4 hover:border-purple-300 hover:bg-purple-50/40 transition shadow-2xs"
                >
                    <p class="text-xs font-bold text-purple-700 uppercase tracking-wider">Perencanaan</p>
                    <p class="text-sm font-semibold text-slate-900 mt-1">Kelola Program &amp; RAB NPHD</p>
                    <p class="text-xs text-slate-500 mt-0.5">Lihat/input program, kegiatan, &amp; import Excel.</p>
                </button>

                <button
                    type="button"
                    @click="downloadTemplate"
                    class="text-left rounded-2xl border border-slate-200/80 bg-white p-4 hover:border-purple-300 hover:bg-purple-50/40 transition shadow-2xs"
                >
                    <p class="text-xs font-bold text-purple-700 uppercase tracking-wider">Template</p>
                    <p class="text-sm font-semibold text-slate-900 mt-1">Unduh Template Excel</p>
                    <p class="text-xs text-slate-500 mt-0.5">Format standar input perencanaan per bidang.</p>
                </button>

                <button
                    type="button"
                    @click="exportExcel"
                    class="text-left rounded-2xl border border-slate-200/80 bg-white p-4 hover:border-purple-300 hover:bg-purple-50/40 transition shadow-2xs"
                >
                    <p class="text-xs font-bold text-purple-700 uppercase tracking-wider">Export</p>
                    <p class="text-sm font-semibold text-slate-900 mt-1">Export NPHD {{ selectedYear }} (.xlsx)</p>
                    <p class="text-xs text-slate-500 mt-0.5">Unduh rekap lengkap program &amp; kegiatan.</p>
                </button>
            </div>

            <!-- Tabel Kesiapan Operasional per Bidang -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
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
                                <td class="py-3.5 px-5 sm:px-6 text-right font-semibold text-slate-600 tabular-nums whitespace-nowrap">
                                    {{ formatRupiah(row.realisasi_serap) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </OperatorLayout>
</template>
