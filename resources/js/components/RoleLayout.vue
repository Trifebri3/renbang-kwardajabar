<script setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import { useAuthStore } from '@/stores/auth';
import { getRoleMeta } from '@/roles';

const auth = useAuthStore();
const router = useRouter();
const confirmLogoutOpen = ref(false);

const roleMeta = computed(() => getRoleMeta(auth.user?.role));

async function handleLogout() {
    await auth.logout();
    confirmLogoutOpen.value = false;
    router.push('/login');
}
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <img
                        src="/logo.png"
                        alt="Logo Gerakan Pramuka Kwarda Jawa Barat"
                        class="w-10 h-10 object-contain shrink-0"
                    />
                    <div class="min-w-0">
                        <span class="font-semibold text-sm sm:text-base text-slate-900 block leading-tight truncate">
                            Bidang Perencanaan dan Pengembangan
                        </span>
                        <span class="text-xs text-slate-500 block leading-tight truncate">
                            Gerakan Pramuka Kwarda Jawa Barat
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span
                        class="hidden md:inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="roleMeta.badgeClass"
                    >
                        {{ roleMeta.label }}
                    </span>
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-medium text-slate-900">{{ auth.user?.name }}</p>
                        <p class="text-xs text-slate-500">{{ auth.user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        @click="confirmLogoutOpen = true"
                        :disabled="auth.loading"
                        title="Keluar dari akun"
                        class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-red-50/70 px-3.5 py-1.5 text-sm font-medium text-red-700 hover:bg-red-100 hover:border-red-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500 disabled:opacity-60 transition"
                    >
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                            />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </div>
            </div>
        </header>

        <ConfirmDialog
            :open="confirmLogoutOpen"
            title="Konfirmasi Keluar"
            message="Apakah Anda yakin ingin mengakhiri sesi dan keluar dari platform?"
            confirm-text="Ya, Keluar"
            cancel-text="Batal"
            :loading="auth.loading"
            @confirm="handleLogout"
            @cancel="confirmLogoutOpen = false"
        />

        <main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
            <slot />
        </main>

        <footer class="max-w-6xl mx-auto px-4 sm:px-6 pb-8">
            <p class="text-center text-xs text-slate-400">
                &copy; {{ new Date().getFullYear() }} Bidang Perencanaan dan Pengembangan Gerakan Pramuka Kwarda Jawa Barat
            </p>
        </footer>
    </div>
</template>
