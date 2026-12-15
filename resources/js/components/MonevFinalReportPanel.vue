<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const props = defineProps({
    apiPrefix: {
        type: String,
        default: '/api/super-admin',
    },
});

const toast = useToastStore();

const loading = ref(true);
const generating = ref(false);
const saving = ref(false);
const regeneratingKey = ref('');
const uploadingAssets = ref(false);

const selectedYear = ref(2026);
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const focusNote = ref('');
const snapshot = ref(null);
const reports = ref([]);
const selectedReport = ref(null);

const editorTab = ref('chapters'); // 'design' | 'chapters' | 'recommendations'
const activeChapterKey = ref('executive_summary');
const sectionInstruction = ref('');

const showLivePdf = ref(false);
const livePdfTs = ref(Date.now());

const coverFile = ref(null);
const borderFile = ref(null);

const chapterMeta = [
    { key: 'kata_pengantar', label: 'Kata Pengantar' },
    { key: 'executive_summary', label: 'Executive Summary' },
    { key: 'bab1_pendahuluan', label: 'BAB I · Pendahuluan' },
    { key: 'bab2_gambaran_umum', label: 'BAB II · Gambaran Umum Program' },
    { key: 'bab3_capaian_kinerja', label: 'BAB III · Analisis Capaian Kinerja (13 Bidang)' },
    { key: 'bab4_realisasi_anggaran', label: 'BAB IV · Realisasi & Serapan Anggaran' },
    { key: 'bab5_rekapitulasi', label: 'BAB V · Rekapitulasi Terintegrasi' },
    { key: 'bab6_permasalahan', label: 'BAB VI · Permasalahan & Temuan' },
    { key: 'bab7_kesimpulan', label: 'BAB VII · Kesimpulan' },
];

const sectionToggleLabels = [
    { key: 'show_cover', label: 'Cover Depan' },
    { key: 'show_identitas', label: 'Halaman Identitas' },
    { key: 'show_kata_pengantar', label: 'Kata Pengantar' },
    { key: 'show_exec_summary', label: 'Executive Summary' },
    { key: 'show_toc', label: 'Daftar Isi' },
    { key: 'show_bab1', label: 'BAB I Pendahuluan' },
    { key: 'show_bab2', label: 'BAB II Gambaran Umum' },
    { key: 'show_bab3', label: 'BAB III Capaian Kinerja (13 Bidang)' },
    { key: 'show_bab4', label: 'BAB IV Realisasi Anggaran' },
    { key: 'show_bab5', label: 'BAB V Rekapitulasi' },
    { key: 'show_bab6', label: 'BAB VI Permasalahan' },
    { key: 'show_bab7', label: 'BAB VII Kesimpulan & Rekomendasi' },
    { key: 'show_lampiran', label: 'Lampiran Sumber Data' },
];

const form = reactive({
    judul: 'LAPORAN MONITORING DAN EVALUASI',
    subjudul: 'Evaluasi Capaian Kinerja, Pelaksanaan Program, dan Realisasi Anggaran',
    instansi: 'KWARTIR DAERAH GERAKAN PRAMUKA JAWA BARAT',
    nomor_dokumen: '',
    kota: 'Bandung',
    tanggal_terbit: '',
    penandatangan_nama: '',
    penandatangan_jabatan: 'Ketua Kwartir Daerah Gerakan Pramuka Jawa Barat',
    primary_color: '#1B4332',
    accent_color: '#C59B27',
    kata_pengantar: '',
    executive_summary: '',
    bab1_pendahuluan: '',
    bab2_gambaran_umum: '',
    bab3_capaian_kinerja: '',
    bab4_realisasi_anggaran: '',
    bab5_rekapitulasi: '',
    bab6_permasalahan: '',
    bab7_kesimpulan: '',
    rekomendasi_items: [],
    sections_config: {},
});

const statusBadges = {
    draft: 'bg-amber-50 text-amber-800 border-amber-200',
    reviewed: 'bg-purple-50 text-purple-800 border-purple-200',
    approved: 'bg-emerald-50 text-emerald-700 border-emerald-200',
};

const activeChapterInfo = computed(() => chapterMeta.find((c) => c.key === activeChapterKey.value) || chapterMeta[0]);

