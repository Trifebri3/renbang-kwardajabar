<script setup>
import { computed, onMounted, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();
const evaluasi = ref(null);
const selectedYear = ref(2026);
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const loading = ref(true);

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
    const pagu = formatRupiah(ar.anggaran_pagu);
    const serap = formatRupiah(ar.anggaran_serapan);
    const dev = Number(ar.deviasi_keuangan_vs_fisik || 0);
    const devText =
        dev === 0
            ? 'berimbang (0 poin deviasi)'
            : dev > 0
              ? `serapan keuangan lebih cepat ${dev} poin dibanding progres fisik`
              : `progres fisik lebih cepat ${Math.abs(dev)} poin dibanding serapan keuangan`;

    return `Pada TA ${selectedYear.value}, total pagu NPHD tercatat ${pagu} dengan realisasi serapan ${serap} (${ar.penyerapan_anggaran}%) dan capaian fisik pelaksanaan ${ar.rata_rata_ketercapaian}% (${ar.kegiatan_selesai}/${ar.total_kegiatan} kegiatan selesai). Perbandingan keuangan terhadap fisik saat ini ${devText}.`;
});

const statusClasses = {
    Terverifikasi: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Menunggu Review': 'bg-amber-50 text-amber-700 border-amber-200',
};

const reportComponentLabels = [
    { key: 'executive_summary', title: '1. Executive Summary', subtitle: 'Ringkasan performa organisasi.' },
    { key: 'strategic_achievement', title: '2. Strategic Achievement', subtitle: 'Ketercapaian sasaran Renstra.' },
    { key: 'financial_performance', title: '3. Financial Performance', subtitle: 'Analisis realisasi dan efisiensi anggaran.' },
    { key: 'program_performance', title: '4. Program Performance', subtitle: 'Capaian output dan outcome.' },
    { key: 'challenges_findings', title: '5. Challenges & Findings', subtitle: 'Kendala, deviasi dan temuan.' },
    { key: 'strategic_recommendations', title: '6. Strategic Recommendations', subtitle: 'Rekomendasi tindak lanjut.' },
    { key: 'next_year_planning', title: '7. Next Year Planning', subtitle: 'Masukan untuk rencana tahun berikutnya.' },
];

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

function printAnnualReport() {
    window.open(`/api/admin/evaluasi-laporan/pdf?tahun=${selectedYear.value}`, '_blank');
    toast.success('Mengunduh Annual Report PDF', `Laporan tahun ${selectedYear.value} beserta grafik statistik sedang diunduh.`);
}

