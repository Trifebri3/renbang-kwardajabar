<script setup>
import { onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import api from '@/lib/axios';
import { getRoleDashboardPath } from '@/roles';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const auth = useAuthStore();
const toast = useToastStore();

const items = ref([]);
const periodes = ref([]);
const selectedPeriodeId = ref(null);
const summary = ref({ total: 0, aktif: 0, nonaktif: 0 });
const loading = ref(true);
const saving = ref(false);
const search = ref('');
const statusFilter = ref('all');

const formModalOpen = ref(false);
const copyModalOpen = ref(false);
const copySourcePeriodeId = ref('');
const activeBidang = ref(null);
const editingId = ref(null);
const deleteTarget = ref(null);
const errors = ref({});

const bannerPreview = ref(null);
const logoPreview = ref(null);
const bannerFile = ref(null);
const logoFile = ref(null);

const form = reactive({
    kode: '',
    nama: '',
    singkatan: '',
    waka_bidang: '',
    penanggung_jawab: '',
    email: '',
    telepon: '',
    deskripsi: '',
    warna: 'teal',
    is_active: true,
    buat_akun: true,
    akun_email: '',
    akun_nama: '',
    akun_password: '',
});

const accountForm = reactive({
    email: '',
    name: '',
    password: '',
});

const subForm = reactive({
    kode: '',
    nama: '',
    deskripsi: '',
});

const memberForm = reactive({
    nama: '',
    jabatan: 'Andalan',
    sub_bidang_id: '',
    keterangan: '',
});

const colorBadges = {
    slate: 'bg-slate-900 text-white',
    teal: 'bg-purple-600 text-white',
    sky: 'bg-sky-600 text-white',
    amber: 'bg-amber-600 text-white',
    emerald: 'bg-emerald-600 text-white',
    rose: 'bg-rose-600 text-white',
};

const colorOptions = [
    { value: 'teal', label: 'Teal' },
    { value: 'slate', label: 'Slate' },
    { value: 'sky', label: 'Biru' },
    { value: 'emerald', label: 'Hijau' },
    { value: 'amber', label: 'Amber' },
    { value: 'rose', label: 'Merah' },
];

const jabatanOptions = ['Waka Bidang', 'Sekretaris', 'Andalan', 'Ex-Officio', 'Staf Sekretariat'];

async function fetchBidangs() {
    loading.value = true;
    try {
        const { data } = await api.get('/api/super-admin/bidang', {
            params: {
                periode_id: selectedPeriodeId.value || undefined,
                search: search.value,
                status: statusFilter.value,
            },
        });
        items.value = data.items || [];
        periodes.value = data.periodes || [];
        if (!selectedPeriodeId.value && data.selected_periode_id) {
            selectedPeriodeId.value = data.selected_periode_id;
        }
        summary.value = data.summary || { total: 0, aktif: 0, nonaktif: 0 };

        if (activeBidang.value) {
            const refreshed = items.value.find((b) => b.id === activeBidang.value.id);
            if (refreshed) activeBidang.value = refreshed;
        }
    } catch (error) {
        toast.error('Gagal memuat data bidang', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        loading.value = false;
    }
}

function handlePeriodeChange() {
    activeBidang.value = null;
    fetchBidangs();
}

async function handleCopyFromPeriode() {
    if (!copySourcePeriodeId.value || !selectedPeriodeId.value) return;
    saving.value = true;
    try {
        const { data } = await api.post('/api/super-admin/bidang/copy-from-periode', {
            source_periode_id: copySourcePeriodeId.value,
            target_periode_id: selectedPeriodeId.value,
        });
        toast.success('Struktur Bidang Disalin', data.message);
        copyModalOpen.value = false;
        copySourcePeriodeId.value = '';
        await fetchBidangs();
    } catch (error) {
        toast.error('Gagal menyalin bidang', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

async function refreshActiveBidang() {
    if (!activeBidang.value) return;
    try {
        const { data } = await api.get(`/api/super-admin/bidang/${activeBidang.value.id}`);
        activeBidang.value = data.data;
        const idx = items.value.findIndex((b) => b.id === data.data.id);
        if (idx !== -1) items.value[idx] = data.data;
    } catch {
        // Fallback to full refresh
        await fetchBidangs();
    }
}

function resetForm() {
    editingId.value = null;
    errors.value = {};
    form.kode = '';
    form.nama = '';
    form.singkatan = '';
    form.waka_bidang = '';
    form.penanggung_jawab = '';
    form.email = '';
    form.telepon = '';
    form.deskripsi = '';
    form.warna = 'teal';
    form.is_active = true;
    form.buat_akun = true;
    form.akun_email = '';
    form.akun_nama = '';
    form.akun_password = '';
    bannerFile.value = null;
    logoFile.value = null;
    bannerPreview.value = null;
    logoPreview.value = null;
}

function openCreateModal() {
    resetForm();
    formModalOpen.value = true;
}

function openEditModal(item) {
    editingId.value = item.id;
    errors.value = {};
    form.kode = item.kode || '';
    form.nama = item.nama || '';
    form.singkatan = item.singkatan || '';
    form.waka_bidang = item.waka_bidang || '';
    form.penanggung_jawab = item.penanggung_jawab || '';
    form.email = item.email || '';
    form.telepon = item.telepon || '';
    form.deskripsi = item.deskripsi || '';
    form.warna = item.warna || 'teal';
    form.is_active = Boolean(item.is_active);
    form.buat_akun = Boolean(item.user);
    form.akun_email = item.user?.email || item.email || '';
    form.akun_nama = item.user?.name || item.penanggung_jawab || item.nama || '';
    form.akun_password = '';
    bannerFile.value = null;
    logoFile.value = null;
    bannerPreview.value = item.banner_url || null;
    logoPreview.value = item.logo_url || null;
    formModalOpen.value = true;
}

function onBannerChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    bannerFile.value = file;
    bannerPreview.value = URL.createObjectURL(file);
}

function onLogoChange(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    logoFile.value = file;
    logoPreview.value = URL.createObjectURL(file);
}

async function handleSubmit() {
    saving.value = true;
    errors.value = {};

    const payload = new FormData();
    if (selectedPeriodeId.value && !editingId.value) {
        payload.append('periode_id', String(selectedPeriodeId.value));
    }
    payload.append('kode', form.kode);
    payload.append('nama', form.nama);
    payload.append('singkatan', form.singkatan || '');
    payload.append('waka_bidang', form.waka_bidang || '');
    payload.append('penanggung_jawab', form.penanggung_jawab || '');
    payload.append('email', form.email || '');
    payload.append('telepon', form.telepon || '');
    payload.append('deskripsi', form.deskripsi || '');
    payload.append('warna', form.warna);
    payload.append('is_active', form.is_active ? '1' : '0');
    payload.append('buat_akun', form.buat_akun ? '1' : '0');
    if (form.buat_akun) {
        payload.append('akun_email', form.akun_email || form.email || '');
        payload.append('akun_nama', form.akun_nama || form.penanggung_jawab || form.nama || '');
        if (form.akun_password) {
            payload.append('akun_password', form.akun_password);
        }
    }

    if (bannerFile.value) payload.append('banner', bannerFile.value);
    if (logoFile.value) payload.append('logo', logoFile.value);

    try {
        if (editingId.value) {
            const { data } = await api.post(`/api/super-admin/bidang/${editingId.value}`, payload, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.success('Bidang diperbarui', data.message);
            if (activeBidang.value?.id === editingId.value) {
                activeBidang.value = data.data;
            }
        } else {
            const { data } = await api.post('/api/super-admin/bidang', payload, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.success('Bidang dibuat', data.message);
        }
        formModalOpen.value = false;
        await fetchBidangs();
    } catch (error) {
        if (error.response?.status === 422 && error.response.data?.errors) {
            errors.value = error.response.data.errors;
            const firstMsg = Object.values(error.response.data.errors)[0]?.[0] || 'Periksa kembali input Anda.';
            toast.error('Validasi gagal', firstMsg);
        } else {
            toast.error('Gagal menyimpan bidang', error.response?.data?.message || 'Terjadi kesalahan.');
        }
    } finally {
        saving.value = false;
    }
}

function openDetailBidang(item) {
    activeBidang.value = item;
    accountForm.email = item.user?.email || item.email || '';
    accountForm.name = item.user?.name || item.penanggung_jawab || item.nama || '';
    accountForm.password = '';
}

async function saveBidangAccount() {
    if (!activeBidang.value) return;
    saving.value = true;
    try {
        const { data } = await api.post(`/api/super-admin/bidang/${activeBidang.value.id}/akun`, accountForm);
        toast.success('Akun Akses Disimpan', data.message);
        activeBidang.value = data.data;
        accountForm.password = '';
        await fetchBidangs();
    } catch (error) {
        const firstMsg = error.response?.data?.errors
            ? Object.values(error.response.data.errors)[0]?.[0]
            : error.response?.data?.message;
        toast.error('Gagal menyimpan akun akses', firstMsg || 'Periksa kembali email dan password.');
    } finally {
        saving.value = false;
    }
}

async function impersonateBidangUser() {
    if (!activeBidang.value?.user?.id) return;
    const loggedIn = await auth.impersonateUser(activeBidang.value.user.id);
    if (loggedIn) {
        await router.replace(getRoleDashboardPath(loggedIn.role));
    }
}

async function confirmDelete() {
    if (!deleteTarget.value) return;
    saving.value = true;
    try {
        const { data } = await api.delete(`/api/super-admin/bidang/${deleteTarget.value.id}`);
        toast.success('Bidang dihapus', data.message);
        if (activeBidang.value?.id === deleteTarget.value.id) {
            activeBidang.value = null;
        }
        deleteTarget.value = null;
        await fetchBidangs();
    } catch (error) {
        toast.error('Gagal menghapus bidang', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

async function addSubBidang() {
    if (!activeBidang.value || !subForm.nama.trim()) return;
    saving.value = true;
    try {
        const { data } = await api.post(`/api/super-admin/bidang/${activeBidang.value.id}/sub-bidang`, subForm);
        toast.success('Sub-Bidang ditambahkan', data.message);
        subForm.kode = '';
        subForm.nama = '';
        subForm.deskripsi = '';
        await refreshActiveBidang();
    } catch (error) {
        toast.error('Gagal menambah sub-bidang', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

async function removeSubBidang(sub) {
    if (!activeBidang.value) return;
    try {
        const { data } = await api.delete(`/api/super-admin/bidang/${activeBidang.value.id}/sub-bidang/${sub.id}`);
        toast.success('Sub-Bidang dihapus', data.message);
        await refreshActiveBidang();
    } catch (error) {
        toast.error('Gagal menghapus sub-bidang', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

async function addMember() {
    if (!activeBidang.value || !memberForm.nama.trim()) return;
    saving.value = true;
    try {
        const { data } = await api.post(`/api/super-admin/bidang/${activeBidang.value.id}/anggota`, {
            nama: memberForm.nama,
            jabatan: memberForm.jabatan,
            sub_bidang_id: memberForm.sub_bidang_id || null,
            keterangan: memberForm.keterangan || null,
        });
        toast.success('Anggota ditambahkan', data.message);
        memberForm.nama = '';
        memberForm.jabatan = 'Andalan';
        memberForm.sub_bidang_id = '';
        memberForm.keterangan = '';
        await refreshActiveBidang();
    } catch (error) {
        toast.error('Gagal menambah anggota', error.response?.data?.message || 'Terjadi kesalahan.');
    } finally {
        saving.value = false;
    }
}

async function removeMember(member) {
    if (!activeBidang.value) return;
    try {
        const { data } = await api.delete(`/api/super-admin/bidang/${activeBidang.value.id}/anggota/${member.id}`);
        toast.success('Anggota dihapus', data.message);
        await refreshActiveBidang();
    } catch (error) {
        toast.error('Gagal menghapus anggota', error.response?.data?.message || 'Terjadi kesalahan.');
    }
}

onMounted(fetchBidangs);
</script>

<template>
    <SuperAdminLayout>
        <!-- DETAIL BIDANG + KELOLA SUB-BIDANG & TIM -->
        <div v-if="activeBidang" class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500">
                        Manajemen Bidang
                        <span class="mx-1.5 text-slate-300">/</span>
                        <span class="font-medium text-slate-700">{{ activeBidang.kode }}</span>
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        {{ activeBidang.nama }}
                    </h1>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <button
                        type="button"
                        @click="openEditModal(activeBidang)"
                        class="rounded-xl bg-purple-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-purple-700 transition"
                    >
                        Ubah Identitas &amp; Banner/Logo
                    </button>
                    <button
                        type="button"
                        @click="activeBidang = null"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        &larr; Kembali ke Daftar
                    </button>
                </div>
            </div>

            <!-- Banner + Logo + Info Utama -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="relative h-40 sm:h-48 bg-gradient-to-r from-slate-900 via-slate-800 to-purple-900 overflow-hidden">
                    <img
                        v-if="activeBidang.banner_url"
                        :src="activeBidang.banner_url"
                        :alt="`Banner ${activeBidang.nama}`"
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent" />
                    <span
                        class="absolute top-4 right-4 rounded-full px-3 py-1 text-xs font-bold"
                        :class="activeBidang.is_active ? 'bg-emerald-500 text-white' : 'bg-slate-600 text-white'"
                    >
                        {{ activeBidang.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>

                <div class="p-6 pt-0 relative">
                    <div class="flex flex-col sm:flex-row sm:items-end gap-4 -mt-10 mb-5">
                        <div class="w-20 h-20 rounded-2xl bg-white border-2 border-white shadow-md overflow-hidden flex items-center justify-center shrink-0">
                            <img
                                v-if="activeBidang.logo_url"
                                :src="activeBidang.logo_url"
                                :alt="`Logo ${activeBidang.nama}`"
                                class="w-full h-full object-contain p-1.5"
                            />
                            <span
                                v-else
                                class="w-full h-full flex items-center justify-center text-sm font-bold"
                                :class="colorBadges[activeBidang.warna] || colorBadges.slate"
                            >
                                {{ activeBidang.kode }}
                            </span>
                        </div>
                        <div class="pb-1">
                            <h2 class="text-lg font-bold text-slate-900">{{ activeBidang.nama }}</h2>
                            <p class="text-xs text-slate-500">
                                Kode: <strong class="text-slate-700">{{ activeBidang.kode }}</strong>
                                <span v-if="activeBidang.singkatan"> · Singkatan: {{ activeBidang.singkatan }}</span>
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 text-xs bg-slate-50 rounded-xl p-4 border border-slate-100">
                        <div>
                            <span class="text-slate-400 block">Waka Bidang</span>
                            <span class="font-semibold text-slate-900 mt-0.5 block">{{ activeBidang.waka_bidang || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Sekretaris / PJ</span>
                            <span class="font-semibold text-slate-900 mt-0.5 block">{{ activeBidang.penanggung_jawab || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Email Kontak</span>
                            <span class="font-semibold text-slate-900 mt-0.5 block">{{ activeBidang.email || '-' }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">No. Telepon</span>
                            <span class="font-semibold text-slate-900 mt-0.5 block">{{ activeBidang.telepon || '-' }}</span>
                        </div>
                    </div>

                    <p v-if="activeBidang.deskripsi" class="text-sm text-slate-600 mt-4 leading-relaxed">
                        <strong class="text-slate-800">Tupoksi:</strong> {{ activeBidang.deskripsi }}
                    </p>
                </div>
            </div>

            <!-- Akun Akses Login Bidang -->
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Akun Akses Login Bidang
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Akun ini digunakan oleh pengurus {{ activeBidang.kode }} untuk login ke workspace Bidang.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                        <span
                            class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                            :class="activeBidang.user ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200'"
                        >
                            {{ activeBidang.user ? `Aktif · ${activeBidang.user.email}` : 'Belum Ada Akun' }}
                        </span>
                        <button
                            v-if="activeBidang.user"
                            type="button"
                            @click="impersonateBidangUser"
                            :disabled="auth.loading"
                            class="rounded-xl bg-slate-900 px-3 py-1 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                        >
                            Impersonate Akun &rarr;
                        </button>
                    </div>
                </div>

                <form @submit.prevent="saveBidangAccount" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end bg-slate-50/80 rounded-xl p-4 border border-slate-100">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                        <input
                            v-model="accountForm.email"
                            type="email"
                            required
                            placeholder="bidang@kwardajabar.id"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Akun</label>
                        <input
                            v-model="accountForm.name"
                            type="text"
                            placeholder="Nama Pengurus / PJ"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            {{ activeBidang.user ? 'Password Baru (opsional)' : 'Password (default: password123)' }}
                        </label>
                        <input
                            v-model="accountForm.password"
                            type="password"
                            minlength="6"
                            :placeholder="activeBidang.user ? 'Kosongkan jika tetap' : 'Min. 6 karakter'"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="saving"
                        class="rounded-xl bg-purple-600 px-4 py-2 text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                    >
                        {{ activeBidang.user ? 'Perbarui Akun' : 'Buat Akun Akses' }}
                    </button>
                </form>
            </div>

            <!-- 2-Column Grid: Sub-Bidang & Tim/Anggota -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Sub-Bidang -->
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Sub-Bidang ({{ activeBidang.sub_bidangs?.length || 0 }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tambahkan seksi atau sub-bidang di bawah {{ activeBidang.kode }}.</p>
                    </div>

                    <form @submit.prevent="addSubBidang" class="space-y-2.5 bg-slate-50/80 rounded-xl p-3.5 border border-slate-100">
                        <div class="grid grid-cols-3 gap-2">
                            <input
                                v-model="subForm.kode"
                                type="text"
                                placeholder="Kode (a, b)"
                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            />
                            <input
                                v-model="subForm.nama"
                                type="text"
                                required
                                placeholder="Nama Sub-Bidang *"
                                class="col-span-2 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                        <input
                            v-model="subForm.deskripsi"
                            type="text"
                            placeholder="Deskripsi singkat (opsional)"
                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                        />
                        <button
                            type="submit"
                            :disabled="saving"
                            class="w-full rounded-lg bg-slate-900 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60 transition"
                        >
                            + Tambah Sub-Bidang
                        </button>
                    </form>

                    <div v-if="activeBidang.sub_bidangs?.length" class="space-y-2">
                        <div
                            v-for="sub in activeBidang.sub_bidangs"
                            :key="sub.id"
                            class="rounded-xl border border-slate-200/80 p-3 flex items-start justify-between gap-2"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    <span v-if="sub.kode" class="text-purple-700 mr-1">{{ sub.kode }}.</span>
                                    {{ sub.nama }}
                                </p>
                                <p v-if="sub.deskripsi" class="text-xs text-slate-500 mt-0.5">{{ sub.deskripsi }}</p>
                            </div>
                            <button
                                type="button"
                                @click="removeSubBidang(sub)"
                                class="text-xs font-medium text-rose-600 hover:text-rose-700 shrink-0 px-1.5 py-0.5"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-400 text-center py-4">
                        Belum ada sub-bidang terdaftar.
                    </p>
                </div>

                <!-- Tim & Pengurus Bidang -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">
                            Tim &amp; Pengurus Bidang ({{ activeBidang.members?.length || 0 }})
                        </h3>
                        <p class="text-xs text-slate-500 mt-0.5">Daftar personel, jabatan, dan penempatan sub-bidang.</p>
                    </div>

                    <form @submit.prevent="addMember" class="space-y-2.5 bg-slate-50/80 rounded-xl p-3.5 border border-slate-100">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input
                                v-model="memberForm.nama"
                                type="text"
                                required
                                placeholder="Nama Lengkap &amp; Gelar *"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            />
                            <select
                                v-model="memberForm.jabatan"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            >
                                <option v-for="j in jabatanOptions" :key="j" :value="j">{{ j }}</option>
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <select
                                v-model="memberForm.sub_bidang_id"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            >
                                <option value="">-- Pimpinan / Umum Bidang --</option>
                                <option v-for="sub in activeBidang.sub_bidangs || []" :key="sub.id" :value="sub.id">
                                    {{ sub.kode ? `${sub.kode}. ` : '' }}{{ sub.nama }}
                                </option>
                            </select>
                            <input
                                v-model="memberForm.keterangan"
                                type="text"
                                placeholder="Keterangan (opsional)"
                                class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs focus:border-slate-900 focus:outline-none"
                            />
                        </div>
                        <button
                            type="submit"
                            :disabled="saving"
                            class="w-full rounded-lg bg-purple-600 py-2 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                        >
                            + Tambah Anggota Tim
                        </button>
                    </form>

                    <div v-if="activeBidang.members?.length" class="divide-y divide-slate-100 border border-slate-100 rounded-xl overflow-hidden">
                        <div
                            v-for="m in activeBidang.members"
                            :key="m.id"
                            class="p-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70"
                        >
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold text-slate-900">{{ m.nama }}</span>
                                    <span class="rounded-full bg-slate-100 text-slate-700 px-2 py-0.5 text-[10px] font-bold">
                                        {{ m.jabatan }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ m.sub_bidang ? `Sub-Bidang: ${m.sub_bidang.nama}` : 'Struktur Utama Bidang' }}
                                    <span v-if="m.keterangan"> · {{ m.keterangan }}</span>
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="removeMember(m)"
                                class="text-xs font-medium text-rose-600 hover:text-rose-700 shrink-0 px-2 py-1"
                            >
                                Hapus
                            </button>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-400 text-center py-4">
                        Belum ada anggota tim terdaftar.
                    </p>
                </div>
            </div>
        </div>

        <!-- DAFTAR MASTER BIDANG -->
        <div v-else class="space-y-5">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-2xs flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">
                        Super Admin · Master Data per Periode
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        Manajemen Bidang Kwarda Jawa Barat
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Setiap bidang terikat pada periode kepengurusan sehingga pergantian masa bakti tetap aman dan terdokumentasi.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <select
                        v-model="selectedPeriodeId"
                        @change="handlePeriodeChange"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 focus:border-slate-900 focus:outline-none"
                    >
                        <option v-for="p in periodes" :key="p.id" :value="p.id">
                            {{ p.nama }} {{ p.is_active ? '(Aktif)' : '' }}
                        </option>
                    </select>

                    <button
                        v-if="periodes.length > 1"
                        type="button"
                        @click="copyModalOpen = true"
                        class="rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition"
                    >
                        Salin dari Periode Lain
                    </button>

                    <button
                        type="button"
                        @click="openCreateModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-slate-800 transition"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>+ Tambah Bidang Baru</span>
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Bidang</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1.5 tabular-nums">{{ summary.total }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Bidang Aktif</p>
                    <p class="text-2xl font-bold text-emerald-600 mt-1.5 tabular-nums">{{ summary.aktif }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Nonaktif</p>
                    <p class="text-2xl font-bold text-slate-500 mt-1.5 tabular-nums">{{ summary.nonaktif }}</p>
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="p-4 sm:px-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <input
                        v-model="search"
                        @input="fetchBidangs"
                        type="search"
                        placeholder="Cari kode, nama bidang, Waka, atau penanggung jawab..."
                        class="w-full sm:max-w-sm rounded-xl border border-slate-200 px-3.5 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none"
                    />

                    <select
                        v-model="statusFilter"
                        @change="fetchBidangs"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-slate-900 focus:outline-none"
                    >
                        <option value="all">Semua Status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>

                <div v-if="items.length" class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Logo &amp; Kode</th>
                                <th class="py-3 px-4">Bidang &amp; Tupoksi</th>
                                <th class="py-3 px-4">Waka &amp; Sekretaris</th>
                                <th class="py-3 px-4 text-center">Sub &amp; Tim</th>
                                <th class="py-3 px-4 text-center">Status</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <tr v-for="item in items" :key="item.id" class="hover:bg-slate-50/70 transition align-top">
                                <td class="py-4 px-6 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-9 h-9 rounded-lg border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center shrink-0">
                                            <img v-if="item.logo_url" :src="item.logo_url" :alt="item.kode" class="w-full h-full object-contain p-0.5" />
                                            <span v-else class="text-[10px] font-bold text-slate-500">{{ item.kode.slice(0, 3) }}</span>
                                        </div>
                                        <span
                                            class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold tracking-wider"
                                            :class="colorBadges[item.warna] || colorBadges.slate"
                                        >
                                            {{ item.kode }}
                                        </span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 max-w-sm">
                                    <p class="font-semibold text-slate-900">{{ item.nama }}</p>
                                    <p v-if="item.deskripsi" class="text-xs text-slate-500 mt-1 line-clamp-2">{{ item.deskripsi }}</p>
                                    <p class="mt-1.5">
                                        <span
                                            v-if="item.user"
                                            class="inline-flex items-center rounded-md bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-medium text-emerald-700"
                                        >
                                            Akun: {{ item.user.email }}
                                        </span>
                                        <span
                                            v-else
                                            class="inline-flex items-center rounded-md bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                        >
                                            Belum ada akun akses
                                        </span>
                                    </p>
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700">
                                    <p class="font-semibold text-slate-900">{{ item.waka_bidang || '-' }}</p>
                                    <p class="text-slate-500 mt-0.5">Sekretaris: {{ item.penanggung_jawab || '-' }}</p>
                                </td>
                                <td class="py-4 px-4 text-center text-xs whitespace-nowrap">
                                    <span class="font-semibold text-slate-900">{{ item.sub_bidangs_count ?? 0 }}</span> Sub ·
                                    <span class="font-semibold text-purple-700">{{ item.members_count ?? 0 }}</span> Tim
                                </td>
                                <td class="py-4 px-4 text-center whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="item.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'"
                                    >
                                        {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right whitespace-nowrap space-x-1.5">
                                    <button
                                        type="button"
                                        @click="openDetailBidang(item)"
                                        class="rounded-lg bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-800 transition"
                                    >
                                        Sub &amp; Tim
                                    </button>
                                    <button
                                        type="button"
                                        @click="openEditModal(item)"
                                        class="rounded-lg bg-purple-50 border border-purple-200 px-2.5 py-1 text-xs font-semibold text-purple-700 hover:bg-purple-100 transition"
                                    >
                                        Ubah
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteTarget = item"
                                        class="rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-700 hover:bg-rose-100 transition"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="!loading" class="p-8 text-center text-sm text-slate-500">
                    Belum ada data bidang yang sesuai dengan pencarian Anda.
                </div>
            </div>
        </div>

        <!-- MODAL TAMBAH / UBAH BIDANG + UPLOAD BANNER & LOGO -->
        <Teleport to="body">
            <div v-if="formModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (formModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-2xl rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden max-h-[90vh] flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">
                                {{ editingId ? 'Ubah Informasi Bidang' : 'Tambah Bidang Baru' }}
                            </h3>
                            <p class="text-xs text-slate-500">Lengkapi identitas, unggah banner &amp; logo/ikon, penanggung jawab, dan tupoksi.</p>
                        </div>
                        <button type="button" @click="formModalOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100">✕</button>
                    </div>

                    <form @submit.prevent="handleSubmit" class="p-6 space-y-4 overflow-y-auto">
                        <!-- Upload Banner & Logo -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 rounded-xl p-4 border border-slate-100">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Banner Bidang (Maks 4MB)</label>
                                <div class="h-20 rounded-lg border border-dashed border-slate-300 bg-white overflow-hidden flex items-center justify-center mb-2">
                                    <img v-if="bannerPreview" :src="bannerPreview" alt="Preview Banner" class="w-full h-full object-cover" />
                                    <span v-else class="text-[11px] text-slate-400">Belum ada banner</span>
                                </div>
                                <input type="file" accept="image/*" @change="onBannerChange" class="block w-full text-xs text-slate-600" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Logo / Icon Bidang (Maks 2MB)</label>
                                <div class="h-20 rounded-lg border border-dashed border-slate-300 bg-white overflow-hidden flex items-center justify-center mb-2">
                                    <img v-if="logoPreview" :src="logoPreview" alt="Preview Logo" class="h-16 w-16 object-contain" />
                                    <span v-else class="text-[11px] text-slate-400">Belum ada logo/ikon</span>
                                </div>
                                <input type="file" accept="image/*" @change="onLogoChange" class="block w-full text-xs text-slate-600" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Kode Bidang *</label>
                                <input
                                    v-model="form.kode"
                                    type="text"
                                    required
                                    placeholder="Misal: RENBANG"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm uppercase focus:border-slate-900 focus:outline-none"
                                />
                                <p v-if="errors.kode" class="text-xs text-rose-600 mt-1">{{ errors.kode[0] }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap Bidang *</label>
                                <input
                                    v-model="form.nama"
                                    type="text"
                                    required
                                    placeholder="Misal: Bidang Perencanaan dan Pengembangan"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                                <p v-if="errors.nama" class="text-xs text-rose-600 mt-1">{{ errors.nama[0] }}</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Singkatan</label>
                                <input
                                    v-model="form.singkatan"
                                    type="text"
                                    placeholder="Misal: Renbang"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Waka Bidang</label>
                                <input
                                    v-model="form.waka_bidang"
                                    type="text"
                                    placeholder="Nama Waka Bidang"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Sekretaris / PJ</label>
                                <input
                                    v-model="form.penanggung_jawab"
                                    type="text"
                                    placeholder="Nama Sekretaris / PJ"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Kontak</label>
                                <input
                                    v-model="form.email"
                                    type="email"
                                    placeholder="bidang@kwardajabar.id"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                                <p v-if="errors.email" class="text-xs text-rose-600 mt-1">{{ errors.email[0] }}</p>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No. Telepon / WA</label>
                                <input
                                    v-model="form.telepon"
                                    type="text"
                                    placeholder="0812-xxxx-xxxx"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Warna Identitas</label>
                                <select
                                    v-model="form.warna"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                >
                                    <option v-for="c in colorOptions" :key="c.value" :value="c.value">{{ c.label }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi &amp; Tugas Pokok (Tupoksi)</label>
                            <textarea
                                v-model="form.deskripsi"
                                rows="3"
                                placeholder="Jelaskan tugas pokok, fungsi, dan ruang lingkup bidang ini..."
                                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                            />
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex items-center gap-2">
                                <input id="buat_akun" v-model="form.buat_akun" type="checkbox" class="h-4 w-4 rounded border-slate-300" />
                                <label for="buat_akun" class="text-sm font-semibold text-slate-800">
                                    {{ editingId ? 'Buat / Perbarui Akun Akses Login Bidang' : 'Sekaligus Buat Akun Akses Login Bidang' }}
                                </label>
                            </div>

                            <div v-if="form.buat_akun" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Login *</label>
                                    <input
                                        v-model="form.akun_email"
                                        type="email"
                                        :required="form.buat_akun"
                                        :placeholder="form.email || 'bidang@kwardajabar.id'"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                    <p v-if="errors.akun_email" class="text-xs text-rose-600 mt-1">{{ errors.akun_email[0] }}</p>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Akun</label>
                                    <input
                                        v-model="form.akun_nama"
                                        type="text"
                                        :placeholder="form.penanggung_jawab || 'Nama Pengurus'"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">
                                        {{ editingId ? 'Password Baru (opsional)' : 'Password (default: password123)' }}
                                    </label>
                                    <input
                                        v-model="form.akun_password"
                                        type="password"
                                        minlength="6"
                                        :placeholder="editingId ? 'Kosongkan jika tetap' : 'Min. 6 karakter'"
                                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm focus:border-slate-900 focus:outline-none"
                                    />
                                    <p v-if="errors.akun_password" class="text-xs text-rose-600 mt-1">{{ errors.akun_password[0] }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <input id="is_active" v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300" />
                            <label for="is_active" class="text-sm font-medium text-slate-700">Bidang dalam status Aktif</label>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                            <button
                                type="button"
                                @click="formModalOpen = false"
                                class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                :disabled="saving"
                                class="rounded-xl bg-slate-900 px-5 py-2 text-sm font-semibold text-white hover:bg-slate-800 disabled:opacity-60"
                            >
                                {{ saving ? 'Menyimpan...' : editingId ? 'Simpan Perubahan' : 'Buat Bidang' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- MODAL SALIN BIDANG DARI PERIODE LAIN -->
        <Teleport to="body">
            <div v-if="copyModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" role="dialog" aria-modal="true">
                <div @click="!saving && (copyModalOpen = false)" class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs" />
                <div class="relative z-10 w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-2xl space-y-4">
                    <h3 class="text-base font-bold text-slate-900">Salin Struktur Bidang dari Periode Lain</h3>
                    <p class="text-xs text-slate-500">
                        Menyalin daftar Bidang &amp; Sub-Bidang dari periode sumber ke periode yang sedang dipilih tanpa menimpa kode yang sudah ada.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Periode Sumber</label>
                        <select v-model="copySourcePeriodeId" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <option value="">-- Pilih Periode Sumber --</option>
                            <option v-for="p in periodes.filter((x) => x.id !== selectedPeriodeId)" :key="p.id" :value="p.id">
                                {{ p.nama }} ({{ p.tahun_mulai }}–{{ p.tahun_selesai }})
                            </option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="copyModalOpen = false" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-medium text-slate-700">Batal</button>
                        <button type="button" @click="handleCopyFromPeriode" :disabled="!copySourcePeriodeId || saving" class="rounded-xl bg-purple-600 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60">
                            {{ saving ? 'Menyalin...' : 'Salin Struktur Bidang' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- KONFIRMASI HAPUS -->
        <ConfirmDialog
            :open="Boolean(deleteTarget)"
            title="Hapus Bidang"
            :message="`Apakah Anda yakin ingin menghapus bidang '${deleteTarget?.nama}' (${deleteTarget?.kode})?`"
            confirm-text="Ya, Hapus"
            cancel-text="Batal"
            :loading="saving"
            @confirm="confirmDelete"
            @cancel="deleteTarget = null"
        />
    </SuperAdminLayout>
</template>
