<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import RoleLayout from '@/components/RoleLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const auth = useAuthStore();
const toast = useToastStore();

const data = ref(null);
const loading = ref(true);
const saving = ref(false);
const selectedYear = ref(2026);
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);

const modalOpen = ref(false);
const editingKegiatan = ref(null);
const editingProgram = ref(null);
const dokumentasiFile = ref(null);

const programModalOpen = ref(false);
const editingRenjaProgram = ref(null);
const savingRenja = ref(false);

const renjaKegiatanModalOpen = ref(false);
const targetRenjaProgram = ref(null);
const editingRenjaKegiatan = ref(null);
const deleteKegiatanTarget = ref(null);

const renjaWindow = computed(() => data.value?.renja_window || { is_open: false, is_currently_open: false, deadline_label: '', catatan: '' });

const programForm = reactive({
    nama_program: '',
    penanggung_jawab: '',
    latar_belakang: '',
    sumber_dana: 'NPHD / Hibah Pemerintah',
    nama_kegiatan: '',
    waktu: '',
    lokasi: '',
    wilayah: '',
    peserta: '',
    output: '',
    outcome: '',
    anggaran_usulan: 0,
    catatan_belanja: '',
});

const renjaKegiatanForm = reactive({
    nama_kegiatan: '',
    waktu: '',
    lokasi: '',
    wilayah: '',
    peserta: '',
    output: '',
    outcome: '',
    anggaran_usulan: 0,
    catatan_belanja: '',
});

