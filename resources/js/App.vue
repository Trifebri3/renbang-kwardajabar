<script setup>
import { useRouter } from 'vue-router';
import GlobalGuideOverlay from '@/components/GlobalGuideOverlay.vue';
import ToastContainer from '@/components/ToastContainer.vue';
import { getRoleDashboardPath } from '@/roles';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();

async function handleLeaveImpersonation() {
    const restored = await auth.leaveImpersonation();
    if (restored) {
        await router.replace(getRoleDashboardPath(restored.role));
    }
}
</script>

<template>
    <div
        v-if="auth.user?.impersonating"
        class="sticky top-0 z-50 bg-purple-900 text-white px-4 py-2 text-xs sm:text-sm flex flex-wrap items-center justify-between gap-2 shadow-sm"
    >
        <div class="flex items-center gap-2 min-w-0">
            <span class="rounded bg-purple-700 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider shrink-0">
                Impersonate
            </span>
            <p class="truncate">
                Masuk sebagai <strong>{{ auth.user.name }}</strong>
                <span class="text-purple-200">({{ auth.user.email }} · {{ auth.user.role }})</span>
            </p>
        </div>

        <button
            type="button"
            @click="handleLeaveImpersonation"
            :disabled="auth.loading"
            class="rounded-lg bg-white text-purple-900 px-3 py-1 text-xs font-bold hover:bg-purple-50 transition shrink-0 disabled:opacity-60"
        >
            {{ auth.loading ? 'Mengembalikan...' : 'Kembali ke Super Admin' }}
        </button>
    </div>

    <ToastContainer />
    <GlobalGuideOverlay />
    <RouterView />
</template>
