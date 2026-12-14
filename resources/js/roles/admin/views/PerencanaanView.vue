<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const perencanaan = ref(null);
const selectedYear = ref(2026);
const selectedBidang = ref('all');
const years = ref([2025, 2026, 2027, 2028, 2029, 2030]);
const activeTab = ref('program');
const roadmapMode = ref('renstra'); // 'renstra' | 'tahunan'
const selectedProgram = ref(null);
const loading = ref(true);
const saving = ref(false);
const excelInput = ref(null);

const programModalOpen = ref(false);
const kegiatanModalOpen = ref(false);
const editingProgramId = ref(null);
const editingKegiatanId = ref(null);
const deleteTarget = ref(null);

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
    output: '',
    outcome: '',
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

const rekapByBidang = computed(() => {
    const groups = {};
    (perencanaan.value?.items || []).forEach((prog) => {
        const key = prog.bidang || 'Bidang';
        if (!groups[key]) {
            groups[key] = {
                bidang: key,
                program_count: 0,
                kegiatan_count: 0,
                usulan_anggaran: 0,
                bantuan_nphd: 0,
            };
        }
        groups[key].program_count += 1;
        groups[key].kegiatan_count += (prog.kegiatan_items || []).length;
        groups[key].usulan_anggaran += prog.usulan_anggaran || 0;
        groups[key].bantuan_nphd += prog.bantuan_nphd || 0;
    });
    return Object.values(groups);
});

const rekapByWilayah = computed(() => {
    const groups = {};
    allKegiatan.value.forEach((k) => {
        const key = k.wilayah && k.wilayah !== '-' ? k.wilayah : (k.lokasi && k.lokasi !== '-' ? k.lokasi : 'Belum Ditentukan');
        if (!groups[key]) {
            groups[key] = {
                wilayah: key,
                kegiatan_count: 0,
                usulan_anggaran: 0,
                bantuan_nphd: 0,
            };
        }
        groups[key].kegiatan_count += 1;
        groups[key].usulan_anggaran += k.anggaran_usulan || 0;
        groups[key].bantuan_nphd += k.bantuan_nphd || 0;
    });
    return Object.values(groups).sort((a, b) => b.bantuan_nphd - a.bantuan_nphd);
});

const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function parseMonthSpan(waktuText) {
    const raw = (waktuText || '').toLowerCase();
    const map = [
        ['jan', 0], ['feb', 1], ['mar', 2], ['apr', 3],
        ['mei', 4], ['may', 4], ['jun', 5], ['jul', 6],
        ['agu', 7], ['aug', 7], ['sep', 8], ['okt', 9],
        ['oct', 9], ['nov', 10], ['des', 11], ['dec', 11],
    ];
    if (raw.includes('sepanjang') || raw.includes('januari - desember') || raw.includes('januari–desember') || raw.includes('berkala')) {
        return { start: 0, end: 11 };
    }
    if (raw.includes('semester i') && !raw.includes('semester ii')) return { start: 0, end: 5 };
    if (raw.includes('semester ii')) return { start: 6, end: 11 };
    if (raw.includes('triwulan i') && !raw.includes('ii') && !raw.includes('iv')) return { start: 0, end: 2 };
    if (raw.includes('triwulan ii') && !raw.includes('iii')) return { start: 3, end: 5 };
    if (raw.includes('triwulan iii')) return { start: 6, end: 8 };
    if (raw.includes('triwulan iv')) return { start: 9, end: 11 };

    const found = [];
    map.forEach(([token, idx]) => {
        const pos = raw.indexOf(token);
        if (pos !== -1) found.push({ pos, idx });
    });
    found.sort((a, b) => a.pos - b.pos);
    if (found.length >= 2) {
        const start = found[0].idx;
        const end = found[found.length - 1].idx;
        return { start: Math.min(start, end), end: Math.max(start, end) };
    }
    if (found.length === 1) {
        return { start: found[0].idx, end: found[0].idx };
    }
    return { start: 0, end: 11 };
}