const form = reactive({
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

const statusClasses = {
    Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Ditetapkan: 'bg-emerald-50 text-emerald-700 border-emerald-200',
    Berjalan: 'bg-sky-50 text-sky-700 border-sky-200',
    Direncanakan: 'bg-amber-50 text-amber-700 border-amber-200',
};

async function fetchDashboard() {
    loading.value = true;
    try {
        const res = await api.get('/api/bidang/dashboard', {
            params: { tahun: selectedYear.value },
        });
        data.value = res.data;
        if (Array.isArray(res.data.available_years)) {
            years.value = res.data.available_years;
        }
    } finally {
        loading.value = false;
    }
}

function openModal(prog, keg) {
    editingProgram.value = prog;
    editingKegiatan.value = keg;
    dokumentasiFile.value = null;
    form.waktu = keg.waktu || '';
    form.lokasi = keg.lokasi || '';
    form.wilayah = keg.wilayah || '';
    form.peserta = keg.peserta || '';
    form.realisasi_serap = keg.realisasi_serap || 0;
    form.progres = keg.progres || 0;
    form.capaian_peserta = keg.capaian_peserta || 0;
    form.output = keg.output || '';
    form.outcome = keg.outcome || '';
    form.status = keg.status || 'Ditetapkan';
    modalOpen.value = true;
}

function handleFileChange(event) {
    dokumentasiFile.value = event.target.files?.[0] || null;
}

async function submitForm() {
    if (!editingKegiatan.value) return;
    saving.value = true;
    try {
        const fd = new FormData();
        fd.append('waktu', form.waktu || '');
        fd.append('lokasi', form.lokasi || '');
        fd.append('wilayah', form.wilayah || '');
        fd.append('peserta', form.peserta || '');
        fd.append('realisasi_serap', String(form.realisasi_serap));
        fd.append('progres', String(form.progres));
        fd.append('capaian_peserta', String(form.capaian_peserta));
        fd.append('output', form.output || '');
        fd.append('outcome', form.outcome || '');
        fd.append('status', form.status || 'Ditetapkan');
        if (dokumentasiFile.value) {
            fd.append('dokumentasi', dokumentasiFile.value);
        }

        const res = await api.post(`/api/bidang/kegiatan/${editingKegiatan.value.id}`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success('Laporan Tersimpan', res.data.message);
        modalOpen.value = false;
        await fetchDashboard();
    } catch (error) {
        const msg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal menyimpan', msg || 'Periksa kembali isian form.');
    } finally {
        saving.value = false;
    }
}

onMounted(fetchDashboard);
watch(selectedYear, fetchDashboard);

function openCreateProgramModal() {
    editingRenjaProgram.value = null;
    Object.assign(programForm, {
        nama_program: '',
        penanggung_jawab: data.value?.bidang?.penanggung_jawab || '',
        latar_belakang: '',
        sumber_dana: 'NPHD / Hibah Pemerintah',
        nama_kegiatan: '',
        waktu: '',
        lokasi: '',
        wilayah: '',
        peserta: '',
        output: '',
        outcome: '',
        anggaran_usulan: 0,
        catatan_belanja: '',
    });
    programModalOpen.value = true;
}

function openEditProgramModal(prog) {
    editingRenjaProgram.value = prog;
    Object.assign(programForm, {
        nama_program: prog.nama_program || '',
        penanggung_jawab: prog.penanggung_jawab === '-' ? '' : (prog.penanggung_jawab || ''),
        latar_belakang: prog.latar_belakang || '',
        sumber_dana: prog.sumber_dana || 'NPHD / Hibah Pemerintah',
        nama_kegiatan: '',
        waktu: '',
        lokasi: '',
        wilayah: '',
        peserta: '',
        output: '',
        outcome: '',
        anggaran_usulan: 0,
        catatan_belanja: '',
    });
    programModalOpen.value = true;
}

async function submitProgramForm() {
    savingRenja.value = true;
    try {
        if (editingRenjaProgram.value) {
            const res = await api.put(`/api/bidang/perencanaan/program/${editingRenjaProgram.value.id}`, {
                nama_program: programForm.nama_program,
                penanggung_jawab: programForm.penanggung_jawab,
                latar_belakang: programForm.latar_belakang,
                sumber_dana: programForm.sumber_dana,
            });
            toast.success('Program Diperbarui', res.data.message);
        } else {
            const res = await api.post('/api/bidang/perencanaan/program', {
                tahun: selectedYear.value,
                ...programForm,
            });
            toast.success('Pengajuan Renja Terkirim', res.data.message);
        }
        programModalOpen.value = false;
        await fetchDashboard();
    } catch (error) {
        const msg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal menyimpan Renja', msg || 'Periksa kembali isian form.');
    } finally {
        savingRenja.value = false;
    }
}

function openCreateKegiatanModal(prog) {
    targetRenjaProgram.value = prog;
    editingRenjaKegiatan.value = null;
    Object.assign(renjaKegiatanForm, {
        nama_kegiatan: '',
        waktu: '',
        lokasi: '',
        wilayah: '',
        peserta: '',
        output: '',
        outcome: '',
        anggaran_usulan: 0,
        catatan_belanja: '',
    });
    renjaKegiatanModalOpen.value = true;
}

function openEditKegiatanModal(prog, keg) {
    targetRenjaProgram.value = prog;
    editingRenjaKegiatan.value = keg;
    Object.assign(renjaKegiatanForm, {
        nama_kegiatan: keg.nama_kegiatan || '',
        waktu: keg.waktu || '',
        lokasi: keg.lokasi || '',
        wilayah: keg.wilayah || '',
        peserta: keg.peserta || '',
        output: keg.output || '',
        outcome: keg.outcome || '',
        anggaran_usulan: keg.anggaran_usulan || 0,
        catatan_belanja: keg.catatan_belanja || '',
    });
    renjaKegiatanModalOpen.value = true;
}

async function submitRenjaKegiatanForm() {
    savingRenja.value = true;
    try {
        if (editingRenjaKegiatan.value) {
            const res = await api.put(`/api/bidang/perencanaan/kegiatan/${editingRenjaKegiatan.value.id}`, renjaKegiatanForm);
            toast.success('Kegiatan Diperbarui', res.data.message);
        } else if (targetRenjaProgram.value) {
            const res = await api.post(`/api/bidang/perencanaan/program/${targetRenjaProgram.value.id}/kegiatan`, renjaKegiatanForm);
            toast.success('Kegiatan Ditambahkan', res.data.message);
        }
        renjaKegiatanModalOpen.value = false;
        await fetchDashboard();
    } catch (error) {
        const msg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal menyimpan kegiatan', msg || 'Periksa kembali isian form.');
    } finally {
        savingRenja.value = false;
    }
}

async function confirmDeleteKegiatan() {
    if (!deleteKegiatanTarget.value) return;
    savingRenja.value = true;
    try {
        const res = await api.delete(`/api/bidang/perencanaan/kegiatan/${deleteKegiatanTarget.value.id}`);
        toast.success('Kegiatan Dihapus', res.data.message);
        deleteKegiatanTarget.value = null;
        await fetchDashboard();
    } catch (error) {
        toast.error('Gagal menghapus', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        savingRenja.value = false;
    }
}
</script>

<template>
    <RoleLayout>
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-2">
                        <span class="inline-flex items-center rounded-full bg-sky-100 text-sky-800 px-2.5 py-0.5 text-xs font-semibold">
                            Akun Bidang
                        </span>
                        <span v-if="data?.bidang" class="text-xs font-mono text-slate-500">
                            {{ data.bidang.kode }}
                        </span>
                    </div>
                    <h1 class="text-xl font-bold text-slate-900">
                        {{ data?.title || 'Workspace Bidang' }}
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Selamat datang, <strong class="text-slate-900">{{ auth.user?.name }}</strong>. {{ data?.description }}
                    </p>
                </div>

                <div class="shrink-0">
                    <label class="block text-[11px] font-semibold uppercase tracking-wider text-slate-400 mb-1">Tahun Anggaran</label>
                    <select
                        v-model="selectedYear"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-semibold text-slate-800"
                    >
                        <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                    </select>
                </div>
            </div>

            <div v-if="!loading && !data?.bidang" class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-sm text-amber-900">
                Akun ini belum ditautkan ke Bidang di sistem RENBANG. Silakan hubungi Admin/Super Admin untuk menautkan akun ke Bidang terkait.
            </div>

            <template v-else-if="data?.bidang">
                <!-- Banner Status Pengajuan Renja -->
                <div
                    class="rounded-2xl border p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                    :class="renjaWindow.is_currently_open
                        ? 'bg-emerald-50/80 border-emerald-200 text-emerald-950'
                        : 'bg-slate-50 border-slate-200 text-slate-800'"
                >
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                :class="renjaWindow.is_currently_open ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-700'"
                            >
                                {{ renjaWindow.is_currently_open ? 'Pengajuan Renja Dibuka' : 'Pengajuan Renja Ditutup' }}
                            </span>
                            <span v-if="renjaWindow.deadline_label" class="text-xs font-semibold text-slate-600">
                                Batas Waktu: {{ renjaWindow.deadline_label }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-600">
                            <template v-if="renjaWindow.is_currently_open">
                                Anda dapat mengajukan Program &amp; Kegiatan Renja TA {{ selectedYear }}. Program yang sudah di-ACC akan otomatis terkunci untuk edit dan terbuka untuk pelaporan.
                            </template>
                            <template v-else-if="renjaWindow.is_open">
                                Batas waktu pengajuan Renja TA {{ selectedYear }} telah berakhir. Hubungi Super Admin apabila membutuhkan perpanjangan jadwal.
                            </template>
                            <template v-else>
                                Periode pengajuan Renja TA {{ selectedYear }} belum dibuka oleh Super Admin. Program yang sudah di-ACC tetap dapat dilaporkan realisasinya.
                            </template>
                        </p>
                        <p v-if="renjaWindow.catatan" class="text-xs font-medium text-indigo-700">
                            Catatan Admin: {{ renjaWindow.catatan }}
                        </p>
                    </div>
                    <button
                        v-if="renjaWindow.is_currently_open"
                        type="button"
                        @click="openCreateProgramModal"
                        class="shrink-0 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition"
                    >
                        + Ajukan Program Renja
                    </button>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p class="text-xs text-slate-500">Program Bidang</p>
                        <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ data.summary.total_program }}</p>
                        <p class="text-xs text-slate-400 mt-1">{{ data.summary.total_kegiatan }} kegiatan</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p class="text-xs text-slate-500">Total Pagu NPHD</p>
                        <p class="text-xl font-bold text-slate-900 mt-1 tabular-nums">{{ formatRupiah(data.summary.total_nphd) }}</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p class="text-xs text-slate-500">Penyerapan Anggaran</p>
                        <p class="text-xl font-bold text-purple-700 mt-1 tabular-nums">{{ formatRupiah(data.summary.total_serap) }}</p>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
                        <p class="text-xs text-slate-500">Rata-rata Progres</p>
                        <p class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ data.summary.avg_progres }}%</p>
                        <p class="text-xs text-slate-400 mt-1">{{ data.summary.total_peserta }} peserta tercapai</p>
                    </div>
                </div>

                <div v-if="loading" class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Memuat data program bidang...
                </div>

                <div v-else-if="data.programs.length === 0" class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">
                    Belum ada program perencanaan untuk {{ data.bidang.nama }} pada TA {{ selectedYear }}.
                </div>

                <div v-else class="space-y-5">
                    <div
                        v-for="prog in data.programs"
                        :key="prog.id"
                        class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden"
                    >
                        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-[11px] font-mono text-slate-500">{{ prog.kode }}</span>
                                    <span
                                        class="inline-flex items-center rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                        :class="statusClasses[prog.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                    >
                                        {{ prog.is_locked ? `ACC · ${prog.status}` : 'Menunggu ACC (Draft Renja)' }}
                                    </span>
                                    <span v-if="prog.is_locked" class="inline-flex items-center rounded-full bg-slate-200/80 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                        Perencanaan Terkunci · Terbuka untuk Laporan
                                    </span>
                                </div>
                                <h2 class="text-base font-bold text-slate-900 mt-1">{{ prog.nama_program }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">PJ: {{ prog.penanggung_jawab }}</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-4">
                                <div v-if="!prog.is_locked && renjaWindow.is_currently_open" class="flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openEditProgramModal(prog)"
                                        class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                    >
                                        Edit Program
                                    </button>
                                    <button
                                        type="button"
                                        @click="openCreateKegiatanModal(prog)"
                                        class="rounded-xl bg-indigo-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-indigo-700"
                                    >
                                        + Tambah Kegiatan
                                    </button>
                                </div>
                                <div class="text-xs text-right tabular-nums">
                                    <span class="text-slate-500 block">Serapan / Pagu Program</span>
                                    <strong class="text-purple-700">{{ formatRupiah(prog.realisasi_serap) }}</strong>
                                    <span class="text-slate-400 mx-1">/</span>
                                    <strong class="text-slate-900">{{ formatRupiah(prog.bantuan_nphd || prog.anggaran_usulan) }}</strong>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                        <th class="py-3 px-6">Kegiatan</th>
                                        <th class="py-3 px-4">Waktu, Tempat &amp; Peserta</th>
                                        <th class="py-3 px-4 text-right">Anggaran &amp; Serapan</th>
                                        <th class="py-3 px-4">Output &amp; Outcome</th>
                                        <th class="py-3 px-4 text-center">Status</th>
                                        <th class="py-3 px-6 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    <tr v-for="k in prog.kegiatans" :key="k.id" class="hover:bg-slate-50/70 align-top">
                                        <td class="py-3.5 px-6 font-semibold text-slate-900 max-w-[240px]">
                                            {{ k.nama_kegiatan }}
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-600 max-w-[220px]">
                                            <span class="font-medium text-slate-800 block truncate">{{ k.waktu || '-' }}</span>
                                            <span class="block truncate">{{ k.lokasi || '-' }}</span>
                                            <span class="text-[11px] text-slate-500 block truncate">Peserta: {{ k.capaian_peserta }} / {{ k.peserta || '-' }}</span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap">
                                            <span class="block text-slate-600">Pagu: {{ formatRupiah(k.bantuan_nphd) }}</span>
                                            <span class="block font-bold text-purple-700">Serap: {{ formatRupiah(k.realisasi_serap) }} ({{ k.progres }}%)</span>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-700 max-w-[200px] space-y-1">
                                            <p class="truncate"><span class="font-semibold text-slate-500">Output:</span> {{ k.output || '-' }}</p>
                                            <p class="truncate"><span class="font-semibold text-slate-500">Outcome:</span> {{ k.outcome || '-' }}</p>
                                            <a
                                                v-if="k.dokumentasi_url"
                                                :href="k.dokumentasi_url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-block text-[11px] font-semibold text-purple-700 hover:underline"
                                            >
                                                Lihat Dokumentasi &rarr;
                                            </a>
                                        </td>
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <span
                                                class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                                :class="statusClasses[k.status] || 'bg-slate-50 text-slate-700 border-slate-200'"
                                            >
                                                {{ k.status }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                            <template v-if="prog.is_locked">
                                                <button
                                                    type="button"
                                                    @click="openModal(prog, k)"
                                                    class="rounded-xl bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-slate-800"
                                                >
                                                    Isi Laporan
                                                </button>
                                            </template>
                                            <template v-else-if="renjaWindow.is_currently_open">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="openEditKegiatanModal(prog, k)"
                                                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50"
                                                    >
                                                        Edit
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="deleteKegiatanTarget = k"
                                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100"
                                                    >
                                                        Hapus
                                                    </button>
                                                </div>
                                            </template>
                                            <span v-else class="text-[11px] text-slate-400">Menunggu ACC</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <Teleport to="body">
            <div v-if="modalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (modalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />

                <div class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Form Pelaksanaan &amp; Realisasi Kegiatan</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Pagu NPHD: {{ formatRupiah(editingKegiatan?.bantuan_nphd) }}</p>
                        </div>
                        <button type="button" @click="modalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <form @submit.prevent="submitForm" class="p-6 space-y-4">
                        <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                            <p class="text-xs font-semibold text-slate-900">{{ editingKegiatan?.nama_kegiatan }}</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ editingProgram?.nama_program }}</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Pelaksanaan (Bulan)</label>
                                <input v-model="form.waktu" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Peserta</label>
                                <input v-model="form.peserta" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tempat / Lokasi</label>
                                <input v-model="form.lokasi" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Wilayah (Kab/Kota)</label>
                                <input v-model="form.wilayah" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Penyerapan Anggaran NPHD (Rp) *</label>
                                <input v-model.number="form.realisasi_serap" type="number" min="0" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Progres Pelaksanaan (0–100%) *</label>
                                <input v-model.number="form.progres" type="number" min="0" max="100" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Jumlah Peserta Terealisasi *</label>
                                <input v-model.number="form.capaian_peserta" type="number" min="0" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                                <select v-model="form.status" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                    <option value="Ditetapkan">Ditetapkan</option>
                                    <option value="Berjalan">Berjalan</option>
                                    <option value="Selesai">Selesai</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Output Kegiatan</label>
                                <textarea v-model="form.output" rows="2" placeholder="Keluaran langsung kegiatan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Outcome Kegiatan</label>
                                <textarea v-model="form.outcome" rows="2" placeholder="Dampak / hasil kegiatan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Dokumentasi Kegiatan (Foto / PDF, maks 5 MB)</label>
                            <input
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                @change="handleFileChange"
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

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="modalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-slate-900 px-5 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan & Sinkronkan ke Monitoring' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Ajukan / Edit Program Renja -->
            <div v-if="programModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!savingRenja && (programModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ editingRenjaProgram ? 'Edit Pengajuan Program Renja' : `Ajukan Program Renja TA ${selectedYear}` }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ data?.bidang?.nama }}</p>
                        </div>
                        <button type="button" @click="programModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>
                    <form @submit.prevent="submitProgramForm" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Program *</label>
                            <input v-model="programForm.nama_program" type="text" required placeholder="Contoh: Penguatan Kapasitas Pembina..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Penanggung Jawab</label>
                                <input v-model="programForm.penanggung_jawab" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sumber Dana</label>
                                <input v-model="programForm.sumber_dana" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Latar Belakang / Hasil Review</label>
                            <textarea v-model="programForm.latar_belakang" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>

                        <template v-if="!editingRenjaProgram">
                            <div class="pt-3 border-t border-slate-100">
                                <p class="text-xs font-bold text-slate-800 mb-3">Kegiatan Awal (Opsional, dapat ditambah nanti)</p>
                                <div class="space-y-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kegiatan</label>
                                        <input v-model="programForm.nama_kegiatan" type="text" placeholder="Contoh: Bimbingan Teknis..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Pelaksanaan</label>
                                            <input v-model="programForm.waktu" type="text" placeholder="Contoh: Juni 2027" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Target Peserta</label>
                                            <input v-model="programForm.peserta" type="text" placeholder="Contoh: 120 Orang" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Kegiatan</label>
                                            <input v-model="programForm.lokasi" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Wilayah (Kab/Kota)</label>
                                            <input v-model="programForm.wilayah" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Usulan Anggaran (Rp)</label>
                                            <input v-model.number="programForm.anggaran_usulan" type="number" min="0" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Belanja</label>
                                            <input v-model="programForm.catatan_belanja" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rencana Output</label>
                                            <textarea v-model="programForm.output" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rencana Outcome</label>
                                            <textarea v-model="programForm.outcome" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="programModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="savingRenja" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-5 py-2 text-xs font-semibold text-white disabled:opacity-60">
                                {{ savingRenja ? 'Menyimpan...' : (editingRenjaProgram ? 'Simpan Perubahan' : 'Kirim Pengajuan Renja') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Tambah / Edit Kegiatan Renja -->
            <div v-if="renjaKegiatanModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!savingRenja && (renjaKegiatanModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ editingRenjaKegiatan ? 'Edit Rencana Kegiatan' : 'Tambah Kegiatan Renja' }}
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">{{ targetRenjaProgram?.nama_program }}</p>
                        </div>
                        <button type="button" @click="renjaKegiatanModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>
                    <form @submit.prevent="submitRenjaKegiatanForm" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kegiatan *</label>
                            <input v-model="renjaKegiatanForm.nama_kegiatan" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waktu Pelaksanaan</label>
                                <input v-model="renjaKegiatanForm.waktu" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Peserta</label>
                                <input v-model="renjaKegiatanForm.peserta" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Lokasi Kegiatan</label>
                                <input v-model="renjaKegiatanForm.lokasi" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Wilayah (Kab/Kota)</label>
                                <input v-model="renjaKegiatanForm.wilayah" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Usulan Anggaran (Rp) *</label>
                                <input v-model.number="renjaKegiatanForm.anggaran_usulan" type="number" min="0" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Belanja</label>
                                <input v-model="renjaKegiatanForm.catatan_belanja" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rencana Output</label>
                                <textarea v-model="renjaKegiatanForm.output" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rencana Outcome</label>
                                <textarea v-model="renjaKegiatanForm.outcome" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="renjaKegiatanModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="savingRenja" class="rounded-xl bg-indigo-600 hover:bg-indigo-700 px-5 py-2 text-xs font-semibold text-white disabled:opacity-60">
                                {{ savingRenja ? 'Menyimpan...' : 'Simpan Kegiatan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <ConfirmDialog
                :open="Boolean(deleteKegiatanTarget)"
                title="Hapus Kegiatan Renja"
                :description="`Yakin ingin menghapus kegiatan '${deleteKegiatanTarget?.nama_kegiatan}' dari pengajuan Renja?`"
                confirm-label="Hapus Kegiatan"
                @confirm="confirmDeleteKegiatan"
                @cancel="deleteKegiatanTarget = null"
            />
        </Teleport>
    </RoleLayout>
</template>
