<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import api from '@/lib/axios';
import { getRoleDashboardPath, getRoleMeta } from '@/roles';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const dashboard = ref(null);
const loading = ref(true);
const searchUser = ref('');
const roleFilter = ref('all');

const filteredUsers = computed(() => {
    const list = dashboard.value?.users || [];
    const q = searchUser.value.trim().toLowerCase();
    return list.filter((u) => {
        if (roleFilter.value !== 'all' && u.role !== roleFilter.value) {
            return false;
        }
        if (!q) return true;
        const bidangLabel = (u.bidangs || []).map((b) => `${b.kode} ${b.nama}`).join(' ').toLowerCase();
        return (
            u.name.toLowerCase().includes(q) ||
            u.email.toLowerCase().includes(q) ||
            bidangLabel.includes(q)
        );
    });
});

async function handleImpersonate(targetUser) {
    const loggedIn = await auth.impersonateUser(targetUser.id);
    if (loggedIn) {
        await router.replace(getRoleDashboardPath(loggedIn.role));
    }
}

onMounted(async () => {
    try {
        const { data } = await api.get('/api/super-admin/dashboard');
        dashboard.value = data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <SuperAdminLayout>
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-2xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-purple-700">
                        Super Admin
                    </p>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">
                        {{ dashboard?.title || 'Dashboard Super Admin' }}
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        Selamat datang, {{ auth.user?.name }}. {{ dashboard?.description }}
                    </p>
                </div>

                <RouterLink
                    to="/super-admin/bidang"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-slate-800 transition shrink-0 self-start sm:self-auto"
                >
                    <span>Kelola Master Bidang &rarr;</span>
                </RouterLink>
            </div>

            <div v-if="!loading && dashboard?.stats" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Total Akun</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ dashboard.stats.total_users }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Super Admin</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ dashboard.stats.super_admin }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Admin (Renbang)</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ dashboard.stats.admin }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Akun Bidang</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ dashboard.stats.bidang }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Pimpinan</p>
                    <p class="text-2xl font-bold text-slate-900 mt-1 tabular-nums">{{ dashboard.stats.pimpinan }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Master Bidang</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ dashboard.stats.total_bidang }}</p>
                </div>
            </div>

            <!-- Daftar Semua Akun & Impersonate -->
            <div v-if="!loading && dashboard?.users" class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">
                            Daftar Akun &amp; Impersonate ({{ filteredUsers.length }})
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Masuk langsung ke akun Admin Renbang, Bidang, atau Pimpinan untuk pengecekan dan pendampingan tanpa password.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select
                            v-model="roleFilter"
                            class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-purple-700 focus:outline-none"
                        >
                            <option value="all">Semua Role</option>
                            <option value="admin">Admin (Renbang)</option>
                            <option value="bidang">Bidang</option>
                            <option value="pimpinan">Pimpinan</option>
                            <option value="super_admin">Super Admin</option>
                        </select>
                        <input
                            v-model="searchUser"
                            type="search"
                            placeholder="Cari nama, email, atau bidang..."
                            class="w-full sm:w-60 rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-purple-700 focus:outline-none"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-100 bg-slate-50/70 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-6">Nama &amp; Unit</th>
                                <th class="py-3 px-4">Email Login</th>
                                <th class="py-3 px-4">Role</th>
                                <th class="py-3 px-6 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                            <tr v-for="u in filteredUsers" :key="u.id" class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6">
                                    <p class="font-semibold text-slate-900">{{ u.name }}</p>
                                    <p v-if="u.bidangs?.length" class="text-[11px] text-purple-700 mt-0.5">
                                        {{ u.bidangs.map((b) => `${b.kode} · ${b.nama}`).join(', ') }}
                                    </p>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">{{ u.email }}</td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                        :class="getRoleMeta(u.role).badgeClass"
                                    >
                                        {{ getRoleMeta(u.role).label }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-6 text-right whitespace-nowrap">
                                    <span v-if="u.id === auth.user?.id" class="text-xs font-semibold text-slate-400">
                                        Akun Aktif
                                    </span>
                                    <button
                                        v-else
                                        type="button"
                                        @click="handleImpersonate(u)"
                                        :disabled="auth.loading"
                                        class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-purple-700 disabled:opacity-60 transition"
                                    >
                                        Impersonate &rarr;
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </SuperAdminLayout>
</template>