onMounted(() => fetchEvaluasi(selectedYear.value, false));
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <!-- Header + Year Selector -->
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-purple-700">
                        Organizational Performance Review · {{ evaluasi?.annual_review?.status || 'Validated Data' }}
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        Annual Performance Report ({{ selectedYear }})
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        {{ evaluasi?.description || 'Menyajikan hasil analisis tervalidasi dan laporan tahunan resmi organisasi.' }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                    <div class="flex items-center gap-1 bg-white border border-slate-200/80 rounded-xl p-1 shadow-2xs">
                        <button
                            v-for="year in years"
                            :key="year"
                            type="button"
                            @click="fetchEvaluasi(year, true)"
                            :disabled="loading && selectedYear === year"
                            :class="[
                                'rounded-lg px-2.5 py-1.5 text-xs font-semibold transition tabular-nums',
                                selectedYear === year
                                    ? 'bg-slate-900 text-white shadow-2xs'
                                    : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
                            ]"
                        >
                            {{ year }}
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="printAnnualReport"
                        class="rounded-xl bg-purple-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-800 transition"
                    >
                        Download Annual Report PDF
                    </button>
                </div>
            </div>

            <!-- 4 KPI Organizational Performance Review -->
            <div v-if="evaluasi?.annual_review" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Bidang Dievaluasi</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.bidang_dievaluasi }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Program Dievaluasi</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.program_dievaluasi }}
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Rata-rata Ketercapaian Fisik</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.rata_rata_ketercapaian }}%
                    </p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Penyerapan Anggaran</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                        {{ evaluasi.annual_review.penyerapan_anggaran }}%
                    </p>
                </div>
            </div>

            <!-- Grafik Perbandingan Lintas Tahun & Ringkasan Kinerja -->
            <div v-if="evaluasi?.annual_review" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Grafik Perbandingan Antar Tahun (2025-2030) -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Perbandingan Pagu vs Realisasi Antar Tahun (2025–2030)
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Tren alokasi anggaran NPHD dan realisasi serapan sepanjang masa bakti.
                            </p>
                        </div>
                        <div class="flex items-center gap-3 text-xs text-slate-600 shrink-0">
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-slate-900" /> Pagu</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-purple-700" /> Realisasi</span>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div
                            v-for="row in evaluasi.annual_review.trend_by_year || []"
                            :key="row.tahun"
                            class="rounded-xl p-2.5 transition"
                            :class="row.tahun === selectedYear ? 'bg-purple-50/70 border border-purple-200' : 'bg-slate-50/50 border border-slate-100'"
                        >
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-bold" :class="row.tahun === selectedYear ? 'text-purple-800' : 'text-slate-800'">
                                    TA {{ row.tahun }}
                                    <span class="font-normal text-slate-500 ml-1">({{ row.programs }} prog · {{ row.kegiatans }} keg)</span>
                                </span>
                                <span class="font-semibold text-slate-700 tabular-nums">
                                    {{ formatRupiah(row.pagu) }} · Serap {{ row.serapan_persen }}%
                                </span>
                            </div>
                            <div class="space-y-1">
                                <div class="h-2 rounded-full bg-slate-200/70 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-slate-900 transition-all"
                                        :style="{ width: `${row.pagu > 0 ? Math.max(4, Math.round((row.pagu / maxTrendPagu) * 100)) : 0}%` }"
                                    />
                                </div>
                                <div class="h-2 rounded-full bg-slate-200/70 overflow-hidden">
                                    <div
                                        class="h-full rounded-full bg-purple-700 transition-all"
                                        :style="{ width: `${row.serapan > 0 ? Math.max(4, Math.round((row.serapan / maxTrendPagu) * 100)) : 0}%` }"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ringkasan Perbandingan & Penjelasan Analitis -->
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col justify-between gap-4">
                    <div class="space-y-4">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">
                                Analisis Perbandingan Kinerja ({{ selectedYear }})
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pemisahan indikator serapan keuangan, output fisik, dan partisipasi peserta.
                            </p>
                        </div>

                        <div class="space-y-3 text-xs">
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
                                    <span class="text-slate-800">Progres Pelaksanaan (Fisik)</span>
                                    <span class="tabular-nums text-slate-900">{{ evaluasi.annual_review.rata_rata_ketercapaian }}%</span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-slate-900" :style="{ width: `${evaluasi.annual_review.rata_rata_ketercapaian}%` }" />
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between font-semibold mb-1">
                                    <span class="text-slate-700">Capaian Peserta</span>
                                    <span class="tabular-nums text-slate-900">
                                        {{ evaluasi.annual_review.peserta_persen }}% ({{ formatNumber(evaluasi.annual_review.capaian_peserta) }}/{{ formatNumber(evaluasi.annual_review.target_peserta) }})
                                    </span>
                                </div>
                                <div class="h-2.5 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-600" :style="{ width: `${evaluasi.annual_review.peserta_persen}%` }" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-4 space-y-1.5">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">
                            Penjelasan Statistik &amp; Deviasi
                        </p>
                        <p class="text-xs text-slate-700 leading-relaxed">
                            {{ comparisonInsight }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Grafik Statistik Keuangan vs Fisik per Bidang -->
            <div v-if="evaluasi?.annual_review?.bidang_chart?.length" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Grafik Statistik: Serapan Keuangan vs Progres Fisik per Bidang ({{ selectedYear }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Perbandingan persentase serapan anggaran (ungu) dan capaian fisik pelaksanaan (hitam/slate).
                        </p>
                    </div>
                    <div class="flex items-center gap-4 text-xs text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-purple-700" /> Serapan (%)</span>
                        <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-xs bg-slate-900" /> Progres Fisik (%)</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    <div v-for="b in evaluasi.annual_review.bidang_chart" :key="b.kode" class="rounded-xl border border-slate-100 bg-slate-50/50 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-slate-900 truncate">{{ b.kode }} · {{ b.nama }}</span>
                            <span class="text-[11px] text-slate-500 shrink-0 tabular-nums">{{ b.kegiatan_count }} keg</span>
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

            <!-- 7 Komponen Laporan Tahunan Tervalidasi (dari Super Admin Data Intelligence) -->
            <div v-if="evaluasi?.annual_review?.is_approved && evaluasi.annual_review.components" class="space-y-4">
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 px-5 py-3.5 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-900">
                    <span>
                        <strong>Laporan Resmi Tervalidasi:</strong>
                        Disetujui oleh {{ evaluasi.annual_review.approved_by || 'Super Admin' }} pada {{ evaluasi.annual_review.approved_at || '-' }}.
                    </span>
                    <span class="rounded-full bg-emerald-700 text-white px-2.5 py-0.5 text-[10px] font-bold uppercase">Approved</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
            </div>

            <div v-else class="rounded-2xl border border-amber-200 bg-amber-50/60 p-5 text-xs sm:text-sm text-amber-900">
                <strong>Menunggu Persetujuan Laporan Tahunan ({{ selectedYear }}):</strong>
                Hasil analisis AI/LLM diolah oleh Operator atau Super Admin pada menu <strong>Data Intelligence Center</strong>, lalu dipublikasikan ke sini setelah ditinjau &amp; disetujui.
            </div>

            <!-- Tabel Status Program -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900">
                        Rekapitulasi Status Program ({{ selectedYear }})
                    </h2>
                    <span v-if="loading" class="text-xs text-slate-400">Memuat data...</span>
                </div>

                <div v-if="evaluasi?.reports?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-xs font-medium uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Kode</th>
                                <th class="py-3 px-4">Program Kerja</th>
                                <th class="py-3 px-4">Bidang</th>
                                <th class="py-3 px-4 text-center">Progres Fisik</th>
                                <th class="py-3 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="report in evaluasi.reports" :key="report.kode" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500 whitespace-nowrap">{{ report.kode }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">{{ report.judul }}</td>
                                <td class="py-3.5 px-4 text-slate-600">{{ report.bidang }}</td>
                                <td class="py-3.5 px-4 text-center font-semibold text-purple-700 tabular-nums">{{ report.progres }}%</td>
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
                    <p class="text-sm text-slate-500">Belum ada data program untuk tahun {{ selectedYear }}.</p>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
