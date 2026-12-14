<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRoute } from 'vue-router';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const route = useRoute();
const toast = useToastStore();

const periodes = ref([]);
const availableYears = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const bidangOptions = ref([]);
const renjaWindows = ref([]);
const items = ref([]);
const summary = ref({ total_program: 0, total_kegiatan: 0, total_usulan: 0, total_nphd: 0 });

const selectedPeriodeId = ref(route.query.periode_id ? Number(route.query.periode_id) : null);
const selectedYear = ref('all');
const selectedBidangId = ref('all');

const loading = ref(true);
const saving = ref(false);
const savingWindow = ref(false);
const activeProgram = ref(null);
const excelInput = ref(null);

const renjaWindowForm = reactive({
    tahun: 2026,
    is_open: false,
    deadline_at: '',
    catatan: '',
});

const programModalOpen = ref(false);
const editingProgramId = ref(null);
const deleteProgramTarget = ref(null);

const kegiatanModalOpen = ref(false);
const editingKegiatanId = ref(null);
const deleteKegiatanTarget = ref(null);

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
    Ditetapkan: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    'Telah Dilaksanakan': 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
};

async function fetchPerencanaan() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/super-admin/perencanaan', {
            params: {
                periode_id: selectedPeriodeId.value || undefined,
                tahun: selectedYear.value,
                bidang_id: selectedBidangId.value,
            },
        });
        periodes.value = data.periodes || [];
        if (!selectedPeriodeId.value && data.selected_periode_id) {
            selectedPeriodeId.value = data.selected_periode_id;
        }
        availableYears.value = data.available_years || [];
        bidangOptions.value = data.bidang_options || [];
        renjaWindows.value = data.renja_windows || [];
        items.value = data.items || [];
        summary.value = data.summary || { total_program: 0, total_kegiatan: 0, total_usulan: 0, total_nphd: 0 };

        syncRenjaWindowForm(
            selectedYear.value !== 'all' ? Number(selectedYear.value) : (renjaWindowForm.tahun || availableYears.value[0] || 2026),
        );

        if (activeProgram.value) {
            activeProgram.value = items.value.find((p) => p.id === activeProgram.value.id) || null;
        }
    } catch (error) {
        toast.error('Gagal memuat rencana per periode', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function handlePeriodeChange() {
    selectedYear.value = 'all';
    selectedBidangId.value = 'all';
    activeProgram.value = null;
    fetchPerencanaan();
}

function toLocalDatetimeInput(iso) {
    if (!iso) return '';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return '';
    const pad = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
}

function syncRenjaWindowForm(tahun) {
    renjaWindowForm.tahun = Number(tahun);
    const found = renjaWindows.value.find((w) => Number(w.tahun) === Number(tahun));
    renjaWindowForm.is_open = Boolean(found?.is_open);
    renjaWindowForm.deadline_at = toLocalDatetimeInput(found?.deadline_at);
    renjaWindowForm.catatan = found?.catatan || '';
}

async function saveRenjaWindow() {
    if (!selectedPeriodeId.value) return;
    savingWindow.value = true;
    try {
        await api.post('/api/super-admin/perencanaan/renja-window', {
            periode_id: selectedPeriodeId.value,
            tahun: Number(renjaWindowForm.tahun),
            is_open: Boolean(renjaWindowForm.is_open),
            deadline_at: renjaWindowForm.deadline_at || null,
            catatan: renjaWindowForm.catatan || null,
        });
        toast.success('Pengaturan Pengajuan Renja disimpan', `Tahun ${renjaWindowForm.tahun} diperbarui.`);
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menyimpan pengaturan', error.response?.data?.message || 'Periksa kembali isian jadwal.');
    } finally {
        savingWindow.value = false;
    }
}

function openCreateProgram() {
    editingProgramId.value = null;
    programForm.bidang_id = selectedBidangId.value !== 'all'
        ? selectedBidangId.value
        : (bidangOptions.value[0]?.id || '');
    programForm.tahun = selectedYear.value !== 'all'
        ? Number(selectedYear.value)
        : (availableYears.value[1] || availableYears.value[0] || 2026);
    programForm.nama_program = '';
    programForm.penanggung_jawab = '';
    programForm.sumber_dana = 'NPHD / Hibah Pemerintah';
    programForm.status = 'Direncanakan';
    programForm.latar_belakang = '';
    programModalOpen.value = true;
}

function openEditProgram(prog) {
    editingProgramId.value = prog.id;
    programForm.bidang_id = prog.bidang_id;
    programForm.tahun = prog.tahun;
    programForm.nama_program = prog.nama_program;
    programForm.penanggung_jawab = prog.penanggung_jawab === '-' ? '' : prog.penanggung_jawab;
    programForm.sumber_dana = prog.sumber_dana || 'NPHD / Hibah Pemerintah';
    programForm.status = prog.status;
    programForm.latar_belakang = prog.latar_belakang || '';
    programModalOpen.value = true;
}

async function saveProgram() {
    saving.value = true;
    try {
        if (editingProgramId.value) {
            const { data } = await api.put(`/api/super-admin/perencanaan/program/${editingProgramId.value}`, programForm);
            toast.success('Program diperbarui', data.message);
        } else {
            const { data } = await api.post('/api/super-admin/perencanaan/program', {
                ...programForm,
                periode_id: selectedPeriodeId.value,
            });
            toast.success('Program ditambahkan', data.message);
        }
        programModalOpen.value = false;
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menyimpan program', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

async function tetapkanProgram(prog) {
    saving.value = true;
    try {
        const { data } = await api.post(`/api/super-admin/perencanaan/program/${prog.id}/tetapkan`);
        toast.success('Program Ditetapkan', data.message);
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menetapkan program', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

async function confirmDeleteProgram() {
    if (!deleteProgramTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/super-admin/perencanaan/program/${deleteProgramTarget.value.id}`);
        toast.success('Program dihapus', data.message);
        if (activeProgram.value?.id === deleteProgramTarget.value.id) {
            activeProgram.value = null;
        }
        deleteProgramTarget.value = null;
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menghapus program', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

function openCreateKegiatan() {
    editingKegiatanId.value = null;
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

function openEditKegiatan(keg) {
    editingKegiatanId.value = keg.id;
    kegiatanForm.nama_kegiatan = keg.nama_kegiatan;
    kegiatanForm.waktu = keg.waktu;
    kegiatanForm.lokasi = keg.lokasi;
    kegiatanForm.wilayah = keg.wilayah;
    kegiatanForm.peserta = keg.peserta;
    kegiatanForm.anggaran_usulan = keg.anggaran_usulan;
    kegiatanForm.bantuan_nphd = keg.bantuan_nphd;
    kegiatanForm.catatan_belanja = keg.catatan_belanja;
    kegiatanForm.status = keg.status;
    kegiatanModalOpen.value = true;
}

async function saveKegiatan() {
    if (!activeProgram.value) return;
    saving.value = true;
    try {
        if (editingKegiatanId.value) {
            const { data } = await api.put(`/api/super-admin/perencanaan/kegiatan/${editingKegiatanId.value}`, kegiatanForm);
            toast.success('Kegiatan diperbarui', data.message);
        } else {
            const { data } = await api.post(`/api/super-admin/perencanaan/program/${activeProgram.value.id}/kegiatan`, kegiatanForm);
            toast.success('Kegiatan & Belanja ditambahkan', data.message);
        }
        kegiatanModalOpen.value = false;
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menyimpan kegiatan', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

async function confirmDeleteKegiatan() {
    if (!deleteKegiatanTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/super-admin/perencanaan/kegiatan/${deleteKegiatanTarget.value.id}`);
        toast.success('Kegiatan dihapus', data.message);
        deleteKegiatanTarget.value = null;
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal menghapus kegiatan', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

function downloadTemplate() {
    const url = `/api/super-admin/perencanaan/template?periode_id=${selectedPeriodeId.value || ''}`;
    window.open(url, '_blank');
    toast.info('Mengunduh Template Excel', 'Template berisi format input + daftar kode bidang.');
}

function exportExcel(mode = 'filtered') {
    const params = new URLSearchParams();
    if (selectedPeriodeId.value) params.set('periode_id', String(selectedPeriodeId.value));
    if (mode === 'filtered') {
        if (selectedYear.value !== 'all') params.set('tahun', String(selectedYear.value));
        if (selectedBidangId.value !== 'all') params.set('bidang_id', String(selectedBidangId.value));
    }
    window.open(`/api/super-admin/perencanaan/export?${params.toString()}`, '_blank');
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
        if (selectedPeriodeId.value) payload.append('periode_id', String(selectedPeriodeId.value));
        if (selectedYear.value !== 'all') payload.append('tahun', String(selectedYear.value));

        const { data } = await api.post('/api/super-admin/perencanaan/import', payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success('Import Excel Berhasil', data.message);
        await fetchPerencanaan();
    } catch (error) {
        toast.error('Gagal import Excel', error.response?.data?.message || 'Pastikan format file sesuai template.');
    } finally {
        saving.value = false;
        if (excelInput.value) excelInput.value.value = '';
    }
}

onMounted(fetchPerencanaan);
</script>

<template>
    <SuperAdminLayout>
        <!-- DETAIL KEGIATAN & BELANJA PROGRAM -->
        <div v-if="activeProgram" class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500">
                        Rencana &amp; Belanja
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span>{{ activeProgram.bidang }}</span>
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span class="font-semibold text-slate-800">{{ activeProgram.kode }} ({{ activeProgram.tahun }})</span>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">{{ activeProgram.nama_program }}</h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Sumber Dana: <strong class="text-slate-700">{{ activeProgram.sumber_dana }}</strong> ·
                        PJ: <strong class="text-slate-700">{{ activeProgram.penanggung_jawab }}</strong>
                    </p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <button
                        v-if="activeProgram.status === 'Direncanakan'"
                        type="button"
                        @click="tetapkanProgram(activeProgram)"
                        :disabled="saving"
                        class="rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition"
                    >
                        Tetapkan Program
                    </button>
                    <button
                        type="button"
                        @click="openCreateKegiatan"
                        class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                    >
                        + Tambah Kegiatan &amp; Belanja
                    </button>
                    <button
                        type="button"
                        @click="activeProgram = null"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        &larr; Kembali
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Usulan</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ formatRupiah(activeProgram.usulan_anggaran) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Bantuan Hibah (NPHD)</p>
                    <p class="text-2xl font-bold text-purple-600 mt-1 tabular-nums">{{ formatRupiah(activeProgram.bantuan_nphd) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Status Program</p>
                    <p class="text-lg font-bold text-slate-900 mt-1.5">{{ activeProgram.status }}</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="text-sm font-bold text-slate-900">
                        Rincian Kegiatan &amp; Belanja NPHD ({{ activeProgram.kegiatan_items.length }})
                    </h2>
                </div>

                <div v-if="activeProgram.kegiatan_items.length" class="divide-y divide-slate-100">
                    <div v-for="(keg, idx) in activeProgram.kegiatan_items" :key="keg.id" class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="w-6 h-6 rounded-full bg-slate-900 text-white text-xs font-bold flex items-center justify-center">{{ idx + 1 }}</span>
                                <span class="font-bold text-sm text-slate-900">{{ keg.nama_kegiatan }}</span>
                                <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold" :class="statusClasses[keg.status] || 'bg-slate-50 text-slate-700 border-slate-200'">
                                    {{ keg.status }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ keg.waktu || '-' }} · {{ keg.lokasi || '-' }} {{ keg.wilayah ? `(${keg.wilayah})` : '' }} · Peserta: {{ keg.peserta || '-' }}
                            </p>
                            <p v-if="keg.catatan_belanja" class="text-xs text-slate-600">
                                <strong>Rincian Belanja:</strong> {{ keg.catatan_belanja }}
                            </p>
                        </div>

                        <div class="flex items-center gap-4 shrink-0">
                            <div class="text-right text-xs">
                                <p class="text-slate-400">Usulan: {{ formatRupiah(keg.anggaran_usulan) }}</p>
                                <p class="font-bold text-purple-700 text-sm tabular-nums">NPHD: {{ formatRupiah(keg.bantuan_nphd) }}</p>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" @click="openEditKegiatan(keg)" class="rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100">
                                    Ubah
                                </button>
                                <button type="button" @click="deleteKegiatanTarget = keg" class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <p v-else class="p-8 text-center text-sm text-slate-500">
                    Belum ada kegiatan &amp; belanja NPHD pada program ini. Klik "+ Tambah Kegiatan &amp; Belanja" untuk mengisi.
                </p>
            </div>
        </div>

        <!-- DAFTAR PROGRAM PER PERIODE / TAHUN / BIDANG -->
        <div v-else class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">
                        Super Admin · CRUD per Periode &amp; Tahun
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        Rencana Program &amp; Belanja NPHD per Periode
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Kelola program kerja dan belanja hibah pemerintah (NPHD) untuk setiap periode kepengurusan, tahun anggaran, dan bidang.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0 self-start lg:self-auto">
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
                        class="rounded-xl bg-purple-600 px-3 py-2 text-xs font-semibold text-white hover:bg-purple-700 transition"
                    >
                        Export Full
                    </button>
                    <button
                        type="button"
                        @click="openCreateProgram"
                        class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                    >
                        + Tambah Program Kerja
                    </button>
                </div>
            </div>

            <!-- Filter Bar: Periode, Tahun, Bidang -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Periode Kepengurusan</label>
                    <select v-model="selectedPeriodeId" @change="handlePeriodeChange" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-800">
                        <option v-for="p in periodes" :key="p.id" :value="p.id">
                            {{ p.nama }} {{ p.is_active ? '(Aktif)' : '' }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tahun Anggaran</label>
                    <select v-model="selectedYear" @change="fetchPerencanaan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800">
                        <option value="all">Semua Tahun ({{ availableYears[0] }}–{{ availableYears[availableYears.length - 1] }})</option>
                        <option v-for="y in availableYears" :key="y" :value="y">Tahun {{ y }}</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Bidang Pelaksana</label>
                    <select v-model="selectedBidangId" @change="fetchPerencanaan" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800">
                        <option value="all">Semua Bidang</option>
                        <option v-for="b in bidangOptions" :key="b.id" :value="b.id">{{ b.kode }} · {{ b.nama }}</option>
                    </select>
                </div>
            </div>

            <!-- Pengaturan Pengajuan Renja Bidang -->
            <div class="rounded-2xl border border-indigo-200/80 bg-indigo-50/40 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Pengaturan Pengajuan Renja oleh Bidang</h3>
                        <p class="text-xs text-slate-500">Buka atau tutup periode pengajuan Renja per tahun beserta batas waktu (deadline). Program yang sudah di-ACC otomatis terkunci untuk edit dan terbuka untuk pelaporan.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button
                            v-for="w in renjaWindows"
                            :key="w.tahun"
                            type="button"
                            @click="syncRenjaWindowForm(w.tahun)"
                            class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition"
                            :class="[
                                Number(renjaWindowForm.tahun) === Number(w.tahun) ? 'ring-2 ring-indigo-500/40 ' : '',
                                w.is_currently_open
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-white text-slate-600 border-slate-200',
                            ]"
                        >
                            {{ w.tahun }} · {{ w.is_currently_open ? 'Dibuka' : 'Ditutup' }}
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Tahun Renja</label>
                        <select v-model.number="renjaWindowForm.tahun" @change="syncRenjaWindowForm(renjaWindowForm.tahun)" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800">
                            <option v-for="yr in availableYears" :key="yr" :value="yr">{{ yr }}</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status Pengajuan</label>
                        <button
                            type="button"
                            @click="renjaWindowForm.is_open = !renjaWindowForm.is_open"
                            class="w-full rounded-xl border px-3 py-2 text-sm font-semibold transition"
                            :class="renjaWindowForm.is_open ? 'bg-emerald-600 border-emerald-600 text-white' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                        >
                            {{ renjaWindowForm.is_open ? 'Dibuka' : 'Ditutup' }}
                        </button>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Deadline Pengajuan</label>
                        <input v-model="renjaWindowForm.deadline_at" type="datetime-local" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800" />
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Catatan / Instruksi</label>
                        <input v-model="renjaWindowForm.catatan" type="text" placeholder="Contoh: Batas akhir pengajuan Renja..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800" />
                    </div>
                    <div class="md:col-span-2">
                        <button
                            type="button"
                            :disabled="savingWindow || !selectedPeriodeId"
                            @click="saveRenjaWindow"
                            class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 px-3 py-2 text-sm font-semibold text-white shadow-sm transition"
                        >
                            {{ savingWindow ? 'Menyimpan...' : 'Simpan Jadwal' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Program</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ summary.total_program }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Kegiatan</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ summary.total_kegiatan }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Usulan</p>
                    <p class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ formatRupiah(summary.total_usulan) }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Bantuan NPHD</p>
                    <p class="text-xl font-bold text-purple-600 mt-1 tabular-nums">{{ formatRupiah(summary.total_nphd) }}</p>
                </div>
            </div>

            <!-- Table -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div v-if="items.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Tahun &amp; Bidang</th>
                                <th class="py-3 px-4">Penanggung Jawab</th>
                                <th class="py-3 px-4">Program &amp; Sumber Dana</th>
                                <th class="py-3 px-4 text-right">NPHD</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50/70 transition align-top">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <span class="rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold">{{ item.tahun }}</span>
                                    <p class="font-semibold text-slate-900 mt-1">{{ item.bidang }}</p>
                                    <p class="text-[11px] text-slate-400">{{ item.kode }}</p>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700 max-w-[180px]">{{ item.penanggung_jawab }}</td>
                                <td class="py-4 px-4 max-w-md">
                                    <p class="font-semibold text-slate-900">{{ item.nama_program }}</p>
                                    <p class="text-[11px] text-purple-700 font-medium mt-0.5">{{ item.sumber_dana }} · {{ item.kegiatan_items.length }} kegiatan</p>
                                </td>
                                <td class="py-4 px-4 text-right font-bold text-slate-900 tabular-nums whitespace-nowrap">
                                    {{ formatRupiah(item.bantuan_nphd) }}
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold" :class="statusClasses[item.status] || 'bg-slate-50 text-slate-700 border-slate-200'">
                                        {{ item.status }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button" @click="activeProgram = item" class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-800">
                                        Belanja ({{ item.kegiatan_items.length }})
                                    </button>
                                    <button type="button" @click="openEditProgram(item)" class="rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100">
                                        Ubah
                                    </button>
                                    <button type="button" @click="deleteProgramTarget = item" class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-else-if="!loading" class="p-8 text-center text-sm text-slate-500">
                    Belum ada program kerja pada filter periode/tahun/bidang ini. Klik "+ Tambah Program Kerja" untuk membuat baru.
                </div>
            </div>
        </div>

        <!-- MODAL PROGRAM -->
        <Teleport to="body">
            <div v-if="programModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (programModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">{{ editingProgramId ? 'Ubah Program Kerja' : 'Tambah Program Kerja' }}</h3>
                        <button type="button" @click="programModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>
                    <form @submit.prevent="saveProgram" class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bidang Pelaksana *</label>
                                <select v-model="programForm.bidang_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option v-for="b in bidangOptions" :key="b.id" :value="b.id">{{ b.kode }} · {{ b.nama }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun *</label>
                                <select v-model.number="programForm.tahun" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option v-for="y in availableYears" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Program *</label>
                            <input v-model="programForm.nama_program" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Dana</label>
                                <select v-model="programForm.sumber_dana" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="NPHD / Hibah Pemerintah">NPHD / Hibah Pemerintah</option>
                                    <option value="Dana Organisasi">Dana Organisasi</option>
                                    <option value="Swadaya / Kemitraan">Swadaya / Kemitraan</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                                <select v-model="programForm.status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="Direncanakan">Direncanakan</option>
                                    <option value="Ditetapkan">Ditetapkan</option>
                                    <option value="Telah Dilaksanakan">Telah Dilaksanakan</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Penanggung Jawab</label>
                            <input v-model="programForm.penanggung_jawab" type="text" placeholder="Kosongkan untuk pakai Sekretaris/PJ Bidang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Latar Belakang</label>
                            <textarea v-model="programForm.latar_belakang" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="programModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan Program' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- MODAL KEGIATAN -->
        <Teleport to="body">
            <div v-if="kegiatanModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (kegiatanModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">{{ editingKegiatanId ? 'Ubah Kegiatan & Belanja' : 'Tambah Kegiatan & Belanja' }}</h3>
                        <button type="button" @click="kegiatanModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>
                    <form @submit.prevent="saveKegiatan" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kegiatan *</label>
                            <input v-model="kegiatanForm.nama_kegiatan" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu</label>
                                <input v-model="kegiatanForm.waktu" type="text" placeholder="Misal: Mei" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Peserta</label>
                                <input v-model="kegiatanForm.peserta" type="text" placeholder="Misal: 300 Orang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi</label>
                                <input v-model="kegiatanForm.lokasi" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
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
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rincian Belanja NPHD</label>
                            <textarea v-model="kegiatanForm.catatan_belanja" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="kegiatanModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-purple-600 px-5 py-2 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan Kegiatan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <ConfirmDialog
            :open="Boolean(deleteProgramTarget)"
            title="Hapus Program"
            :message="`Hapus program '${deleteProgramTarget?.nama_program}' beserta seluruh rincian belanjanya?`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDeleteProgram"
            @cancel="deleteProgramTarget = null"
        />

        <ConfirmDialog
            :open="Boolean(deleteKegiatanTarget)"
            title="Hapus Kegiatan"
            :message="`Hapus kegiatan '${deleteKegiatanTarget?.nama_kegiatan}'?`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDeleteKegiatan"
            @cancel="deleteKegiatanTarget = null"
        />
    </SuperAdminLayout>
</template>
