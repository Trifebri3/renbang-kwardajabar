<script setup>
import { onMounted, ref } from 'vue';
import AdminLayout from '../layouts/AdminLayout.vue';
import api from '@/lib/axios';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const dashboard = ref(null);
const loading = ref(true);

onMounted(async () => {
    try {
        const { data } = await api.get('/api/admin/dashboard');
        dashboard.value = data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <AdminLayout>
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border-2 border-stone-300 p-6 sm:p-8">
                <span class="inline-flex items-center rounded-lg bg-[#5D4037] text-white px-3 py-1 text-xs font-bold mb-3">
                    Admin (Renbang)
                </span>
                <h1 class="text-2xl font-bold text-stone-900">
                    {{ dashboard?.title || 'Dashboard Admin (Renbang)' }}
                </h1>
                <p class="text-base text-stone-700 mt-2 leading-relaxed">
                    Selamat datang, <span class="font-semibold text-stone-900">{{ auth.user?.name }}</span>. {{ dashboard?.description }}
                </p>
            </div>

            <div v-if="!loading && dashboard?.modules" class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                <div
                    v-for="mod in dashboard.modules"
                    :key="mod.name"
                    class="bg-white rounded-2xl border-2 border-stone-300 p-6"
                >
                    <p class="text-base font-bold text-stone-900">{{ mod.name }}</p>
                    <span class="inline-block mt-3 text-xs font-bold text-white bg-emerald-700 px-3 py-1.5 rounded-lg">
                        {{ mod.status }}
                    </span>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>
