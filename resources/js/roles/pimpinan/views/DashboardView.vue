<script setup>
import { onMounted, ref } from 'vue';
import RoleLayout from '@/components/RoleLayout.vue';
import api from '@/lib/axios';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const dashboard = ref(null);
const loading = ref(true);

onMounted(async () => {
    try {
        const { data } = await api.get('/api/pimpinan/dashboard');
        dashboard.value = data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <RoleLayout>
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-800 px-2.5 py-0.5 text-xs font-semibold mb-2">
                    Pimpinan
                </span>
                <h1 class="text-xl font-semibold text-slate-900">
                    {{ dashboard?.title || 'Dashboard Pimpinan' }}
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Selamat datang, {{ auth.user?.name }}. {{ dashboard?.description }}
                </p>
            </div>

            <div v-if="!loading && dashboard?.modules" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div
                    v-for="mod in dashboard.modules"
                    :key="mod.name"
                    class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm"
                >
                    <p class="font-medium text-slate-900">{{ mod.name }}</p>
                    <span class="inline-block mt-2 text-xs font-medium text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg">
                        {{ mod.status }}
                    </span>
                </div>
            </div>
        </div>
    </RoleLayout>
</template>
