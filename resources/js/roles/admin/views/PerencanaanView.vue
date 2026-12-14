<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const perencanaan = ref(null);
const selectedYear = ref(2026);
const selectedBidang = ref('all');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const activeTab = ref('program');
const selectedProgram = ref(null);
const loading = ref(true);
const saving = ref(false);
const excelInput = ref(null);

const programModalOpen = ref(false);
const kegiatanModalOpen = ref(false);

const programForm = reactive({
    bidang_id: '',
    tahun: 2026,
    nama_program: '',
    penanggung_jawab: '',
    sumber_dana: 'NPHD / Hibah Pemerintah',
    status: 'Direncanakan',
    latar_belakang: '',
});

const kegiatanForm = reactive({
    nama_kegiatan: '',
    waktu: '',
    lokasi: '',
    wilayah: '',
    peserta: '',
    anggaran_usulan: 0,
    bantuan_nphd: 0,
    catatan_belanja: '',
    status: 'Direncanakan',
});

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

const statusClasses = {
    'Telah Dilaksanakan': 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Ditetapkan: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
    Proses: 'bg-amber-50 text-amber-700 border-amber-200',
};

const allKegiatan = computed(() => {
    const list = [];
    (perencanaan.value?.items || []).forEach((prog) => {
        (prog.kegiatan_items || []).forEach((k) => {
            list.push({
                ...k,
                program_nama: prog.nama_rencana,
                bidang: prog.bidang,
                pj: prog.penanggung_jawab,
            });
        });
    });
    return list;
});

async function fetchPerencanaan(notify = false) {
    loading.value = true;
    try {
        const { data } = await api.get('/api/admin/perencanaan', {
            params: {
                tahun: selectedYear.value,
                bidang_id: selectedBidang.value,
            },
        });
        perencanaan.value = data;
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (selectedProgram.value) {
            selectedProgram.value = data.items?.find((p) => p.id === selectedProgram.value.id) || null;
        }
        if (notify) {
            toast.success(
                `Perencanaan Renja ${selectedYear.value}`,
                `Menampilkan ${data.summary?.total_rencana ?? 0} program kerja.`,
            );
        }
    } catch (error) {
        toast.error('Gagal memuat perencanaan', error.response?.data?.message || 'Terjadi kesalahan saat mengambil data.');
    } finally {
        loading.value = false;
    }
}

function openCreateProgramModal() {
    programForm.bidang_id = selectedBidang.value !== 'all'
        ? selectedBidang.value
        : (perencanaan.value?.bidang_options?.[0]?.id || '');
    programForm.tahun = selectedYear.value;
    programForm.nama_program = '';
    programForm.penanggung_jawab = '';
    programForm.sumber_dana = 'NPHD / Hibah Pemerintah';
    programForm.status = 'Direncanakan';
    programForm.latar_belakang = '';
    programModalOpen.value = true;
}

