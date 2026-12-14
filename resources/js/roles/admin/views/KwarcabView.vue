<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const kwarcabData = ref(null);
const loading = ref(true);
const saving = ref(false);
const selectedYear = ref(2026);
const activeTab = ref('forms'); // 'forms' | 'wilayah'
const search = ref('');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);

const formModalOpen = ref(false);
const responsesModalOpen = ref(false);
const activeForm = ref(null);
const responsesList = ref([]);
const deleteTarget = ref(null);

const formBuilder = reactive({
    tahun: 2026,
    judul: '',
    deskripsi: '',
    kategori: 'rencana_program',
    send_email_copy: true,
    is_active: true,
    fields: [],
});

const kategoriLabels = {
    rencana_program: 'Rencana Program Tahun Depan',
    laporan_realisasi: 'Laporan Realisasi Kwarcab',
    angket_survey: 'Angket / Survey',
};

const presets = {
    rencana_program: {
        judul: 'Formulir Rencana Program Kerja Kwarcab',
        deskripsi: 'Pengumpulan rencana program, target kegiatan, dan pagu anggaran Kwarcab se-Jawa Barat.',
        fields: [
            { id: 'nama_program', label: 'Nama Program Prioritas Kwarcab', type: 'text', required: true, options: [], metric_key: '' },
            { id: 'jumlah_kegiatan', label: 'Jumlah Kegiatan Direncanakan', type: 'number', required: true, options: [], metric_key: 'kegiatan_count' },
            { id: 'jumlah_gudep', label: 'Jumlah Gugus Depan Terlibat', type: 'number', required: true, options: [], metric_key: 'gudep_count' },
            { id: 'anggaran_cabang', label: 'Estimasi Anggaran Cabang (Rp)', type: 'number', required: true, options: [], metric_key: 'anggaran_cabang' },
            { id: 'catatan_program', label: 'Uraian Singkat & Sasaran', type: 'textarea', required: false, options: [], metric_key: '' },
        ],
    },
    laporan_realisasi: {
        judul: 'Formulir Laporan Realisasi Kegiatan Kwarcab',
        deskripsi: 'Pelaporan capaian kegiatan, serapan anggaran cabang, dan kendala pelaksanaan di tingkat Kwarcab.',
        fields: [
            { id: 'nama_kegiatan', label: 'Nama Program / Kegiatan Terlaksana', type: 'text', required: true, options: [], metric_key: '' },
            { id: 'kegiatan_selesai', label: 'Jumlah Kegiatan Terlaksana', type: 'number', required: true, options: [], metric_key: 'kegiatan_count' },
            { id: 'realisasi_cabang', label: 'Realisasi Anggaran (Rp)', type: 'number', required: true, options: [], metric_key: 'realisasi_cabang' },
            { id: 'progres_persen', label: 'Persentase Ketercapaian (0–100%)', type: 'number', required: true, options: [], metric_key: 'progres_persen' },
            { id: 'kendala_lapangan', label: 'Kendala & Tindak Lanjut', type: 'textarea', required: false, options: [], metric_key: '' },
        ],
    },
    angket_survey: {
        judul: 'Angket & Survey Pembinaan Kepramukaan Kwarcab',
        deskripsi: 'Instrumen evaluasi dan masukan kebijakan dari 27 Kwartir Cabang se-Jawa Barat.',
        fields: [
            { id: 'tingkat_kesiapan', label: 'Tingkat Kesiapan Program (1–100%)', type: 'number', required: true, options: [], metric_key: 'progres_persen' },
            { id: 'dukungan_prioritas', label: 'Fokus Dukungan yang Dibutuhkan', type: 'select', required: true, options: ['Pembinaan SDM', 'Tata Kelola & Akreditasi', 'Digitalisasi Pusdatin', 'Sarana Prasarana'], metric_key: '' },
            { id: 'saran_masukan', label: 'Saran & Masukan Strategis', type: 'textarea', required: false, options: [], metric_key: '' },
        ],
    },
};

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

const filteredKwarcabs = computed(() => {
    const rows = kwarcabData.value?.kwarcab_rows || [];
    const q = search.value.trim().toLowerCase();
    if (!q) return rows;
    return rows.filter((r) => r.nama.toLowerCase().includes(q));
});