function formatRupiah(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

function selectReport(rep) {
    selectedReport.value = rep;
    if (!rep) return;
    form.judul = rep.judul || 'LAPORAN MONITORING DAN EVALUASI';
    form.subjudul = rep.subjudul || '';
    form.instansi = rep.instansi || 'KWARTIR DAERAH GERAKAN PRAMUKA JAWA BARAT';
    form.nomor_dokumen = rep.nomor_dokumen || '';
    form.kota = rep.kota || 'Bandung';
    form.tanggal_terbit = rep.tanggal_terbit || '';
    form.penandatangan_nama = rep.penandatangan_nama || '';
    form.penandatangan_jabatan = rep.penandatangan_jabatan || 'Ketua Kwartir Daerah Gerakan Pramuka Jawa Barat';
    form.primary_color = rep.primary_color || '#1B4332';
    form.accent_color = rep.accent_color || '#C59B27';
    form.kata_pengantar = rep.kata_pengantar || '';
    form.executive_summary = rep.executive_summary || '';
    form.bab1_pendahuluan = rep.bab1_pendahuluan || '';
    form.bab2_gambaran_umum = rep.bab2_gambaran_umum || '';
    form.bab3_capaian_kinerja = rep.bab3_capaian_kinerja || '';
    form.bab4_realisasi_anggaran = rep.bab4_realisasi_anggaran || '';
    form.bab5_rekapitulasi = rep.bab5_rekapitulasi || '';
    form.bab6_permasalahan = rep.bab6_permasalahan || '';
    form.bab7_kesimpulan = rep.bab7_kesimpulan || '';
    form.rekomendasi_items = Array.isArray(rep.rekomendasi_items) ? JSON.parse(JSON.stringify(rep.rekomendasi_items)) : [];
    form.sections_config = { ...(rep.sections_config || {}) };
}

async function fetchReports() {
    loading.value = true;
    try {
        const { data } = await api.get(`${props.apiPrefix}/laporan-akhir`, {
            params: { tahun: selectedYear.value },
        });
        snapshot.value = data.snapshot || null;
        reports.value = data.reports || [];
        if (Array.isArray(data.available_years)) {
            years.value = data.available_years;
        }
        if (reports.value.length) {
            const match = selectedReport.value ? reports.value.find((r) => r.id === selectedReport.value.id) : null;
            selectReport(match || reports.value[0]);
        } else {
            selectedReport.value = null;
        }
    } catch (error) {
        toast.error('Gagal memuat Laporan Akhir', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

async function generateReport() {
    generating.value = true;
    try {
        const { data } = await api.post(`${props.apiPrefix}/laporan-akhir/generate`, {
            tahun: selectedYear.value,
            focus_note: focusNote.value || null,
        });
        toast.success('Draft AI Dibuat', data.message);
        focusNote.value = '';
        await fetchReports();
        if (data.data) selectReport(data.data);
    } catch (error) {
        toast.error('Gagal membuat draft', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        generating.value = false;
    }
}

async function saveChanges(nextStatus = null) {
    if (!selectedReport.value) return;
    saving.value = true;
    try {
        const payload = {
            ...form,
            status: nextStatus || (selectedReport.value.status === 'approved' ? undefined : 'reviewed'),
        };
        const { data } = await api.put(`${props.apiPrefix}/laporan-akhir/${selectedReport.value.id}`, payload);
        toast.success('Perubahan Disimpan', data.message);
        await fetchReports();
    } catch (error) {
        toast.error('Gagal menyimpan', error.response?.data?.message || 'Periksa kembali isian Anda.');
    } finally {
        saving.value = false;
    }
}

async function regenerateActiveChapter() {
    if (!selectedReport.value) return;
    regeneratingKey.value = activeChapterKey.value;
    try {
        const { data } = await api.post(`${props.apiPrefix}/laporan-akhir/${selectedReport.value.id}/regenerate-section`, {
            section_key: activeChapterKey.value,
            instruction: sectionInstruction.value || null,
        });
        form[activeChapterKey.value] = data.content;
        sectionInstruction.value = '';
        toast.success('Bab Diperbarui AI', data.message);
        await fetchReports();
    } catch (error) {
        toast.error('Gagal regenerate bab', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        regeneratingKey.value = '';
    }
}

async function uploadCustomAssets(removeCover = false, removeBorder = false) {
    if (!selectedReport.value) return;
    uploadingAssets.value = true;
    try {
        const fd = new FormData();
        if (coverFile.value) fd.append('cover_image', coverFile.value);
        if (borderFile.value) fd.append('border_image', borderFile.value);
        if (removeCover) fd.append('remove_cover', '1');
        if (removeBorder) fd.append('remove_border', '1');

        const { data } = await api.post(`${props.apiPrefix}/laporan-akhir/${selectedReport.value.id}/assets`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        coverFile.value = null;
        borderFile.value = null;
        toast.success('Desain Cover/Border Diperbarui', data.message);
        await fetchReports();
    } catch (error) {
        toast.error('Gagal mengunggah desain', error.response?.data?.message || 'Pastikan file berformat PNG/JPG/WEBP maks 5 MB.');
    } finally {
        uploadingAssets.value = false;
    }
}

async function approveReport() {
    if (!selectedReport.value) return;
    await saveChanges();
    saving.value = true;
    try {
        const { data } = await api.post(`${props.apiPrefix}/laporan-akhir/${selectedReport.value.id}/approve`);
        toast.success('Laporan Difinalkan', data.message);
        await fetchReports();
    } catch (error) {
        toast.error('Gagal memfinalkan', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

function addRekomendasiRow() {
    form.rekomendasi_items.push({
        nomor: form.rekomendasi_items.length + 1,
        temuan: '',
        rekomendasi: '',
        tindak_lanjut: '',
        pj: '',
        prioritas: 'Sedang',
        target_waktu: '',
    });
}

function removeRekomendasiRow(idx) {
    form.rekomendasi_items.splice(idx, 1);
    form.rekomendasi_items.forEach((r, i) => {
        r.nomor = i + 1;
    });
}

function openLivePdf() {
    if (!selectedReport.value) return;
    livePdfTs.value = Date.now();
    showLivePdf.value = true;
}

function downloadPdf() {
    if (!selectedReport.value) return;
    window.open(`${props.apiPrefix}/laporan-akhir/${selectedReport.value.id}/pdf`, '_blank');
}

onMounted(fetchReports);
</script>

<template>
    <div class="space-y-5">
        <!-- Top Generator Bar -->
        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div>
                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800 mb-1.5">
                        Laporan Akhir Monev Terintegrasi (AI + Intervensi Fleksibel)
                    </span>
                    <h1 class="text-lg sm:text-xl font-bold text-slate-900">
                        Penyusunan Laporan Monitoring &amp; Evaluasi · TA {{ selectedYear }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-0.5">
                        AI menyusun draf otomatis dari data riil RENBANG (BAB I–VII, 13 Bidang, &amp; Tabel Rekomendasi 7 Kolom), lalu Anda bebas mengedit, me-regenerate per bab, mengatur bagian PDF, serta mengunggah desain Cover &amp; Border khusus.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select
                        v-model.number="selectedYear"
                        @change="fetchReports"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800"
                    >
                        <option v-for="y in years" :key="y" :value="y">TA {{ y }}</option>
                    </select>
                    <input
                        v-model="focusNote"
                        type="text"
                        placeholder="Arahan fokus AI (opsional)..."
                        class="w-56 rounded-xl border border-slate-200 px-3 py-2 text-xs"
                    />
                    <button
                        type="button"
                        @click="generateReport"
                        :disabled="generating"
                        class="rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 px-4 py-2 text-xs font-bold text-white shadow-xs transition"
                    >
                        {{ generating ? 'Menyusun Draft AI...' : '+ Generate Draft Laporan Akhir' }}
                    </button>
                </div>
            </div>

            <!-- Live Snapshot Metrics -->
            <div v-if="snapshot?.dashboard_summary" class="grid grid-cols-2 lg:grid-cols-5 gap-3 text-xs pt-2 border-t border-slate-100">
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <span class="text-slate-500 block">Program / Kegiatan</span>
                    <strong class="text-sm text-slate-900">{{ snapshot.dashboard_summary.total_program }} / {{ snapshot.dashboard_summary.total_kegiatan }}</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <span class="text-slate-500 block">Total Pagu NPHD</span>
                    <strong class="text-sm text-slate-900 tabular-nums">{{ formatRupiah(snapshot.dashboard_summary.total_pagu) }}</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <span class="text-slate-500 block">Serapan Anggaran</span>
                    <strong class="text-sm text-purple-700 tabular-nums">{{ snapshot.dashboard_summary.serapan_persen }}%</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <span class="text-slate-500 block">Capaian Kinerja Fisik</span>
                    <strong class="text-sm text-emerald-700 tabular-nums">{{ snapshot.dashboard_summary.capaian_kinerja_persen }}%</strong>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-100 p-3">
                    <span class="text-slate-500 block">Terlaksana / Kendala</span>
                    <strong class="text-sm text-slate-900">{{ snapshot.dashboard_summary.kegiatan_terlaksana }} giat / {{ snapshot.dashboard_summary.kegiatan_dengan_kendala }} isu</strong>
                </div>
            </div>
        </div>

        <!-- Workspace Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <!-- Left: Draft History -->
            <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs space-y-3 h-fit">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Versi Laporan ({{ reports.length }})
                </h2>
                <div v-if="reports.length" class="space-y-2">
                    <button
                        v-for="rep in reports"
                        :key="rep.id"
                        type="button"
                        @click="selectReport(rep)"
                        class="w-full text-left rounded-xl border p-3 transition"
                        :class="selectedReport?.id === rep.id ? 'border-emerald-600 bg-emerald-50/50' : 'border-slate-200 hover:bg-slate-50'"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-900 truncate">#{{ rep.id }} · TA {{ rep.tahun }}</span>
                            <span class="rounded-full border px-2 py-0.5 text-[10px] font-semibold uppercase" :class="statusBadges[rep.status] || statusBadges.draft">
                                {{ rep.status }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1 truncate">{{ rep.ai_provider }} · {{ rep.judul }}</p>
                    </button>
                </div>
                <p v-else class="text-xs text-slate-500 py-6 text-center">
                    Belum ada Laporan Akhir untuk TA {{ selectedYear }}. Klik <strong>Generate Draft Laporan Akhir</strong> untuk memulai.
                </p>
            </div>

            <!-- Right: Flexible Editor -->
            <div v-if="selectedReport" class="lg:col-span-9 bg-white rounded-2xl border border-slate-200 p-5 shadow-2xs space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">{{ form.judul }} · TA {{ selectedReport.tahun }}</h3>
                        <p class="text-xs text-slate-500">
                            Status: <strong class="uppercase">{{ selectedReport.status }}</strong>
                            <span v-if="selectedReport.approver"> · Difinalkan oleh {{ selectedReport.approver.name }}</span>
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="openLivePdf" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-100">
                            Live PDF
                        </button>
                        <button type="button" @click="downloadPdf" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-slate-50">
                            Download PDF
                        </button>
                        <button type="button" @click="saveChanges()" :disabled="saving" class="rounded-xl border border-purple-200 bg-purple-50 px-3.5 py-2 text-xs font-semibold text-purple-800 hover:bg-purple-100 disabled:opacity-60">
                            {{ saving ? 'Menyimpan...' : 'Simpan Perubahan' }}
                        </button>
                        <button type="button" @click="approveReport" :disabled="saving" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60">
                            Finalkan (Approved)
                        </button>
                    </div>
                </div>

                <!-- Editor Sub-Tabs -->
                <div class="flex flex-wrap gap-2 border-b border-slate-100 pb-3">
                    <button
                        v-for="t in [
                            { id: 'chapters', label: '1. Editor Bab I–VII & AI per Bab' },
                            { id: 'recommendations', label: '2. Rekomendasi (7 Kolom) & Struktur' },
                            { id: 'design', label: '3. Identitas, Warna, Cover & Border' },
                        ]"
                        :key="t.id"
                        type="button"
                        @click="editorTab = t.id"
                        class="rounded-xl px-3.5 py-2 text-xs font-semibold transition"
                        :class="editorTab === t.id ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                    >
                        {{ t.label }}
                    </button>
                </div>

                <!-- SUB-TAB 1: CHAPTER EDITOR + AI PER BAB -->
                <div v-if="editorTab === 'chapters'" class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-4 space-y-1.5">
                        <button
                            v-for="ch in chapterMeta"
                            :key="ch.key"
                            type="button"
                            @click="activeChapterKey = ch.key"
                            class="w-full text-left rounded-xl border px-3 py-2 text-xs font-semibold transition"
                            :class="activeChapterKey === ch.key ? 'border-emerald-600 bg-emerald-50 text-emerald-900' : 'border-slate-100 bg-slate-50/50 text-slate-700 hover:bg-slate-50'"
                        >
                            {{ ch.label }}
                        </button>
                    </div>

                    <div class="md:col-span-8 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <label class="text-xs font-bold text-slate-900">{{ activeChapterInfo.label }}</label>
                            <div class="flex items-center gap-2">
                                <input
                                    v-model="sectionInstruction"
                                    type="text"
                                    placeholder="Instruksi AI khusus bab ini..."
                                    class="w-48 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs"
                                />
                                <button
                                    type="button"
                                    @click="regenerateActiveChapter"
                                    :disabled="Boolean(regeneratingKey)"
                                    class="rounded-lg bg-purple-700 hover:bg-purple-800 disabled:opacity-60 px-3 py-1.5 text-[11px] font-semibold text-white"
                                >
                                    {{ regeneratingKey === activeChapterKey ? 'Memproses...' : 'Regenerate AI Bab Ini' }}
                                </button>
                            </div>
                        </div>
                        <textarea
                            v-model="form[activeChapterKey]"
                            rows="14"
                            class="w-full rounded-xl border border-slate-200 p-3 text-xs leading-relaxed text-slate-800 focus:border-emerald-600 focus:outline-none"
                        />
                    </div>
                </div>

                <!-- SUB-TAB 2: 7-COLUMN RECOMMENDATIONS & SECTION TOGGLES -->
                <div v-else-if="editorTab === 'recommendations'" class="space-y-5">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Tabel Rekomendasi Tindak Lanjut (7 Kolom)</h4>
                            <button type="button" @click="addRekomendasiRow" class="rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">
                                + Tambah Baris
                            </button>
                        </div>

                        <div v-for="(rec, idx) in form.rekomendasi_items" :key="idx" class="rounded-xl border border-slate-200 p-3.5 space-y-2.5 bg-slate-50/50">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-900">Rekomendasi #{{ idx + 1 }}</span>
                                <button type="button" @click="removeRekomendasiRow(idx)" class="text-[11px] font-semibold text-rose-600 hover:underline">Hapus</button>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Temuan</label>
                                    <input v-model="rec.temuan" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Rekomendasi</label>
                                    <input v-model="rec.rekomendasi" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tindak Lanjut</label>
                                    <input v-model="rec.tindak_lanjut" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Penanggung Jawab</label>
                                    <input v-model="rec.pj" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5" />
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Prioritas</label>
                                    <select v-model="rec.prioritas" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5">
                                        <option value="Tinggi">Tinggi</option>
                                        <option value="Sedang">Sedang</option>
                                        <option value="Strategis">Strategis</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Target Waktu</label>
                                    <input v-model="rec.target_waktu" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 space-y-2.5">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Pengaturan Fleksibel Bagian yang Ditampilkan di PDF</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            <label v-for="st in sectionToggleLabels" :key="st.key" class="flex items-center gap-2 rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-700 cursor-pointer hover:bg-slate-50">
                                <input v-model="form.sections_config[st.key]" type="checkbox" class="rounded border-slate-300 text-emerald-700" />
                                <span>{{ st.label }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- SUB-TAB 3: IDENTITAS, WARNA, COVER & BORDER -->
                <div v-else-if="editorTab === 'design'" class="space-y-5 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Judul Dokumen</label>
                            <input v-model="form.judul" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Subjudul</label>
                            <input v-model="form.subjudul" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Instansi</label>
                            <input v-model="form.instansi" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nomor Dokumen (Opsional)</label>
                            <input v-model="form.nomor_dokumen" type="text" placeholder="Belum Tersedia" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kota Terbit</label>
                            <input v-model="form.kota" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tanggal Terbit</label>
                            <input v-model="form.tanggal_terbit" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Penandatangan</label>
                            <input v-model="form.penandatangan_nama" type="text" placeholder="Nama Ketua / Penandatangan..." class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Jabatan Penandatangan</label>
                            <input v-model="form.penandatangan_jabatan" type="text" class="w-full rounded-xl border border-slate-200 px-3 py-2" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Warna Utama (Default Hijau Tua #1B4332)</label>
                            <input v-model="form.primary_color" type="color" class="h-9 w-24 rounded-lg border border-slate-200" />
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Warna Aksen (Default Emas #C59B27)</label>
                            <input v-model="form.accent_color" type="color" class="h-9 w-24 rounded-lg border border-slate-200" />
                        </div>
                    </div>

                    <!-- Custom Cover & Border Upload -->
                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-3">
                        <div>
                            <h4 class="text-xs font-bold text-slate-900">Desain Cover &amp; Border Khusus (Siap Unggah)</h4>
                            <p class="text-[11px] text-slate-600">Unggah gambar desain Cover depan dan/atau Border bingkai halaman (PNG/JPG/WEBP). Gambar akan otomatis diterapkan pada PDF Laporan Akhir.</p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-xl bg-white border border-slate-200 p-3 space-y-2">
                                <label class="block font-semibold text-slate-700">Gambar Cover Depan</label>
                                <input type="file" accept=".png,.jpg,.jpeg,.webp" @change="(e) => coverFile = e.target.files?.[0] || null" class="w-full text-[11px]" />
                                <div v-if="selectedReport.cover_image_url" class="flex items-center justify-between pt-1">
                                    <a :href="selectedReport.cover_image_url" target="_blank" class="text-emerald-700 font-semibold hover:underline">Lihat Cover Aktif</a>
                                    <button type="button" @click="uploadCustomAssets(true, false)" class="text-rose-600 font-semibold hover:underline">Hapus Cover</button>
                                </div>
                            </div>
                            <div class="rounded-xl bg-white border border-slate-200 p-3 space-y-2">
                                <label class="block font-semibold text-slate-700">Gambar Border / Bingkai Halaman</label>
                                <input type="file" accept=".png,.jpg,.jpeg,.webp" @change="(e) => borderFile = e.target.files?.[0] || null" class="w-full text-[11px]" />
                                <div v-if="selectedReport.border_image_url" class="flex items-center justify-between pt-1">
                                    <a :href="selectedReport.border_image_url" target="_blank" class="text-emerald-700 font-semibold hover:underline">Lihat Border Aktif</a>
                                    <button type="button" @click="uploadCustomAssets(false, true)" class="text-rose-600 font-semibold hover:underline">Hapus Border</button>
                                </div>
                            </div>
                        </div>
                        <button
                            type="button"
                            :disabled="uploadingAssets || (!coverFile && !borderFile)"
                            @click="uploadCustomAssets(false, false)"
                            class="rounded-xl bg-emerald-700 hover:bg-emerald-800 disabled:opacity-50 px-4 py-2 text-xs font-semibold text-white"
                        >
                            {{ uploadingAssets ? 'Mengunggah...' : 'Unggah & Terapkan Cover / Border' }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live PDF Modal -->
        <Teleport to="body">
            <div v-if="showLivePdf && selectedReport" class="fixed inset-0 z-[110] flex items-center justify-center p-4">
                <div @click="showLivePdf = false" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-5xl h-[90vh] bg-white rounded-2xl shadow-2xl flex flex-col overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-900">Pratinjau PDF · {{ selectedReport.judul }} (TA {{ selectedReport.tahun }})</span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="downloadPdf" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white">Download PDF</button>
                            <button type="button" @click="showLivePdf = false" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Tutup</button>
                        </div>
                    </div>
                    <iframe :src="`${props.apiPrefix}/laporan-akhir/${selectedReport.id}/pdf?inline=1&t=${livePdfTs}`" class="w-full flex-1 border-0" />
                </div>
            </div>
        </Teleport>
    </div>
</template>
