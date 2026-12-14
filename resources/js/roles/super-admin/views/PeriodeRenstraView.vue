<script setup>
import { onMounted, reactive, ref } from 'vue';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const periodes = ref([]);
const loading = ref(true);
const saving = ref(false);

const periodeModalOpen = ref(false);
const editingPeriodeId = ref(null);
const deleteTarget = ref(null);
const selectedPeriode = ref(null);

const periodeForm = reactive({
    nama: '',
    tahun_mulai: 2025,
    tahun_selesai: 2030,
    ketua_kwarda: '',
    sk_nomor: '',
    keterangan: '',
    is_active: true,
});

const renstraForm = reactive({
    judul: '',
    visi: '',
    tagline: '',
    misi: [],
    tujuan: [],
    sasaran_strategis: [],
    isu_strategis: [],
    pilar_strategi: [],
});
const dokumenFile = ref(null);

async function fetchPeriodes() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/super-admin/periode');
        periodes.value = data.items || [];
        if (selectedPeriode.value) {
            const refreshed = periodes.value.find((p) => p.id === selectedPeriode.value.id);
            if (refreshed) {
                openRenstraEditor(refreshed, false);
            }
        }
    } catch (error) {
        toast.error('Gagal memuat periode', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function openCreatePeriode() {
    editingPeriodeId.value = null;
    periodeForm.nama = '';
    periodeForm.tahun_mulai = 2025;
    periodeForm.tahun_selesai = 2030;
    periodeForm.ketua_kwarda = '';
    periodeForm.sk_nomor = '';
    periodeForm.keterangan = '';
    periodeForm.is_active = periodes.value.length === 0;
    periodeModalOpen.value = true;
}

function openEditPeriode(p) {
    editingPeriodeId.value = p.id;
    periodeForm.nama = p.nama;
    periodeForm.tahun_mulai = p.tahun_mulai;
    periodeForm.tahun_selesai = p.tahun_selesai;
    periodeForm.ketua_kwarda = p.ketua_kwarda || '';
    periodeForm.sk_nomor = p.sk_nomor || '';
    periodeForm.keterangan = p.keterangan || '';
    periodeForm.is_active = Boolean(p.is_active);
    periodeModalOpen.value = true;
}

async function savePeriode() {
    saving.value = true;
    try {
        if (editingPeriodeId.value) {
            const { data } = await api.put(`/api/super-admin/periode/${editingPeriodeId.value}`, periodeForm);
            toast.success('Periode diperbarui', data.message);
        } else {
            const { data } = await api.post('/api/super-admin/periode', periodeForm);
            toast.success('Periode dibuat', data.message);
        }
        periodeModalOpen.value = false;
        await fetchPeriodes();
    } catch (error) {
        toast.error('Gagal menyimpan periode', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

async function activatePeriode(p) {
    try {
        const { data } = await api.post(`/api/super-admin/periode/${p.id}/activate`);
        toast.success('Acuan Periode Aktif', data.message);
        await fetchPeriodes();
    } catch (error) {
        toast.error('Gagal mengaktifkan periode', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

async function confirmDeletePeriode() {
    if (!deleteTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/super-admin/periode/${deleteTarget.value.id}`);
        toast.success('Periode dihapus', data.message);
        if (selectedPeriode.value?.id === deleteTarget.value.id) {
            selectedPeriode.value = null;
        }
        deleteTarget.value = null;
        await fetchPeriodes();
    } catch (error) {
        toast.error('Gagal menghapus periode', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

function openRenstraEditor(periode, notify = true) {
    selectedPeriode.value = periode;
    dokumenFile.value = null;
    const r = periode.renstra;
    renstraForm.judul = r?.judul || `Rencana Strategis ${periode.nama}`;
    renstraForm.visi = r?.visi || '';
    renstraForm.tagline = r?.tagline || '';
    renstraForm.misi = Array.isArray(r?.misi) ? JSON.parse(JSON.stringify(r.misi)) : [];
    renstraForm.tujuan = Array.isArray(r?.tujuan) ? [...r.tujuan] : [];
    renstraForm.sasaran_strategis = Array.isArray(r?.sasaran_strategis)
        ? JSON.parse(JSON.stringify(r.sasaran_strategis))
        : [];
    renstraForm.isu_strategis = Array.isArray(r?.isu_strategis) ? [...r.isu_strategis] : [];
    renstraForm.pilar_strategi = Array.isArray(r?.pilar_strategi)
        ? JSON.parse(JSON.stringify(r.pilar_strategi))
        : [];

    if (notify) {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
}

function addMisi() {
    renstraForm.misi.push({
        kode: `MISI ${renstraForm.misi.length + 1}`,
        judul: '',
        deskripsi: '',
    });
}

function addSasaran() {
    renstraForm.sasaran_strategis.push({
        kode: `SS-${renstraForm.sasaran_strategis.length + 1}`,
        judul: '',
        deskripsi: '',
        iku: '',
        sumber_data: '',
    });
}

function addPilar() {
    renstraForm.pilar_strategi.push({
        nomor: renstraForm.pilar_strategi.length + 1,
        judul: '',
        deskripsi: '',
    });
}

async function saveRenstra() {
    if (!selectedPeriode.value) return;
    saving.value = true;
    try {
        const payload = new FormData();
        payload.append('judul', renstraForm.judul);
        payload.append('visi', renstraForm.visi);
        payload.append('tagline', renstraForm.tagline || '');
        payload.append('misi', JSON.stringify(renstraForm.misi));
        payload.append('tujuan', JSON.stringify(renstraForm.tujuan.filter((t) => t.trim() !== '')));
        payload.append('sasaran_strategis', JSON.stringify(renstraForm.sasaran_strategis));
        payload.append('isu_strategis', JSON.stringify(renstraForm.isu_strategis.filter((i) => i.trim() !== '')));
        payload.append('pilar_strategi', JSON.stringify(renstraForm.pilar_strategi));
        if (dokumenFile.value) {
            payload.append('dokumen', dokumenFile.value);
        }

        const { data } = await api.post(
            `/api/super-admin/periode/${selectedPeriode.value.id}/renstra`,
            payload,
            { headers: { 'Content-Type': 'multipart/form-data' } },
        );

        toast.success('Renstra disimpan', data.message);
        await fetchPeriodes();
    } catch (error) {
        toast.error('Gagal menyimpan Renstra', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

onMounted(fetchPeriodes);
</script>

<template>
    <SuperAdminLayout>
        <!-- EDITOR RENCANA STRATEGIS DALAM PERIODE -->
        <div v-if="selectedPeriode" class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500">
                        Periode &amp; Renstra
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span class="font-semibold text-purple-700">{{ selectedPeriode.nama }}</span>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        Rencana Strategis (Acuan 1 Periode Kepengurusan)
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ selectedPeriode.tahun_mulai }}–{{ selectedPeriode.tahun_selesai }} · Ketua: {{ selectedPeriode.ketua_kwarda || '-' }}
                    </p>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <button
                        type="button"
                        @click="saveRenstra"
                        :disabled="saving"
                        class="rounded-xl bg-purple-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                    >
                        {{ saving ? 'Menyimpan...' : 'Simpan Rencana Strategis' }}
                    </button>
                    <button
                        type="button"
                        @click="selectedPeriode = null"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        &larr; Kembali
                    </button>
                </div>
            </div>

            <!-- Visi, Tagline & Dokumen -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                    1. Identitas, Visi &amp; Dokumen Renstra
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Rencana Strategis *</label>
                        <input v-model="renstraForm.judul" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Tagline / Nilai Utama</label>
                        <input v-model="renstraForm.tagline" type="text" placeholder="Cageur • Bageur • Bener • Pinter • Singer" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Visi Gerakan Pramuka Jawa Barat *</label>
                    <textarea v-model="renstraForm.visi" rows="2" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-medium focus:border-slate-900 focus:outline-none" />
                </div>

                <div class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold text-slate-800">Dokumen Paparan / PDF Renstra</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            <a v-if="selectedPeriode.renstra?.dokumen_url" :href="selectedPeriode.renstra.dokumen_url" target="_blank" class="text-purple-700 font-semibold underline">
                                Lihat Dokumen Terunggah
                            </a>
                            <span v-else>Opsional — unggah berkas PDF/DOCX paparan resmi Renstra (maks 10MB).</span>
                        </p>
                    </div>
                    <input type="file" accept=".pdf,.doc,.docx" @change="(e) => (dokumenFile = e.target.files?.[0] || null)" class="text-xs text-slate-600" />
                </div>
            </div>

            <!-- 4 Misi Strategis -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                        2. Misi Strategis ({{ renstraForm.misi.length }})
                    </h2>
                    <button type="button" @click="addMisi" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                        + Tambah Misi
                    </button>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div v-for="(m, idx) in renstraForm.misi" :key="idx" class="rounded-xl border border-slate-200/80 p-4 space-y-2.5 bg-slate-50/40">
                        <div class="flex items-center justify-between gap-2">
                            <input v-model="m.kode" type="text" placeholder="MISI 1" class="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold" />
                            <input v-model="m.judul" type="text" placeholder="Judul Singkat (misal: KARAKTER)" class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold" />
                            <button type="button" @click="renstraForm.misi.splice(idx, 1)" class="text-xs text-rose-600 font-medium">Hapus</button>
                        </div>
                        <textarea v-model="m.deskripsi" rows="2" placeholder="Uraian misi..." class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs" />
                    </div>
                </div>
            </div>

            <!-- Sasaran Strategis & IKU -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                        3. Sasaran Strategis &amp; IKU ({{ renstraForm.sasaran_strategis.length }})
                    </h2>
                    <button type="button" @click="addSasaran" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800">
                        + Tambah Sasaran
                    </button>
                </div>

                <div class="space-y-3">
                    <div v-for="(ss, idx) in renstraForm.sasaran_strategis" :key="idx" class="rounded-xl border border-slate-200/80 p-4 space-y-2.5 bg-slate-50/40">
                        <div class="flex items-center gap-2">
                            <input v-model="ss.kode" type="text" placeholder="SS-1" class="w-20 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold" />
                            <input v-model="ss.judul" type="text" placeholder="Judul Sasaran" class="flex-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold" />
                            <button type="button" @click="renstraForm.sasaran_strategis.splice(idx, 1)" class="text-xs text-rose-600 font-medium">Hapus</button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
                            <input v-model="ss.deskripsi" type="text" placeholder="Deskripsi Sasaran Strategis" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs" />
                            <input v-model="ss.iku" type="text" placeholder="Indikator Kinerja Utama (IKU)" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pilar & Isu Strategis -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                            4. Pilar Strategi ({{ renstraForm.pilar_strategi.length }})
                        </h2>
                        <button type="button" @click="addPilar" class="rounded-lg bg-slate-900 px-3 py-1 text-xs font-semibold text-white">+ Pilar</button>
                    </div>
                    <div v-for="(p, idx) in renstraForm.pilar_strategi" :key="idx" class="rounded-xl border border-slate-200/80 p-3 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <input v-model="p.judul" type="text" placeholder="Judul Pilar" class="flex-1 rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold" />
                            <button type="button" @click="renstraForm.pilar_strategi.splice(idx, 1)" class="text-xs text-rose-600">Hapus</button>
                        </div>
                        <input v-model="p.deskripsi" type="text" placeholder="Deskripsi Pilar" class="w-full rounded-lg border border-slate-200 px-2.5 py-1 text-xs" />
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-2xs space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                            5. Isu Strategis ({{ renstraForm.isu_strategis.length }})
                        </h2>
                        <button type="button" @click="renstraForm.isu_strategis.push('')" class="rounded-lg bg-slate-900 px-3 py-1 text-xs font-semibold text-white">+ Isu</button>
                    </div>
                    <div v-for="(_, idx) in renstraForm.isu_strategis" :key="idx" class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-400 w-5">{{ idx + 1 }}.</span>
                        <input v-model="renstraForm.isu_strategis[idx]" type="text" placeholder="Isu strategis..." class="flex-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs" />
                        <button type="button" @click="renstraForm.isu_strategis.splice(idx, 1)" class="text-xs text-rose-600">Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- DAFTAR PERIODE KEPENGURUSAN -->
        <div v-else class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">
                        Super Admin · Acuan 1 Periode Kepengurusan
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        Periode Kepengurusan &amp; Rencana Strategis
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Buat periode masa bakti kepengurusan dan tetapkan dokumen Rencana Strategis (Visi, Misi, Sasaran, Pilar) sebagai acuan bersama.
                    </p>
                </div>

                <button
                    type="button"
                    @click="openCreatePeriode"
                    class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-slate-800 transition shrink-0 self-start sm:self-auto"
                >
                    + Tambah Periode Baru
                </button>
            </div>

            <div v-if="periodes.length" class="grid grid-cols-1 gap-4">
                <div
                    v-for="p in periodes"
                    :key="p.id"
                    class="bg-white rounded-2xl border p-6 shadow-2xs transition"
                    :class="p.is_active ? 'border-purple-500 ring-1 ring-purple-500/20' : 'border-slate-200/80'"
                >
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="space-y-2">
                            <div class="flex items-center gap-2.5 flex-wrap">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                                    :class="p.is_active ? 'bg-purple-600 text-white' : 'bg-slate-100 text-slate-600'"
                                >
                                    {{ p.is_active ? 'PERIODE AKTIF (ACUAN)' : 'ARSIP / NONAKTIF' }}
                                </span>
                                <span class="text-xs font-semibold text-slate-500">
                                    {{ p.tahun_mulai }}–{{ p.tahun_selesai }}
                                </span>
                                <span class="rounded-md bg-slate-100 text-slate-700 px-2 py-0.5 text-[11px] font-semibold">
                                    {{ p.bidangs_count ?? 0 }} Bidang
                                </span>
                                <span v-if="p.sk_nomor" class="text-xs text-slate-400">· {{ p.sk_nomor }}</span>
                            </div>

                            <h2 class="text-lg font-bold text-slate-900">{{ p.nama }}</h2>
                            <p v-if="p.ketua_kwarda" class="text-xs text-slate-600">
                                Ketua Kwarda: <strong class="text-slate-900">{{ p.ketua_kwarda }}</strong>
                            </p>

                            <div v-if="p.renstra" class="mt-3 rounded-xl bg-slate-50 border border-slate-100 p-4 space-y-1.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-purple-700">
                                    Acuan Renstra Terhubung
                                </p>
                                <p class="text-sm font-bold text-slate-900">“{{ p.renstra.visi }}”</p>
                                <p v-if="p.renstra.tagline" class="text-xs font-medium text-slate-600">{{ p.renstra.tagline }}</p>
                                <p class="text-xs text-slate-500 pt-1">
                                    {{ p.renstra.misi?.length || 0 }} Misi ·
                                    {{ p.renstra.sasaran_strategis?.length || 0 }} Sasaran Strategis ·
                                    {{ p.renstra.pilar_strategi?.length || 0 }} Pilar ·
                                    {{ p.renstra.isu_strategis?.length || 0 }} Isu Strategis
                                </p>
                            </div>
                            <p v-else class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 inline-block">
                                Belum ada Rencana Strategis pada periode ini. Klik "Kelola Renstra" untuk mengisi.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <RouterLink
                                :to="{ path: '/super-admin/perencanaan', query: { periode_id: p.id } }"
                                class="rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-700 transition"
                            >
                                Kelola Program &amp; Belanja
                            </RouterLink>
                            <button
                                type="button"
                                @click="openRenstraEditor(p)"
                                class="rounded-xl bg-slate-900 px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition"
                            >
                                Kelola Renstra
                            </button>
                            <button
                                v-if="!p.is_active"
                                type="button"
                                @click="activatePeriode(p)"
                                class="rounded-xl bg-purple-50 border border-purple-200 px-3.5 py-2 text-xs font-semibold text-purple-700 hover:bg-purple-100 transition"
                            >
                                Jadikan Acuan Aktif
                            </button>
                            <button
                                type="button"
                                @click="openEditPeriode(p)"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 transition"
                            >
                                Ubah
                            </button>
                            <button
                                type="button"
                                @click="deleteTarget = p"
                                class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else-if="!loading" class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center text-sm text-slate-500">
                Belum ada periode kepengurusan yang dibuat.
            </div>
        </div>

        <!-- MODAL TAMBAH / UBAH PERIODE -->
        <Teleport to="body">
            <div v-if="periodeModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (periodeModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">
                            {{ editingPeriodeId ? 'Ubah Periode Kepengurusan' : 'Tambah Periode Kepengurusan' }}
                        </h3>
                        <button type="button" @click="periodeModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>

                    <form @submit.prevent="savePeriode" class="p-6 space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Periode *</label>
                            <input v-model="periodeForm.nama" type="text" required placeholder="Misal: Masa Bakti 2025–2030" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Mulai *</label>
                                <input v-model.number="periodeForm.tahun_mulai" type="number" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun Selesai *</label>
                                <input v-model.number="periodeForm.tahun_selesai" type="number" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Ketua Kwarda</label>
                            <input v-model="periodeForm.ketua_kwarda" type="text" placeholder="Nama Ketua Kwarda" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor SK</label>
                            <input v-model="periodeForm.sk_nomor" type="text" placeholder="SK Kwarnas Nomor ..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none" />
                        </div>

                        <div class="flex items-center gap-2">
                            <input id="periode_active" v-model="periodeForm.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300" />
                            <label for="periode_active" class="text-sm font-medium text-slate-700">Jadikan periode acuan aktif</label>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="periodeModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan Periode' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Periode"
            :message="`Hapus periode '${deleteTarget?.nama}' beserta Rencana Strategis di dalamnya?`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDeletePeriode"
            @cancel="deleteTarget = null"
        />
    </SuperAdminLayout>
</template>
