<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import JawaBaratMap from './JawaBaratMap.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    tahun: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['close', 'updated']);

const router = useRouter();
const toast = useToastStore();

const loading = ref(true);
const payload = ref(null);
const selectedFormId = ref(null);
const searchQuery = ref('');
const statusFilter = ref('all');

const reportModal = reactive({
    open: false,
    saving: false,
    submission: null,
    status_implementasi: 'Sudah Terlaksana',
    realisasi_cabang: 0,
    progres_persen: 100,
    tanggal_realisasi: new Date().toISOString().slice(0, 10),
    catatan_realisasi: '',
});

const kategoriLabels = {
    rencana_program: 'Perencanaan Program',
    laporan_realisasi: 'Laporan Realisasi',
    angket_survey: 'Angket / Survey',
};

const statusBadgeClasses = {
    'Sudah Terlaksana': 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Berjalan: 'bg-purple-50 text-purple-700 border-purple-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
};

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

function formatAnswerValue(val) {
    if (val === null || val === undefined || val === '') return '-';
    if (typeof val === 'number') return new Intl.NumberFormat('id-ID').format(val);
    return String(val);
}

async function fetchKwarcabMonitoring(formId = selectedFormId.value) {
    loading.value = true;
    try {
        const { data } = await api.get('/api/admin/kwarcab/monitoring', {
            params: {
                tahun: props.tahun,
                ...(formId ? { form_id: formId } : {}),
            },
        });
        payload.value = data;
        selectedFormId.value = data.selected_form?.id || null;
    } catch (error) {
        toast.error('Gagal memuat Monitoring Kwarcab', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function handleFormChange() {
    fetchKwarcabMonitoring(selectedFormId.value);
}

function copyPublicLink() {
    const slug = payload.value?.selected_form?.slug;
    if (!slug) return;
    const url = `${window.location.origin}/f/${slug}`;
    navigator.clipboard?.writeText(url);
    toast.success('Link Formulir Disalin', url);
}

const filteredSubmissions = computed(() => {
    const items = payload.value?.submissions || [];
    const q = searchQuery.value.trim().toLowerCase();

    return items.filter((item) => {
        if (statusFilter.value !== 'all' && item.status_implementasi !== statusFilter.value) {
            return false;
        }
        if (q) {
            const hay = `${item.kwarcab_nama} ${item.nama_pengisi} ${item.jabatan_pengisi}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
});

function openReportModal(sub) {
    reportModal.submission = sub;
    reportModal.status_implementasi = sub.status_implementasi === 'Direncanakan' ? 'Sudah Terlaksana' : sub.status_implementasi;
    reportModal.realisasi_cabang = sub.realisasi_cabang > 0 ? sub.realisasi_cabang : sub.anggaran_cabang;
    reportModal.progres_persen = sub.progres_persen > 0 ? sub.progres_persen : 100;
    reportModal.tanggal_realisasi = sub.tanggal_realisasi || new Date().toISOString().slice(0, 10);
    reportModal.catatan_realisasi = sub.catatan_realisasi || '';
    reportModal.open = true;
}

function onStatusImplementasiChange() {
    if (reportModal.status_implementasi === 'Sudah Terlaksana') {
        reportModal.progres_persen = 100;
        if (!reportModal.realisasi_cabang && reportModal.submission?.anggaran_cabang) {
            reportModal.realisasi_cabang = reportModal.submission.anggaran_cabang;
        }
    } else if (reportModal.status_implementasi === 'Direncanakan') {
        reportModal.progres_persen = 0;
    }
}

async function submitRealisasi() {
    if (!reportModal.submission) return;
    reportModal.saving = true;
    try {
        const { data } = await api.put(`/api/admin/kwarcab/submissions/${reportModal.submission.id}/realisasi`, {
            status_implementasi: reportModal.status_implementasi,
            realisasi_cabang: Number(reportModal.realisasi_cabang || 0),
            progres_persen: Number(reportModal.progres_persen || 0),
            tanggal_realisasi: reportModal.tanggal_realisasi,
            catatan_realisasi: reportModal.catatan_realisasi,
        });
        toast.success('Realisasi Kwarcab Dilaporkan', data.message);
        reportModal.open = false;
        await fetchKwarcabMonitoring(selectedFormId.value);
        emit('updated');
    } catch (error) {
        toast.error('Gagal menyimpan realisasi', error.response?.data?.message || 'Periksa kembali isian Anda.');
    } finally {
        reportModal.saving = false;
    }
}

watch(() => props.tahun, () => {
    selectedFormId.value = null;
    fetchKwarcabMonitoring(null);
});

onMounted(() => fetchKwarcabMonitoring(null));
</script>

<template>
    <div class="space-y-6 animate-fade-in">
        <!-- Slide Header: Monitoring Kwarcab -->
        <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <button
                    type="button"
                    @click="emit('close')"
                    class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-3.5 py-2 text-xs font-semibold text-white transition"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Layer Kwarda</span>
                </button>

                <div class="flex flex-wrap items-center gap-2">
                    <select
                        v-if="payload?.forms?.length"
                        v-model="selectedFormId"
                        @change="handleFormChange"
                        class="rounded-xl bg-white text-slate-900 px-3 py-2 text-xs font-semibold focus:outline-none"
                    >
                        <option v-for="f in payload.forms" :key="f.id" :value="f.id">
                            {{ f.judul }} ({{ f.submissions_count }} jawaban)
                        </option>
                    </select>
                    <button
                        v-if="payload?.selected_form"
                        type="button"
                        @click="copyPublicLink"
                        class="rounded-xl bg-purple-700 hover:bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white transition"
                    >
                        Salin Link Form
                    </button>
                    <button
                        type="button"
                        @click="router.push('/admin/kwarcab')"
                        class="rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-3.5 py-2 text-xs font-semibold text-white transition"
                    >
                        Kelola Form Kwarcab
                    </button>
                </div>
            </div>

            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-purple-700/80 border border-purple-400/40 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-purple-100">
                        Monitoring Kwarcab · TA {{ tahun }}
                    </span>
                    <span
                        v-if="payload?.selected_form"
                        class="rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-semibold text-slate-200"
                    >
                        {{ kategoriLabels[payload.selected_form.kategori] || payload.selected_form.kategori }}
                    </span>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold mt-2">
                    {{ payload?.selected_form?.judul || `Monitoring Kwartir Cabang TA ${tahun}` }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-300 mt-1">
                    {{ payload?.selected_form?.deskripsi || 'Peta sebaran, rincian jawaban formulir per Kwarcab, dan pelaporan implementasi / realisasi.' }}
                </p>
            </div>
        </div>

        <!-- 4 Summary KPI Cards -->
        <div v-if="payload?.summary" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kwarcab Melapor</p>
                <p class="text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
                    {{ payload.summary.kwarcab_terisi }} / {{ payload.summary.total_kwarcab }}
                </p>
                <p class="text-xs text-slate-500 mt-1">{{ payload.summary.total_submissions }} total jawaban masuk</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Kegiatan Kwarcab</p>
                <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                    {{ payload.summary.total_kegiatan }}
                </p>
                <p class="text-xs text-slate-500 mt-1">{{ payload.summary.sudah_terlaksana }} laporan sudah terlaksana</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rencana Anggaran Cabang</p>
                <p class="text-xl font-bold text-slate-900 mt-1.5 tabular-nums">
                    {{ formatRupiah(payload.summary.total_anggaran) }}
                </p>
                <p class="text-xs text-slate-500 mt-1">Akumulasi rencana dari jawaban</p>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Realisasi Terlapor</p>
                <p class="text-xl font-bold text-emerald-700 mt-1.5 tabular-nums">
                    {{ formatRupiah(payload.summary.total_realisasi) }}
                </p>
                <p class="text-xs text-slate-500 mt-1">{{ payload.summary.realisasi_persen }}% terserap otomatis</p>
            </div>
        </div>

        <!-- Peta Persebaran 27 Kwarcab -->
        <JawaBaratMap
            v-if="payload"
            initial-layer="kwarcab"
            :hide-layer-toggle="true"
            :kwarcab-stats="payload.kwarcab_stats || {}"
            :wilayah-stats="payload.kwarcab_stats || {}"
        />

        <!-- List Detail Setiap Kwarcab Sesuai Jawaban Mereka -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Rincian Jawaban &amp; Implementasi per Kwarcab</h3>
                    <p class="text-xs text-slate-500">
                        Menampilkan detail jawaban setiap Kwartir Cabang. Klik <strong>Laporkan Realisasi</strong> apabila program sudah diimplementasikan.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari Kwarcab / pengisi..."
                        class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs focus:border-purple-700 focus:outline-none"
                    />
                    <select
                        v-model="statusFilter"
                        class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 focus:border-purple-700 focus:outline-none"
                    >
                        <option value="all">Semua Status</option>
                        <option value="Sudah Terlaksana">Sudah Terlaksana</option>
                        <option value="Berjalan">Berjalan</option>
                        <option value="Direncanakan">Direncanakan</option>
                    </select>
                </div>
            </div>

            <div v-if="loading" class="p-8 text-center text-xs text-slate-500">Memuat rincian jawaban Kwarcab...</div>

            <div v-else-if="!filteredSubmissions.length" class="p-8 text-center text-xs text-slate-500">
                Belum ada jawaban Kwarcab yang sesuai filter untuk formulir ini.
            </div>

            <div v-else class="divide-y divide-slate-100">
                <div v-for="sub in filteredSubmissions" :key="sub.id" class="p-5 sm:p-6 space-y-4 hover:bg-slate-50/50 transition">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h4 class="text-sm sm:text-base font-bold text-slate-900">{{ sub.kwarcab_nama }}</h4>
                                <span
                                    :class="statusBadgeClasses[sub.status_implementasi] || 'bg-slate-100 text-slate-700 border-slate-200'"
                                    class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold"
                                >
                                    {{ sub.status_implementasi }} ({{ sub.progres_persen }}%)
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                Pengisi: <strong class="text-slate-700">{{ sub.nama_pengisi }}</strong>
                                <span v-if="sub.jabatan_pengisi"> ({{ sub.jabatan_pengisi }})</span>
                                · Dikirim: {{ sub.created_at }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <div class="text-right text-xs">
                                <p class="text-slate-400">Rencana: <strong class="text-slate-700 tabular-nums">{{ formatRupiah(sub.anggaran_cabang) }}</strong></p>
                                <p class="text-slate-400">Realisasi: <strong class="text-emerald-700 tabular-nums">{{ formatRupiah(sub.realisasi_cabang) }}</strong></p>
                            </div>
                            <button
                                type="button"
                                @click="openReportModal(sub)"
                                class="rounded-xl bg-slate-900 hover:bg-purple-700 px-3.5 py-2 text-xs font-semibold text-white transition"
                            >
                                {{ sub.status_implementasi === 'Sudah Terlaksana' ? 'Perbarui Realisasi' : 'Laporkan Realisasi' }}
                            </button>
                        </div>
                    </div>

                    <!-- Rincian Jawaban Form -->
                    <div v-if="payload?.selected_form?.fields?.length" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 bg-slate-50/80 rounded-xl p-4 border border-slate-100">
                        <div v-for="field in payload.selected_form.fields" :key="field.id" class="text-xs space-y-0.5">
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ field.label }}</p>
                            <p class="text-slate-800 font-medium whitespace-pre-line">{{ formatAnswerValue(sub.answers?.[field.id]) }}</p>
                        </div>
                    </div>

                    <div v-if="sub.catatan_realisasi" class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-4 py-2.5 text-xs text-emerald-900">
                        <strong>Laporan Implementasi ({{ sub.tanggal_realisasi || '-' }}):</strong> {{ sub.catatan_realisasi }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Laporkan Implementasi / Realisasi -->
        <div
            v-if="reportModal.open && reportModal.submission"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
            @click.self="reportModal.open = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Laporkan Implementasi &amp; Realisasi</h3>
                        <p class="text-xs text-slate-500">{{ reportModal.submission.kwarcab_nama }} · {{ reportModal.submission.nama_pengisi }}</p>
                    </div>
                    <button type="button" @click="reportModal.open = false" class="text-slate-400 hover:text-slate-700 text-sm font-bold">✕</button>
                </div>

                <form @submit.prevent="submitRealisasi" class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Status Implementasi</label>
                        <select
                            v-model="reportModal.status_implementasi"
                            @change="onStatusImplementasiChange"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                        >
                            <option value="Direncanakan">Direncanakan</option>
                            <option value="Berjalan">Berjalan</option>
                            <option value="Sudah Terlaksana">Sudah Terlaksana (Selesai)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Realisasi Anggaran (Rp)</label>
                            <input
                                v-model.number="reportModal.realisasi_cabang"
                                type="number"
                                min="0"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                            />
                            <p class="text-[11px] text-slate-400 mt-1">Rencana: {{ formatRupiah(reportModal.submission.anggaran_cabang) }}</p>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Progres Pelaksanaan (%)</label>
                            <input
                                v-model.number="reportModal.progres_persen"
                                type="number"
                                min="0"
                                max="100"
                                required
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tanggal Pelaksanaan / Laporan</label>
                        <input
                            v-model="reportModal.tanggal_realisasi"
                            type="date"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Catatan Realisasi / Bukti Pelaksanaan</label>
                        <textarea
                            v-model="reportModal.catatan_realisasi"
                            rows="3"
                            placeholder="Ringkasan hasil pelaksanaan, jumlah peserta aktual, atau tautan dokumentasi..."
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="reportModal.open = false"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="reportModal.saving"
                            class="rounded-xl bg-slate-900 hover:bg-purple-700 px-4 py-2 text-xs font-semibold text-white disabled:opacity-60"
                        >
                            {{ reportModal.saving ? 'Menyimpan...' : 'Simpan & Update Realisasi' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
