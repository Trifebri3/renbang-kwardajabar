<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import RoleLayout from '@/components/RoleLayout.vue';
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
                        <div class="px-6 py-4 bg-slate-50/80 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <span class="text-[11px] font-mono text-slate-500">{{ prog.kode }}</span>
                                <h2 class="text-base font-bold text-slate-900">{{ prog.nama_program }}</h2>
                                <p class="text-xs text-slate-500 mt-0.5">PJ: {{ prog.penanggung_jawab }}</p>
                            </div>
                            <div class="text-xs text-right tabular-nums">
                                <span class="text-slate-500 block">Serapan / Pagu Program</span>
                                <strong class="text-purple-700">{{ formatRupiah(prog.realisasi_serap) }}</strong>
                                <span class="text-slate-400 mx-1">/</span>
                                <strong class="text-slate-900">{{ formatRupiah(prog.bantuan_nphd) }}</strong>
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
                                            <button
                                                type="button"
                                                @click="openModal(prog, k)"
                                                class="rounded-xl bg-slate-900 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-slate-800"
                                            >
                                                Isi Laporan
                                            </button>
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
        </Teleport>
    </RoleLayout>
</template>
