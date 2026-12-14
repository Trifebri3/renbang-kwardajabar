<script setup>
import { onMounted, ref } from 'vue';
import SuperAdminLayout from '../layouts/SuperAdminLayout.vue';
import api from '@/lib/axios';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const dashboard = ref(null);
const loading = ref(true);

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
                    <p class="text-2xl font-bold text-amber-700 mt-1 tabular-nums">{{ dashboard.stats.admin }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Akun Bidang</p>
                    <p class="text-2xl font-bold text-sky-700 mt-1 tabular-nums">{{ dashboard.stats.bidang }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Pimpinan</p>
                    <p class="text-2xl font-bold text-emerald-700 mt-1 tabular-nums">{{ dashboard.stats.pimpinan }}</p>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-2xs">
                    <p class="text-xs font-medium text-slate-500">Master Bidang</p>
                    <p class="text-2xl font-bold text-purple-700 mt-1 tabular-nums">{{ dashboard.stats.total_bidang }}</p>
                </div>
            </div>

            <div v-if="!loading && dashboard?.modules" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div
                    v-for="mod in dashboard.modules"
                    :key="mod.name"
                    class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-2xs"
                >
                    <p class="font-medium text-slate-900">{{ mod.name }}</p>
                    <span class="inline-block mt-2 text-xs font-medium text-purple-700 bg-purple-50 px-2.5 py-1 rounded-lg">
                        {{ mod.status }}
                    </span>
                </div>
            </div>
        </div>
    </SuperAdminLayout>
</template>