async function fetchKwarcab(notify = false) {
    loading.value = true;
    try {
        const { data } = await api.get('/api/admin/kwarcab', {
            params: { tahun: selectedYear.value },
        });
        kwarcabData.value = data;
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (notify) {
            toast.info(`Data Kwarcab (${selectedYear.value})`, 'Ringkasan 27 Kab/Kota & daftar formulir dimuat.');
        }
    } catch (error) {
        toast.error('Gagal memuat data Kwarcab', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function applyPreset(kat) {
    const p = presets[kat] || presets.rencana_program;
    formBuilder.kategori = kat;
    formBuilder.judul = `${p.judul} (${formBuilder.tahun})`;
    formBuilder.deskripsi = p.deskripsi;
    formBuilder.fields = p.fields.map((f) => ({
        ...f,
        optionsText: (f.options || []).join(', '),
    }));
}

function openCreateFormModal(presetKat = 'rencana_program') {
    formBuilder.tahun = selectedYear.value;
    formBuilder.send_email_copy = true;
    formBuilder.is_active = true;
    applyPreset(presetKat);
    formModalOpen.value = true;
}

function addQuestion() {
    const idx = formBuilder.fields.length + 1;
    formBuilder.fields.push({
        id: `pertanyaan_${idx}_${Date.now().toString().slice(-4)}`,
        label: '',
        type: 'text',
        required: false,
        options: [],
        optionsText: '',
        metric_key: '',
    });
}

function removeQuestion(idx) {
    formBuilder.fields.splice(idx, 1);
}

async function submitFormBuilder() {
    saving.value = true;
    try {
        const payload = {
            tahun: formBuilder.tahun,
            judul: formBuilder.judul,
            deskripsi: formBuilder.deskripsi,
            kategori: formBuilder.kategori,
            send_email_copy: formBuilder.send_email_copy,
            is_active: formBuilder.is_active,
            fields: formBuilder.fields.map((f, i) => ({
                id: f.id || `field_${i + 1}`,
                label: f.label,
                type: f.type,
                required: Boolean(f.required),
                options: f.type === 'select'
                    ? String(f.optionsText || '')
                          .split(',')
                          .map((s) => s.trim())
                          .filter(Boolean)
                    : [],
                metric_key: f.metric_key || null,
            })),
        };
        const { data } = await api.post('/api/admin/kwarcab/forms', payload);
        toast.success('Formulir Publik Dibuat', data.message);
        formModalOpen.value = false;
        await fetchKwarcab(false);
    } catch (error) {
        const firstMsg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal membuat formulir', firstMsg || 'Periksa kembali daftar pertanyaan.');
    } finally {
        saving.value = false;
    }
}

async function toggleFormActive(form) {
    try {
        const { data } = await api.put(`/api/admin/kwarcab/forms/${form.id}`, {
            is_active: !form.is_active,
        });
        toast.success('Status Formulir Diperbarui', data.message);
        await fetchKwarcab(false);
    } catch (error) {
        toast.error('Gagal memperbarui status', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

async function openResponses(form) {
    activeForm.value = form;
    responsesModalOpen.value = true;
    try {
        const { data } = await api.get(`/api/admin/kwarcab/forms/${form.id}/submissions`);
        responsesList.value = data.items || [];
    } catch {
        responsesList.value = [];
    }
}

function getPublicUrl(slug) {
    return `${window.location.origin}/f/${slug}`;
}

async function copyPublicLink(slug) {
    const url = getPublicUrl(slug);
    try {
        await navigator.clipboard.writeText(url);
        toast.success('Link Disalin', url);
    } catch {
        toast.info('Link Formulir Publik', url);
    }
}

async function confirmDeleteForm() {
    if (!deleteTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/admin/kwarcab/forms/${deleteTarget.value.id}`);
        toast.success('Formulir Dihapus', data.message);
        deleteTarget.value = null;
        await fetchKwarcab(false);
    } catch (error) {
        toast.error('Gagal menghapus formulir', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

onMounted(() => fetchKwarcab(false));
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-6 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-200">
                        27 Kwartir Cabang Kabupaten/Kota · Jawa Barat
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold mt-1">
                        Kwarcab Se-Jawa Barat &amp; Formulir Publik
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
                        Buat formulir publik (Rencana Tahun Depan, Laporan Realisasi, atau Survey) untuk diisi perwakilan 27 Kwarcab. Jawaban otomatis mengirim salinan email dan mewarnai Peta Layer Kwarcab.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select
                        v-model.number="selectedYear"
                        @change="fetchKwarcab(true)"
                        class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-xs sm:text-sm font-semibold text-white focus:outline-none"
                    >
                        <option v-for="y in years" :key="y" :value="y" class="text-slate-900">TA {{ y }}</option>
                    </select>
                    <button
                        type="button"
                        @click="openCreateFormModal('rencana_program')"
                        class="rounded-xl bg-purple-700 hover:bg-purple-600 px-4 py-2 text-xs sm:text-sm font-semibold text-white transition"
                    >
                        + Buat Formulir Publik
                    </button>
                </div>
            </div>

            <!-- 4 KPI Cards -->
            <div v-if="kwarcabData?.summary" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Kwarcab</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ kwarcabData.summary.total_kwarcab }}</p>
                    <p class="text-xs text-slate-500 mt-1">18 Kab &amp; 9 Kota Jabar</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Kwarcab Terisi ({{ selectedYear }})</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ kwarcabData.summary.kwarcab_terisi }}</p>
                    <p class="text-xs text-slate-500 mt-1">Sudah mengirim data</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Formulir Publik</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ kwarcabData.summary.total_forms }}</p>
                    <p class="text-xs text-slate-500 mt-1">Link publik aktif</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Total Jawaban Masuk</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ kwarcabData.summary.total_submissions }}</p>
                    <p class="text-xs text-slate-500 mt-1">Tersinkron ke Peta Kwarcab</p>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white rounded-xl border border-slate-200/80 p-1.5 shadow-2xs flex flex-wrap gap-1">
                <button
                    type="button"
                    @click="activeTab = 'forms'"
                    :class="activeTab === 'forms' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Formulir Publik &amp; Builder ({{ kwarcabData?.forms?.length || 0 }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'wilayah'"
                    :class="activeTab === 'wilayah' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Data 27 Kabupaten/Kota Jawa Barat
                </button>
            </div>

            <!-- TAB 1: FORM BUILDER LIST -->
            <div v-if="activeTab === 'forms'" class="space-y-4">
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="openCreateFormModal('rencana_program')" class="rounded-xl border border-purple-200 bg-purple-50 px-3.5 py-2 text-xs font-semibold text-purple-800 hover:bg-purple-100">
                        + Form Rencana Program
                    </button>
                    <button type="button" @click="openCreateFormModal('laporan_realisasi')" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        + Form Laporan Realisasi
                    </button>
                    <button type="button" @click="openCreateFormModal('angket_survey')" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        + Form Angket / Survey
                    </button>
                </div>

                <div v-if="kwarcabData?.forms?.length" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        v-for="f in kwarcabData.forms"
                        :key="f.id"
                        class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs flex flex-col justify-between gap-4"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-purple-50 border border-purple-200 px-2.5 py-0.5 text-[10px] font-bold uppercase text-purple-800">
                                    {{ kategoriLabels[f.kategori] || f.kategori }}
                                </span>
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[10px] font-bold border"
                                    :class="f.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                >
                                    {{ f.is_active ? 'Aktif (Publik)' : 'Ditutup' }}
                                </span>
                            </div>
                            <h3 class="text-base font-bold text-slate-900">{{ f.judul }}</h3>
                            <p v-if="f.deskripsi" class="text-xs text-slate-500">{{ f.deskripsi }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ f.fields?.length || 0 }} pertanyaan · <strong>{{ f.submissions_count || 0 }}</strong> jawaban masuk
                                <span v-if="f.send_email_copy"> · Auto-kirim salinan email</span>
                            </p>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="copyPublicLink(f.slug)" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700 transition">
                                    Salin Link Publik
                                </button>
                                <a :href="`/f/${f.slug}`" target="_blank" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                    Buka Form
                                </a>
                                <button type="button" @click="openResponses(f)" class="rounded-lg border border-purple-200 bg-purple-50 px-3 py-1.5 text-xs font-semibold text-purple-800 hover:bg-purple-100">
                                    Jawaban ({{ f.submissions_count || 0 }})
                                </button>
                            </div>
                            <div class="flex items-center gap-2 text-xs">
                                <button type="button" @click="toggleFormActive(f)" class="text-slate-600 hover:text-slate-900 font-medium">
                                    {{ f.is_active ? 'Tutup' : 'Aktifkan' }}
                                </button>
                                <button type="button" @click="deleteTarget = f" class="text-rose-600 hover:text-rose-700 font-medium">
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else-if="!loading" class="bg-white rounded-2xl border border-slate-200/80 p-8 text-center space-y-2">
                    <p class="text-sm font-semibold text-slate-800">Belum ada formulir publik Kwarcab untuk TA {{ selectedYear }}.</p>
                    <p class="text-xs text-slate-500">Klik <strong>+ Buat Formulir Publik</strong> untuk membuat formulir Rencana Program, Laporan Realisasi, atau Survey.</p>
                </div>
            </div>

            <!-- TAB 2: 27 KABUPATEN / KOTA TABLE -->
            <div v-else class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">27 Kwartir Cabang Kabupaten/Kota Jawa Barat</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Data di bawah ini otomatis mewarnai Layer Kwarcab pada Peta Monitoring.</p>
                    </div>
                    <input v-model="search" type="search" placeholder="Cari Kabupaten / Kota..." class="w-full sm:w-64 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none" />
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Kwarcab Kab/Kota</th>
                                <th class="py-3 px-4 text-center">Respon</th>
                                <th class="py-3 px-4 text-center">Gudep</th>
                                <th class="py-3 px-4 text-center">Kegiatan</th>
                                <th class="py-3 px-4 text-right">Anggaran Cabang</th>
                                <th class="py-3 px-4 text-right">Realisasi</th>
                                <th class="py-3 px-6 text-right">Progres</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in filteredKwarcabs" :key="row.nama" class="hover:bg-slate-50/70">
                                <td class="py-3 px-6 font-semibold text-slate-900">{{ row.nama }}</td>
                                <td class="py-3 px-4 text-center tabular-nums">{{ row.submissions_count }}</td>
                                <td class="py-3 px-4 text-center tabular-nums">{{ row.gudep }}</td>
                                <td class="py-3 px-4 text-center tabular-nums">{{ row.kegiatan }}</td>
                                <td class="py-3 px-4 text-right tabular-nums">{{ formatRupiah(row.anggaran_cabang) }}</td>
                                <td class="py-3 px-4 text-right font-semibold text-purple-700 tabular-nums">{{ formatRupiah(row.realisasi_cabang) }}</td>
                                <td class="py-3 px-6 text-right font-bold tabular-nums">{{ row.progres }}%</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- MODAL FORM BUILDER -->
        <Teleport to="body">
            <div v-if="formModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (formModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                        <h3 class="text-base font-bold text-slate-900">Buat Formulir Publik Kwarcab (Google-Form Builder)</h3>
                        <button type="button" @click="formModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>

                    <form @submit.prevent="submitFormBuilder" class="p-6 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Formulir *</label>
                                <select
                                    v-model="formBuilder.kategori"
                                    @change="applyPreset(formBuilder.kategori)"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm"
                                >
                                    <option value="rencana_program">Rencana Program Tahun Depan</option>
                                    <option value="laporan_realisasi">Laporan Realisasi Kwarcab</option>
                                    <option value="angket_survey">Angket / Survey</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Tahun *</label>
                                <select v-model.number="formBuilder.tahun" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs sm:text-sm">
                                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Judul Formulir *</label>
                            <input v-model="formBuilder.judul" type="text" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi / Petunjuk Pengisian</label>
                            <textarea v-model="formBuilder.deskripsi" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs" />
                        </div>

                        <div class="flex flex-wrap gap-4 text-xs">
                            <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                                <input v-model="formBuilder.send_email_copy" type="checkbox" class="rounded border-slate-300" />
                                Kirim salinan jawaban otomatis ke email pengisi
                            </label>
                            <label class="inline-flex items-center gap-2 font-medium text-slate-700">
                                <input v-model="formBuilder.is_active" type="checkbox" class="rounded border-slate-300" />
                                Formulir aktif menerima jawaban
                            </label>
                        </div>

                        <div class="space-y-3 pt-2 border-t border-slate-100">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Daftar Pertanyaan ({{ formBuilder.fields.length }})</h4>
                                <button type="button" @click="addQuestion" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-purple-700">
                                    + Tambah Pertanyaan
                                </button>
                            </div>

                            <div v-for="(field, idx) in formBuilder.fields" :key="field.id" class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-bold text-purple-700">Pertanyaan #{{ idx + 1 }}</span>
                                    <button type="button" @click="removeQuestion(idx)" class="text-xs text-rose-600 hover:text-rose-700 font-medium">Hapus</button>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <input v-model="field.label" type="text" required placeholder="Label pertanyaan..." class="sm:col-span-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs" />
                                    <select v-model="field.type" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        <option value="text">Teks Singkat</option>
                                        <option value="textarea">Paragraf</option>
                                        <option value="number">Angka</option>
                                        <option value="select">Pilihan (Dropdown)</option>
                                        <option value="date">Tanggal</option>
                                        <option value="email">Email</option>
                                    </select>
                                </div>
                                <div v-if="field.type === 'select'">
                                    <input v-model="field.optionsText" type="text" placeholder="Pilihan dipisah koma (misal: Baik, Cukup, Kurang)" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs" />
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                    <label class="inline-flex items-center gap-1.5 text-slate-700">
                                        <input v-model="field.required" type="checkbox" class="rounded border-slate-300" />
                                        Wajib diisi
                                    </label>
                                    <select v-model="field.metric_key" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] text-slate-600">
                                        <option value="">Tidak dipetakan ke Peta Kwarcab</option>
                                        <option value="kegiatan_count">Petakan → Jumlah Kegiatan</option>
                                        <option value="gudep_count">Petakan → Jumlah Gudep</option>
                                        <option value="anggaran_cabang">Petakan → Anggaran Cabang (Rp)</option>
                                        <option value="realisasi_cabang">Petakan → Realisasi Cabang (Rp)</option>
                                        <option value="progres_persen">Petakan → Progres Ketercapaian (%)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                            <button type="button" @click="formModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                            <button type="submit" :disabled="saving" class="rounded-xl bg-purple-700 px-5 py-2 text-xs font-semibold text-white hover:bg-purple-800 disabled:opacity-60">
                                {{ saving ? 'Menyimpan...' : 'Simpan & Terbitkan Link Publik' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- MODAL RESPONSES -->
        <Teleport to="body">
            <div v-if="responsesModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="responsesModalOpen = false" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-3xl max-h-[85vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 shadow-2xl">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Jawaban Masuk: {{ activeForm?.judul }}</h3>
                            <p class="text-xs text-slate-500">{{ responsesList.length }} jawaban dari perwakilan Kwarcab</p>
                        </div>
                        <button type="button" @click="responsesModalOpen = false" class="text-slate-400 hover:text-slate-600 text-lg">&times;</button>
                    </div>
                    <div class="p-6 space-y-3">
                        <div v-for="sub in responsesList" :key="sub.id" class="rounded-xl border border-slate-200 p-4 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">{{ sub.kwarcab_nama }} · {{ sub.nama_pengisi }}</span>
                                <span class="text-slate-500">{{ sub.email_pengisi }} · Progres: <strong class="text-purple-700">{{ sub.progres_persen }}%</strong></span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-2 border-t border-slate-100">
                                <div v-for="f in activeForm?.fields || []" :key="f.id">
                                    <span class="text-slate-400 block">{{ f.label }}</span>
                                    <span class="text-slate-800 font-medium">{{ sub.answers?.[f.id] ?? '-' }}</span>
                                </div>
                            </div>
                        </div>
                        <p v-if="!responsesList.length" class="text-center text-xs text-slate-500 py-6">Belum ada jawaban masuk untuk formulir ini.</p>
                    </div>
                </div>
            </div>
        </Teleport>

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Formulir"
            :message="`Hapus formulir '${deleteTarget?.judul}' beserta seluruh jawabannya?`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDeleteForm"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