async function submitProgram() {
    saving.value = true;
    try {
        const { data } = await api.post('/api/admin/perencanaan/program', programForm);
        toast.success('Program ditambahkan', data.message);
        programModalOpen.value = false;
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menambah program', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

async function tetapkanProgram(prog) {
    saving.value = true;
    try {
        const { data } = await api.post(`/api/admin/perencanaan/program/${prog.id}/tetapkan`);
        toast.success('Program Ditetapkan', data.message);
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menetapkan program', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

function openCreateKegiatanModal() {
    kegiatanForm.nama_kegiatan = '';
    kegiatanForm.waktu = '';
    kegiatanForm.lokasi = '';
    kegiatanForm.wilayah = '';
    kegiatanForm.peserta = '';
    kegiatanForm.anggaran_usulan = 0;
    kegiatanForm.bantuan_nphd = 0;
    kegiatanForm.catatan_belanja = '';
    kegiatanForm.status = 'Direncanakan';
    kegiatanModalOpen.value = true;
}

async function submitKegiatan() {
    if (!selectedProgram.value) return;
    saving.value = true;
    try {
        const { data } = await api.post(
            `/api/admin/perencanaan/program/${selectedProgram.value.id}/kegiatan`,
            kegiatanForm,
        );
        toast.success('Belanja & Kegiatan ditambahkan', data.message);
        kegiatanModalOpen.value = false;
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menambah kegiatan', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

async function deleteKegiatan(keg) {
    try {
        const { data } = await api.delete(`/api/admin/perencanaan/kegiatan/${keg.id}`);
        toast.success('Kegiatan dihapus', data.message);
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menghapus kegiatan', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

function openProgramDetail(program) {
    selectedProgram.value = program;
    window.scrollTo({ top: 0, behavior: 'smooth' });
    toast.info('Detail Program Dibuka', program.bidang);
}

function closeProgramDetail() {
    selectedProgram.value = null;
}

function handleActionInfo(title, message) {
    toast.info(title, message);
}

function printRoadmapPdf() {
    toast.info('Menyiapkan Cetak PDF', 'Membuka dialog cetak / simpan sebagai PDF...');
    window.print();
}

function downloadTemplate() {
    window.open('/api/admin/perencanaan/template', '_blank');
    toast.info('Mengunduh Template Excel', 'Template berisi format input + daftar kode bidang.');
}

function exportExcel(mode = 'filtered') {
    const params = new URLSearchParams();
    if (mode === 'filtered') {
        params.set('tahun', String(selectedYear.value));
        if (selectedBidang.value !== 'all') params.set('bidang_id', String(selectedBidang.value));
    }
    const qs = params.toString();
    window.open(`/api/admin/perencanaan/export${qs ? `?${qs}` : ''}`, '_blank');
    toast.success(
        mode === 'full' ? 'Export Full Excel' : 'Export Excel (Terfilter)',
        'Berkas .xlsx sedang diunduh.',
    );
}

async function handleImportExcel(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    saving.value = true;
    try {
        const payload = new FormData();
        payload.append('file', file);
        payload.append('tahun', String(selectedYear.value));

        const { data } = await api.post('/api/admin/perencanaan/import', payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success('Import Excel Berhasil', data.message);
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal import Excel', error.response?.data?.message || 'Pastikan format file sesuai template.');
    } finally {
        saving.value = false;
        if (excelInput.value) excelInput.value.value = '';
    }
}

onMounted(() => fetchPerencanaan(false));
</script>

<template>
    <AdminLayout>
        <!-- MODE DETAIL PROGRAM (SAAT KLIK KELOLA) -->
        <div v-if="selectedProgram" class="space-y-5">
            <!-- Breadcrumb + Back -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500">
                        Perencanaan
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span>{{ selectedProgram.bidang }}</span>
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span class="font-medium text-slate-700">{{ selectedProgram.kode }}</span>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        {{ selectedProgram.nama_rencana }}
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">
                        <span class="font-medium text-slate-700">{{ selectedProgram.bidang }}</span>
                        · Periode: {{ selectedProgram.periode }}
                        · Penanggung Jawab: <span class="font-medium text-slate-700">{{ selectedProgram.penanggung_jawab }}</span>
                    </p>
                </div>

                <button
                    type="button"
                    @click="closeProgramDetail"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition self-start sm:self-auto shrink-0"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Kembali ke Daftar</span>
                </button>
            </div>

            <!-- Ringkasan Anggaran Program -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                            Ringkasan Anggaran Program
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Total perhitungan dari seluruh rincian kegiatan di bawah ini.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 self-start sm:self-auto">
                        <button
                            v-if="selectedProgram.status === 'Direncanakan'"
                            type="button"
                            @click="tetapkanProgram(selectedProgram)"
                            :disabled="saving"
                            class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60 transition"
                        >
                            Tetapkan Program
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <p class="text-xs font-medium text-slate-500">Total Kebutuhan Usulan</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatRupiah(selectedProgram.usulan_anggaran) }}
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Diusulkan oleh {{ selectedProgram.bidang }}
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <p class="text-xs font-medium text-slate-500">Bantuan Hibah (NPHD)</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatRupiah(selectedProgram.bantuan_nphd) }}
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Alokasi anggaran NPHD
                        </p>
                    </div>

                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/50 p-4">
                        <p class="text-xs font-medium text-slate-500">Selisih Anggaran (Swadaya / Sponsor)</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">
                            {{ formatRupiah(selectedProgram.selisih_swadaya) }}
                        </p>
                        <p class="text-[11px] text-slate-500 mt-1">
                            Usulan dikurangi alokasi NPHD
                        </p>
                    </div>
                </div>

                <div class="text-xs text-slate-600 leading-relaxed">
                    <span class="font-semibold text-slate-800">Latar Belakang &amp; Tujuan:</span>
                    {{ selectedProgram.latar_belakang }}
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-9 h-9 rounded-lg bg-white border border-slate-200 flex items-center justify-center text-slate-500 shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-semibold text-slate-800">Dokumen TOR / Proposal Program:</span>
                                <span
                                    class="rounded-md px-2 py-0.5 text-[11px] font-medium"
                                    :class="selectedProgram.tor_status ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/70 text-slate-600'"
                                >
                                    {{ selectedProgram.tor_status || 'Opsional (Belum Diunggah)' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Anda dapat melampirkan berkas kerangka acuan kerja atau proposal program (PDF/Word/Excel) jika tersedia.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="handleActionInfo('Unggah Berkas TOR', 'Fitur unggah TOR siap dihubungkan pada tahap input data.')"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 transition shrink-0 self-start sm:self-auto"
                    >
                        + Unggah Berkas
                    </button>
                </div>
            </div>

            <!-- Daftar Rincian Kegiatan -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            Daftar Rincian Kegiatan ({{ selectedProgram.kegiatan_items.length }} Kegiatan)
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Rincian kegiatan yang direncanakan di bawah {{ selectedProgram.bidang }}.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <input ref="excelInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="handleImportExcel" />
                        <button
                            type="button"
                            @click="downloadTemplate"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            <span>Template Excel</span>
                        </button>
                        <button
                            type="button"
                            @click="exportExcel('filtered')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800 transition"
                        >
                            <span>Export Excel</span>
                        </button>
                        <button
                            type="button"
                            @click="exportExcel('full')"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-purple-600 px-3 py-2 text-xs font-semibold text-white hover:bg-purple-700 transition"
                        >
                            <span>Export Full</span>
                        </button>
                        <button
                            type="button"
                            @click="excelInput?.click()"
                            :disabled="saving"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-60 transition"
                        >
                            <span>Import Excel</span>
                        </button>
                        <button
                            type="button"
                            @click="openCreateKegiatanModal"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                        >
                            <span>+ Tambah Kegiatan &amp; Belanja</span>
                        </button>
                    </div>
                </div>

                <!-- Green NPHD Verification Banner -->
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-lg bg-emerald-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                            OK
                        </span>
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-emerald-900">
                                Fiksasi NPHD Selesai
                            </p>
                            <p class="text-xs text-emerald-800 mt-0.5">
                                Semua rincian kegiatan pada program ini telah memiliki nominal NPHD terfiksasi.
                            </p>
                        </div>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-emerald-600 px-3 py-1 text-xs font-bold text-white self-start sm:self-auto">
                        LENGKAP (100%)
                    </span>
                </div>

                <!-- Numbered Kegiatan Cards -->
                <div class="space-y-4">
                    <div
                        v-for="(keg, idx) in selectedProgram.kegiatan_items"
                        :key="keg.id"
                        class="rounded-2xl border border-slate-200/80 p-5 space-y-4"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-3 flex-wrap">
                                <span class="w-7 h-7 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ idx + 1 }}
                                </span>
                                <h3 class="text-sm sm:text-base font-bold text-slate-900">
                                    {{ keg.nama }}
                                </h3>
                                <span class="rounded-full bg-emerald-600 text-white px-2.5 py-0.5 text-[11px] font-semibold">
                                    NPHD Terfiksasi: {{ formatRupiah(keg.bantuan_nphd) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button
                                    type="button"
                                    @click="handleActionInfo('Ubah Kegiatan', keg.nama)"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition"
                                >
                                    Ubah Kegiatan
                                </button>
                                <button
                                    type="button"
                                    @click="deleteKegiatan(keg)"
                                    class="text-xs font-medium text-rose-600 hover:text-rose-700 px-2 py-1.5"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs pt-1">
                            <div>
                                <span class="text-slate-400 block">Waktu Pelaksanaan</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ keg.waktu }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Tempat / Lokasi</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ keg.lokasi }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Perkiraan Peserta</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block">{{ keg.peserta }}</span>
                            </div>
                            <div>
                                <span class="text-slate-400 block">Anggaran Usulan</span>
                                <span class="font-semibold text-slate-900 mt-0.5 block tabular-nums">{{ formatRupiah(keg.anggaran_usulan) }}</span>
                            </div>
                        </div>

                        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3.5 space-y-1.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-semibold text-emerald-900">
                                    Bantuan NPHD: <strong class="tabular-nums">{{ formatRupiah(keg.bantuan_nphd) }}</strong>
                                </span>
                                <span class="font-medium text-slate-700">
                                    Selisih (Swadaya/Sponsor): <strong class="tabular-nums">{{ formatRupiah(keg.selisih) }}</strong>
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600 leading-relaxed">
                                <strong>Catatan Anggaran:</strong> {{ keg.catatan }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODE DAFTAR PERENCANAAN -->
        <div v-else class="space-y-5">
            <!-- Header + Filters -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                        {{ perencanaan?.title || 'Perencanaan & Roadmap Strategis' }}
                    </h1>
                    <p class="text-sm text-slate-500 mt-1">
                        {{ perencanaan?.description || 'Kelola dokumen perencanaan program, kegiatan, rincian komponen anggaran, dan Roadmap Studio terintegrasi.' }}
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row gap-2.5 shrink-0">
                    <select
                        v-model.number="selectedYear"
                        @change="fetchPerencanaan(true)"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15"
                    >
                        <option v-for="y in years" :key="y" :value="y">
                            Renja {{ y }}
                        </option>
                    </select>

                    <select
                        v-model="selectedBidang"
                        @change="fetchPerencanaan(true)"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-800 focus:border-purple-600 focus:outline-none focus:ring-2 focus:ring-purple-600/15 min-w-[220px]"
                    >
                        <option value="all">Semua Bidang</option>
                        <option v-for="b in perencanaan?.bidang_options || []" :key="b.id" :value="b.id">
                            {{ b.kode }} · {{ b.nama }}
                        </option>
                    </select>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <div v-if="perencanaan?.summary" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Program &amp; Kegiatan
                    </p>
                    <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">
                        {{ perencanaan.summary.total_rencana }} <span class="text-sm font-medium text-slate-500">Prog</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-1.5 tabular-nums">
                        {{ perencanaan.summary.total_kegiatan }} Kegiatan terencana
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Total Usulan Anggaran
                    </p>
                    <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">
                        {{ formatRupiah(perencanaan.summary.total_usulan) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1.5 tabular-nums">
                        Alokasi NPHD: {{ formatRupiah(perencanaan.summary.total_nphd) }}
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Rincian Komponen RAB
                    </p>
                    <p class="text-2xl font-bold text-purple-600 mt-2 tabular-nums">
                        {{ formatRupiah(perencanaan.summary.total_nphd) }}
                    </p>
                    <p class="text-xs text-slate-500 mt-1.5 tabular-nums">
                        {{ perencanaan.summary.komponen_rab }} komponen belanja
                    </p>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Status Pelaksanaan
                    </p>
                    <p class="text-2xl font-bold text-slate-900 mt-2 tabular-nums">
                        {{ perencanaan.summary.telah_dilaksanakan }}
                        <span class="text-sm font-medium text-slate-500">/ {{ perencanaan.summary.total_rencana }}</span>
                    </p>
                    <p class="text-xs text-slate-500 mt-1.5">
                        {{ perencanaan.summary.telah_dilaksanakan }} telah dilaksanakan · {{ perencanaan.summary.proses }} proses
                    </p>
                </div>
            </div>

            <!-- 4 Sub-Tabs -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-1.5 shadow-2xs flex flex-wrap gap-1">
                <button
                    type="button"
                    @click="activeTab = 'program'"
                    :class="activeTab === 'program' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Perencanaan Program
                </button>
                <button
                    type="button"
                    @click="activeTab = 'kegiatan'"
                    :class="activeTab === 'kegiatan' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Perencanaan Kegiatan
                </button>
                <button
                    type="button"
                    @click="activeTab = 'rab'"
                    :class="activeTab === 'rab' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Perencanaan Anggaran (RAB)
                </button>
                <button
                    type="button"
                    @click="activeTab = 'roadmap'"
                    :class="activeTab === 'roadmap' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Roadmap Management &amp; Studio
                </button>
            </div>

            <!-- TAB 1: PERENCANAAN PROGRAM (URUTAN: BIDANG - PJ - PROGRAM - KEGIATAN - STATUS) -->
            <div v-if="activeTab === 'program'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Perencanaan Program Kerja</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Urutan informasi: Bidang &rarr; Penanggung Jawab &rarr; Program &rarr; Jumlah Kegiatan &rarr; Status.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        <input ref="excelInput" type="file" accept=".xlsx,.xls,.csv" class="hidden" @change="handleImportExcel" />
                        <button
                            type="button"
                            @click="downloadTemplate"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Template Excel
                        </button>
                        <button
                            type="button"
                            @click="excelInput?.click()"
                            :disabled="saving"
                            class="rounded-xl bg-blue-600 px-3 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-60 transition"
                        >
                            Import Excel
                        </button>
                        <button
                            type="button"
                            @click="exportExcel('filtered')"
                            class="rounded-xl bg-emerald-700 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-800 transition"
                        >
                            Export Filter
                        </button>
                        <button
                            type="button"
                            @click="exportExcel('full')"
                            class="rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                        >
                            Export Full
                        </button>
                        <button
                            type="button"
                            @click="openCreateProgramModal"
                            class="rounded-xl bg-purple-600 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-700 transition"
                        >
                            + Tambah Program Baru
                        </button>
                    </div>
                </div>

                <div v-if="perencanaan?.items?.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Bidang</th>
                                <th class="py-3 px-4">Penanggung Jawab</th>
                                <th class="py-3 px-4">Program &amp; Latar Belakang</th>
                                <th class="py-3 px-4 text-center">Kegiatan</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="item in perencanaan.items" :key="item.kode" class="hover:bg-slate-50/70 transition align-top">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <p class="font-semibold text-slate-900">{{ item.bidang }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ item.periode }}</p>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700 max-w-[210px] leading-relaxed">
                                    {{ item.penanggung_jawab }}
                                </td>
                                <td class="py-4 px-4 max-w-md">
                                    <p class="font-semibold text-slate-900 leading-snug">{{ item.nama_rencana }}</p>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                        {{ item.latar_belakang }}
                                    </p>
                                </td>
                                <td class="py-4 px-4 text-center font-semibold text-slate-900 tabular-nums whitespace-nowrap">
                                    {{ item.kegiatan_items.length }}
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="statusClasses[item.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                    >
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openProgramDetail(item)"
                                        class="rounded-lg bg-purple-50 text-purple-700 border border-purple-200 px-3 py-1.5 text-xs font-semibold hover:bg-purple-100 transition"
                                    >
                                        Kelola
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="!loading" class="p-6">
                    <p class="text-sm text-slate-500">
                        Tidak ada program kerja untuk filter tahun dan bidang yang dipilih.
                    </p>
                </div>
            </div>

            <!-- TAB 2: PERENCANAAN KEGIATAN -->
            <div v-else-if="activeTab === 'kegiatan'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">Daftar Seluruh Kegiatan ({{ allKegiatan.length }})</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi kegiatan lintas bidang pada Renja {{ selectedYear }}.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Bidang</th>
                                <th class="py-3 px-4">Nama Kegiatan</th>
                                <th class="py-3 px-4">Waktu &amp; Lokasi</th>
                                <th class="py-3 px-4">Peserta</th>
                                <th class="py-3 px-4 text-right">Anggaran</th>
                                <th class="py-3 px-6 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="(k, i) in allKegiatan" :key="`${k.bidang}-${i}`" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 text-xs font-semibold text-slate-800 whitespace-nowrap">{{ k.bidang }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">{{ k.nama }}</td>
                                <td class="py-3.5 px-4 text-xs text-slate-600">
                                    <span class="font-medium text-slate-800 block">{{ k.waktu }}</span>
                                    <span>{{ k.lokasi }}</span>
                                </td>
                                <td class="py-3.5 px-4 text-xs text-slate-700 whitespace-nowrap">{{ k.peserta }}</td>
                                <td class="py-3.5 px-4 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">{{ formatRupiah(k.bantuan_nphd) }}</td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="statusClasses[k.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                    >
                                        {{ k.status }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 3: PERENCANAAN ANGGARAN (RAB) -->
            <div v-else-if="activeTab === 'rab'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-base font-bold text-slate-900">Rincian Anggaran &amp; Alokasi NPHD ({{ selectedYear }})</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan usulan anggaran, alokasi hibah NPHD, dan selisih swadaya per program.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Bidang</th>
                                <th class="py-3 px-4">Program</th>
                                <th class="py-3 px-4 text-right">Komponen RAB</th>
                                <th class="py-3 px-4 text-right">Usulan</th>
                                <th class="py-3 px-6 text-right">Alokasi NPHD</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="item in perencanaan?.items || []" :key="item.kode" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 text-xs font-semibold text-slate-800 whitespace-nowrap">{{ item.bidang }}</td>
                                <td class="py-3.5 px-4 font-medium text-slate-900">{{ item.nama_rencana }}</td>
                                <td class="py-3.5 px-4 text-right text-slate-600 tabular-nums">{{ item.komponen_rab }} item</td>
                                <td class="py-3.5 px-4 text-right text-slate-700 tabular-nums whitespace-nowrap">{{ formatRupiah(item.usulan_anggaran) }}</td>
                                <td class="py-3.5 px-6 text-right font-bold text-purple-700 tabular-nums whitespace-nowrap">{{ formatRupiah(item.bantuan_nphd) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 4: ROADMAP MANAGEMENT & STUDIO (ACUAN RENSTRA 2025-2030) -->
            <div v-else class="space-y-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">
                            {{ perencanaan?.active_periode?.nama || 'Masa Bakti 2025–2030' }} · Acuan Renstra Resmi
                        </p>
                        <h2 class="text-lg font-bold text-slate-900 mt-1">
                            Roadmap Strategis: “{{ perencanaan?.active_periode?.renstra?.visi || 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa' }}”
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            {{ perencanaan?.active_periode?.renstra?.tagline || 'Cageur • Bageur • Bener • Pinter • Singer' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="printRoadmapPdf"
                        class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition self-start sm:self-auto shrink-0"
                    >
                        Cetak Roadmap PDF
                    </button>
                </div>

                <!-- Baseline & Data Dasar -->
                <div v-if="perencanaan?.active_periode?.renstra?.roadmap_data?.baseline" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Jaringan Wilayah</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1.5">
                            {{ perencanaan.active_periode.renstra.roadmap_data.baseline.kwarcab }} Kwarcab
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ perencanaan.active_periode.renstra.roadmap_data.baseline.bidang }} Bidang Kwarda Jawa Barat
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Anggota Terdata</p>
                        <p class="text-2xl font-bold text-purple-600 mt-1.5 tabular-nums">
                            {{ perencanaan.active_periode.renstra.roadmap_data.baseline.anggota_terdata }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ perencanaan.active_periode.renstra.roadmap_data.baseline.catatan_anggota }}
                        </p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Rumus &amp; Kontrol Monev</p>
                        <p class="text-sm font-bold text-slate-900 mt-2">
                            {{ perencanaan.active_periode.renstra.roadmap_data.kontrol_monev?.rumus }}
                        </p>
                        <p class="text-xs text-slate-500 mt-1">
                            {{ perencanaan.active_periode.renstra.roadmap_data.kontrol_monev?.frekuensi }}
                        </p>
                    </div>
                </div>

                <!-- 4 Fase Penahapan Visual (2025-2030) -->
                <div v-if="perencanaan?.active_periode?.renstra?.roadmap_data?.penahapan?.length" class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Penahapan Roadmap Masa Bakti 2025–2030</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Alur bertahap dari fondasi organisasi hingga evaluasi akhir masa bakti.</p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div
                            v-for="(fase, idx) in perencanaan.active_periode.renstra.roadmap_data.penahapan"
                            :key="fase.fase"
                            class="rounded-xl border border-slate-200/80 p-4 bg-slate-50/50 space-y-2"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold">{{ fase.periode }}</span>
                                <span class="text-[11px] font-bold text-purple-700">Tahap {{ idx + 1 }}</span>
                            </div>
                            <p class="text-sm font-bold text-slate-900">{{ fase.fase }}</p>
                            <p class="text-xs text-slate-600 leading-relaxed">{{ fase.fokus }}</p>
                        </div>
                    </div>
                </div>

                <!-- Matriks Sasaran Strategis & Program Prioritas 2027 -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-900">Program Prioritas 2027 per Sasaran Strategis</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Ekstraksi Bab V Renstra Kwarda Jawa Barat.</p>
                        </div>
                        <div class="divide-y divide-slate-100 text-xs">
                            <div
                                v-for="(prog, idx) in perencanaan?.active_periode?.renstra?.roadmap_data?.program_prioritas_2027 || []"
                                :key="idx"
                                class="px-6 py-3 flex items-start justify-between gap-4 hover:bg-slate-50/70"
                            >
                                <div class="flex items-start gap-2.5">
                                    <span class="rounded bg-slate-900 text-white px-1.5 py-0.5 text-[10px] font-bold shrink-0 mt-0.5">{{ prog.sasaran }}</span>
                                    <span class="font-medium text-slate-900">{{ prog.program }}</span>
                                </div>
                                <span class="text-purple-700 font-semibold text-right shrink-0">{{ prog.jadwal }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 space-y-5">
                        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-3">
                            <h3 class="text-sm font-bold text-slate-900">Agenda Kwarnas 2027 (Sinkronisasi)</h3>
                            <div
                                v-for="ag in perencanaan?.active_periode?.renstra?.roadmap_data?.agenda_kwarnas_2027 || []"
                                :key="ag.nama"
                                class="rounded-xl border border-slate-200/80 p-3 space-y-1"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-slate-900">{{ ag.nama }}</span>
                                    <span class="text-[10px] font-semibold text-purple-700 shrink-0">{{ ag.jadwal }}</span>
                                </div>
                                <p class="text-[11px] text-slate-500">{{ ag.sifat }}</p>
                            </div>
                        </div>

                        <div v-if="perencanaan?.active_periode?.renstra?.roadmap_data?.baseline?.catatan_dokumen" class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 text-xs text-amber-900 leading-relaxed">
                            <strong>Catatan Penyusunan:</strong>
                            {{ perencanaan.active_periode.renstra.roadmap_data.baseline.catatan_dokumen }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH PROGRAM NPHD / HIBAH -->
        <Teleport to="body">
            <div v-if="programModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (programModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">Tambah Program Kerja (NPHD / Hibah)</h3>
                        <button type="button" @click="programModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>
                    <form @submit.prevent="submitProgram" class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Pelaksana *</label>
                                <select v-model="programForm.bidang_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option v-for="b in perencanaan?.bidang_options || []" :key="b.id" :value="b.id">
                                        {{ b.kode }} · {{ b.nama }}
                                    </option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun *</label>
                                <select v-model.number="programForm.tahun" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Program *</label>
                            <input v-model="programForm.nama_program" type="text" required placeholder="Nama program kerja..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Dana</label>
                                <select v-model="programForm.sumber_dana" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="NPHD / Hibah Pemerintah">NPHD / Hibah Pemerintah</option>
                                    <option value="Dana Organisasi">Dana Organisasi</option>
                                    <option value="Swadaya / Kemitraan">Swadaya / Kemitraan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status Penetapan</label>
                                <select v-model="programForm.status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="Direncanakan">Direncanakan</option>
                                    <option value="Ditetapkan">Ditetapkan</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penanggung Jawab</label>
                            <input v-model="programForm.penanggung_jawab" type="text" placeholder="Kosongkan untuk pakai Sekretaris/PJ Bidang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Latar Belakang &amp; Tujuan</label>
                            <textarea v-model="programForm.latar_belakang" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="programModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan Program' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- MODAL TAMBAH KEGIATAN & BELANJA NPHD -->
        <Teleport to="body">
            <div v-if="kegiatanModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (kegiatanModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">Tambah Kegiatan &amp; Belanja NPHD</h3>
                        <button type="button" @click="kegiatanModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>
                    <form @submit.prevent="submitKegiatan" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kegiatan *</label>
                            <input v-model="kegiatanForm.nama_kegiatan" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Pelaksanaan</label>
                                <input v-model="kegiatanForm.waktu" type="text" placeholder="Misal: Agustus" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Perkiraan Peserta</label>
                                <input v-model="kegiatanForm.peserta" type="text" placeholder="Misal: 300 Orang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi</label>
                                <input v-model="kegiatanForm.lokasi" type="text" placeholder="Tempat kegiatan" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Wilayah (Kab/Kota)</label>
                                <input v-model="kegiatanForm.wilayah" type="text" placeholder="Misal: Kota Bandung" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Anggaran Usulan (Rp) *</label>
                                <input v-model.number="kegiatanForm.anggaran_usulan" type="number" min="0" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bantuan Hibah NPHD (Rp) *</label>
                                <input v-model.number="kegiatanForm.bantuan_nphd" type="number" min="0" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rincian Belanja / Catatan Anggaran</label>
                            <textarea v-model="kegiatanForm.catatan_belanja" rows="2" placeholder="Rincian belanja yang bersumber dari hibah pemerintah/NPHD..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="kegiatanModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan Kegiatan & Belanja' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AdminLayout>
</template>