const annualRoadmapByBidang = computed(() => {
    const groups = {};
    (perencanaan.value?.items || []).forEach((prog) => {
        const key = prog.bidang || 'Bidang';
        if (!groups[key]) {
            groups[key] = {
                bidang: key,
                kode: prog.bidang_kode || '-',
                total_nphd: 0,
                programs: [],
            };
        }
        const spans = (prog.kegiatan_items || []).map((k) => parseMonthSpan(k.waktu));
        const progStart = spans.length ? Math.min(...spans.map((s) => s.start)) : 0;
        const progEnd = spans.length ? Math.max(...spans.map((s) => s.end)) : 11;

        groups[key].total_nphd += prog.bantuan_nphd || 0;
        groups[key].programs.push({
            ...prog,
            start: progStart,
            end: progEnd,
            kegiatans_timeline: (prog.kegiatan_items || []).map((k) => ({
                ...k,
                ...parseMonthSpan(k.waktu),
            })),
        });
    });
    return Object.values(groups);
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
    editingProgramId.value = null;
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

function openEditProgramModal(prog) {
    editingProgramId.value = prog.id;
    programForm.bidang_id = prog.bidang_id;
    programForm.tahun = selectedYear.value;
    programForm.nama_program = prog.nama_rencana || '';
    programForm.penanggung_jawab = prog.penanggung_jawab || '';
    programForm.sumber_dana = prog.sumber_dana || 'NPHD / Hibah Pemerintah';
    programForm.status = prog.status || 'Direncanakan';
    programForm.latar_belakang = prog.latar_belakang || '';
    programModalOpen.value = true;
}

async function submitProgram() {
    saving.value = true;
    try {
        if (editingProgramId.value) {
            const { data } = await api.put(`/api/admin/perencanaan/program/${editingProgramId.value}`, programForm);
            toast.success('Program diperbarui', data.message);
        } else {
            const { data } = await api.post('/api/admin/perencanaan/program', programForm);
            toast.success('Program ditambahkan', data.message);
        }
        programModalOpen.value = false;
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menyimpan program', error.response?.data?.message || 'Periksa kembali input Anda.');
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
    editingKegiatanId.value = null;
    kegiatanForm.nama_kegiatan = '';
    kegiatanForm.waktu = '';
    kegiatanForm.lokasi = '';
    kegiatanForm.wilayah = '';
    kegiatanForm.peserta = '';
    kegiatanForm.output = '';
    kegiatanForm.outcome = '';
    kegiatanForm.anggaran_usulan = 0;
    kegiatanForm.bantuan_nphd = 0;
    kegiatanForm.catatan_belanja = '';
    kegiatanForm.status = 'Direncanakan';
    kegiatanModalOpen.value = true;
}

function openEditKegiatanModal(keg) {
    editingKegiatanId.value = keg.id;
    kegiatanForm.nama_kegiatan = keg.nama || '';
    kegiatanForm.waktu = keg.waktu === '-' ? '' : (keg.waktu || '');
    kegiatanForm.lokasi = keg.lokasi === '-' ? '' : (keg.lokasi || '');
    kegiatanForm.wilayah = keg.wilayah === '-' ? '' : (keg.wilayah || '');
    kegiatanForm.peserta = keg.peserta === '-' ? '' : (keg.peserta || '');
    kegiatanForm.output = keg.output === '-' ? '' : (keg.output || '');
    kegiatanForm.outcome = keg.outcome === '-' ? '' : (keg.outcome || '');
    kegiatanForm.anggaran_usulan = keg.anggaran_usulan || 0;
    kegiatanForm.bantuan_nphd = keg.bantuan_nphd || 0;
    kegiatanForm.catatan_belanja = keg.catatan === '-' ? '' : (keg.catatan || '');
    kegiatanForm.status = keg.status || 'Ditetapkan';
    kegiatanModalOpen.value = true;
}

async function submitKegiatan() {
    if (!selectedProgram.value) return;
    saving.value = true;
    try {
        if (editingKegiatanId.value) {
            const { data } = await api.put(
                `/api/admin/perencanaan/kegiatan/${editingKegiatanId.value}`,
                kegiatanForm,
            );
            toast.success('Kegiatan diperbarui', data.message);
        } else {
            const { data } = await api.post(
                `/api/admin/perencanaan/program/${selectedProgram.value.id}/kegiatan`,
                kegiatanForm,
            );
            toast.success('Belanja & Kegiatan ditambahkan', data.message);
        }
        kegiatanModalOpen.value = false;
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menyimpan kegiatan', error.response?.data?.message || 'Periksa kembali input Anda.');
    } finally {
        saving.value = false;
    }
}

function askDeleteKegiatan(keg) {
    deleteTarget.value = keg;
}

async function confirmDeleteKegiatan() {
    if (!deleteTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/admin/perencanaan/kegiatan/${deleteTarget.value.id}`);
        toast.success('Kegiatan dihapus', data.message);
        deleteTarget.value = null;
        await fetchPerencanaan(false);
    } catch (error) {
        toast.error('Gagal menghapus kegiatan', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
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
                            type="button"
                            @click="openEditProgramModal(selectedProgram)"
                            class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                        >
                            Ubah Identitas Program
                        </button>
                        <button
                            v-if="selectedProgram.status === 'Direncanakan'"
                            type="button"
                            @click="tetapkanProgram(selectedProgram)"
                            :disabled="saving"
                            class="rounded-xl bg-purple-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-800 disabled:opacity-60 transition"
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
                                    @click="openEditKegiatanModal(keg)"
                                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50 transition"
                                >
                                    Ubah Kegiatan
                                </button>
                                <button
                                    type="button"
                                    @click="askDeleteKegiatan(keg)"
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
                <button
                    type="button"
                    @click="activeTab = 'rekap'"
                    :class="activeTab === 'rekap' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100'"
                    class="rounded-lg px-4 py-2 text-xs sm:text-sm font-semibold transition"
                >
                    Tabel Rekap &amp; Statistik
                </button>
            </div>

            <!-- TAB 5: TABEL REKAP & STATISTIK -->
            <div v-if="activeTab === 'rekap'" class="space-y-6">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-900">Statistik per Bidang ({{ rekapByBidang.length }})</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Rekapitulasi jumlah program, kegiatan, usulan, dan NPHD per bidang.</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                        <th class="py-3 px-6">Bidang</th>
                                        <th class="py-3 px-3 text-center">Program</th>
                                        <th class="py-3 px-3 text-center">Kegiatan</th>
                                        <th class="py-3 px-4 text-right">Usulan</th>
                                        <th class="py-3 px-6 text-right">NPHD</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    <tr v-for="b in rekapByBidang" :key="b.bidang" class="hover:bg-slate-50/70">
                                        <td class="py-3 px-6 font-semibold text-slate-900">{{ b.bidang }}</td>
                                        <td class="py-3 px-3 text-center tabular-nums">{{ b.program_count }}</td>
                                        <td class="py-3 px-3 text-center tabular-nums">{{ b.kegiatan_count }}</td>
                                        <td class="py-3 px-4 text-right tabular-nums whitespace-nowrap text-slate-700">{{ formatRupiah(b.usulan_anggaran) }}</td>
                                        <td class="py-3 px-6 text-right tabular-nums whitespace-nowrap font-bold text-purple-700">{{ formatRupiah(b.bantuan_nphd) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-900">Statistik per Kwarcab / Wilayah ({{ rekapByWilayah.length }})</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Sebaran kegiatan dan anggaran NPHD berdasarkan Kabupaten/Kota.</p>
                        </div>
                        <div class="overflow-x-auto max-h-[380px]">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                        <th class="py-3 px-6">Kwarcab / Wilayah</th>
                                        <th class="py-3 px-3 text-center">Kegiatan</th>
                                        <th class="py-3 px-4 text-right">Usulan</th>
                                        <th class="py-3 px-6 text-right">NPHD</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-xs">
                                    <tr v-for="w in rekapByWilayah" :key="w.wilayah" class="hover:bg-slate-50/70">
                                        <td class="py-3 px-6 font-semibold text-slate-900">{{ w.wilayah }}</td>
                                        <td class="py-3 px-3 text-center tabular-nums">{{ w.kegiatan_count }}</td>
                                        <td class="py-3 px-4 text-right tabular-nums whitespace-nowrap text-slate-700">{{ formatRupiah(w.usulan_anggaran) }}</td>
                                        <td class="py-3 px-6 text-right tabular-nums whitespace-nowrap font-bold text-purple-700">{{ formatRupiah(w.bantuan_nphd) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100">
                        <h2 class="text-base font-bold text-slate-900">Tabel Rekapitulasi Perencanaan Lengkap ({{ selectedYear }})</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Bidang, Kwarcab/Wilayah, Program, Kegiatan, Pelaksanaan, Anggaran, Output, dan Outcome.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                    <th class="py-3 px-4">Bidang</th>
                                    <th class="py-3 px-4">Kwarcab / Wilayah</th>
                                    <th class="py-3 px-4">Program &amp; Kegiatan</th>
                                    <th class="py-3 px-4">Waktu, Tempat &amp; Peserta</th>
                                    <th class="py-3 px-4 text-right">Usulan &amp; NPHD</th>
                                    <th class="py-3 px-4">Output</th>
                                    <th class="py-3 px-4">Outcome</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <tr v-for="(k, idx) in allKegiatan" :key="`rekap-${idx}`" class="hover:bg-slate-50/70 align-top">
                                    <td class="py-3.5 px-4 font-semibold text-slate-800">{{ k.bidang }}</td>
                                    <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">{{ k.wilayah || '-' }}</td>
                                    <td class="py-3.5 px-4">
                                        <span class="text-[11px] text-slate-500 block">{{ k.program_nama }}</span>
                                        <span class="font-semibold text-slate-900">{{ k.nama }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-600">
                                        <span class="font-medium text-slate-800 block">{{ k.waktu }}</span>
                                        <span class="block">{{ k.lokasi }}</span>
                                        <span class="text-[11px] text-slate-500">Peserta: {{ k.peserta }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap">
                                        <span class="block text-slate-600">Usulan: {{ formatRupiah(k.anggaran_usulan) }}</span>
                                        <span class="block font-bold text-purple-700">NPHD: {{ formatRupiah(k.bantuan_nphd) }}</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-slate-700 min-w-[160px]">{{ k.output || '-' }}</td>
                                    <td class="py-3.5 px-4 text-slate-700 min-w-[160px]">{{ k.outcome || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 1: PERENCANAAN PROGRAM (URUTAN: BIDANG - PJ - PROGRAM - KEGIATAN - STATUS) -->
            <div v-else-if="activeTab === 'program'" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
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
                            class="rounded-xl border border-purple-200 bg-purple-50 px-3 py-2 text-xs font-semibold text-purple-800 hover:bg-purple-100 disabled:opacity-60 transition"
                        >
                            Import Excel
                        </button>
                        <button
                            type="button"
                            @click="exportExcel('filtered')"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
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
                            class="rounded-xl bg-purple-700 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-800 transition"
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
                            <tr
                                v-for="item in perencanaan.items"
                                :key="item.kode"
                                @click="openProgramDetail(item)"
                                class="hover:bg-purple-50/40 transition align-top cursor-pointer group"
                            >
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <p class="font-semibold text-slate-900">{{ item.bidang }}</p>
                                    <p class="text-xs text-slate-400 mt-0.5">{{ item.periode }}</p>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700 max-w-[210px] leading-relaxed">
                                    {{ item.penanggung_jawab }}
                                </td>
                                <td class="py-4 px-4 max-w-md">
                                    <p class="font-semibold text-slate-900 group-hover:text-purple-700 transition leading-snug">
                                        {{ item.nama_rencana }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">
                                        {{ item.latar_belakang }}
                                    </p>
                                    <p class="text-[11px] font-semibold text-purple-700 mt-1.5 tabular-nums">
                                        NPHD: {{ formatRupiah(item.bantuan_nphd) }}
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
                                        @click.stop="openProgramDetail(item)"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 text-white px-3.5 py-2 text-xs font-semibold hover:bg-purple-700 transition shadow-2xs"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        <span>Lihat Detail</span>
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

            <!-- TAB 4: ROADMAP MANAGEMENT & STUDIO -->
            <div v-else class="space-y-5">
                <!-- Executive Roadmap Hero Banner -->
                <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-slate-900 to-purple-950 text-white p-5 sm:p-7 shadow-sm space-y-5">
                    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <p class="text-[11px] font-bold uppercase tracking-widest text-purple-200">
                                Roadmap Studio · {{ perencanaan?.active_periode?.nama || 'Masa Bakti 2025–2030' }}
                            </p>
                            <h2 class="text-xl sm:text-2xl font-bold leading-snug">
                                “{{ perencanaan?.active_periode?.renstra?.visi || 'Pancawaluya Ngajati Diri, Pramuka Jabar Istimewa' }}”
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-300">
                                {{ perencanaan?.active_periode?.renstra?.tagline || 'Cageur • Bageur • Bener • Pinter • Singer' }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <div class="inline-flex rounded-xl bg-white/10 border border-white/15 p-1">
                                <button
                                    type="button"
                                    @click="roadmapMode = 'renstra'"
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                                        roadmapMode === 'renstra' ? 'bg-purple-700 text-white shadow-2xs' : 'text-slate-200 hover:text-white',
                                    ]"
                                >
                                    Standar Renstra (2025–2030)
                                </button>
                                <button
                                    type="button"
                                    @click="roadmapMode = 'tahunan'"
                                    :class="[
                                        'rounded-lg px-3 py-1.5 text-xs font-semibold transition',
                                        roadmapMode === 'tahunan' ? 'bg-purple-700 text-white shadow-2xs' : 'text-slate-200 hover:text-white',
                                    ]"
                                >
                                    Roadmap Per Tahun ({{ selectedYear }})
                                </button>
                            </div>

                            <button
                                type="button"
                                @click="printRoadmapPdf"
                                class="rounded-xl bg-white text-slate-900 px-3.5 py-2 text-xs font-semibold hover:bg-slate-100 transition"
                            >
                                Cetak PDF
                            </button>
                        </div>
                    </div>

                    <!-- 4 Pilar Strategi Chips -->
                    <div v-if="perencanaan?.active_periode?.renstra?.pilar_strategi?.length" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-2 border-t border-white/10">
                        <div
                            v-for="pilar in perencanaan.active_periode.renstra.pilar_strategi"
                            :key="pilar.nomor"
                            class="rounded-xl bg-white/10 border border-white/10 px-3.5 py-2.5"
                        >
                            <p class="text-[10px] font-bold uppercase tracking-wider text-purple-200">Pilar {{ pilar.nomor }}</p>
                            <p class="text-xs font-bold text-white mt-0.5">{{ pilar.judul }}</p>
                        </div>
                    </div>
                </div>

                <!-- MODE 1: STANDAR RENSTRA (2025-2030) -->
                <template v-if="roadmapMode === 'renstra'">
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
                            <p class="text-2xl font-bold text-purple-700 mt-1.5 tabular-nums">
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

                    <!-- 4 Fase Penahapan Visual Timeline (2025-2030) -->
                    <div v-if="perencanaan?.active_periode?.renstra?.roadmap_data?.penahapan?.length" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-5">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Arsitektur Penahapan Roadmap (2025–2030)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Alur bertahap 4 fase dari fondasi organisasi hingga evaluasi akhir masa bakti.</p>
                        </div>
                        <div class="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div
                                v-for="(fase, idx) in perencanaan.active_periode.renstra.roadmap_data.penahapan"
                                :key="fase.fase"
                                class="relative rounded-2xl border border-slate-200/90 p-4 bg-slate-50/60 hover:border-purple-300 transition space-y-2.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 text-white px-2.5 py-1 text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-purple-400" />
                                        {{ fase.periode }}
                                    </span>
                                    <span class="text-[11px] font-bold text-purple-700">Tahap {{ idx + 1 }}</span>
                                </div>
                                <p class="text-sm font-bold text-slate-900">{{ fase.fase }}</p>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ fase.fokus }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- 5 Sasaran Strategis & IKU -->
                    <div v-if="perencanaan?.active_periode?.renstra?.sasaran_strategis?.length" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs space-y-4">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Matriks Sasaran Strategis &amp; Indikator Kinerja Utama (IKU)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Acuan capaian strategis Renstra 2025–2030.</p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            <div
                                v-for="ss in perencanaan.active_periode.renstra.sasaran_strategis"
                                :key="ss.kode"
                                class="rounded-xl border border-slate-200/80 p-4 space-y-2 bg-slate-50/40"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-md bg-purple-700 text-white px-2 py-0.5 text-[10px] font-bold">{{ ss.kode }}</span>
                                    <span class="text-[10px] font-semibold text-slate-500 truncate">{{ ss.pilar }}</span>
                                </div>
                                <p class="text-sm font-bold text-slate-900">{{ ss.judul }}</p>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ ss.deskripsi }}</p>
                                <div class="pt-2 border-t border-slate-200/70 text-[11px]">
                                    <span class="font-semibold text-purple-700">IKU:</span>
                                    <span class="text-slate-700 ml-1">{{ ss.iku }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Matriks Program Prioritas 2027 & Agenda Kwarnas -->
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
                </template>

                <!-- MODE 2: ROADMAP PER TAHUN (TIMELINE RENJA / NPHD) -->
                <template v-else>
                    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">
                                    Timeline Roadmap Pelaksanaan Tahun {{ selectedYear }}
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Jadwal bulanan (Jan–Des) seluruh program &amp; kegiatan NPHD per Bidang pada Renja {{ selectedYear }}.
                                </p>
                            </div>
                            <span class="rounded-lg bg-purple-50 border border-purple-200 px-3 py-1.5 text-xs font-bold text-purple-800 self-start sm:self-auto">
                                {{ perencanaan?.summary?.total_rencana || 0 }} Program · {{ perencanaan?.summary?.total_kegiatan || 0 }} Kegiatan
                            </span>
                        </div>

                        <div v-if="annualRoadmapByBidang.length" class="divide-y divide-slate-100">
                            <div v-for="group in annualRoadmapByBidang" :key="group.kode" class="p-5 sm:p-6 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <span class="rounded-md bg-slate-900 text-white px-2 py-0.5 text-[10px] font-bold">{{ group.kode }}</span>
                                        <h4 class="text-sm font-bold text-slate-900">{{ group.bidang }}</h4>
                                    </div>
                                    <span class="text-xs font-semibold text-purple-700 tabular-nums">
                                        Alokasi NPHD: {{ formatRupiah(group.total_nphd) }}
                                    </span>
                                </div>

                                <div class="overflow-x-auto">
                                    <div class="min-w-[720px] space-y-2">
                                        <!-- Month Header -->
                                        <div class="grid grid-cols-12 gap-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400 pl-[240px]">
                                            <div v-for="m in monthsShort" :key="m" class="text-center">{{ m }}</div>
                                        </div>

                                        <!-- Program & Kegiatan Gantt Rows -->
                                        <div v-for="prog in group.programs" :key="prog.id" class="space-y-1.5 rounded-xl bg-slate-50/70 border border-slate-100 p-3">
                                            <div class="flex items-center gap-3">
                                                <div class="w-[228px] shrink-0 pr-2">
                                                    <p class="text-xs font-bold text-slate-900 line-clamp-1" :title="prog.nama_rencana">{{ prog.nama_rencana }}</p>
                                                    <p class="text-[11px] text-purple-700 font-medium tabular-nums">{{ formatRupiah(prog.bantuan_nphd) }}</p>
                                                </div>
                                                <div class="flex-1 grid grid-cols-12 gap-1 items-center">
                                                    <div
                                                        v-for="(_, mIdx) in monthsShort"
                                                        :key="mIdx"
                                                        class="h-5 rounded"
                                                        :class="mIdx >= prog.start && mIdx <= prog.end ? 'bg-slate-900' : 'bg-slate-200/50'"
                                                    />
                                                </div>
                                            </div>

                                            <div v-for="keg in prog.kegiatans_timeline" :key="keg.id" class="flex items-center gap-3 pl-2">
                                                <div class="w-[220px] shrink-0 pr-2">
                                                    <p class="text-[11px] text-slate-700 line-clamp-1" :title="keg.nama">• {{ keg.nama }}</p>
                                                    <p class="text-[10px] text-slate-400">{{ keg.waktu }} · {{ formatRupiah(keg.bantuan_nphd) }}</p>
                                                </div>
                                                <div class="flex-1 grid grid-cols-12 gap-1 items-center">
                                                    <div
                                                        v-for="(_, mIdx) in monthsShort"
                                                        :key="mIdx"
                                                        class="h-3 rounded-sm"
                                                        :class="mIdx >= keg.start && mIdx <= keg.end ? 'bg-purple-600' : 'bg-slate-200/40'"
                                                    />
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="p-8 text-center space-y-2">
                            <p class="text-sm font-semibold text-slate-700">Belum ada program terdaftar pada Renja {{ selectedYear }}.</p>
                            <p class="text-xs text-slate-500">Pilih tahun <strong>Renja 2026</strong> di filter atas untuk melihat timeline NPHD TA 2026, atau tambahkan program baru.</p>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- MODAL TAMBAH PROGRAM NPHD / HIBAH -->
        <Teleport to="body">
            <div v-if="programModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (programModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-lg rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-base font-bold text-slate-900">
                            {{ editingProgramId ? 'Ubah Identitas Program Kerja' : 'Tambah Program Kerja (NPHD / Hibah)' }}
                        </h3>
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
                        <h3 class="text-base font-bold text-slate-900">
                            {{ editingKegiatanId ? 'Ubah Kegiatan & Belanja NPHD' : 'Tambah Kegiatan & Belanja NPHD' }}
                        </h3>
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
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Output</label>
                                <textarea v-model="kegiatanForm.output" rows="2" placeholder="Keluaran langsung kegiatan..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Outcome</label>
                                <textarea v-model="kegiatanForm.outcome" rows="2" placeholder="Dampak / hasil jangka menengah..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm" />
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

        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Kegiatan"
            :message="`Apakah Anda yakin ingin menghapus kegiatan '${deleteTarget?.nama}'? Anggaran program akan dihitung ulang otomatis.`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDeleteKegiatan"
            @cancel="deleteTarget = null"
        />
    </AdminLayout>
</template>
